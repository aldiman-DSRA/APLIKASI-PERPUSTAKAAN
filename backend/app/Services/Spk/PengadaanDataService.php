<?php

namespace App\Services\Spk;

use App\Models\Buku;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class PengadaanDataService
{
    /**
     * Bangun matriks keputusan C1-C5 untuk seluruh judul buku.
     *
     * @return array{alternatives: array<int, array<string, mixed>>, ringkasan: array<string, mixed>}
     */
    public function build(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $start = $mulai->copy()->startOfDay()->toDateString();
        $end = $selesai->copy()->endOfDay()->toDateString();

        $books = Buku::query()
            ->with(['kategori', 'penerbit'])
            ->orderBy('judul_buku')
            ->get();

        $c1 = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start, $end])
            ->selectRaw('dp.id_buku, SUM(dp.jumlah) as total')
            ->groupBy('dp.id_buku')
            ->pluck('total', 'dp.id_buku');

        $c2 = DB::table('reservasi')
            ->whereIn('status_reservasi', ['Menunggu', 'Tersedia'])
            ->selectRaw('id_buku, COUNT(*) as total')
            ->groupBy('id_buku')
            ->pluck('total', 'id_buku');

        $c4 = DB::table('detail_pengembalian as dk')
            ->join('pengembalian as k', 'k.id_pengembalian', '=', 'dk.id_pengembalian')
            ->join('detail_peminjaman as dp', 'dp.id_detail_peminjaman', '=', 'dk.id_detail_peminjaman')
            ->whereIn('dk.kondisi_buku', ['Rusak', 'Hilang'])
            ->whereBetween('k.tanggal_kembali', [$start, $end])
            ->selectRaw('dp.id_buku, COUNT(*) as total')
            ->groupBy('dp.id_buku')
            ->pluck('total', 'dp.id_buku');

        $medianKategori = $this->medianPerKategori($books);

        $alternatives = $books->map(function (Buku $buku) use ($c1, $c2, $c4, $medianKategori): array {
            $total = (int) ($buku->jumlah_total ?? 0);
            $tersedia = (int) ($buku->stok_tersedia ?? 0);
            $tekananStok = $total > 0
                ? max(0.0, min(1.0, ($total - $tersedia) / $total))
                : 0.0;

            $hargaAsli = $buku->harga_satuan !== null ? (float) $buku->harga_satuan : null;
            $hargaEfektif = $hargaAsli;
            $estimasi = false;

            if ($hargaEfektif === null && isset($medianKategori[$buku->id_kategori])) {
                $hargaEfektif = (float) $medianKategori[$buku->id_kategori];
                $estimasi = true;
            }

            return [
                'id_buku' => $buku->id_buku,
                'judul_buku' => $buku->judul_buku,
                'kategori' => $buku->kategori?->nama_kategori ?? '-',
                'penerbit' => $buku->penerbit?->nama_penerbit ?? '-',
                'jumlah_total' => $total,
                'stok_tersedia' => $tersedia,
                'c1' => (int) ($c1[$buku->id_buku] ?? 0),
                'c2' => (int) ($c2[$buku->id_buku] ?? 0),
                'c3' => round($tekananStok, 6),
                'c4' => (int) ($c4[$buku->id_buku] ?? 0),
                'c5' => $hargaEfektif,
                'harga_asli' => $hargaAsli,
                'harga_estimasi' => $estimasi,
                'harga_tersedia' => $hargaEfektif !== null,
            ];
        })->values()->all();

        return [
            'alternatives' => $alternatives,
            'ringkasan' => $this->ringkasan($alternatives),
        ];
    }

    /**
     * Median harga per kategori untuk mengisi harga yang kosong.
     *
     * @return array<string, float>
     */
    private function medianPerKategori(Collection $books): array
    {
        return $books
            ->groupBy('id_kategori')
            ->map(function (Collection $group): ?float {
                $prices = $group
                    ->pluck('harga_satuan')
                    ->filter(fn ($value) => $value !== null)
                    ->map(fn ($value) => (float) $value)
                    ->sort()
                    ->values();

                $count = $prices->count();
                if ($count === 0) {
                    return null;
                }

                $middle = intdiv($count, 2);

                return $count % 2 === 1
                    ? (float) $prices[$middle]
                    : ((float) $prices[$middle - 1] + (float) $prices[$middle]) / 2;
            })
            ->filter(fn (?float $value) => $value !== null)
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $alternatives
     * @return array<string, mixed>
     */
    private function ringkasan(array $alternatives): array
    {
        $totalPeminjaman = 0;
        $totalReservasi = 0;
        $totalKerusakan = 0;
        $totalEksemplar = 0;
        $totalTersedia = 0;
        $bukuBerharga = 0;
        $bukuEstimasi = 0;
        $bukuTanpaHarga = 0;

        foreach ($alternatives as $item) {
            $totalPeminjaman += (int) $item['c1'];
            $totalReservasi += (int) $item['c2'];
            $totalKerusakan += (int) $item['c4'];
            $totalEksemplar += (int) $item['jumlah_total'];
            $totalTersedia += (int) $item['stok_tersedia'];

            if ($item['harga_asli'] !== null) {
                $bukuBerharga++;
            }
            if ($item['harga_estimasi']) {
                $bukuEstimasi++;
            }
            if (! $item['harga_tersedia']) {
                $bukuTanpaHarga++;
            }
        }

        return [
            'total_buku' => count($alternatives),
            'total_eksemplar' => $totalEksemplar,
            'total_tersedia' => $totalTersedia,
            'buku_berharga' => $bukuBerharga,
            'buku_estimasi' => $bukuEstimasi,
            'buku_tanpa_harga' => $bukuTanpaHarga,
            'total_peminjaman' => $totalPeminjaman,
            'total_reservasi' => $totalReservasi,
            'total_kerusakan' => $totalKerusakan,
            'ada_data' => ($totalPeminjaman + $totalReservasi + $totalKerusakan) > 0,
        ];
    }
}
