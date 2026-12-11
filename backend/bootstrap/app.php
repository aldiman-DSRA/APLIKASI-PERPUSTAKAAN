<?php

use App\Http\Middleware\EnsurePetugasIsAdmin;
use App\Http\Middleware\EnsurePetugasIsKepala;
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
        // Percayai proxy lokal (adb reverse, tunnel, port forwarding) supaya
        // skema/host URL yang dibuat Laravel tetap sesuai yang diakses perangkat.
        // Di production (Railway/Render) proxy-nya internal dan tidak diketahui,
        // jadi semua proxy dipercaya agar header X-Forwarded-* dipakai.
        $middleware->trustProxies(
            at: env('APP_ENV', 'production') === 'production' ? '*' : ['127.0.0.1', '::1'],
        );

        $middleware->alias([
            'admin.petugas' => EnsurePetugasIsAdmin::class,
            'kepala.petugas' => EnsurePetugasIsKepala::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
