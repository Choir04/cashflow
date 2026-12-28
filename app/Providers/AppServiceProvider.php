<?php

namespace App\Providers;

use App\Models\MonthlyDue;
use App\Models\Transaksi;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale('id');
        Paginator::useTailwind();

        View::composer('layouts.app', function ($view): void {
            $pendingDuesCount = 0;
            $pendingTransaksiCount = 0;

            $user = Auth::user();
            if ($user && $user->canManageKas()) {
                $pendingDuesCount = MonthlyDue::query()->where('status', 'menunggu_verifikasi')->count();
                $pendingTransaksiCount = Transaksi::query()->where('status', 'pending')->count();
            }

            $view->with([
                'sidebarPendingDues' => $pendingDuesCount,
                'sidebarPendingTransaksi' => $pendingTransaksiCount,
            ]);
        });
    }
}
