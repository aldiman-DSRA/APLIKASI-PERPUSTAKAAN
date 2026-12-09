<?php

namespace Tests\Unit;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\Pengembalian;
use App\Models\Petugas;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAnalyticsServiceTest extends TestCase
{
    use RefreshDatabase;

    private function seedMaster(): array
    {
        $petugas = Petugas::create([
            'id_petugas' => 'STF-BI-1',
            'username' => 'petugas_bi',
            'password_hash' => Hash::make('secret123'),
            'nama_petugas' => 'Petugas BI',
            'peran' => 'Petugas',
            'no_telepon' => '0812000001',
        ]);

        $anggota = Anggota::create([
            'id_anggota' => 'AGT-BI-1',
            'nim_nidn' => '250320999',
            'nama_lengkap' => 'Anggota Uji BI',
            'password_hash' => Hash::make('secret123'),
            'jenis_anggota' => 'Mahasiswa',
            'program_studi' => 'Sains Data',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'status_aktif' => true,
        ]);

        $kategori = Kategori::create([
            'id_kategori' => 'KAT-BI-1',
            'nama_kategori' => 'Sains Data',
            'deskripsi' => 'Kategori BI',
        ]);

        $penerbit = Penerbit::create([
            'id_penerbit' => 'PUB-BI-1',
            'nama_penerbit' => 'Penerbit BI',
            'kota' => 'Jakarta',
            'no_telepon' => '021000001',
        ]);

        $rak = LokasiRak::create([
            'id_rak' => 'RAK-BI-1',
            'kode_rak' => 'RAK-BI-01',
            'nama_ruangan' => 'Ruang Utama',
            'lantai' => 'Lantai 1',
            'baris' => 'Baris A',
        ]);

        $buku = Buku::create([
            'id_buku' => 'BK-BI-1',
            'isbn' => '9780000000111',
            'judul_buku' => 'Buku Uji BI',
            'tahun_terbit' => 2025,
            'harga_satuan' => 100000,
            'jumlah_total' => 10,
            'stok_tersedia' => 8,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);

        return [$petugas, $anggota, $buku];
    }

    public function test_kpis_k4_k6_k10_and_period_delta_match_manual_calculation(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 9, 10, 0, 0));
        [$petugas, $anggota, $buku] = $this->seedMaster();

        // Periode saat ini: 2026-12-01..2026-12-09 (2 transaksi pinjam = 3 eksemplar)
        // Periode lalu (panjang sama 9 hari): 2026-11-22..2026-11-30 (1 transaksi pinjam)
        $pPrev = Peminjaman::create([
            'id_peminjaman' => 'TRX-PREV-1',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => '2026-11-25',
            'tanggal_jatuh_tempo' => '2026-12-02',
            'status_peminjaman' => 'Selesai',
        ]);
        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-PREV-1',
            'id_peminjaman' => $pPrev->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        // Pinjaman aktif #1: Overdue (jatuh tempo < 2026-12-09)
        $p1 = Peminjaman::create([
            'id_peminjaman' => 'TRX-CUR-1',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => '2026-12-01',
            'tanggal_jatuh_tempo' => '2026-12-05',
            'status_peminjaman' => 'Dipinjam',
        ]);
        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-CUR-1',
            'id_peminjaman' => $p1->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 2,
        ]);

        // Pinjaman aktif #2: Tidak overdue (jatuh tempo >= 2026-12-09)
        $p2 = Peminjaman::create([
            'id_peminjaman' => 'TRX-CUR-2',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => '2026-12-06',
            'tanggal_jatuh_tempo' => '2026-12-13',
            'status_peminjaman' => 'Dipinjam',
        ]);
        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-CUR-2',
            'id_peminjaman' => $p2->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        // Pengembalian di periode ini untuk denda: 1 lunas Rp6.000, 1 belum lunas Rp4.000 => Collection Rate 60.0%
        $k1 = Pengembalian::create([
            'id_pengembalian' => 'RET-1',
            'id_peminjaman' => $pPrev->id_peminjaman,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_kembali' => '2026-12-03',
        ]);
        Denda::create([
            'id_denda' => 'FNE-1',
            'id_pengembalian' => $k1->id_pengembalian,
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 6,
            'tarif_per_hari' => 1000,
            'total_denda' => 6000,
            'status_pembayaran' => 'Lunas',
            'metode_pembayaran' => 'Tunai',
            'tanggal_pembayaran' => '2026-12-03',
        ]);
        Denda::create([
            'id_denda' => 'FNE-2',
            'id_pengembalian' => $k1->id_pengembalian,
            'jenis_denda' => 'Kerusakan',
            'hari_terlambat' => 0,
            'tarif_per_hari' => 0,
            'total_denda' => 4000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        $service = app(DashboardAnalyticsService::class);
        $bounds = $service->periodBounds('bulan-ini');
        $summary = $service->summary($bounds['start'], $bounds['end'], $bounds['previous_start'], $bounds['previous_end']);

        // K1: 2 transaksi vs 1 transaksi -> +100.0%
        $this->assertSame(2, $summary['peminjaman']);
        $this->assertSame(100.0, $summary['peminjaman_delta']);

        // K4 Overdue Rate: 1 dari 2 pinjaman aktif = 50.0%
        $this->assertSame(50.0, $summary['overdue_rate']);

        // K6 Fine Collection Rate: 6000 / 10000 = 60.0%
        $this->assertSame(10000.0, $summary['denda_timbul']);
        $this->assertSame(6000.0, $summary['denda_lunas']);
        $this->assertSame(60.0, $summary['collection_rate']);

        // K10 Stock Turnover: (2 + 1) / 10 eksemplar = 0.3
        $this->assertSame(0.3, $summary['turnover']);

        // K11 Availability: 8 / 10 = 80.0%
        $this->assertSame(80.0, $summary['availability']);

        Carbon::setTestNow();
    }

    public function test_forecast_handles_empty_and_sufficient_history(): void
    {
        $service = app(DashboardAnalyticsService::class);

        $emptyForecast = $service->forecast([
            'keys' => ['2026-10', '2026-11', '2026-12'],
            'peminjaman' => [0, 0, 0],
        ], 3, 'moving_average');

        $this->assertFalse($emptyForecast['tersedia']);
        $this->assertNotEmpty($emptyForecast['catatan']);

        $tooShort = $service->forecast([
            'keys' => ['2026-11', '2026-12'],
            'peminjaman' => [5, 7],
        ], 3, 'linear_regression');

        $this->assertFalse($tooShort['tersedia']);

        $sma = $service->forecast([
            'keys' => ['2026-09', '2026-10', '2026-11', '2026-12'],
            'peminjaman' => [10, 12, 15, 18],
        ], 3, 'moving_average');

        $this->assertTrue($sma['tersedia']);
        $this->assertCount(3, $sma['values']);
        $this->assertSame(['2027-01', '2027-02', '2027-03'], $sma['keys']);
        $this->assertSame(15, $sma['values'][0]); // avg(12, 15, 18) = 15

        $reg = $service->forecast([
            'keys' => ['2026-09', '2026-10', '2026-11', '2026-12'],
            'peminjaman' => [10, 20, 30, 40],
        ], 3, 'linear_regression');

        $this->assertTrue($reg['tersedia']);
        $this->assertSame([50, 60, 70], $reg['values']);
    }

    public function test_saw_sensitivity_detects_ranking_changes_when_weights_shift(): void
    {
        $service = app(DashboardAnalyticsService::class);

        $alternatives = [
            [
                'id_buku' => 'BK-A',
                'judul_buku' => 'Buku Populer Mahal',
                'kategori' => 'TI',
                'c1' => 100,
                'c2' => 10,
                'c3' => 0.9,
                'c4' => 5,
                'c5' => 300000,
                'harga_tersedia' => true,
            ],
            [
                'id_buku' => 'BK-B',
                'judul_buku' => 'Buku Murah Standar',
                'kategori' => 'TI',
                'c1' => 20,
                'c2' => 1,
                'c3' => 0.2,
                'c4' => 0,
                'c5' => 50000,
                'harga_tersedia' => true,
            ],
        ];

        $baseWeights = ['c1' => 35, 'c2' => 20, 'c3' => 15, 'c4' => 10, 'c5' => 20];
        $costHeavyWeights = ['c1' => 10, 'c2' => 5, 'c3' => 5, 'c4' => 5, 'c5' => 75];

        $result = $service->sawSensitivity($alternatives, $baseWeights, $costHeavyWeights);

        $this->assertTrue($result['top_changed']);
        $this->assertSame('BK-B', $result['rows'][0]['id_buku']);
        $this->assertSame(2, $result['changed_count']);
    }
}
