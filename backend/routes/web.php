<?php

use App\Http\Controllers\Auth\PetugasLoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/login', [PetugasLoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [PetugasLoginController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.attempt');

Route::post('/logout', [PetugasLoginController::class, 'logout'])
    ->middleware('auth:petugas')
    ->name('logout');

Route::get('/workspace', function () {
    return view('workspace');
})->middleware('auth:petugas')->name('workspace');

// ── Halaman Petugas (semua dilindungi auth guard petugas) ──
Route::middleware('auth:petugas')->prefix('petugas')->name('petugas.')->group(function () {
    Route::get('/dashboard',  fn () => view('petugas.dashboard'))->name('dashboard');
    Route::get('/sirkulasi',  fn () => view('petugas.sirkulasi'))->name('sirkulasi');
    Route::get('/validasi',   fn () => view('petugas.validasi'))->name('validasi');
    Route::get('/transaksi',  fn () => view('petugas.transaksi'))->name('transaksi');
    Route::get('/kas',        fn () => view('petugas.kas'))->name('kas');
    Route::get('/rak',        fn () => view('petugas.rak'))->name('rak');
});

$adminPage = function (string $view) {
    abort_unless(auth('petugas')->user()?->isAdmin(), 403);

    return view($view);
};

Route::middleware('auth:petugas')->prefix('admin')->name('admin.')->group(function () use ($adminPage) {
    Route::get('/dashboard',   fn () => $adminPage('admin.dashboard'))->name('dashboard');
    Route::get('/pengajuan',   fn () => $adminPage('admin.pengajuan'))->name('pengajuan');
    Route::get('/akun',        fn () => $adminPage('admin.akun'))->name('akun');
    Route::get('/pengaturan',  fn () => $adminPage('admin.pengaturan'))->name('pengaturan');
    Route::get('/laporan',     fn () => $adminPage('admin.laporan'))->name('laporan');
});

// Preview tanpa login (development only)
Route::get('/__preview-petugas',    fn () => view('workspace'));
Route::get('/__preview-admin',      fn () => view('admin.dashboard'));
Route::get('/__preview-admin-pengajuan', fn () => view('admin.pengajuan'));
Route::get('/__preview-admin-akun',      fn () => view('admin.akun'));
Route::get('/__preview-admin-pengaturan', fn () => view('admin.pengaturan'));
Route::get('/__preview-admin-laporan',   fn () => view('admin.laporan'));
Route::get('/__preview-dashboard',  fn () => view('petugas.dashboard'));
Route::get('/__preview-sirkulasi',  fn () => view('petugas.sirkulasi'));
Route::get('/__preview-validasi',   fn () => view('petugas.validasi'));
Route::get('/__preview-transaksi',  fn () => view('petugas.transaksi'));
Route::get('/__preview-kas',        fn () => view('petugas.kas'));
Route::get('/__preview-rak',        fn () => view('petugas.rak'));
