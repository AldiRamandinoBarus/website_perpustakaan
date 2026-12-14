<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\LoanItem;
use App\Models\Reservation;
use App\Services\CirculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyLoanController extends Controller
{
    public function __construct(
        private readonly CirculationService $circulationService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $activeLoanItems = LoanItem::query()
            ->whereHas('loan', fn ($q) => $q->where('member_id', $user->id))
            ->whereIn('status', ['borrowed', 'overdue'])
            ->with(['loan', 'copy.book.category'])
            ->orderBy('created_at', 'desc')
            ->get();

        $reservations = Reservation::query()
            ->where('member_id', $user->id)
            ->whereIn('status', ['waiting', 'ready'])
            ->with('book.category')
            ->orderByRaw("CASE WHEN status = 'ready' THEN 0 ELSE 1 END")
            ->orderBy('reserved_at')
            ->get()
            ->map(function (Reservation $reservation) {
                $reservation->queue_position = null;
                if ($reservation->status === 'waiting') {
                    $reservation->queue_position = Reservation::where('book_id', $reservation->book_id)
                        ->where('status', 'waiting')
                        ->where('reserved_at', '<=', $reservation->reserved_at)
                        ->count();
                }

                return $reservation;
            });

        $loanHistory = LoanItem::query()
            ->whereHas('loan', fn ($q) => $q->where('member_id', $user->id))
            ->where('status', 'returned')
            ->with(['loan', 'copy.book', 'fines'])
            ->orderByDesc('returned_at')
            ->limit(25)
            ->get();

        $fines = $user->fines()
            ->with(['loanItem.copy.book', 'loanItem.loan'])
            ->orderBy('is_paid')
            ->orderByDesc('created_at')
            ->get();

        $unpaidFinesTotal = (int) $fines->where('is_paid', false)->sum('amount');

        return view('member.my-loans', compact(
            'activeLoanItems',
            'reservations',
            'loanHistory',
            'fines',
            'unpaidFinesTotal'
        ));
    }

    public function reserve(Request $request, Book $book): RedirectResponse
    {
        $this->circulationService->createReservation($request->user(), $book);

        return redirect()
            ->route('books.show', $book)
            ->with('success', "Berhasil masuk antrean reservasi untuk \"{$book->title}\". Anda akan diberi tahu saat buku siap diambil.");
    }

    public function cancelReservation(Request $request, Reservation $reservation): RedirectResponse
    {
        if ($reservation->member_id !== $request->user()->id) {
            abort(403);
        }

        if ($reservation->status !== 'waiting') {
            return back()->with('error', 'Hanya reservasi berstatus menunggu yang dapat dibatalkan.');
        }

        $reservation->update(['status' => 'expired']);

        return back()->with('success', 'Antrean reservasi berhasil dibatalkan.');
    }
}
