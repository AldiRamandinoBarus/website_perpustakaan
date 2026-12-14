<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BookCopy;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReservationController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'all');

        $query = Reservation::query()
            ->with(['member', 'book.category']);

        if (in_array($status, ['waiting', 'ready', 'fulfilled', 'expired'], true)) {
            $query->where('status', $status);
        }

        $reservations = $query
            ->orderByRaw("CASE status WHEN 'ready' THEN 0 WHEN 'waiting' THEN 1 WHEN 'fulfilled' THEN 2 ELSE 3 END")
            ->orderByDesc('reserved_at')
            ->get();

        $counts = [
            'ready' => Reservation::where('status', 'ready')->count(),
            'waiting' => Reservation::where('status', 'waiting')->count(),
            'fulfilled' => Reservation::where('status', 'fulfilled')->count(),
        ];

        return view('admin.reservations', compact('reservations', 'status', 'counts'));
    }

    public function expire(Reservation $reservation): RedirectResponse
    {
        if (! in_array($reservation->status, ['waiting', 'ready'], true)) {
            return back()->with('error', 'Hanya reservasi aktif yang dapat dibatalkan.');
        }

        DB::transaction(function () use ($reservation) {
            $wasReady = $reservation->status === 'ready';
            $reservation->update(['status' => 'expired']);

            // Jika reservasi yang dibatalkan berstatus READY, alihkan eksemplar reserved ke antrean berikutnya atau ke available
            if ($wasReady) {
                $reservedCopy = BookCopy::where('book_id', $reservation->book_id)
                    ->where('status', 'reserved')
                    ->lockForUpdate()
                    ->first();

                if ($reservedCopy) {
                    $nextWaiting = Reservation::where('book_id', $reservation->book_id)
                        ->where('status', 'waiting')
                        ->orderBy('reserved_at')
                        ->lockForUpdate()
                        ->first();

                    if ($nextWaiting) {
                        $nextWaiting->update([
                            'status' => 'ready',
                            'expires_at' => now()->addHours(24),
                        ]);
                    } else {
                        $reservedCopy->update(['status' => 'available']);
                    }
                }
            }
        });

        return back()->with('success', 'Reservasi berhasil dibatalkan / ditandai kedaluwarsa.');
    }
}
