<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        View::composer(['layouts.member', 'layouts.admin'], function ($view) {
            $user = Auth::user();
            $activeLoansCount = $user ? $user->activeLoanItems()->count() : 0;
            $unpaidFinesCount = $user ? $user->unpaidFines()->count() : 0;

            $view->with([
                'navActiveLoansCount' => $activeLoansCount,
                'navUnpaidFinesCount' => $unpaidFinesCount,
            ]);
        });
    }
}
