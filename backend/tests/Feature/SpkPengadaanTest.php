<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use App\Models\DetailPengembalian;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\Pengembalian;
use App\Models\Petugas;
use App\Models\Reservasi;
use App\Services\Spk\PengadaanDataService;
use App\Services\Spk\SawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SpkPengadaanTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $id = 'STF-SPK', string $username = 'admin', string $peran = 'Admin'): Petugas
    {
        return Petugas::create([
            'id_petugas' => $id,
            'username' => $username,
            'password_hash' => Hash::make($username.'12345'),
            'nama_petugas' => ucfirst($username).' Uji',
            'peran' => $peran,
            'no_telepon' => '081200000099',
        ]);
    }

    /**
     * @return array{kategori: Kategori, penerbit: Penerbit, rak: LokasiRak}
     */
    private function makeReference(): array
    {
        return [
            'kategori' => Kategori::create([
                'id_kategori' => 'KAT-SPK',
                'nama_kategori' => 'Kategori SPK',
                'deskripsi' => 'Kategori untuk pengujian SPK.',
            ]),
            'penerbit' => Penerbit::create([
                'id_penerbit' => 'PUB-SPK',
                'nama_penerbit' => 'Penerbit SPK',
                'kota' => 'Bandung',
                'no_telepon' => '022000099',
            ]),
            'rak' => LokasiRak::create([
                'id_rak' => 'RAK-SPK',
                'kode_rak' => 'RAK-SPK-01',
                'nama_ruangan' => 'Ruang SPK',
                'lantai' => 'Lantai 1',
                'baris' => 'Baris A',
            ]),
        ];
    }

    private function makeAnggota(string $id = 'AGT-SPK'): Anggota
    {
        return Anggota::create([
            'id_anggota' => $id,
            'nim_nidn' => '250320'.substr(md5($id), 0, 3),
            'nama_lengkap' => 'Anggota '.$id,
            'password_hash' => 'rahasia12345',
            'jenis_anggota' => 'Mahasiswa',
            'status_aktif' => true,
        ]);
    }

    /**
     * @param  array{kategori: Kategori, penerbit: Penerbit, rak: LokasiRak}  $reference
     */
    private function makeBuku(
        array $reference,
        string $id,
        string $judul,
        ?float $harga = null,
        int $total = 5,
        int $stok = 3,
    ): Buku {
        return Buku::create([
            'id_buku' => $id,
            'isbn' => '978'.substr(md5($id), 0, 10),
            'judul_buku' => $judul,
            'tahun_terbit' => 2024,
            'harga_satuan' => $harga,
            'jumlah_total' => $total,
            'stok_tersedia' => $stok,
            'id_kategori' => $reference['kategori']->id_kategori,
            'id_penerbit' => $reference['penerbit']->id_penerbit,
            'id_rak' => $reference['rak']->id_rak,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'periode' => '12',
            'bobot_c1' => 35,
            'bobot_c2' => 20,
            'bobot_c3' => 15,
            'bobot_c4' => 10,
            'bobot_c5' => 20,
        ], $overrides);
    }

    private function seedExampleAlternatives(): array
    {
        return [
            ['id_buku' => 'BK-A', 'judul_buku' => 'Buku A', 'c1' => 40, 'c2' => 12, 'c3' => 0.90, 'c4' => 3, 'c5' => 85000.0, 'harga_tersedia' => true],
            ['id_buku' => 'BK-B', 'judul_buku' => 'Buku B', 'c1' => 25, 'c2' => 5, 'c3' => 0.50, 'c4' => 1, 'c5' => 60000.0, 'harga_tersedia' => true],
            ['id_buku' => 'BK-C', 'judul_buku' => 'Buku C', 'c1' => 10, 'c2' => 1, 'c3' => 0.20, 'c4' => 0, 'c5' => 120000.0, 'harga_tersedia' => true],
        ];
    }

    public function test_saw_service_matches_design_example_scores(): void
    {
        $hasil = (new SawService)->hitung($this->seedExampleAlternatives(), [
            'c1' => 35,
            'c2' => 20,
            'c3' => 15,
            'c4' => 10,
            'c5' => 20,
        ]);

        $scores = collect($hasil['rows'])->pluck('skor', 'id_buku');
        $ranks = collect($hasil['rows'])->pluck('peringkat', 'id_buku');

        $this->assertEqualsWithDelta(0.941, (float) $scores['BK-A'], 0.001);
        $this->assertEqualsWithDelta(0.619, (float) $scores['BK-B'], 0.001);
        $this->assertEqualsWithDelta(0.238, (float) $scores['BK-C'], 0.001);

        $this->assertSame(1, $ranks['BK-A']);
        $this->assertSame(2, $ranks['BK-B']);
        $this->assertSame(3, $ranks['BK-C']);
    }

    public function test_cost_normalization_handles_zero_and_missing_prices(): void
    {
        $zeroCost = (new SawService)->hitung([
            ['id_buku' => 'Z1', 'judul_buku' => 'Gratis 1', 'c1' => 1, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0.0, 'harga_tersedia' => true],
            ['id_buku' => 'Z2', 'judul_buku' => 'Gratis 2', 'c1' => 1, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0.0, 'harga_tersedia' => true],
        ], SawService::DEFAULT_WEIGHTS);

        foreach ($zeroCost['rows'] as $row) {
            $this->assertSame(1.0, (float) $row['r5']);
        }

        $mixedCost = (new SawService)->hitung([
            ['id_buku' => 'M1', 'judul_buku' => 'Gratis', 'c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 0.0, 'harga_tersedia' => true],
            ['id_buku' => 'M2', 'judul_buku' => 'Berbayar', 'c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => 100000.0, 'harga_tersedia' => true],
            ['id_buku' => 'M3', 'judul_buku' => 'Tanpa Harga', 'c1' => 0, 'c2' => 0, 'c3' => 0, 'c4' => 0, 'c5' => null, 'harga_tersedia' => false],
        ], SawService::DEFAULT_WEIGHTS);

        $normal = collect($mixedCost['rows'])->pluck('r5', 'id_buku');
        $this->assertSame(1.0, (float) $normal['M1']);
        $this->assertSame(0.0, (float) $normal['M2']);
        $this->assertSame(0.0, (float) $normal['M3']);
    }

    public function test_weight_total_must_equal_one_hundred_percent(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post(route('admin.spk.pengadaan.hitung'), $this->payload(['bobot_c5' => 10]))
            ->assertSessionHasErrors('bobot');
    }

    public function test_non_admin_cannot_access_spk_routes(): void
    {
        $petugas = $this->makePetugas('STF-PET', 'petugas', 'Petugas');

        $this->actingAs($petugas, 'petugas')
            ->get('/admin/spk/pengadaan')
            ->assertForbidden();

        $this->actingAs($petugas, 'petugas')
            ->post('/admin/spk/pengadaan/hitung', $this->payload())
            ->assertForbidden();
    }

    public function test_admin_can_open_spk_page_and_see_criteria(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->get('/admin/spk/pengadaan')
            ->assertOk()
            ->assertSee('SPK Prioritas Pengadaan Buku')
            ->assertSee('Frekuensi Peminjaman')
            ->assertSee('Harga Satuan');
    }

    public function test_admin_can_calculate_ranking_from_real_transactions(): void
    {
        $admin = $this->makePetugas();
        $reference = $this->makeReference();
        $anggota = $this->makeAnggota();

        $bukuA = $this->makeBuku($reference, 'BK-PRIORITAS', 'Buku Prioritas', 100000, 5, 1);
        $bukuB = $this->makeBuku($reference, 'BK-MURAH', 'Buku Murah', 50000, 5, 5);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-SPK-001',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $admin->id_petugas,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'status_peminjaman' => 'Selesai',
        ]);

        $detail = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-SPK-001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $bukuA->id_buku,
            'jumlah' => 4,
        ]);

        $pengembalian = Pengembalian::create([
            'id_pengembalian' => 'TRX-K-SPK-001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_petugas' => $admin->id_petugas,
            'tanggal_kembali' => now()->toDateString(),
        ]);

        DetailPengembalian::create([
            'id_detail_pengembalian' => 'DK-SPK-001',
            'id_pengembalian' => $pengembalian->id_pengembalian,
            'id_detail_peminjaman' => $detail->id_detail_peminjaman,
            'kondisi_buku' => 'Rusak',
        ]);

        Reservasi::create([
            'id_reservasi' => 'RSV-SPK-001',
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $bukuA->id_buku,
            'tanggal_reservasi' => now(),
            'status_reservasi' => 'Menunggu',
        ]);

        $this->actingAs($admin, 'petugas')
            ->post(route('admin.spk.pengadaan.hitung'), $this->payload())
            ->assertOk()
            ->assertSee('Hasil Perhitungan SPK Pengadaan')
            ->assertSee('Buku Prioritas')
            ->assertSee('Buku Murah')
            ->assertSeeInOrder(['Buku Prioritas', 'Buku Murah']);

        $this->assertDatabaseHas('log_aktivitas', [
            'kategori' => 'spk',
            'judul' => 'Hitung SPK Pengadaan',
        ]);
    }

    public function test_empty_transaction_period_shows_friendly_message(): void
    {
        $admin = $this->makePetugas();
        $reference = $this->makeReference();
        $this->makeBuku($reference, 'BK-SEPI', 'Buku Sepi', 80000);

        $this->actingAs($admin, 'petugas')
            ->post(route('admin.spk.pengadaan.hitung'), $this->payload(['periode' => 'custom', 'mulai' => '2020-01-01', 'selesai' => '2020-12-31']))
            ->assertOk()
            ->assertSee('Belum ada transaksi peminjaman, reservasi, atau kerusakan');
    }

    public function test_missing_price_uses_category_median_and_is_marked_estimated(): void
    {
        $reference = $this->makeReference();
        $this->makeBuku($reference, 'BK-HARGA-1', 'Buku Harga Satu', 100000);
        $this->makeBuku($reference, 'BK-HARGA-2', 'Buku Harga Dua', null);

        $data = app(PengadaanDataService::class)->build(now()->subMonths(12)->startOfDay(), now()->endOfDay());
        $rows = collect($data['alternatives'])->keyBy('id_buku');

        $this->assertSame(100000.0, $rows['BK-HARGA-1']['c5']);
        $this->assertFalse($rows['BK-HARGA-1']['harga_estimasi']);

        $this->assertSame(100000.0, $rows['BK-HARGA-2']['c5']);
        $this->assertTrue($rows['BK-HARGA-2']['harga_estimasi']);
        $this->assertTrue($rows['BK-HARGA-2']['harga_tersedia']);
    }

    public function test_export_contains_ranking_columns_and_book_titles(): void
    {
        $admin = $this->makePetugas();
        $reference = $this->makeReference();
        $this->makeBuku($reference, 'BK-EXPORT', 'Buku Ekspor', 75000);

        $this->actingAs($admin, 'petugas')
            ->post(route('admin.spk.pengadaan.hitung'), $this->payload())
            ->assertOk();

        $response = $this->actingAs($admin, 'petugas')
            ->get(route('admin.spk.pengadaan.export'))
            ->assertOk();

        $content = $response->streamedContent();

        $this->assertStringContainsString('Peringkat', $content);
        $this->assertStringContainsString('C1 Frekuensi Peminjaman', $content);
        $this->assertStringContainsString('C5 Harga Satuan (Rp)', $content);
        $this->assertStringContainsString('Skor SAW', $content);
        $this->assertStringContainsString('Buku Ekspor', $content);
    }

    public function test_admin_can_save_book_unit_price(): void
    {
        $admin = $this->makePetugas();
        $reference = $this->makeReference();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/buku', [
                'isbn' => '9780000000123',
                'judul_buku' => 'Buku Dengan Harga',
                'tahun_terbit' => 2024,
                'harga_satuan' => 87500,
                'jumlah_total' => 3,
                'stok_tersedia' => 2,
                'id_kategori' => $reference['kategori']->id_kategori,
                'id_penerbit' => $reference['penerbit']->id_penerbit,
                'id_rak' => $reference['rak']->id_rak,
            ])
            ->assertRedirect(route('admin.buku.index'));

        $this->assertDatabaseHas('buku', [
            'judul_buku' => 'Buku Dengan Harga',
            'harga_satuan' => 87500,
        ]);
    }
}
