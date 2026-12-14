<?php

use App\Http\Controllers\Admin\BookController as AdminBookController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CirculationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FineController;
use App\Http\Controllers\Admin\MemberController as AdminMemberController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Member\CatalogController;
use App\Http\Controllers\Member\HomeController;
use App\Http\Controllers\Member\MyLoanController;
use Illuminate\Support\Facades\Route;

// Member Portal: Home, Library & Akun
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/library', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/books/search-preview', [CatalogController::class, 'searchPreview'])->name('books.search-preview');
Route::get('/books/{book}', [CatalogController::class, 'show'])->name('books.show');

// Akun (Login & Logout — Pendaftaran anggota khusus oleh Admin)
Route::get('/akun', [AuthController::class, 'showAccount'])->name('account.index');
Route::get('/login', [AuthController::class, 'showAccount'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/my-loans', [MyLoanController::class, 'index'])->name('my-loans.index');
    Route::post('/books/{book}/reserve', [MyLoanController::class, 'reserve'])->name('books.reserve');
    Route::delete('/reservations/{reservation}', [MyLoanController::class, 'cancelReservation'])->name('reservations.cancel');
});

// Librarian Workspace (Admin Only)
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Circulation Desk
        Route::get('/circulation', [CirculationController::class, 'index'])->name('circulation.index');
        Route::get('/circulation/lookup-member', [CirculationController::class, 'lookupMember'])->name('circulation.lookup-member');
        Route::get('/circulation/lookup-copy', [CirculationController::class, 'lookupCopy'])->name('circulation.lookup-copy');
        Route::post('/circulation/borrow', [CirculationController::class, 'borrow'])->name('circulation.borrow');
        Route::post('/circulation/return', [CirculationController::class, 'returnCopy'])->name('circulation.return');

        // Catalog & Copy Manager
        Route::get('/books', [AdminBookController::class, 'index'])->name('books.index');
        Route::post('/books', [AdminBookController::class, 'store'])->name('books.store');
        Route::put('/books/{book}', [AdminBookController::class, 'update'])->name('books.update');
        Route::delete('/books/{book}', [AdminBookController::class, 'destroy'])->name('books.destroy');
        Route::post('/books/{book}/copies', [AdminBookController::class, 'storeCopies'])->name('books.copies.store');
        Route::patch('/copies/{copy}', [AdminBookController::class, 'updateCopy'])->name('copies.update');
        Route::delete('/copies/{copy}', [AdminBookController::class, 'destroyCopy'])->name('copies.destroy');

        // Categories & Shelves
        Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

        // Members Management
        Route::get('/members', [AdminMemberController::class, 'index'])->name('members.index');
        Route::post('/members', [AdminMemberController::class, 'store'])->name('members.store');
        Route::put('/members/{member}', [AdminMemberController::class, 'update'])->name('members.update');
        Route::patch('/members/{member}/toggle-status', [AdminMemberController::class, 'toggleStatus'])->name('members.toggle-status');
        Route::delete('/members/{member}', [AdminMemberController::class, 'destroy'])->name('members.destroy');

        // Reservations Queue
        Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::patch('/reservations/{reservation}/expire', [AdminReservationController::class, 'expire'])->name('reservations.expire');

        // Fines & Reports
        Route::get('/fines', [FineController::class, 'index'])->name('fines.index');
        Route::patch('/fines/{fine}/pay', [FineController::class, 'pay'])->name('fines.pay');
        Route::get('/fines/export', [FineController::class, 'export'])->name('fines.export');
    });
