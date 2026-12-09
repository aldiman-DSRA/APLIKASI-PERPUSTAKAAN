<?php

use App\Http\Controllers\Admin\AkunController as AdminAkunController;
use App\Http\Controllers\Admin\AnggotaController as AdminAnggotaController;
use App\Http\Controllers\Admin\BukuController as AdminBukuController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\LaporanController as AdminLaporanController;
use App\Http\Controllers\Admin\Master\KategoriController as AdminKategoriController;
use App\Http\Controllers\Admin\Master\PenerbitController as AdminPenerbitController;
use App\Http\Controllers\Admin\Master\PenulisController as AdminPenulisController;
use App\Http\Controllers\Admin\Master\RakController as AdminRakController;
use App\Http\Controllers\Admin\PengajuanController as AdminPengajuanController;
use App\Http\Controllers\Admin\PengaturanController as AdminPengaturanController;
use App\Http\Controllers\Admin\SpkPengadaanController as AdminSpkPengadaanController;
use App\Http\Controllers\Auth\PetugasLoginController;
use App\Http\Controllers\Kepala\DashboardController as KepalaDashboardController;
use App\Http\Controllers\Petugas\DashboardController;
use App\Http\Controllers\Petugas\RingkasanController;
use App\Http\Controllers\Petugas\SirkulasiController;
use App\Http\Controllers\Petugas\TransaksiController;
use App\Http\Controllers\PublicCatalogController;
use App\Support\PetugasNavbarFeed;
use Illuminate\Support\Facades\Route;

// ── Katalog daring publik (OPAC) — tanpa login ──
Route::get('/', [PublicCatalogController::class, 'index'])->name('opac.index');
Route::get('/katalog', [PublicCatalogController::class, 'index'])->name('opac.katalog');
Route::get('/katalog/{buku}', [PublicCatalogController::class, 'show'])->name('opac.show');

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
    Route::get('/navbar-feed', fn () => response()->json(PetugasNavbarFeed::snapshot()))->name('navbar-feed');
    Route::get('/sirkulasi', [SirkulasiController::class, 'index'])->name('sirkulasi');
    Route::post('/sirkulasi/selesai', [SirkulasiController::class, 'selesai'])->name('sirkulasi.selesai');
    Route::post('/sirkulasi/pinjam', [SirkulasiController::class, 'pinjam'])->name('sirkulasi.pinjam');
    Route::post('/sirkulasi/kembali', [SirkulasiController::class, 'kembali'])->name('sirkulasi.kembali');
    Route::post('/sirkulasi/denda/{denda}/lunas', [SirkulasiController::class, 'lunasiDenda'])->name('sirkulasi.denda.lunas');
    Route::post('/sirkulasi/reservasi/{reservasi}/cancel', [SirkulasiController::class, 'cancelReservation'])->name('sirkulasi.reservasi.cancel');
    Route::post('/sirkulasi/peminjaman/{peminjaman}/approve', [SirkulasiController::class, 'approveLoan'])->name('sirkulasi.peminjaman.approve');
    Route::post('/sirkulasi/peminjaman/{peminjaman}/reject', [SirkulasiController::class, 'rejectLoan'])->name('sirkulasi.peminjaman.reject');
    Route::post('/sirkulasi/peminjaman/{peminjaman}/renew', [SirkulasiController::class, 'renewLoan'])->name('sirkulasi.peminjaman.renew');
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi');
    Route::get('/transaksi/export', [TransaksiController::class, 'export'])->name('transaksi.export');
    Route::get('/ringkasan', [RingkasanController::class, 'index'])->name('ringkasan');
});

