<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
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
            ->assertViewHas('tindakanCount', 2)
            ->assertViewHas('terlambatCount', 1)
            ->assertViewHas('reservasiSiapCount', 1);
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

        $this->assertDatabaseHas('denda', [
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 3,
            'total_denda' => 3000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        $this->assertSame('Selesai', $peminjaman->fresh()->status_peminjaman);
        $this->assertSame(2, $buku->fresh()->stok_tersedia);
    }
}
