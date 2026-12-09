<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\Reservasi;
use App\Services\ReservationService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(ReservationService $reservations): View
    {
        return view('petugas.dashboard', $this->buildSummaryData($reservations));
    }

    /**
     * Himpun metrik operasional meja kerja petugas untuk Dashboard dan Ringkasan.
     */
    public function buildSummaryData(ReservationService $reservations): array
    {
        $reservations->expireDue();

        $anggota = null;
        $pinjamanAnggota = 0;
        $bukuDipinjamAnggota = 0;
        $dendaAnggota = 0;
        $aktifCountAnggota = 0;
        $maxBuku = $reservations->maxActiveItems();
        $pinjamanAktifAnggota = collect();
        $pengajuanAnggotaDiMeja = collect();
        $dendaAnggotaList = collect();

        if (session()->has('sirkulasi.anggota_id')) {
            $anggota = Anggota::find(session('sirkulasi.anggota_id'));

            if ($anggota !== null) {
                $pinjamanAktifAnggota = Peminjaman::query()
                    ->with(['details.buku', 'details.detailPengembalian'])
                    ->where('id_anggota', $anggota->id_anggota)
                    ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
                    ->orderBy('tanggal_jatuh_tempo')
                    ->get();

                $pinjamanAnggota = $pinjamanAktifAnggota->count();
                $bukuDipinjamAnggota = $pinjamanAktifAnggota->sum(function (Peminjaman $peminjaman) {
                    return $peminjaman->details
                        ->filter(fn ($detail) => $detail->detailPengembalian === null)
                        ->count();
                });

                $pengajuanAnggotaDiMeja = Peminjaman::query()
                    ->with(['details.buku'])
                    ->where('id_anggota', $anggota->id_anggota)
                    ->where('status_peminjaman', 'Menunggu')
                    ->orderBy('tanggal_pinjam')
                    ->orderBy('id_peminjaman')
                    ->get();

                $aktifCountAnggota = $reservations->activeItemCount($anggota->id_anggota);

                $dendaAnggotaList = Denda::query()
                    ->with(['pengembalian.peminjaman.details.buku'])
                    ->where('status_pembayaran', 'Belum Lunas')
                    ->whereHas('pengembalian.peminjaman', function ($query) use ($anggota) {
                        $query->where('id_anggota', $anggota->id_anggota);
                    })
                    ->orderBy('id_denda')
                    ->get();

                $dendaAnggota = (float) $dendaAnggotaList->sum('total_denda');
            }
        }

        $peminjamanAktif = Peminjaman::query()
            ->with(['anggota', 'details.detailPengembalian'])
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->get();

        $peminjamanAktifTerurut = $peminjamanAktif
            ->sortBy('tanggal_jatuh_tempo')
            ->values();

        $terlambat = $peminjamanAktif
            ->filter(fn (Peminjaman $peminjaman) => $peminjaman->isOverdue())
            ->sortBy('tanggal_jatuh_tempo')
            ->values();

        $peminjamanAktifCount = $peminjamanAktif->count();
        $jatuhTempoHariIniCount = $peminjamanAktif
            ->filter(fn (Peminjaman $peminjaman) => $peminjaman->tanggal_jatuh_tempo?->isToday())
            ->count();

        $reservasiSiap = Reservasi::query()
            ->with(['anggota', 'buku'])
            ->where('status_reservasi', 'Tersedia')
            ->orderBy('batas_ambil')
            ->orderBy('tanggal_reservasi')
            ->get();

        $pengajuanPinjam = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->where('status_peminjaman', 'Menunggu')
            ->orderBy('tanggal_pinjam')
            ->orderBy('id_peminjaman')
            ->get();

        $dendaBelumLunas = Denda::query()
            ->with(['pengembalian.peminjaman.anggota'])
            ->where('status_pembayaran', 'Belum Lunas')
            ->get();

        $dendaBelumLunasTotal = (float) $dendaBelumLunas->sum('total_denda');

        $dendaPerAnggota = $dendaBelumLunas
            ->filter(fn (Denda $denda) => $denda->pengembalian?->peminjaman?->anggota !== null)
            ->groupBy(fn (Denda $denda) => $denda->pengembalian->peminjaman->anggota->id_anggota)
            ->map(function ($items) {
                $anggota = $items->first()->pengembalian->peminjaman->anggota;

                return [
                    'anggota' => $anggota,
                    'total' => (float) $items->sum('total_denda'),
                    'jumlah' => $items->count(),
                ];
            })
            ->sortByDesc('total')
            ->values();

        $dendaBelumLunasAnggotaCount = $dendaPerAnggota->count();

        $dendaHariIniList = Denda::query()
            ->where('status_pembayaran', 'Lunas')
            ->whereDate('tanggal_pembayaran', now()->toDateString())
            ->get();

        $dendaHariIniTotal = (float) $dendaHariIniList->sum('total_denda');
        $dendaHariIniTunai = (float) $dendaHariIniList->where('metode_pembayaran', 'Tunai')->sum('total_denda');
        $dendaHariIniQris = (float) $dendaHariIniList->where('metode_pembayaran', 'QRIS')->sum('total_denda');
        $dendaHariIniCount = $dendaHariIniList->count();

        $tindakan = collect();

        foreach ($dendaPerAnggota as $tagihan) {
            $tindakan->push([
                'jenis' => 'denda',
                'nama' => $tagihan['anggota']->nama_lengkap,
                'identitas' => $tagihan['anggota']->nim_nidn.' • '.$tagihan['anggota']->jenis_anggota,
                'inisial' => $this->inisial($tagihan['anggota']->nama_lengkap),
                'layanan' => 'Bayar denda',
                'detail' => 'Rp'.number_format($tagihan['total'], 0, ',', '.').' • '.$tagihan['jumlah'].' tagihan',
                'status' => 'Belum Lunas',
                'status_class' => 'status--danger',
                'url' => route('petugas.sirkulasi', ['q' => $tagihan['anggota']->nim_nidn]).'#panel-denda-anggota',
            ]);
        }

        foreach ($peminjamanAktifTerurut as $peminjaman) {
            if ($peminjaman->anggota === null) {
                continue;
            }

            $sisaBuku = $peminjaman->details
                ->filter(fn ($detail) => $detail->detailPengembalian === null)
                ->count();

            $jatuhTempo = $peminjaman->tanggal_jatuh_tempo?->copy()->startOfDay();
            $hariIni = now()->startOfDay();

            if ($jatuhTempo !== null && $jatuhTempo->lt($hariIni)) {
                $statusKembali = 'Terlambat';
                $statusClassKembali = 'status--danger';
                $detailKembali = 'Jatuh tempo '.$jatuhTempo->format('d M Y').' • '.(int) $jatuhTempo->diffInDays($hariIni).' hari lewat';
            } elseif ($jatuhTempo !== null && $jatuhTempo->isToday()) {
                $statusKembali = 'Jatuh Tempo';
                $statusClassKembali = 'status--warn';
                $detailKembali = 'Jatuh tempo hari ini';
            } else {
                $statusKembali = 'Aktif';
                $statusClassKembali = 'status--info';
                $detailKembali = $jatuhTempo !== null
                    ? 'Jatuh tempo '.$jatuhTempo->format('d M Y').' • '.(int) $hariIni->diffInDays($jatuhTempo).' hari lagi'
                    : 'Jatuh tempo belum ditetapkan';
            }

            $tindakan->push([
                'jenis' => 'kembali',
                'nama' => $peminjaman->anggota->nama_lengkap,
                'identitas' => $peminjaman->anggota->nim_nidn.' • '.$peminjaman->anggota->jenis_anggota,
                'inisial' => $this->inisial($peminjaman->anggota->nama_lengkap),
                'layanan' => 'Kembali '.max(1, $sisaBuku).' buku',
                'detail' => $detailKembali,
                'status' => $statusKembali,
                'status_class' => $statusClassKembali,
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
                'url' => route('petugas.sirkulasi', [
                    'q' => $reservasi->anggota->nim_nidn,
                    'reservasi' => $reservasi->id_reservasi,
                ]),
            ]);
        }

        $tindakanTotal = $tindakan->count();
        $tindakan = $tindakan->take(10)->values();

        $pinjamHariIni = Peminjaman::query()->whereDate('tanggal_pinjam', now()->toDateString())->count();
        $kembaliHariIni = Pengembalian::query()->whereDate('tanggal_kembali', now()->toDateString())->count();
        $transaksiHariIni = $pinjamHariIni + $kembaliHariIni;

        $holdShelf = $reservasiSiap->take(6);

        return [
            'anggota' => $anggota,
            'pinjamanAnggota' => $pinjamanAnggota,
            'bukuDipinjamAnggota' => $bukuDipinjamAnggota,
            'aktifCountAnggota' => $aktifCountAnggota,
            'maxBuku' => $maxBuku,
            'pinjamanAktifAnggota' => $pinjamanAktifAnggota,
            'pengajuanAnggotaDiMeja' => $pengajuanAnggotaDiMeja,
            'dendaAnggota' => $dendaAnggota,
            'dendaAnggotaList' => $dendaAnggotaList,
            'dendaBelumLunasTotal' => $dendaBelumLunasTotal,
            'dendaBelumLunasAnggotaCount' => $dendaBelumLunasAnggotaCount,
            'dendaPerAnggota' => $dendaPerAnggota,
            'dendaHariIniTotal' => $dendaHariIniTotal,
            'dendaHariIniTunai' => $dendaHariIniTunai,
            'dendaHariIniQris' => $dendaHariIniQris,
            'dendaHariIniCount' => $dendaHariIniCount,
            'tindakan' => $tindakan,
            'tindakanCount' => $tindakanTotal,
            'terlambatCount' => $terlambat->count(),
            'peminjamanAktifCount' => $peminjamanAktifCount,
            'jatuhTempoHariIniCount' => $jatuhTempoHariIniCount,
            'reservasiSiapCount' => $reservasiSiap->count(),
            'pinjamHariIni' => $pinjamHariIni,
            'kembaliHariIni' => $kembaliHariIni,
            'transaksiHariIni' => $transaksiHariIni,
            'holdShelf' => $holdShelf,
            'pengajuanPinjam' => $pengajuanPinjam,
            'pengajuanPinjamCount' => $pengajuanPinjam->count(),
        ];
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
