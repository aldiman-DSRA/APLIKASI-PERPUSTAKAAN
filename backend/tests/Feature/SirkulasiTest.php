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
use App\Models\Reservasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SirkulasiTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(): Petugas
    {
        return Petugas::create([
            'id_petugas' => 'STF-T01',
            'username' => 'petugas-uji',
            'password_hash' => Hash::make('petugas12345'),
            'nama_petugas' => 'Petugas Uji',
            'peran' => 'Petugas',
            'no_telepon' => '081200000099',
        ]);
    }

    private function makeAnggota(bool $aktif = true): Anggota
    {
        return Anggota::create([
            'id_anggota' => 'AGT-T01',
            'nim_nidn' => '250320999',
            'nama_lengkap' => 'Anggota Uji',
            'password_hash' => 'anggota12345',
            'jenis_anggota' => 'Mahasiswa',
            'program_studi' => 'Sains Data',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'email' => 'anggota.uji@example.test',
            'no_telepon' => '081234567099',
            'status_aktif' => $aktif,
        ]);
    }

    private function makeBuku(int $stok = 2): Buku
    {
        $kategori = Kategori::create([
            'id_kategori' => 'KAT-T1',
            'nama_kategori' => 'Kategori Uji',
            'deskripsi' => 'Kategori pengujian.',
        ]);

        $penerbit = Penerbit::create([
            'id_penerbit' => 'PUB-T1',
            'nama_penerbit' => 'Penerbit Uji',
            'kota' => 'Bandung',
            'no_telepon' => '022000000',
        ]);

        $rak = LokasiRak::create([
            'id_rak' => 'RAK-T1',
            'kode_rak' => 'RAK-UJI-01',
            'nama_ruangan' => 'Ruang Uji',
            'lantai' => 'Lantai 1',
            'baris' => 'Baris A',
        ]);

        return Buku::create([
            'id_buku' => 'BK-T01',
            'isbn' => '9780000000099',
            'judul_buku' => 'Buku Sirkulasi Uji',
            'tahun_terbit' => 2026,
            'jumlah_total' => 5,
            'stok_tersedia' => $stok,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
    }

    public function test_dashboard_uses_real_circulation_data(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku();

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-001',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'jumlah_perpanjangan' => 0,
            'status_peminjaman' => 'Dipinjam',
        ]);

        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $peminjamanAktif = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-002',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
            'jumlah_perpanjangan' => 0,
            'status_peminjaman' => 'Dipinjam',
        ]);

        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0002',
            'id_peminjaman' => $peminjamanAktif->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        Reservasi::create([
            'id_reservasi' => 'RSV-20260101-001',
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_reservasi' => now(),
            'status_reservasi' => 'Tersedia',
        ]);

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/dashboard')
            ->assertOk()
            ->assertSee('Perlu Tindakan')
            ->assertSee('Anggota Uji')
            ->assertSee('Buku Sirkulasi Uji')
            ->assertViewHas('tindakanCount', 3)
            ->assertViewHas('terlambatCount', 1)
            ->assertViewHas('peminjamanAktifCount', 2)
            ->assertViewHas('reservasiSiapCount', 1);
    }

    public function test_dashboard_summarises_unpaid_fines_and_cash_today(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-009',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);

        $detail = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0009',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
            ]);

        $denda = Denda::query()->firstOrFail();
        $totalDenda = (float) $denda->total_denda;

        $this->actingAs($petugas, 'petugas')
            ->withSession(['sirkulasi.anggota_id' => $anggota->id_anggota])
            ->get('/petugas/dashboard')
            ->assertOk()
            ->assertSee('Denda Belum Lunas')
            ->assertSee('Kas Denda Hari Ini')
            ->assertViewHas('dendaBelumLunasTotal', fn ($value) => abs($value - $totalDenda) < 0.01)
            ->assertViewHas('dendaBelumLunasAnggotaCount', 1)
            ->assertViewHas('dendaAnggotaList', fn ($list) => $list->count() === 1)
            ->assertViewHas('dendaHariIniTotal', fn ($value) => abs($value) < 0.01);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.denda.lunas', $denda->id_denda), [
                'metode_pembayaran' => 'QRIS',
            ])
            ->assertSessionHas('status');

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/dashboard')
            ->assertOk()
            ->assertViewHas('dendaBelumLunasTotal', fn ($value) => abs($value) < 0.01)
            ->assertViewHas('dendaBelumLunasAnggotaCount', 0)
            ->assertViewHas('dendaHariIniTotal', fn ($value) => abs($value - $totalDenda) < 0.01)
            ->assertViewHas('dendaHariIniQris', fn ($value) => abs($value - $totalDenda) < 0.01)
            ->assertViewHas('dendaHariIniTunai', fn ($value) => abs($value) < 0.01);
    }

    public function test_sirkulasi_page_loads_member_and_available_books(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku();

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/sirkulasi?q='.$anggota->nim_nidn)
            ->assertOk()
            ->assertSee($anggota->nama_lengkap)
            ->assertSee($buku->judul_buku)
            ->assertSee('Pinjamkan')
            ->assertSessionHas('sirkulasi.anggota_id', $anggota->id_anggota);
    }

    public function test_petugas_can_borrow_book_for_active_member(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $buku->id_buku,
            ])
            ->assertRedirect(route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('peminjaman', [
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'status_peminjaman' => 'Dipinjam',
        ]);

        $this->assertDatabaseHas('detail_peminjaman', [
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->assertSame(1, $buku->fresh()->stok_tersedia);
    }

    public function test_petugas_cannot_borrow_for_inactive_member(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota(false);
        $buku = $this->makeBuku();

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $buku->id_buku,
            ])
            ->assertRedirect(route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('peminjaman', 0);
        $this->assertSame(2, $buku->fresh()->stok_tersedia);
    }

    public function test_petugas_can_return_book_and_create_late_fine(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(1);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-002',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'jumlah_perpanjangan' => 0,
            'status_peminjaman' => 'Dipinjam',
        ]);

        $detail = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0002',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
            ])
            ->assertRedirect(route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('detail_pengembalian', [
            'id_detail_peminjaman' => $detail->id_detail_peminjaman,
            'kondisi_buku' => 'Baik',
        ]);

        // Terlambat 3 hari, toleransi drop box default 1 hari => denda 2 hari.
        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 2,
            'total_denda' => 2000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        $this->assertSame('Selesai', $peminjaman->fresh()->status_peminjaman);
        $this->assertSame(2, $buku->fresh()->stok_tersedia);
    }

    public function test_petugas_can_settle_fine_at_circulation_desk(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-010',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);

        $detail = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0010',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
            ]);

        $denda = Denda::query()->firstOrFail();

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $buku->id_buku,
            ])
            ->assertSessionHas('error');

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/sirkulasi?q='.$anggota->nim_nidn)
            ->assertOk()
            ->assertSee('Lunasi Denda')
            ->assertSee($denda->id_denda);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.denda.lunas', $denda->id_denda), [
                'metode_pembayaran' => 'QRIS',
            ])
            ->assertRedirect(route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('denda', [
            'id_denda' => $denda->id_denda,
            'status_pembayaran' => 'Lunas',
            'metode_pembayaran' => 'QRIS',
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $buku->id_buku,
            ])
            ->assertSessionHas('status');
    }

    public function test_petugas_can_return_damaged_and_lost_books_with_fines(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(3);
        $buku2 = Buku::create([
            'id_buku' => 'BK-T02',
            'isbn' => '9780000000088',
            'judul_buku' => 'Buku Hilang Uji',
            'tahun_terbit' => 2026,
            'jumlah_total' => 5,
            'stok_tersedia' => 3,
            'id_kategori' => $buku->id_kategori,
            'id_penerbit' => $buku->id_penerbit,
            'id_rak' => $buku->id_rak,
        ]);

        $p1 = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-011',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(2)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);

        $d1 = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0011',
            'id_peminjaman' => $p1->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $d1->id_detail_peminjaman,
                'kondisi_buku' => 'Rusak',
                'denda_kondisi' => 30000,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('detail_pengembalian', [
            'id_detail_peminjaman' => $d1->id_detail_peminjaman,
            'kondisi_buku' => 'Rusak',
        ]);
        // Terlambat 2 hari, toleransi drop box default 1 hari => denda 1 hari.
        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 1,
            'total_denda' => 1000,
        ]);
        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Kerusakan',
            'total_denda' => 30000,
        ]);
        $this->assertSame(4, $buku->fresh()->stok_tersedia);

        $p2 = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-012',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(2)->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);

        $d2 = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0012',
            'id_peminjaman' => $p2->id_peminjaman,
            'id_buku' => $buku2->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $d2->id_detail_peminjaman,
                'kondisi_buku' => 'Hilang',
                'denda_kondisi' => 75000,
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('detail_pengembalian', [
            'id_detail_peminjaman' => $d2->id_detail_peminjaman,
            'kondisi_buku' => 'Hilang',
        ]);
        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Kehilangan',
            'total_denda' => 75000,
        ]);
        // Eksemplar hilang: total turun, stok tersedia tidak ikut naik.
        $this->assertSame(3, $buku2->fresh()->stok_tersedia);
        $this->assertSame(4, $buku2->fresh()->jumlah_total);
    }

    public function test_lost_book_reduces_total_even_when_total_equals_available_stock(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(1);
        $buku->update(['jumlah_total' => 1, 'stok_tersedia' => 1]);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-013',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(2)->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
            'status_peminjaman' => 'Dipinjam',
        ]);

        $detail = DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0013',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        // Buku sedang dipinjam: stok sudah 0, total masih 1.
        $buku->update(['stok_tersedia' => 0]);

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/kembali', [
                'id_detail_peminjaman' => $detail->id_detail_peminjaman,
                'kondisi_buku' => 'Hilang',
                'denda_kondisi' => 50000,
            ])
            ->assertSessionHas('status');

        $this->assertSame(0, $buku->fresh()->stok_tersedia);
        $this->assertSame(0, $buku->fresh()->jumlah_total);
        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Kehilangan',
            'total_denda' => 50000,
        ]);
    }

    public function test_petugas_pinjam_and_approve_enforce_quota_and_renew_and_transaksi_filter(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $b1 = $this->makeBuku(2);
        $b2 = Buku::create(['id_buku' => 'BK-Q2', 'isbn' => '9780000000012', 'judul_buku' => 'Buku Q2', 'tahun_terbit' => 2026, 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $b1->id_kategori, 'id_penerbit' => $b1->id_penerbit, 'id_rak' => $b1->id_rak]);
        $b3 = Buku::create(['id_buku' => 'BK-Q3', 'isbn' => '9780000000013', 'judul_buku' => 'Buku Q3', 'tahun_terbit' => 2026, 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $b1->id_kategori, 'id_penerbit' => $b1->id_penerbit, 'id_rak' => $b1->id_rak]);
        $b4 = Buku::create(['id_buku' => 'BK-Q4', 'isbn' => '9780000000014', 'judul_buku' => 'Buku Q4', 'tahun_terbit' => 2026, 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => $b1->id_kategori, 'id_penerbit' => $b1->id_penerbit, 'id_rak' => $b1->id_rak]);

        foreach ([$b1, $b2, $b3] as $buku) {
            $this->actingAs($petugas, 'petugas')
                ->post('/petugas/sirkulasi/pinjam', [
                    'id_anggota' => $anggota->id_anggota,
                    'id_buku' => $buku->id_buku,
                ])
                ->assertSessionHas('status');
        }

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/sirkulasi/pinjam', [
                'id_anggota' => $anggota->id_anggota,
                'id_buku' => $b4->id_buku,
            ])
            ->assertSessionHasErrors('id_buku');

        $pending = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20260101-099',
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => null,
            'tanggal_pinjam' => now()->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(7)->toDateString(),
            'durasi_hari' => 7,
            'status_peminjaman' => 'Menunggu',
        ]);
        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20260101-0099',
            'id_peminjaman' => $pending->id_peminjaman,
            'id_buku' => $b4->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.approve', $pending->id_peminjaman))
            ->assertSessionHas('error');

        $loan1 = Peminjaman::query()->where('id_anggota', $anggota->id_anggota)->where('status_peminjaman', 'Dipinjam')->firstOrFail();
        $initialDue = $loan1->tanggal_jatuh_tempo->copy();

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.renew', $loan1->id_peminjaman), ['hari' => 5])
            ->assertSessionHas('status');

        $this->assertSame($initialDue->addDays(5)->toDateString(), $loan1->fresh()->tanggal_jatuh_tempo->toDateString());
        $this->assertSame(1, $loan1->fresh()->jumlah_perpanjangan);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.renew', $loan1->id_peminjaman), ['hari' => 5])
            ->assertSessionHas('error');

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/transaksi?q=Buku+Q2&jenis=pinjam')
            ->assertOk()
            ->assertSee('Buku Q2');

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/transaksi/export')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
