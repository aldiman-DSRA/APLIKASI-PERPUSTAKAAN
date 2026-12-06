<?php

namespace App\Support;

use App\Models\Anggota;
use App\Models\Peminjaman;
use App\Models\Reservasi;

/**
 * Menghimpun ringkasan data navbar petugas dan aktivitas anggota mobile secara terpusat.
 */
class PetugasNavbarFeed
{
    public static function snapshot(): array
    {
        $terlambatCount = Peminjaman::query()
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->count();

        $reservasiSiap = Reservasi::query()
            ->with(['anggota', 'buku'])
            ->where('status_reservasi', 'Tersedia')
            ->where(function ($query) {
                $query->whereNull('batas_ambil')
                    ->orWhere('batas_ambil', '>', now());
            })
            ->orderBy('batas_ambil')
            ->orderBy('tanggal_reservasi')
            ->get();

        $reservasiSiapCount = $reservasiSiap->count();

        $mobileLoans = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->where('status_peminjaman', 'Menunggu')
            ->orderBy('tanggal_pinjam')
            ->orderBy('id_peminjaman')
            ->get();

        $mobileLoanCount = $mobileLoans->count();

        $latestMobileLoans = $mobileLoans->take(5)->map(function (Peminjaman $loan) {
            $anggota = $loan->anggota;
            $nim = $anggota?->nim_nidn;
            $buku = $loan->details->map(fn ($detail) => $detail->buku?->judul_buku)->filter()->join(', ');

            return [
                'id_peminjaman' => $loan->id_peminjaman,
                'nama' => $anggota?->nama_lengkap ?? 'Pemustaka',
                'nim_nidn' => $nim ?? '-',
                'inisial' => self::inisial($anggota?->nama_lengkap ?? 'PM'),
                'buku' => $buku !== '' ? $buku : '-',
                'durasi_hari' => (int) ($loan->durasi_hari ?? 7),
                'tanggal_pinjam' => optional($loan->tanggal_pinjam)->format('d M Y') ?? '-',
                'url' => route('petugas.sirkulasi', array_filter(['q' => $nim])),
            ];
        })->values()->all();

        $latestReservasiSiap = $reservasiSiap->take(4)->map(function (Reservasi $reservasi) {
            $anggota = $reservasi->anggota;
            $nim = $anggota?->nim_nidn;

            return [
                'id_reservasi' => $reservasi->id_reservasi,
                'nama' => $anggota?->nama_lengkap ?? 'Pemustaka',
                'nim_nidn' => $nim ?? '-',
                'buku' => $reservasi->buku?->judul_buku ?? '-',
                'batas_ambil' => optional($reservasi->batas_ambil)->format('d M, H:i') ?? '-',
                'url' => route('petugas.sirkulasi', array_filter([
                    'q' => $nim,
                    'reservasi' => $reservasi->id_reservasi,
                ])),
            ];
        })->values()->all();

        $anggotaDiMeja = null;
        if (session()->has('sirkulasi.anggota_id')) {
            $anggota = Anggota::find(session('sirkulasi.anggota_id'));
            if ($anggota !== null) {
                $pinjamanAktifCount = Peminjaman::query()
                    ->where('id_anggota', $anggota->id_anggota)
                    ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
                    ->count();

                $mobilePendingCount = Peminjaman::query()
                    ->where('id_anggota', $anggota->id_anggota)
                    ->where('status_peminjaman', 'Menunggu')
                    ->count();

                $anggotaDiMeja = [
                    'id_anggota' => $anggota->id_anggota,
                    'nama_lengkap' => $anggota->nama_lengkap,
                    'nim_nidn' => $anggota->nim_nidn,
                    'inisial' => self::inisial($anggota->nama_lengkap),
                    'jenis_anggota' => $anggota->jenis_anggota,
                    'pinjaman_aktif_count' => $pinjamanAktifCount,
                    'mobile_pending_count' => $mobilePendingCount,
                    'url' => route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]),
                ];
            }
        }

        return [
            'tindakan_count' => $terlambatCount + $reservasiSiapCount,
            'terlambat_count' => $terlambatCount,
            'reservasi_siap_count' => $reservasiSiapCount,
            'mobile_loan_count' => $mobileLoanCount,
            'notif_total' => $mobileLoanCount + $terlambatCount + $reservasiSiapCount,
            'latest_mobile_loans' => $latestMobileLoans,
            'latest_reservasi_siap' => $latestReservasiSiap,
            'anggota_di_meja' => $anggotaDiMeja,
        ];
    }

    private static function inisial(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];
        $inisial = '';

        foreach (array_slice($kata, 0, 2) as $item) {
            $inisial .= strtoupper(substr($item, 0, 1));
        }

        return $inisial !== '' ? $inisial : 'PM';
    }
}
