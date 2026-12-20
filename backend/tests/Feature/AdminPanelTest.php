<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\Petugas;
use App\Support\LibrarySettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $id, string $username, string $peran): Petugas
    {
        return Petugas::create([
            'id_petugas' => $id,
            'username' => $username,
            'password_hash' => Hash::make($username.'12345'),
            'nama_petugas' => ucfirst($username).' Uji',
            'peran' => $peran,
            'no_telepon' => '081200000001',
        ]);
    }

    public function test_admin_dashboard_displays_real_database_metrics(): void
    {
        $admin = $this->makePetugas('STF-A1', 'admin1', 'Admin');

        Anggota::create([
            'id_anggota' => 'AGT-01',
            'nim_nidn' => '250320001',
            'nama_lengkap' => 'Mahasiswa Real',
            'password_hash' => 'rahasia123',
            'jenis_anggota' => 'Mahasiswa',
            'email' => 'mhs1@example.test',
            'status_aktif' => true,
        ]);

        $this->actingAs($admin, 'petugas')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertDontSee('3.428')
            ->assertDontSee('PostgreSQL Synchronous Replicated')
            ->assertViewHas('totalAnggota', 1);
    }

    public function test_admin_settings_persist_and_affect_circulation(): void
    {
        $admin = $this->makePetugas('STF-A2', 'admin2', 'Admin');
        $petugas = $this->makePetugas('STF-P2', 'petugas2', 'Petugas');

        $this->actingAs($admin, 'petugas')
            ->put('/admin/pengaturan', [
                'durasi_pinjam_reguler' => 5,
                'maksimal_buku_per_anggota' => 2,
                'batas_perpanjangan' => 1,
                'toleransi_drop_box' => 1,
                'tarif_denda_per_hari' => 2000,
                'plafon_denda_maksimum' => 50000,
                'metode_pembayaran' => 'QRIS & Tunai',
                'denda_kerusakan' => 30000,
                'denda_kehilangan' => 80000,
                'batas_idle_sesi' => 30,
                'ip_whitelist' => '192.168.10.0/24',
                'two_factor_enabled' => '1',
                'force_logout_other_sessions' => '1',
                'limit_login_attempts' => '1',
                'nama_perpustakaan' => 'SiPustaka Kampus',
                'node_id' => 'node-01',
                'zona_waktu' => 'UTC+7 (WIB)',
                'kontak_bantuan' => 'Ext 100',
                'maintenance_mode' => '0',
                'siakad_sync_auto' => '1',
            ])
            ->assertRedirect(route('admin.pengaturan'))
            ->assertSessionHas('status');

        $this->assertSame(2, LibrarySettings::maksimalBukuPerAnggota());
        $this->assertSame(2000.0, LibrarySettings::tarifDendaPerHari());
        $this->assertSame(5, LibrarySettings::durasiPinjamReguler());

        $anggota = Anggota::create([
            'id_anggota' => 'AGT-S1',
            'nim_nidn' => '250320010',
            'nama_lengkap' => 'Anggota Setting',
            'password_hash' => 'rahasia123',
            'jenis_anggota' => 'Mahasiswa',
            'email' => 'setting@example.test',
            'status_aktif' => true,
        ]);

        $kat = Kategori::create(['id_kategori' => 'KAT-S1', 'nama_kategori' => 'Kat S']);
        $pub = Penerbit::create(['id_penerbit' => 'PUB-S1', 'nama_penerbit' => 'Pub S']);
        $rak = LokasiRak::create(['id_rak' => 'RAK-S1', 'kode_rak' => 'R-S1', 'nama_ruangan' => 'R1', 'lantai' => '1', 'baris' => 'A']);

        $b1 = Buku::create(['id_buku' => 'BK-S1', 'judul_buku' => 'Buku S1', 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $kat->id_kategori, 'id_penerbit' => $pub->id_penerbit, 'id_rak' => $rak->id_rak]);
        $b2 = Buku::create(['id_buku' => 'BK-S2', 'judul_buku' => 'Buku S2', 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $kat->id_kategori, 'id_penerbit' => $pub->id_penerbit, 'id_rak' => $rak->id_rak]);
        $b3 = Buku::create(['id_buku' => 'BK-S3', 'judul_buku' => 'Buku S3', 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $kat->id_kategori, 'id_penerbit' => $pub->id_penerbit, 'id_rak' => $rak->id_rak]);

        foreach ([$b1, $b2] as $buku) {
            $this->actingAs($petugas, 'petugas')
                ->post('/petugas/sirkulasi/pinjam', [
                    'id_anggota' => $anggota->id_anggota,
                    'id_buku' => $buku->id_buku,
                ])
                ->assertSessionHas('status');
        }

        // Kuota diset 2 pada pengaturan -> buku ke-3 diblokir
        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $b3->id_buku,
            ])
            ->assertSessionHasErrors('id_buku');

        // Kembalikan terlambat 3 hari, toleransi drop box 1 hari -> denda 2 hari * 2000 = 4000
        $overdue = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-500',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);
        $det = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0500',
            'id_peminjaman' => $overdue->id_peminjaman,
            'id_buku' => $b3->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $det->id_detail_peminjaman,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 2,
            'tarif_per_hari' => 2000,
            'total_denda' => 4000,
        ]);

        // Plafon denda 5000 membatasi denda terlambat 10 hari (toleransi 1 -> 9 hari = 18.000 -> plafon 5.000)
        // dan metode QRIS saja menolak Tunai.
        LibrarySettings::setMany([
            'plafon_denda_maksimum' => '5000',
            'metode_pembayaran' => 'QRIS saja',
        ]);

        $overdue2 = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-501',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(20)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(10)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);
        $det2 = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0501',
            'id_peminjaman' => $overdue2->id_peminjaman,
            'id_buku' => $b1->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $det2->id_detail_peminjaman,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('denda', [
            'hari_terlambat' => 9,
            'total_denda' => 5000,
        ]);

        $dendaCap = Denda::query()->where('hari_terlambat', 9)->firstOrFail();

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.denda.lunas', $dendaCap->id_denda), [
                'metode_pembayaran' => 'Tunai',
            ])
            ->assertSessionHasErrors('metode_pembayaran');

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.denda.lunas', $dendaCap->id_denda), [
                'metode_pembayaran' => 'QRIS',
            ])
            ->assertSessionHas('status');
    }

    public function test_admin_can_export_reports_and_run_backup(): void
    {
        $admin = $this->makePetugas('STF-A3', 'admin3', 'Admin');

        $this->actingAs($admin, 'petugas')
            ->get('/admin/laporan')
            ->assertOk()
            ->assertSee('Katalog Laporan');

        $this->actingAs($admin, 'petugas')
            ->get('/admin/laporan/export/sirkulasi?format=csv')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($admin, 'petugas')
            ->get('/admin/laporan/export/keterlambatan?format=pdf')
            ->assertOk()
            ->assertSee('Cetak / Simpan PDF');

        $beforeFiles = glob(storage_path('app/backups/backup-sipustaka-*.sql')) ?: [];

        $this->actingAs($admin, 'petugas')
            ->post('/admin/laporan/backup')
            ->assertRedirect(route('admin.laporan'))
            ->assertSessionHas('status');

        $afterFiles = glob(storage_path('app/backups/backup-sipustaka-*.sql')) ?: [];
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertNotEmpty($newFiles);

        $filename = basename($newFiles[0]);
        $this->actingAs($admin, 'petugas')
            ->get(route('admin.laporan.backup.download', $filename))
            ->assertOk();

        foreach ($newFiles as $path) {
            File::delete($path);
        }
    }

    public function test_security_preview_routes_blocked_and_api_throttled_and_ringkasan_petugas(): void
    {
        $this->get('/__preview-admin')->assertNotFound();
        $this->get('/__preview-sirkulasi')->assertNotFound();

        $kepala = $this->makePetugas('STF-K1', 'kepala1', 'Kepala');
        $petugas = $this->makePetugas('STF-P1', 'petugas1', 'Petugas');

        $this->actingAs($kepala, 'petugas')
            ->get('/petugas/ringkasan')
            ->assertOk()
            ->assertSee('Ringkasan Operasional')
            ->assertSee('Ringkasan KPI')
            ->assertSee('Sedang Dilayani')
            ->assertSee('Persetujuan Mobile')
            ->assertSee('Perlu Tindakan')
            ->assertSee('Hold Shelf')
            ->assertSee('Pengajuan Menunggu Persetujuan');

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/ringkasan')
            ->assertOk()
            ->assertSee('Ringkasan Operasional');

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', [
                'nim_nidn' => '000000000',
                'password' => 'wrongpass',
            ])->assertStatus(422);
        }

        $this->postJson('/api/login', [
            'nim_nidn' => '000000000',
            'password' => 'wrongpass',
        ])->assertStatus(429);
    }
}
