<?php

use App\Http\Controllers\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Admin\AnggotaController as AdminAnggotaController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\BukuController as AdminBukuController;
use App\Http\Controllers\Admin\Master\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\Master\PenerbitController as AdminPenerbitController;
use App\Http\Controllers\Admin\Master\PenulisController as AdminPenulisController;
use App\Http\Controllers\Admin\Master\RakController as AdminRakController;
use App\Http\Controllers\Auth\PetugasLoginController;
use App\Http\Controllers\Petugas\DashboardController;
use App\Http\Controllers\Petugas\SirkulasiController;
use App\Http\Controllers\Petugas\TransaksiController;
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
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/selesai', [DashboardController::class, 'selesai'])->name('dashboard.selesai');
    Route::get('/sirkulasi', [SirkulasiController::class, 'index'])->name('sirkulasi');
    Route::post('/sirkulasi/pinjam', [SirkulasiController::class, 'pinjam'])->name('sirkulasi.pinjam');
    Route::post('/sirkulasi/kembali', [SirkulasiController::class, 'kembali'])->name('sirkulasi.kembali');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
});

$adminPage = function (string $view) {
    abort_unless(auth('petugas')->user()?->isAdmin(), 403);

    return view($view);
};

Route::middleware(['auth:petugas', 'admin.petugas'])->prefix('admin')->name('admin.')->group(function () use ($adminPage) {
    Route::get('/dashboard', fn () => $adminPage('admin.dashboard'))->name('dashboard');
    Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan');
    Route::post('/pengajuan/{anggota}/approve', [AdminPengajuanController::class, 'approve'])->name('pengajuan.approve');
    Route::post('/pengajuan/{anggota}/reject', [AdminPengajuanController::class, 'reject'])->name('pengajuan.reject');
    Route::get('/akun', [AdminAkunController::class, 'index'])->name('akun');
    Route::resource('akun', AdminAkunController::class)->except(['index', 'show'])->parameters(['akun' => 'petugas']);
    Route::get('/pengaturan', fn () => $adminPage('admin.pengaturan'))->name('pengaturan');
    Route::get('/laporan', fn () => $adminPage('admin.laporan'))->name('laporan');

    Route::resource('buku', AdminBukuController::class)->except(['show']);
    Route::resource('anggota', AdminAnggotaController::class)->except(['show'])->parameters(['anggota' => 'anggota']);

    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('kategori', AdminKategoriController::class)->except(['show'])->parameters(['kategori' => 'record']);
        Route::resource('penerbit', AdminPenerbitController::class)->except(['show'])->parameters(['penerbit' => 'record']);
        Route::resource('penulis', AdminPenulisController::class)->except(['show'])->parameters(['penulis' => 'record']);
        Route::resource('rak', AdminRakController::class)->except(['show'])->parameters(['rak' => 'record']);
    });
});

// Preview tanpa login (development only)
Route::get('/__preview-petugas', fn () => view('workspace'));
Route::get('/__preview-admin', fn () => view('admin.dashboard'));
Route::get('/__preview-admin-pengajuan', fn () => view('admin.pengajuan'));
Route::get('/__preview-admin-akun', fn () => app(AdminAkunController::class)->index(request()));
Route::get('/__preview-admin-pengaturan', fn () => view('admin.pengaturan'));
Route::get('/__preview-admin-laporan', fn () => view('admin.laporan'));
Route::get('/__preview-dashboard', [DashboardController::class, 'index']);
Route::get('/__preview-sirkulasi', [SirkulasiController::class, 'index']);
Route::get('/__preview-transaksi', [TransaksiController::class, 'index']);
