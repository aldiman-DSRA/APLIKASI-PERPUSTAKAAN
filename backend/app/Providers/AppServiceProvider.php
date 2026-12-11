<?php

namespace App\Providers;

use App\Models\Anggota;
use App\Support\PetugasNavbarFeed;
use Illuminate\Support\Facades\URL;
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
        // Saat APP_URL memakai https (Railway/Render), paksa semua URL yang
        // dibuat Laravel juga https meskipun request masuk lewat proxy HTTP.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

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
            $pendingAnggota = Anggota::query()->where('status_aktif', false)->count();
            $view->with('pendingAnggotaCount', $pendingAnggota);
        });
    }
}
