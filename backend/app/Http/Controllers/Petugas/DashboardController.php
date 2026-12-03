<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Reservasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $anggota = null;
        $pinjamanAnggota = 0;
        $dendaAnggota = 0;

        if (session()->has('sirkulasi.anggota_id')) {
            $anggota = Anggota::find(session('sirkulasi.anggota_id'));

            if ($anggota !== null) {
                $pinjamanAnggota = Peminjaman::query()
                    ->where('id_anggota', $anggota->id_anggota)
                    ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
                    ->count();

                $dendaAnggota = (float) Denda::query()
                    ->where('status_pembayaran', 'Belum Lunas')
                    ->whereHas('pengembalian.peminjaman', function ($query) use ($anggota) {
                        $query->where('id_anggota', $anggota->id_anggota);
                    })
                    ->sum('total_denda');
            }
        }

        $peminjamanAktif = Peminjaman::query()
            ->with(['anggota', 'details.detailPengembalian'])
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->get();

        $terlambat = $peminjamanAktif
            ->filter(fn (Peminjaman $peminjaman) => $peminjaman->isOverdue())
            ->sortBy('tanggal_jatuh_tempo')
            ->values();

        $reservasiSiap = Reservasi::query()
            ->with(['anggota', 'buku'])
            ->where('status_reservasi', 'Tersedia')
            ->orderBy('tanggal_reservasi')
            ->get();

        $tindakan = collect();

        foreach ($terlambat as $peminjaman) {
            if ($peminjaman->anggota === null) {
                continue;
            }

            $sisaBuku = $peminjaman->details
                ->filter(fn ($detail) => $detail->detailPengembalian === null)
                ->count();

            $tindakan->push([
                'jenis' => 'kembali',
                'nama' => $peminjaman->anggota->nama_lengkap,
                'identitas' => $peminjaman->anggota->nim_nidn.' • '.$peminjaman->anggota->jenis_anggota,
                'inisial' => $this->inisial($peminjaman->anggota->nama_lengkap),
                'layanan' => 'Kembali '.max(1, $sisaBuku).' buku',
                'detail' => 'Jatuh tempo '.$peminjaman->tanggal_jatuh_tempo->format('d M Y'),
                'status' => 'Terlambat',
                'status_class' => 'status--danger',
                'url' => route('petugas.sirkulasi', ['q' => $peminjaman->anggota->nim_nidn]),
            ]);
        }

        foreach ($reservasiSiap as $reservasi) {
            if ($reservasi->anggota === null || $reservasi->buku === null) {
                continue;
            }

            $tindakan->push([
                'jenis' => 'reservasi',
                'nama' => $reservasi->anggota->nama_lengkap,
                'identitas' => $reservasi->anggota->nim_nidn.' • '.$reservasi->anggota->jenis_anggota,
                'inisial' => $this->inisial($reservasi->anggota->nama_lengkap),
                'layanan' => 'Ambil buku',
                'detail' => $reservasi->buku->judul_buku,
                'status' => 'Siap',
                'status_class' => 'status--ok',
                'url' => route('petugas.sirkulasi', ['q' => $reservasi->anggota->nim_nidn]),
            ]);
        }

        $tindakanTotal = $tindakan->count();
        $tindakan = $tindakan->take(6)->values();

        $pinjamHariIni = Peminjaman::query()->whereDate('tanggal_pinjam', now()->toDateString())->count();
        $kembaliHariIni = Pengembalian::query()->whereDate('tanggal_kembali', now()->toDateString())->count();
        $transaksiHariIni = $pinjamHariIni + $kembaliHariIni;

        $holdShelf = $reservasiSiap->take(4);

        return view('petugas.dashboard', [
            'anggota' => $anggota,
            'pinjamanAnggota' => $pinjamanAnggota,
            'dendaAnggota' => $dendaAnggota,
            'tindakan' => $tindakan,
            'tindakanCount' => $tindakanTotal,
            'terlambatCount' => $terlambat->count(),
            'reservasiSiapCount' => $reservasiSiap->count(),
            'pinjamHariIni' => $pinjamHariIni,
            'kembaliHariIni' => $kembaliHariIni,
            'transaksiHariIni' => $transaksiHariIni,
            'holdShelf' => $holdShelf,
        ]);
    }

    public function selesai(): RedirectResponse
    {
        session()->forget('sirkulasi.anggota_id');

        return redirect()->route('petugas.dashboard')->with('status', 'Layanan meja selesai. Siap menerima anggota berikutnya.');
    }

    private function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];
        $inisial = '';

        foreach (array_slice($kata, 0, 2) as $item) {
            $inisial .= strtoupper(substr($item, 0, 1));
        }

        return $inisial !== '' ? $inisial : 'PM';
    }
}
