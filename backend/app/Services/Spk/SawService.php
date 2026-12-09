<?php

namespace App\Services\Spk;

class SawService
{
    /**
     * Definisi lima kriteria SPK pengadaan.
     *
     * @var array<string, array{kode: string, nama: string, jenis: string, satuan: string, keterangan: string}>
     */
    public const CRITERIA = [
        'c1' => [
            'kode' => 'C1',
            'nama' => 'Frekuensi Peminjaman',
            'jenis' => 'Benefit',
            'satuan' => 'eksemplar',
            'keterangan' => 'Total eksemplar yang dipinjam pada periode terpilih.',
        ],
        'c2' => [
            'kode' => 'C2',
            'nama' => 'Antrean Reservasi',
            'jenis' => 'Benefit',
            'satuan' => 'reservasi',
            'keterangan' => 'Reservasi berstatus Menunggu atau Tersedia saat perhitungan.',
        ],
        'c3' => [
            'kode' => 'C3',
            'nama' => 'Tekanan Stok',
            'jenis' => 'Benefit',
            'satuan' => 'rasio',
            'keterangan' => '(jumlah_total - stok_tersedia) / jumlah_total.',
        ],
        'c4' => [
            'kode' => 'C4',
            'nama' => 'Kerusakan / Kehilangan',
            'jenis' => 'Benefit',
            'satuan' => 'eksemplar',
            'keterangan' => 'Eksemplar kembali dengan kondisi Rusak atau Hilang pada periode.',
        ],
        'c5' => [
            'kode' => 'C5',
            'nama' => 'Harga Satuan',
            'jenis' => 'Cost',
            'satuan' => 'Rp',
            'keterangan' => 'Harga satuan buku. Semakin murah semakin baik.',
        ],
    ];

    /**
     * Bobot default dalam persen.
     *
     * @var array<string, float>
     */
    public const DEFAULT_WEIGHTS = [
        'c1' => 35.0,
        'c2' => 20.0,
        'c3' => 15.0,
        'c4' => 10.0,
        'c5' => 20.0,
    ];

    /**
     * Hitung normalisasi SAW, skor akhir, dan peringkat.
     *
     * Bobot boleh dikirim dalam persen (total 100) atau fraksi (total 1).
     *
     * @param  array<int, array<string, mixed>>  $alternatives
     * @param  array<string, float|int>  $weights
     * @return array{rows: array<int, array<string, mixed>>, weights: array<string, float>, max_benefit: array<string, float>, min_cost: float|null, semua_cost_nol: bool}
     */
    public function hitung(array $alternatives, array $weights): array
    {
        $weights = $this->normalizeWeights($weights);
        $benefitKeys = ['c1', 'c2', 'c3', 'c4'];

        $maxBenefit = [];
        foreach ($benefitKeys as $key) {
            $maxBenefit[$key] = 0.0;
            foreach ($alternatives as $alternative) {
                $maxBenefit[$key] = max($maxBenefit[$key], (float) ($alternative[$key] ?? 0));
            }
        }

        $availableCosts = [];
        foreach ($alternatives as $alternative) {
            $harga = $alternative['c5'] ?? null;
            if (($alternative['harga_tersedia'] ?? ($harga !== null)) && $harga !== null) {
                $availableCosts[] = (float) $harga;
            }
        }

        $minCost = $availableCosts === [] ? null : min($availableCosts);
        $semuaCostNol = $availableCosts !== [] && max($availableCosts) <= 0.0;

        $rows = [];
        foreach ($alternatives as $alternative) {
            $row = $alternative;
            $normal = [];

            foreach ($benefitKeys as $key) {
                $value = (float) ($alternative[$key] ?? 0);
                $normal[$key] = $maxBenefit[$key] > 0 ? $value / $maxBenefit[$key] : 0.0;
            }

            $harga = $alternative['c5'] ?? null;
            $hargaTersedia = (bool) ($alternative['harga_tersedia'] ?? ($harga !== null));

            if (! $hargaTersedia || $harga === null || $minCost === null) {
                // Harga tidak diketahui: jangan otomatis menang.
                $normal['c5'] = 0.0;
            } elseif ($semuaCostNol || (float) $harga <= 0.0) {
                // Biaya nol adalah nilai terbaik dan tidak boleh dibagi nol.
                $normal['c5'] = 1.0;
            } elseif ($minCost <= 0.0) {
                // Ada satu buku gratis: buku berbayar kalah efisiensi.
                $normal['c5'] = 0.0;
            } else {
                $normal['c5'] = $minCost / (float) $harga;
            }

            $skor = 0.0;
            foreach ($weights as $key => $weight) {
                $skor += $weight * ($normal[$key] ?? 0.0);
            }

            foreach (['r1', 'r2', 'r3', 'r4', 'r5'] as $index => $alias) {
                $row[$alias] = $normal['c'.($index + 1)];
            }
            $row['skor'] = $skor;
            $row['skor_persen'] = $skor * 100;
            $rows[] = $row;
        }

        usort($rows, function (array $a, array $b): int {
            if (abs((float) $a['skor'] - (float) $b['skor']) < 1e-12) {
                return strcmp((string) ($a['judul_buku'] ?? ''), (string) ($b['judul_buku'] ?? ''));
            }

            return ((float) $b['skor']) <=> ((float) $a['skor']);
        });

        foreach ($rows as $index => &$row) {
            $row['peringkat'] = $index + 1;
            $row['rekomendasi'] = $this->rekomendasi($row);
        }
        unset($row);

        return [
            'rows' => $rows,
            'weights' => $weights,
            'max_benefit' => $maxBenefit,
            'min_cost' => $minCost,
            'semua_cost_nol' => $semuaCostNol,
        ];
    }

    /**
     * @param  array<string, float|int>  $weights
     * @return array<string, float>
     */
    private function normalizeWeights(array $weights): array
    {
        $normalized = [];
        $sum = 0.0;

        foreach (array_keys(self::CRITERIA) as $key) {
            $value = max(0.0, (float) ($weights[$key] ?? 0));
            $normalized[$key] = $value;
            $sum += $value;
        }

        if ($sum <= 0.0) {
            return array_fill_keys(array_keys(self::CRITERIA), 0.0);
        }

        if ($sum > 1.5) {
            foreach ($normalized as $key => $value) {
                $normalized[$key] = $value / 100.0;
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function rekomendasi(array $row): string
    {
        $peringkat = (int) $row['peringkat'];
        $antrean = (int) ($row['c2'] ?? 0);

        if ($peringkat <= 3) {
            return $antrean > 0
                ? 'Prioritas utama - tambah eksemplar, ada '.$antrean.' antrean reservasi.'
                : 'Prioritas utama pengadaan.';
        }

        if ($antrean > 0) {
            return 'Prioritas menengah - pantau '.$antrean.' antrean reservasi.';
        }

        return $peringkat <= 10
            ? 'Prioritas menengah.'
            : 'Pantau / belum mendesak.';
    }
}
