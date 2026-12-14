<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CirculationService
{
    public const MAX_ACTIVE_LOANS = 3;

    public const LOAN_DURATION_DAYS = 7;

    public const LATE_FINE_PER_DAY = 2000;

    public const RESERVATION_HOLD_HOURS = 24;

    /**
     * Proses peminjaman buku secara transaksional dengan row-level locking.
     *
     * @param  array<int, string>  $barcodes
     */
    public function createLoan(User $member, User $admin, array $barcodes): Loan
    {
        $barcodes = array_values(array_unique(array_filter(array_map(
            fn (string $code) => strtoupper(trim($code)),
            $barcodes
        ))));

        if (empty($barcodes)) {
            throw ValidationException::withMessages([
                'barcodes' => 'Masukkan minimal satu barcode eksemplar buku.',
            ]);
        }

        return DB::transaction(function () use ($member, $admin, $barcodes) {
            $lockedMember = User::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if (! $lockedMember->is_active) {
                throw ValidationException::withMessages([
                    'member_code' => 'Peminjaman ditolak: Status keanggotaan tidak aktif.',
                ]);
            }

            if ($lockedMember->fines()->where('is_paid', false)->exists()) {
                throw ValidationException::withMessages([
                    'member_code' => 'Peminjaman ditolak: Anggota masih memiliki denda yang belum dilunasi.',
                ]);
            }

            $activeCount = LoanItem::query()
                ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
                ->where('loans.member_id', $lockedMember->id)
                ->whereIn('loan_items.status', ['borrowed', 'overdue'])
                ->lockForUpdate()
                ->count();

            if ($activeCount + count($barcodes) > self::MAX_ACTIVE_LOANS) {
                throw ValidationException::withMessages([
                    'barcodes' => 'Batas maksimal peminjaman adalah 3 buku aktif.',
                ]);
            }

            $copies = BookCopy::whereIn('barcode', $barcodes)
                ->with('book')
                ->lockForUpdate()
                ->get()
                ->keyBy('barcode');

            $fulfilledReservations = [];

            foreach ($barcodes as $barcode) {
                $copy = $copies->get($barcode);

                if (! $copy) {
                    throw ValidationException::withMessages([
                        'barcodes' => "Eksemplar dengan barcode {$barcode} tidak ditemukan atau sudah dihapus.",
                    ]);
                }

                if ($copy->condition !== 'good') {
                    throw ValidationException::withMessages([
                        'barcodes' => "Eksemplar {$barcode} tidak dapat dipinjam karena kondisinya {$copy->condition}.",
                    ]);
                }

                if ($copy->status === 'available') {
                    continue;
                }

                if ($copy->status === 'reserved') {
                    $readyReservation = Reservation::where('book_id', $copy->book_id)
                        ->where('member_id', $lockedMember->id)
                        ->where('status', 'ready')
                        ->where(function ($q) {
                            $q->whereNull('expires_at')->orWhere('expires_at', '>=', now());
                        })
                        ->lockForUpdate()
                        ->first();

                    if (! $readyReservation) {
                        throw ValidationException::withMessages([
                            'barcodes' => "Eksemplar {$barcode} sedang direservasi untuk anggota lain.",
                        ]);
                    }

                    $fulfilledReservations[] = $readyReservation;

                    continue;
                }

                throw ValidationException::withMessages([
                    'barcodes' => "Eksemplar {$barcode} sedang tidak tersedia (status: {$copy->status}).",
                ]);
            }

            $now = now();
            $loan = Loan::create([
                'loan_code' => $this->generateLoanCode(),
                'member_id' => $lockedMember->id,
                'admin_id' => $admin->id,
                'borrowed_at' => $now,
                'due_date' => $now->copy()->addDays(self::LOAN_DURATION_DAYS),
            ]);

            foreach ($barcodes as $barcode) {
                $copy = $copies->get($barcode);

                LoanItem::create([
                    'loan_id' => $loan->id,
                    'copy_id' => $copy->id,
                    'status' => 'borrowed',
                ]);

                $copy->update([
                    'status' => 'borrowed',
                ]);
            }

            foreach ($fulfilledReservations as $reservation) {
                $reservation->update([
                    'status' => 'fulfilled',
                ]);
            }

            return $loan->load(['member', 'items.copy.book']);
        });
    }

    /**
     * Proses pengembalian buku, kalkulasi denda keterlambatan/kerusakan otomatis,
     * serta pemicu antrean reservasi otomatis.
     *
     * @return array{
     *     loan_item: LoanItem,
     *     copy: BookCopy,
     *     member: User,
     *     days_late: int,
     *     late_fine: int,
     *     damage_fine: int,
     *     total_fine: int,
     *     reserved_for_member: array<string, mixed>|null
     * }
     */
    public function returnBookCopy(string $barcode, string $returnCondition = 'good', int $extraDamageFine = 0): array
    {
        $barcode = strtoupper(trim($barcode));

        if (! in_array($returnCondition, ['good', 'damaged', 'lost'], true)) {
            throw ValidationException::withMessages([
                'return_condition' => 'Kondisi pengembalian tidak valid.',
            ]);
        }

        return DB::transaction(function () use ($barcode, $returnCondition, $extraDamageFine) {
            $copy = BookCopy::where('barcode', $barcode)
                ->with('book.category')
                ->lockForUpdate()
                ->first();

            if (! $copy) {
                throw ValidationException::withMessages([
                    'barcode' => "Eksemplar dengan barcode {$barcode} tidak ditemukan.",
                ]);
            }

            $loanItem = LoanItem::where('copy_id', $copy->id)
                ->whereIn('status', ['borrowed', 'overdue'])
                ->with(['loan.member'])
                ->lockForUpdate()
                ->first();

            if (! $loanItem) {
                throw ValidationException::withMessages([
                    'barcode' => "Eksemplar {$barcode} tidak sedang dalam status dipinjam.",
                ]);
            }

            $now = now();
            $loan = $loanItem->loan;
            $member = $loan->member;

            $loanItem->update([
                'returned_at' => $now,
                'return_condition' => $returnCondition,
                'status' => 'returned',
            ]);

            // 1. Kalkulasi denda keterlambatan otomatis (Rp2.000/hari)
            $daysLate = 0;
            $lateFineAmount = 0;

            if ($now->gt($loan->due_date)) {
                $secondsLate = $loan->due_date->diffInSeconds($now);
                $daysLate = (int) ceil($secondsLate / 86400);
                $lateFineAmount = $daysLate * self::LATE_FINE_PER_DAY;

                Fine::create([
                    'loan_item_id' => $loanItem->id,
                    'member_id' => $member->id,
                    'reason' => 'late',
                    'amount' => $lateFineAmount,
                    'is_paid' => false,
                ]);
            }

            // 2. Denda tambahan jika buku rusak atau hilang
            $damageFineAmount = 0;
            if (in_array($returnCondition, ['damaged', 'lost'], true) && $extraDamageFine > 0) {
                $damageFineAmount = $extraDamageFine;
                Fine::create([
                    'loan_item_id' => $loanItem->id,
                    'member_id' => $member->id,
                    'reason' => $returnCondition,
                    'amount' => $damageFineAmount,
                    'is_paid' => false,
                ]);
            }

            // 3. Pemicu antrean reservasi otomatis
            $reservedForMember = null;
            $waitingReservation = Reservation::where('book_id', $copy->book_id)
                ->where('status', 'waiting')
                ->with('member')
                ->orderBy('reserved_at', 'asc')
                ->lockForUpdate()
                ->first();

            if ($waitingReservation && $returnCondition === 'good') {
                $expiresAt = $now->copy()->addHours(self::RESERVATION_HOLD_HOURS);

                $copy->update([
                    'condition' => 'good',
                    'status' => 'reserved',
                ]);

                $waitingReservation->update([
                    'status' => 'ready',
                    'expires_at' => $expiresAt,
                ]);

                $reservedForMember = [
                    'reservation_id' => $waitingReservation->id,
                    'member_name' => $waitingReservation->member->name,
                    'member_code' => $waitingReservation->member->member_code,
                    'book_title' => $copy->book->title,
                    'barcode' => $copy->barcode,
                    'expires_at' => $expiresAt->translatedFormat('d M Y, H:i').' WIB',
                ];
            } else {
                $copy->update([
                    'condition' => $returnCondition,
                    'status' => 'available',
                ]);
            }

            return [
                'loan_item' => $loanItem->fresh(['loan.member', 'copy.book']),
                'copy' => $copy->fresh(['book.category']),
                'member' => $member,
                'days_late' => $daysLate,
                'late_fine' => $lateFineAmount,
                'damage_fine' => $damageFineAmount,
                'total_fine' => $lateFineAmount + $damageFineAmount,
                'reserved_for_member' => $reservedForMember,
            ];
        });
    }

    /**
     * Buat reservasi antrean buku untuk anggota ketika stok tersedia = 0.
     */
    public function createReservation(User $member, Book $book): Reservation
    {
        return DB::transaction(function () use ($member, $book) {
            $lockedMember = User::whereKey($member->id)->lockForUpdate()->firstOrFail();

            if ($lockedMember->fines()->where('is_paid', false)->exists()) {
                throw ValidationException::withMessages([
                    'reservation' => 'Reservasi ditolak: Anda masih memiliki denda yang belum dilunasi.',
                ]);
            }

            $availableCount = BookCopy::where('book_id', $book->id)
                ->where('status', 'available')
                ->where('condition', 'good')
                ->lockForUpdate()
                ->count();

            if ($availableCount > 0) {
                throw ValidationException::withMessages([
                    'reservation' => 'Stok buku masih tersedia di rak. Silakan langsung meminjam ke meja sirkulasi.',
                ]);
            }

            $alreadyReserved = Reservation::where('book_id', $book->id)
                ->where('member_id', $lockedMember->id)
                ->whereIn('status', ['waiting', 'ready'])
                ->lockForUpdate()
                ->exists();

            if ($alreadyReserved) {
                throw ValidationException::withMessages([
                    'reservation' => 'Anda sudah terdaftar dalam antrean reservasi untuk judul buku ini.',
                ]);
            }

            $currentlyBorrowingSameBook = LoanItem::query()
                ->join('loans', 'loans.id', '=', 'loan_items.loan_id')
                ->join('book_copies', 'book_copies.id', '=', 'loan_items.copy_id')
                ->where('loans.member_id', $lockedMember->id)
                ->where('book_copies.book_id', $book->id)
                ->whereIn('loan_items.status', ['borrowed', 'overdue'])
                ->exists();

            if ($currentlyBorrowingSameBook) {
                throw ValidationException::withMessages([
                    'reservation' => 'Anda sedang meminjam eksemplar dari buku ini.',
                ]);
            }

            return Reservation::create([
                'book_id' => $book->id,
                'member_id' => $lockedMember->id,
                'reserved_at' => now(),
                'status' => 'waiting',
            ]);
        });
    }

    /**
     * Soft-delete buku dengan proteksi jika ada eksemplar yang masih dipinjam.
     */
    public function deleteBook(Book $book): void
    {
        DB::transaction(function () use ($book) {
            $hasBorrowedCopy = $book->copies()
                ->where('status', 'borrowed')
                ->lockForUpdate()
                ->exists();

            if ($hasBorrowedCopy) {
                throw ValidationException::withMessages([
                    'book' => 'Buku tidak dapat dihapus karena masih ada eksemplar yang sedang dipinjam.',
                ]);
            }

            $book->copies()->delete();
            $book->delete();
        });
    }

    /**
     * Soft-delete eksemplar dengan proteksi jika sedang dipinjam.
     */
    public function deleteCopy(BookCopy $copy): void
    {
        DB::transaction(function () use ($copy) {
            $lockedCopy = BookCopy::whereKey($copy->id)->lockForUpdate()->firstOrFail();

            if ($lockedCopy->status === 'borrowed') {
                throw ValidationException::withMessages([
                    'copy' => 'Eksemplar tidak dapat dihapus karena sedang dipinjam.',
                ]);
            }

            $lockedCopy->delete();
        });
    }

    protected function generateLoanCode(): string
    {
        $prefix = 'TRX-'.now()->format('Ym').'-';
        $lastLoan = Loan::where('loan_code', 'like', $prefix.'%')
            ->orderByDesc('loan_code')
            ->lockForUpdate()
            ->first();

        $nextNumber = 1;
        if ($lastLoan) {
            $lastSequence = (int) substr($lastLoan->loan_code, strlen($prefix));
            $nextNumber = $lastSequence + 1;
        }

        return $prefix.str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
    }
}
