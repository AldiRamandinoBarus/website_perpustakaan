<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\LoanItem;
use App\Models\Reservation;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalBooks = Book::count();
        $totalActiveCopies = BookCopy::where('condition', '!=', 'lost')->count();
        $borrowedCount = LoanItem::whereIn('status', ['borrowed', 'overdue'])->count();
        $overdueCount = LoanItem::whereIn('status', ['borrowed', 'overdue'])
            ->whereHas('loan', fn ($q) => $q->where('due_date', '<', now()))
            ->count();

        $unpaidFinesTotal = (int) Fine::where('is_paid', false)->sum('amount');

        $dueTodayItems = LoanItem::query()
            ->whereIn('status', ['borrowed', 'overdue'])
            ->whereHas('loan', function ($q) {
                $q->whereDate('due_date', '<=', now()->toDateString());
            })
            ->with(['loan.member', 'copy.book.category'])
            ->get()
            ->sortBy(fn (LoanItem $item) => $item->loan->due_date);

        $readyReservations = Reservation::query()
            ->where('status', 'ready')
            ->with(['member', 'book.category'])
            ->orderBy('expires_at')
            ->get();

        return view('admin.dashboard', compact(
            'totalBooks',
            'totalActiveCopies',
            'borrowedCount',
            'overdueCount',
            'unpaidFinesTotal',
            'dueTodayItems',
            'readyReservations'
        ));
    }
}
