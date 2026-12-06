<?php

namespace App\Providers;

use App\Support\PetugasNavbarFeed;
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
            $feed = PetugasNavbarFeed::snapshot();

            $view->with([
                'navbarFeed' => $feed,
                'tindakanCount' => $feed['tindakan_count'],
                'terlambatCount' => $feed['terlambat_count'],
                'reservasiSiapCount' => $feed['reservasi_siap_count'],
                'mobileLoanCount' => $feed['mobile_loan_count'],
                'notifTotal' => $feed['notif_total'],
                'anggotaDiMeja' => $feed['anggota_di_meja'],
            ]);
        });

        View::composer('admin.layouts.app', function ($view) {
            $pendingAnggota = \App\Models\Anggota::query()->where('status_aktif', false)->count();
            $view->with('pendingAnggotaCount', $pendingAnggota);
        });
    }
}
