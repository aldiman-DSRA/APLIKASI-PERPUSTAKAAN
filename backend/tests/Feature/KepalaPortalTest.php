<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KepalaPortalTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $id, string $username, string $peran): Petugas
    {
        return Petugas::create([
            'id_petugas' => $id,
            'username' => $username,
            'password_hash' => Hash::make($username.'12345'),
            'nama_petugas' => ucfirst($peran).' '.$username,
            'peran' => $peran,
            'no_telepon' => '081200000077',
        ]);
    }

    private function seedBuku(): Buku
    {
        $kategori = Kategori::create([
            'id_kategori' => 'KAT-KEPALA',
            'nama_kategori' => 'Kategori Pimpinan',
            'deskripsi' => 'Kategori uji portal pimpinan.',
        ]);
        $penerbit = Penerbit::create([
            'id_penerbit' => 'PUB-KEPALA',
            'nama_penerbit' => 'Penerbit Pimpinan',
            'kota' => 'Bandung',
            'no_telepon' => '022000077',
        ]);
        $rak = LokasiRak::create([
            'id_rak' => 'RAK-KEPALA',
            'kode_rak' => 'RAK-KEPALA-01',
            'nama_ruangan' => 'Ruang Pimpinan',
            'lantai' => 'Lantai 2',
            'baris' => 'Baris B',
        ]);

        return Buku::create([
            'id_buku' => 'BK-KEPALA',
            'isbn' => '9780000000777',
            'judul_buku' => 'Buku Prioritas Pimpinan',
            'tahun_terbit' => 2025,
            'harga_satuan' => 99000,
            'jumlah_total' => 4,
            'stok_tersedia' => 1,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
    }

    public function test_kepala_can_open_dashboard_and_see_priorities(): void
    {
        $kepala = $this->makePetugas('STF-KEPALA', 'kepala', 'Kepala');
        $this->seedBuku();

        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Pimpinan Perpustakaan')
            ->assertSee('Prioritas Pengadaan Buku')
            ->assertSee('Buku Prioritas Pimpinan');
    }

    public function test_kepala_can_access_reports_and_spk_but_not_admin_pages(): void
    {
        $kepala = $this->makePetugas('STF-KEPALA', 'kepala', 'Kepala');
        $this->seedBuku();

        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/laporan')
            ->assertOk()
            ->assertSee('Laporan &amp; Rekap', false)
            ->assertDontSee('Backup Sekarang');

        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/spk/pengadaan')
            ->assertOk()
            ->assertSee('SPK Prioritas Pengadaan Buku')
            ->assertSee('Portal Pimpinan');

        foreach (['/admin/dashboard', '/admin/pengaturan', '/admin/akun', '/admin/laporan'] as $url) {
            $this->actingAs($kepala, 'petugas')->get($url)->assertForbidden();
        }

        $this->actingAs($kepala, 'petugas')
            ->post('/admin/laporan/backup')
            ->assertForbidden();

        $this->actingAs($kepala, 'petugas')
            ->post('/kepala/laporan/backup')
            ->assertNotFound();
    }

    public function test_kepala_can_run_spk_and_export_results(): void
    {
        $kepala = $this->makePetugas('STF-KEPALA', 'kepala', 'Kepala');
        $this->seedBuku();

        $this->actingAs($kepala, 'petugas')
            ->post('/kepala/spk/pengadaan/hitung', [
                'periode' => '12',
                'bobot_c1' => 35,
                'bobot_c2' => 20,
                'bobot_c3' => 15,
                'bobot_c4' => 10,
                'bobot_c5' => 20,
            ])
            ->assertOk()
            ->assertSee('Hasil Perhitungan SPK Pengadaan')
            ->assertSee('Buku Prioritas Pimpinan');

        $response = $this->actingAs($kepala, 'petugas')
            ->get('/kepala/spk/pengadaan/export')
            ->assertOk();

        $this->assertStringContainsString('Buku Prioritas Pimpinan', $response->streamedContent());
    }

    public function test_non_kepala_cannot_open_kepala_portal(): void
    {
        $admin = $this->makePetugas('STF-ADMIN', 'admin', 'Admin');
        $petugas = $this->makePetugas('STF-PETUGAS', 'petugas', 'Petugas');

        foreach ([$admin, $petugas] as $user) {
            foreach ([
                '/kepala/dashboard',
                '/kepala/analitik/data',
                '/kepala/analitik/drilldown/peminjaman',
                '/kepala/analitik/export',
                '/kepala/laporan',
                '/kepala/spk/pengadaan',
            ] as $url) {
                $this->actingAs($user, 'petugas')->get($url)->assertForbidden();
            }
        }
    }

    public function test_kepala_analytics_json_filters_drilldown_export_and_snapshot(): void
    {
        $kepala = $this->makePetugas('STF-KEPALA', 'kepala', 'Kepala');
        $petugas = $this->makePetugas('STF-PETUGAS', 'petugas', 'Petugas');
        $buku = $this->seedBuku();

        $anggota = Anggota::create([
            'id_anggota' => 'AGT-KEPALA-1',
            'nim_nidn' => '250320888',
            'nama_lengkap' => 'Rahasia Pribadi Mahasiswa',
            'password_hash' => Hash::make('secret123'),
            'jenis_anggota' => 'Mahasiswa',
            'program_studi' => 'Informatika',
            'fakultas' => 'Fakultas Teknik',
            'status_aktif' => true,
        ]);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-BI-001',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(2)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDay()->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);
        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-BI-001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 2,
        ]);

        LogAktivitas::catat('sirkulasi', 'Peminjaman Buku Dicatat', 'Sirkulasi uji', 'Petugas', $peminjaman->id_peminjaman);

        // Endpoint JSON utama + filter periode mengubah panjang series tren
        $json12 = $this->actingAs($kepala, 'petugas')
            ->getJson('/kepala/analitik/data?periode=12-bulan&dimensi=fakultas&horizon=6&metode=linear_regression')
            ->assertOk()
            ->assertJsonStructure([
                'bi' => [
                    'summary' => ['peminjaman', 'overdue_rate', 'collection_rate', 'turnover'],
                    'trend' => ['labels', 'keys', 'peminjaman', 'pengembalian', 'reservasi', 'denda'],
                    'categories',
                    'top_books',
                    'segments',
                    'heatmap' => ['days', 'hours', 'matrix'],
                    'ratios',
                    'forecast' => ['labels', 'values', 'metode', 'catatan'],
                ],
                'saw_sensitivity' => ['rows', 'changed_count'],
            ])
            ->json();

        $this->assertCount(12, $json12['bi']['trend']['keys']);
        $this->assertSame('Fakultas Teknik', $json12['bi']['segments'][0]['label']);
        $this->assertSame('linear_regression', $json12['bi']['forecast']['metode']);

        $json6 = $this->actingAs($kepala, 'petugas')
            ->getJson('/kepala/analitik/data?periode=6-bulan')
            ->assertOk()
            ->json();
        $this->assertCount(6, $json6['bi']['trend']['keys']);

        // Drill-down HTML dan JSON tidak menampilkan NIM/nama pribadi anggota
        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/analitik/drilldown/peminjaman')
            ->assertOk()
            ->assertSee('TRX-BI-001')
            ->assertSee('Informatika')
            ->assertDontSee('Rahasia Pribadi Mahasiswa')
            ->assertDontSee('250320888');

        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/analitik/drilldown/overdue')
            ->assertOk()
            ->assertSee('TRX-BI-001');

        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/analitik/drilldown/tidak-valid')
            ->assertNotFound();

        // Export PDF eksekutif
        $this->actingAs($kepala, 'petugas')
            ->get('/kepala/analitik/export')
            ->assertOk()
            ->assertSee('Ringkasan Eksekutif BI Dashboard Pimpinan')
            ->assertSee('Buku Prioritas Pimpinan');

        // Snapshot bulanan command
        $this->artisan('bi:snapshot', ['--periode' => now()->format('Y-m')])
            ->assertExitCode(0);

        $this->assertSame(
            12,
            DB::table('dashboard_snapshots')->where('periode', now()->format('Y-m'))->count(),
        );
    }
}
