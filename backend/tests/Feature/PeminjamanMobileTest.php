<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Penerbit;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PeminjamanMobileTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(): Petugas
    {
        return Petugas::create([
            'id_petugas' => 'STF-T02',
            'username' => 'petugas-mobile',
            'password_hash' => Hash::make('petugas12345'),
            'nama_petugas' => 'Petugas Mobile',
            'peran' => 'Petugas',
            'no_telepon' => '081200000098',
        ]);
    }

    private function makeAnggota(bool $aktif = true): Anggota
    {
        return Anggota::create([
            'id_anggota' => 'AGT-T02',
            'nim_nidn' => '250320998',
            'nama_lengkap' => 'Anggota Mobile',
            'password_hash' => 'anggota12345',
            'jenis_anggota' => 'Mahasiswa',
            'program_studi' => 'Sains Data',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'email' => 'anggota.mobile@example.test',
            'no_telepon' => '081234567098',
            'status_aktif' => $aktif,
        ]);
    }

    private function makeBuku(int $stok = 2): Buku
    {
        $kategori = Kategori::create([
            'id_kategori' => 'KAT-T2',
            'nama_kategori' => 'Kategori Mobile',
            'deskripsi' => 'Kategori pengujian mobile.',
        ]);

        $penerbit = Penerbit::create([
            'id_penerbit' => 'PUB-T2',
            'nama_penerbit' => 'Penerbit Mobile',
            'kota' => 'Bandung',
            'no_telepon' => '022000001',
        ]);

        $rak = LokasiRak::create([
            'id_rak' => 'RAK-T2',
            'kode_rak' => 'RAK-UJI-02',
            'nama_ruangan' => 'Ruang Uji 2',
            'lantai' => 'Lantai 1',
            'baris' => 'Baris B',
        ]);

        return Buku::create([
            'id_buku' => 'BK-T02',
            'isbn' => '9780000000098',
            'judul_buku' => 'Buku Mobile Uji',
            'tahun_terbit' => 2026,
            'jumlah_total' => 5,
            'stok_tersedia' => $stok,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
    }

    public function test_anggota_dapat_mengajukan_pinjam_langsung(): void
    {
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', [
                'id_buku' => [$buku->id_buku],
                'durasi_hari' => 10,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status_peminjaman', 'Menunggu')
            ->assertJsonPath('data.durasi_hari', 10);

        $this->assertDatabaseHas('peminjaman', [
            'id_anggota' => $anggota->id_anggota,
            'id_petugas' => null,
            'durasi_hari' => 10,
            'status_peminjaman' => 'Menunggu',
        ]);

        $this->assertDatabaseHas('detail_peminjaman', [
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->assertSame(2, $buku->fresh()->stok_tersedia);
    }

    public function test_pengajuan_muncul_di_dashboard_dan_dapat_di_acc_di_meja_sirkulasi(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', [
                'id_buku' => [$buku->id_buku],
                'durasi_hari' => 10,
            ])
            ->assertCreated();

        $peminjaman = Peminjaman::query()->where('id_anggota', $anggota->id_anggota)->firstOrFail();

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/dashboard')
            ->assertOk()
            ->assertSee('Mode Pantau')
            ->assertSee('Pengajuan Menunggu Persetujuan')
            ->assertSee($anggota->nama_lengkap)
            ->assertSee('10 hari')
            ->assertDontSee(route('petugas.sirkulasi.peminjaman.approve', $peminjaman->id_peminjaman))
            ->assertDontSee(route('petugas.sirkulasi.peminjaman.reject', $peminjaman->id_peminjaman))
            ->assertViewHas('pengajuanPinjamCount', 1);

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/sirkulasi')
            ->assertOk()
            ->assertSee('Persetujuan Pinjam Langsung')
            ->assertSee($anggota->nama_lengkap)
            ->assertSee('10 hari')
            ->assertViewHas('pengajuanPinjamCount', 1);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.approve', $peminjaman->id_peminjaman))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_petugas' => $petugas->id_petugas,
            'status_peminjaman' => 'Dipinjam',
        ]);

        $peminjaman->refresh();
        $this->assertSame(now()->toDateString(), $peminjaman->tanggal_pinjam->toDateString());
        $this->assertSame(now()->addDays(10)->toDateString(), $peminjaman->tanggal_jatuh_tempo->toDateString());

        $this->assertSame(1, $buku->fresh()->stok_tersedia);
    }

    public function test_anggota_dapat_memperpanjang_maksimal_tujuh_hari_sekali(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', [
                'id_buku' => [$buku->id_buku],
                'durasi_hari' => 10,
            ])
            ->assertCreated();

        $peminjaman = Peminjaman::query()->where('id_anggota', $anggota->id_anggota)->firstOrFail();

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.approve', $peminjaman->id_peminjaman));
        $peminjaman->refresh();

        $jatuhTempoAwal = $peminjaman->tanggal_jatuh_tempo->copy();

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/renew', ['hari' => 8])
            ->assertStatus(422)
            ->assertJsonValidationErrors('hari');

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/renew', ['hari' => 5])
            ->assertOk()
            ->assertJsonPath('data.tanggal_jatuh_tempo', $jatuhTempoAwal->copy()->addDays(5)->toDateString());

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'jumlah_perpanjangan' => 1,
        ]);

        $this->actingAs($anggota, 'anggota')
            ->getJson('/api/loans')
            ->assertOk()
            ->assertJsonPath('data.0.batas_perpanjangan', 1);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/renew', ['hari' => 7])
            ->assertStatus(422);
    }

    public function test_durasi_pinjam_di_luar_batas_ditolak(): void
    {
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', [
                'id_buku' => [$buku->id_buku],
                'durasi_hari' => 15,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('durasi_hari');

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', [
                'id_buku' => [$buku->id_buku],
                'durasi_hari' => 0,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('durasi_hari');
    }

    public function test_petugas_dapat_menolak_pengajuan_tanpa_mengubah_stok(): void
    {
        $petugas = $this->makePetugas();
        $anggota = $this->makeAnggota();
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', ['id_buku' => [$buku->id_buku]])
            ->assertCreated();

        $peminjaman = Peminjaman::query()->where('id_anggota', $anggota->id_anggota)->firstOrFail();

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.reject', $peminjaman->id_peminjaman))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'status_peminjaman' => 'Ditolak',
        ]);

        $this->assertSame(2, $buku->fresh()->stok_tersedia);
    }

    public function test_anggota_dapat_membatalkan_pinjam_langsung_menunggu_dan_foto_berupa_url_penuh(): void
    {
        $anggota = $this->makeAnggota();
        $anggota->update(['foto' => 'anggota/foto-uji.jpg']);
        $buku = $this->makeBuku(2);

        $this->actingAs($anggota, 'anggota')
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.foto', asset('storage/anggota/foto-uji.jpg'));

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans', ['id_buku' => [$buku->id_buku]])
            ->assertCreated();

        $peminjaman = Peminjaman::query()->where('id_anggota', $anggota->id_anggota)->firstOrFail();

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/cancel')
            ->assertOk();

        $this->assertDatabaseHas('peminjaman', [
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'status_peminjaman' => 'Dibatalkan',
        ]);

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/cancel')
            ->assertStatus(422);
    }
}
