<?php

namespace App\Providers;

use App\Models\Peminjaman;
use App\Models\Reservasi;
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
        View::composer('petugas.layouts.app', function ($view) {
            $terlambat = Peminjaman::query()
                ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
                ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
                ->count();

            $reservasiSiap = Reservasi::query()
                ->where('status_reservasi', 'Tersedia')
                ->count();

            $view->with('tindakanCount', $terlambat + $reservasiSiap);
        });

        View::composer('admin.layouts.app', function ($view) {
            $pendingAnggota = \App\Models\Anggota::query()->where('status_aktif', false)->count();
            $view->with('pendingAnggotaCount', $pendingAnggota);
        });
    }
}
