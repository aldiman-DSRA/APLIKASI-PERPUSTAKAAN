<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Reservasi;
use Illuminate\View\View;

class RingkasanController extends Controller
{
    public function index(): View
    {
        $user = auth('petugas')->user();
        abort_unless($user && in_array($user->peran, ['Kepala', 'Admin'], true), 403);

        $totalAnggota = Anggota::query()->count();
        $anggotaAktif = Anggota::query()->where('status_aktif', true)->count();
        $totalJudul = Buku::query()->count();
        $totalEksemplar = (int) Buku::query()->sum('jumlah_total');
        $stokTersedia = (int) Buku::query()->sum('stok_tersedia');

        $pinjamanAktif = Peminjaman::query()->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])->count();
        $pinjamanBulanIni = Peminjaman::query()
            ->whereMonth('tanggal_pinjam', now()->month)
            ->whereYear('tanggal_pinjam', now()->year)
            ->count();
        $pengembalianBulanIni = Pengembalian::query()
            ->whereMonth('tanggal_kembali', now()->month)
            ->whereYear('tanggal_kembali', now()->year)
            ->count();

        $dendaLunas = (float) Denda::query()->where('status_pembayaran', 'Lunas')->sum('total_denda');
        $dendaBelumLunas = (float) Denda::query()->where('status_pembayaran', 'Belum Lunas')->sum('total_denda');

        $kondisiCounts = [
            'Baik' => DetailPengembalian::query()->where('kondisi_buku', 'Baik')->count(),
            'Rusak' => DetailPengembalian::query()->where('kondisi_buku', 'Rusak')->count(),
            'Hilang' => DetailPengembalian::query()->where('kondisi_buku', 'Hilang')->count(),
        ];

        $terlambat = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->orderBy('tanggal_jatuh_tempo')
            ->limit(10)
            ->get();

        $reservasiAktif = Reservasi::query()->whereIn('status_reservasi', ['Menunggu', 'Tersedia'])->count();
        $bukuDipinjam = DetailPeminjaman::query()
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', fn ($q) => $q->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian']))
            ->count();

        return view('petugas.ringkasan', [
            'totalAnggota' => $totalAnggota,
            'anggotaAktif' => $anggotaAktif,
            'totalJudul' => $totalJudul,
            'totalEksemplar' => $totalEksemplar,
            'stokTersedia' => $stokTersedia,
            'bukuDipinjam' => $bukuDipinjam,
            'pinjamanAktif' => $pinjamanAktif,
            'pinjamanBulanIni' => $pinjamanBulanIni,
            'pengembalianBulanIni' => $pengembalianBulanIni,
            'dendaLunas' => $dendaLunas,
            'dendaBelumLunas' => $dendaBelumLunas,
            'kondisiCounts' => $kondisiCounts,
            'terlambat' => $terlambat,
            'reservasiAktif' => $reservasiAktif,
        ]);
    }
}
