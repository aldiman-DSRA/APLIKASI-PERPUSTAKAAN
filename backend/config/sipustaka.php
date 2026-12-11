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

];
