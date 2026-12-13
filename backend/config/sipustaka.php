<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Production Seeding
    |--------------------------------------------------------------------------
    |
    | DemoPetugasSeeder hanya berjalan di lingkungan local/testing. Untuk
    | production, ProductionSeeder membuat satu akun admin dari nilai di
    | bawah ini agar password tidak pernah tersimpan di repository.
    |
    */

    'admin' => [
        'username' => env('SIPUSTAKA_ADMIN_USERNAME', 'admin'),
        'password' => env('SIPUSTAKA_ADMIN_PASSWORD'),
        'name' => env('SIPUSTAKA_ADMIN_NAME', 'Administrator SiPustaka'),
        'phone' => env('SIPUSTAKA_ADMIN_PHONE'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rilis Aplikasi Android
    |--------------------------------------------------------------------------
    |
    | Build number minimum yang masih boleh dipakai. Pengguna dengan build
    | lebih lama akan dipaksa memperbarui aplikasi lewat fitur Cek Update.
    |
    */

    'release' => [
        'min_supported_build' => (int) env('SIPUSTAKA_MIN_BUILD', 0),
    ],

];
