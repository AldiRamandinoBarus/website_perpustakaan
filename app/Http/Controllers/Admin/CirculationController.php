<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BorrowBookRequest;
use App\Http\Requests\ReturnBookRequest;
use App\Models\BookCopy;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Models\User;
use App\Services\CirculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CirculationController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulationService
    ) {}

    public function index(): View
    {
        $recentMembers = User::where('role', 'member')
            ->orderBy('member_code')
            ->get(['id', 'name', 'member_code', 'email']);

        $sampleAvailableCopies = BookCopy::where('status', 'available')
            ->where('condition', 'good')
            ->with('book')
            ->orderBy('barcode')
            ->limit(6)
            ->get();

        $sampleBorrowedCopies = BookCopy::where('status', 'borrowed')
            ->with(['book', 'activeLoanItem.loan.member'])
            ->orderBy('barcode')
            ->limit(6)
            ->get();

        return view('admin.circulation', compact(
            'recentMembers',
            'sampleAvailableCopies',
            'sampleBorrowedCopies'
        ));
    }

    public function lookupMember(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->query('member_code', '')));

        if ($code === '') {
            return response()->json(['message' => 'Masukkan kode anggota terlebih dahulu.'], 422);
        }

        $member = User::where('member_code', $code)
            ->orWhere('email', $code)
            ->first();

        if (! $member) {
            return response()->json([
                'message' => "Anggota dengan kode {$code} tidak ditemukan.",
            ], 404);
        }

        $activeItems = LoanItem::query()
            ->whereHas('loan', fn ($q) => $q->where('member_id', $member->id))
            ->whereIn('status', ['borrowed', 'overdue'])
            ->with(['loan', 'copy.book'])
            ->get();

        $unpaidFines = $member->unpaidFines()->with('loanItem.copy.book')->get();
        $unpaidTotal = (int) $unpaidFines->sum('amount');

        $readyReservations = $member->reservations()
            ->where('status', 'ready')
            ->with('book')
            ->get();

        return response()->json([
            'member' => [
                'id' => $member->id,
                'member_code' => $member->member_code,
                'name' => $member->name,
                'email' => $member->email,
                'is_active' => $member->is_active,
                'active_loans_count' => $activeItems->count(),
                'max_loans' => CirculationService::MAX_ACTIVE_LOANS,
                'remaining_quota' => max(0, CirculationService::MAX_ACTIVE_LOANS - $activeItems->count()),
                'unpaid_fines_total' => $unpaidTotal,
                'unpaid_fines_count' => $unpaidFines->count(),
                'is_blocked' => ! $member->is_active || $unpaidTotal > 0,
                'active_items' => $activeItems->map(fn (LoanItem $item) => [
                    'barcode' => $item->copy->barcode,
                    'title' => $item->copy->book->title,
                    'due_date' => $item->loan->due_date->translatedFormat('d M Y'),
                    'is_overdue' => now()->gt($item->loan->due_date),
                    'days_overdue' => $item->days_overdue,
                ])->values(),
                'ready_reservations' => $readyReservations->map(fn (Reservation $res) => [
                    'book_title' => $res->book->title,
                    'expires_at' => $res->expires_at?->translatedFormat('d M Y, H:i').' WIB',
                ])->values(),
            ],
        ]);
    }

    public function lookupCopy(Request $request): JsonResponse
    {
        $barcode = strtoupper(trim((string) $request->query('barcode', '')));
        $memberCode = strtoupper(trim((string) $request->query('member_code', '')));

        if ($barcode === '') {
            return response()->json(['message' => 'Masukkan barcode eksemplar terlebih dahulu.'], 422);
        }

        $copy = BookCopy::where('barcode', $barcode)
            ->with(['book.category', 'activeLoanItem.loan.member'])
            ->first();

        if (! $copy) {
            return response()->json([
                'message' => "Eksemplar dengan barcode {$barcode} tidak ditemukan.",
            ], 404);
        }

        $canBorrow = $copy->status === 'available' && $copy->condition === 'good';
        $borrowNote = null;

        if ($copy->status === 'reserved' && $copy->condition === 'good' && $memberCode !== '') {
            $member = User::where('member_code', $memberCode)->first();
            if ($member) {
                $matchesReady = Reservation::where('book_id', $copy->book_id)
                    ->where('member_id', $member->id)
                    ->where('status', 'ready')
                    ->exists();
                if ($matchesReady) {
                    $canBorrow = true;
                    $borrowNote = 'Memenuhi reservasi siap ambil milik anggota ini.';
                }
            }
        }

        $activeLoanData = null;
        if ($loanItem = $copy->activeLoanItem) {
            $dueDate = $loanItem->loan->due_date;
            $daysLate = now()->gt($dueDate)
                ? (int) ceil($dueDate->diffInSeconds(now()) / 86400)
                : 0;
            $estimatedLateFine = $daysLate * CirculationService::LATE_FINE_PER_DAY;

            $waitingReservation = Reservation::where('book_id', $copy->book_id)
                ->where('status', 'waiting')
                ->with('member')
                ->orderBy('reserved_at')
                ->first();

            $activeLoanData = [
                'loan_code' => $loanItem->loan->loan_code,
                'member_name' => $loanItem->loan->member->name,
                'member_code' => $loanItem->loan->member->member_code,
                'borrowed_at' => $loanItem->loan->borrowed_at->translatedFormat('d M Y, H:i'),
                'due_date' => $dueDate->translatedFormat('d M Y, H:i'),
                'days_late' => $daysLate,
                'estimated_late_fine' => $estimatedLateFine,
                'has_waiting_reservation' => (bool) $waitingReservation,
                'next_in_queue' => $waitingReservation ? [
                    'member_name' => $waitingReservation->member->name,
                    'member_code' => $waitingReservation->member->member_code,
                ] : null,
            ];
        }

        return response()->json([
            'copy' => [
                'id' => $copy->id,
                'barcode' => $copy->barcode,
                'condition' => $copy->condition,
                'status' => $copy->status,
                'can_borrow' => $canBorrow,
                'borrow_note' => $borrowNote,
                'book' => [
                    'id' => $copy->book->id,
                    'title' => $copy->book->title,
                    'author' => $copy->book->author,
                    'isbn' => $copy->book->isbn,
                    'shelf_code' => $copy->book->category->shelf_code,
                    'category_name' => $copy->book->category->name,
                ],
                'active_loan' => $activeLoanData,
            ],
        ]);
    }

    public function borrow(BorrowBookRequest $request): RedirectResponse
    {
        $member = User::where('member_code', strtoupper(trim($request->validated('member_code'))))
            ->firstOrFail();

        $loan = $this->circulationService->createLoan(
            $member,
            $request->user(),
            $request->validated('barcodes')
        );

        $count = $loan->items->count();
        $dueText = $loan->due_date->translatedFormat('d M Y');

        return redirect()
            ->route('admin.circulation.index')
            ->with('success', "Transaksi {$loan->loan_code} berhasil! {$count} buku dipinjamkan kepada {$member->name} (Jatuh tempo: {$dueText}).");
    }

    public function returnCopy(ReturnBookRequest $request): RedirectResponse
    {
        $result = $this->circulationService->returnBookCopy(
            $request->validated('barcode'),
            $request->validated('return_condition'),
            (int) ($request->validated('extra_damage_fine') ?? 0)
        );

        $bookTitle = $result['copy']->book->title;
        $barcode = $result['copy']->barcode;
        $memberName = $result['member']->name;

        $message = "Pengembalian berhasil: \"{$bookTitle}\" ({$barcode}) dari {$memberName}.";
        if ($result['total_fine'] > 0) {
            $formattedFine = number_format($result['total_fine'], 0, ',', '.');
            $message .= " Denda otomatis tercatat sebesar Rp{$formattedFine}.";
        }

        $redirect = redirect()
            ->route('admin.circulation.index', ['tab' => 'return'])
            ->with('success', $message);

        if ($result['reserved_for_member']) {
            $redirect->with('reserved_for_member', $result['reserved_for_member']);
        }

        return $redirect;
    }
}