Route::middleware(['auth:petugas', 'admin.petugas'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/pengajuan', [AdminPengajuanController::class, 'index'])->name('pengajuan');
    Route::post('/pengajuan/{anggota}/approve', [AdminPengajuanController::class, 'approve'])->name('pengajuan.approve');
    Route::post('/pengajuan/{anggota}/reject', [AdminPengajuanController::class, 'reject'])->name('pengajuan.reject');
    Route::get('/akun', [AdminAkunController::class, 'index'])->name('akun');
    Route::resource('akun', AdminAkunController::class)->except(['index', 'show'])->parameters(['akun' => 'petugas']);
    Route::get('/pengaturan', [AdminPengaturanController::class, 'index'])->name('pengaturan');
    Route::put('/pengaturan', [AdminPengaturanController::class, 'update'])->name('pengaturan.update');
    Route::post('/pengaturan/reset', [AdminPengaturanController::class, 'reset'])->name('pengaturan.reset');
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/export/{jenis}', [AdminLaporanController::class, 'export'])->name('laporan.export');
    Route::post('/laporan/backup', [AdminLaporanController::class, 'backup'])->name('laporan.backup');
    Route::get('/laporan/backup/{filename}', [AdminLaporanController::class, 'downloadBackup'])->name('laporan.backup.download');

    Route::prefix('spk/pengadaan')->name('spk.pengadaan.')->group(function () {
        Route::get('/', [AdminSpkPengadaanController::class, 'index'])->name('index');
        Route::post('/hitung', [AdminSpkPengadaanController::class, 'hitung'])->name('hitung');
        Route::get('/hasil', [AdminSpkPengadaanController::class, 'hasil'])->name('hasil');
        Route::get('/export', [AdminSpkPengadaanController::class, 'export'])->name('export');
    });

    Route::resource('buku', AdminBukuController::class)->except(['show']);
    Route::resource('anggota', AdminAnggotaController::class)->except(['show'])->parameters(['anggota' => 'anggota']);

    Route::prefix('master')->name('master.')->group(function () {
        Route::resource('kategori', AdminKategoriController::class)->except(['show'])->parameters(['kategori' => 'record']);
        Route::resource('penerbit', AdminPenerbitController::class)->except(['show'])->parameters(['penerbit' => 'record']);
        Route::resource('penulis', AdminPenulisController::class)->except(['show'])->parameters(['penulis' => 'record']);
        Route::resource('rak', AdminRakController::class)->except(['show'])->parameters(['rak' => 'record']);
    });
});

Route::middleware(['auth:petugas', 'kepala.petugas'])->prefix('kepala')->name('kepala.')->group(function () {
    Route::get('/dashboard', [KepalaDashboardController::class, 'index'])->name('dashboard');
    Route::get('/analitik/data', [KepalaDashboardController::class, 'data'])->name('analitik.data');
    Route::get('/analitik/drilldown/{metrik}', [KepalaDashboardController::class, 'drilldown'])->name('analitik.drilldown');
    Route::get('/analitik/export', [KepalaDashboardController::class, 'export'])->name('analitik.export');
    Route::get('/laporan', [AdminLaporanController::class, 'index'])->name('laporan');
    Route::get('/laporan/export/{jenis}', [AdminLaporanController::class, 'export'])->name('laporan.export');

    Route::prefix('spk/pengadaan')->name('spk.pengadaan.')->group(function () {
        Route::get('/', [AdminSpkPengadaanController::class, 'index'])->name('index');
        Route::post('/hitung', [AdminSpkPengadaanController::class, 'hitung'])->name('hitung');
        Route::get('/hasil', [AdminSpkPengadaanController::class, 'hasil'])->name('hasil');
        Route::get('/export', [AdminSpkPengadaanController::class, 'export'])->name('export');
    });
});

// Preview tanpa login (hanya aktif di lingkungan local)
if (app()->isLocal()) {
    Route::get('/__preview-petugas', fn () => view('workspace'));
    Route::get('/__preview-admin', [AdminDashboardController::class, 'index']);
    Route::get('/__preview-admin-pengajuan', [AdminPengajuanController::class, 'index']);
    Route::get('/__preview-admin-akun', fn () => app(AdminAkunController::class)->index(request()));
    Route::get('/__preview-admin-pengaturan', [AdminPengaturanController::class, 'index']);
    Route::get('/__preview-admin-laporan', [AdminLaporanController::class, 'index']);
    Route::get('/__preview-admin-spk', [AdminSpkPengadaanController::class, 'index']);
    Route::get('/__preview-dashboard', [DashboardController::class, 'index']);
    Route::get('/__preview-sirkulasi', [SirkulasiController::class, 'index']);
    Route::get('/__preview-transaksi', [TransaksiController::class, 'index']);
}
