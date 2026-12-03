<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use Illuminate\View\View;

class TransaksiController extends Controller
{
    public function index(): View
    {
        $peminjaman = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->orderByDesc('tanggal_pinjam')
            ->orderByDesc('id_peminjaman')
            ->limit(50)
            ->get();

        $pengembalian = Pengembalian::query()
            ->with(['peminjaman.anggota', 'details.detailPeminjaman.buku', 'denda'])
            ->orderByDesc('tanggal_kembali')
            ->orderByDesc('id_pengembalian')
            ->limit(50)
            ->get();

        $rows = collect();

        foreach ($peminjaman as $item) {
            if ($item->anggota === null) {
                continue;
            }

            $judul = $item->details
                ->map(fn ($detail) => $detail->buku?->judul_buku)
                ->filter()
                ->join(', ');

            $rows->push([
                'id' => $item->id_peminjaman,
                'nama' => $item->anggota->nama_lengkap,
                'nim' => $item->anggota->nim_nidn,
                'jenis' => 'pinjam',
                'jenis_label' => 'Pinjam',
                'buku' => $judul !== '' ? $judul : '-',
                'jumlah' => $item->details->sum('jumlah'),
                'waktu' => $item->tanggal_pinjam->format('d M Y'),
                'waktu_sort' => $item->tanggal_pinjam->timestamp,
                'status_class' => 'ok',
                'status_label' => $item->status_peminjaman,
                'url' => route('petugas.sirkulasi', ['q' => $item->anggota->nim_nidn]),
            ]);
        }

        foreach ($pengembalian as $item) {
            $anggota = $item->peminjaman?->anggota;

            if ($anggota === null) {
                continue;
            }

            $judul = $item->details
                ->map(fn ($detail) => $detail->detailPeminjaman?->buku?->judul_buku)
                ->filter()
                ->join(', ');

            $totalDenda = (float) $item->denda->sum('total_denda');

            $rows->push([
                'id' => $item->id_pengembalian,
                'nama' => $anggota->nama_lengkap,
                'nim' => $anggota->nim_nidn,
                'jenis' => 'kembali',
                'jenis_label' => 'Kembali',
                'buku' => $judul !== '' ? $judul : '-',
                'jumlah' => $item->details->count(),
                'waktu' => $item->tanggal_kembali->format('d M Y'),
                'waktu_sort' => $item->tanggal_kembali->timestamp,
                'status_class' => $totalDenda > 0 ? 'warn' : 'ok',
                'status_label' => $totalDenda > 0 ? 'Denda' : 'Selesai',
                'url' => route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]),
            ]);
        }

        $rows = $rows
            ->sortByDesc(fn ($row) => $row['waktu_sort'].'-'.$row['id'])
            ->take(20)
            ->values();

        return view('petugas.transaksi', [
            'transaksi' => $rows,
            'totalPinjam' => Peminjaman::query()->count(),
            'totalKembali' => Pengembalian::query()->count(),
            'totalDenda' => (float) Denda::query()->sum('total_denda'),
        ]);
    }
}
