<?php

use App\Http\Middleware\EnsurePetugasIsAdmin;
use App\Http\Middleware\EnsurePetugasIsKepala;
use App\Support\TrustedProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hanya percayai header X-Forwarded-* dari proxy yang sudah dikenal.
        // Default-nya hanya loopback (adb reverse, tunnel, port forwarding).
        // Di produksi, isi TRUSTED_PROXIES dengan IP/CIDR proxy platform;
        // nilai '*' hanya dipakai bila alamat proxy tidak dapat diketahui.
        $middleware->trustProxies(at: TrustedProxies::parse(env('TRUSTED_PROXIES')));

        $middleware->alias([
            'admin.petugas' => EnsurePetugasIsAdmin::class,
            'kepala.petugas' => EnsurePetugasIsKepala::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
