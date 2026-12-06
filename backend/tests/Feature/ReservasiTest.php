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
use App\Models\Pengembalian;
use App\Models\Petugas;
use App\Models\Reservasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ReservasiTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $id = 'STF-R01', string $peran = 'Petugas'): Petugas
    {
        return Petugas::create([
            'id_petugas' => $id,
            'username' => strtolower($id),
            'password_hash' => Hash::make('petugas12345'),
            'nama_petugas' => 'Staf '.$id,
            'peran' => $peran,
            'no_telepon' => '081200000010',
        ]);
    }

    private function makeAnggota(string $id = 'AGT-R01', string $nim = '250320801', bool $aktif = true): Anggota
    {
        return Anggota::create([
            'id_anggota' => $id,
            'nim_nidn' => $nim,
            'nama_lengkap' => 'Anggota '.$id,
            'password_hash' => 'anggota12345',
            'jenis_anggota' => 'Mahasiswa',
            'program_studi' => 'Sains Data',
            'fakultas' => 'Fakultas Sains dan Teknologi',
            'email' => strtolower($id).'@example.test',
            'no_telepon' => '081234567801',
            'status_aktif' => $aktif,
        ]);
    }

    private function makeReference(): array
    {
        $kategori = Kategori::firstOrCreate(
            ['id_kategori' => 'KAT-R1'],
            ['nama_kategori' => 'Kategori R', 'deskripsi' => 'Kategori reservasi']
        );

        $penerbit = Penerbit::firstOrCreate(
            ['id_penerbit' => 'PUB-R1'],
            ['nama_penerbit' => 'Penerbit R', 'kota' => 'Kebumen', 'no_telepon' => '028700001']
        );

        $rak = LokasiRak::firstOrCreate(
            ['id_rak' => 'RAK-R1'],
            ['kode_rak' => 'RAK-RES-01', 'nama_ruangan' => 'Ruang Baca', 'lantai' => 'Lantai 1', 'baris' => 'Baris A']
        );

        return [$kategori, $penerbit, $rak];
    }

    private function makeBuku(string $id = 'BK-R01', int $stok = 1, int $total = 2): Buku
    {
        [$kategori, $penerbit, $rak] = $this->makeReference();

        return Buku::create([
            'id_buku' => $id,
            'isbn' => '97800000'.substr(md5($id), 0, 5),
            'judul_buku' => 'Buku '.$id,
            'tahun_terbit' => 2026,
            'jumlah_total' => $total,
            'stok_tersedia' => $stok,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
    }

    public function test_anggota_nonaktif_dan_berdenda_tidak_dapat_membuat_reservasi(): void
    {
        $nonaktif = $this->makeAnggota('AGT-R01', '250320801', false);
        $aktif = $this->makeAnggota('AGT-R02', '250320802', true);
        $petugas = $this->makePetugas();
        $buku = $this->makeBuku('BK-R01', 0, 1);

        $this->actingAs($nonaktif, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_anggota');

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20261204-001',
            'id_anggota' => $aktif->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(10)->toDateString(),
            'tanggal_jatuh_tempo' => now()->subDays(3)->toDateString(),
            'status_peminjaman' => 'Selesai',
        ]);

        $pengembalian = Pengembalian::create([
            'id_pengembalian' => 'TRX-K-20261204-001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_kembali' => now()->toDateString(),
        ]);

        Denda::create([
            'id_denda' => 'FNE-20261204-001',
            'id_pengembalian' => $pengembalian->id_pengembalian,
            'jenis_denda' => 'Keterlambatan',
            'hari_terlambat' => 3,
            'tarif_per_hari' => 1000,
            'total_denda' => 3000,
            'status_pembayaran' => 'Belum Lunas',
        ]);

        $this->actingAs($aktif, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_anggota');
    }

    public function test_kuota_maksimal_tiga_item_aktif_dibatasi(): void
    {
        $anggota = $this->makeAnggota();
        $b1 = $this->makeBuku('BK-Q01', 1, 1);
        $b2 = $this->makeBuku('BK-Q02', 1, 1);
        $b3 = $this->makeBuku('BK-Q03', 1, 1);
        $b4 = $this->makeBuku('BK-Q04', 1, 1);

        foreach ([$b1, $b2, $b3] as $buku) {
            $this->actingAs($anggota, 'anggota')
                ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
                ->assertCreated();
        }

        $this->actingAs($anggota, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $b4->id_buku])
            ->assertStatus(422)
            ->assertJsonValidationErrors('id_buku');
    }

    public function test_antrean_reservasi_menampilkan_posisi_dan_memblokir_perpanjangan(): void
    {
        $petugas = $this->makePetugas();
        $peminjam = $this->makeAnggota('AGT-P01', '250320810', true);
        $antre1 = $this->makeAnggota('AGT-A01', '250320811', true);
        $antre2 = $this->makeAnggota('AGT-A02', '250320812', true);
        $buku = $this->makeBuku('BK-R02', 0, 1);

        $peminjaman = Peminjaman::create([
            'id_peminjaman' => 'TRX-P-20261204-002',
            'id_anggota' => $peminjam->id_anggota,
            'id_petugas' => $petugas->id_petugas,
            'tanggal_pinjam' => now()->subDays(2)->toDateString(),
            'tanggal_jatuh_tempo' => now()->addDays(5)->toDateString(),
            'jumlah_perpanjangan' => 0,
            'durasi_hari' => 7,
            'status_peminjaman' => 'Dipinjam',
        ]);

        DetailPeminjaman::create([
            'id_detail_peminjaman' => 'DP-20261204-0001',
            'id_peminjaman' => $peminjaman->id_peminjaman,
            'id_buku' => $buku->id_buku,
            'jumlah' => 1,
        ]);

        $this->actingAs($antre1, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertCreated()
            ->assertJsonPath('data.status_reservasi', 'Menunggu');

        $this->actingAs($antre2, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertCreated()
            ->assertJsonPath('data.status_reservasi', 'Menunggu');

        $this->actingAs($antre2, 'anggota')
            ->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonPath('data.0.posisi_antrean', 2)
            ->assertJsonPath('data.0.jumlah_antrean', 2)
            ->assertJsonPath('data.0.estimasi_tersedia', $peminjaman->tanggal_jatuh_tempo->toDateString());

        $this->actingAs($peminjam, 'anggota')
            ->postJson('/api/loans/'.$peminjaman->id_peminjaman.'/renew', ['hari' => 5])
            ->assertStatus(422);
    }

    public function test_pinjam_langsung_menunggu_melindungi_stok_dan_penolakan_mempromosikan_antrean(): void
    {
        $petugas = $this->makePetugas();
        $pemohon = $this->makeAnggota('AGT-M01', '250320820', true);
        $pemesan = $this->makeAnggota('AGT-M02', '250320821', true);
        $buku = $this->makeBuku('BK-R03', 1, 1);

        $this->actingAs($pemohon, 'anggota')
            ->postJson('/api/loans', ['id_buku' => [$buku->id_buku]])
            ->assertCreated();

        $loan = Peminjaman::query()->where('id_anggota', $pemohon->id_anggota)->firstOrFail();

        $this->actingAs($pemesan, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertCreated()
            ->assertJsonPath('data.status_reservasi', 'Menunggu');

        $this->assertSame(1, $buku->fresh()->stok_tersedia);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.peminjaman.reject', $loan->id_peminjaman))
            ->assertRedirect();

        $reservasi = Reservasi::query()->where('id_anggota', $pemesan->id_anggota)->firstOrFail();
        $this->assertSame('Tersedia', $reservasi->status_reservasi);
        $this->assertSame(0, $buku->fresh()->stok_tersedia);
    }

    public function test_admin_update_stok_nonaktif_anggota_dan_petugas_batalkan_reservasi(): void
    {
        $admin = $this->makePetugas('STF-A01', 'Admin');
        $petugas = $this->makePetugas('STF-P01', 'Petugas');
        $anggota1 = $this->makeAnggota('AGT-X01', '250320830', true);
        $anggota2 = $this->makeAnggota('AGT-X02', '250320831', true);
        $buku = $this->makeBuku('BK-R04', 0, 1);

        $this->actingAs($anggota1, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertCreated();

        $this->actingAs($anggota2, 'anggota')
            ->postJson('/api/reservations', ['id_buku' => $buku->id_buku])
            ->assertCreated();

        // Admin menambah stok buku: antrean pertama otomatis menjadi Tersedia.
        $this->actingAs($admin, 'petugas')
            ->put('/admin/buku/'.$buku->id_buku, [
                'isbn' => $buku->isbn,
                'judul_buku' => $buku->judul_buku,
                'tahun_terbit' => 2026,
                'jumlah_total' => 2,
                'stok_tersedia' => 1,
                'id_kategori' => $buku->id_kategori,
                'id_penerbit' => $buku->id_penerbit,
                'id_rak' => $buku->id_rak,
            ])
            ->assertRedirect(route('admin.buku.index'));

        $r1 = Reservasi::query()->where('id_anggota', $anggota1->id_anggota)->firstOrFail();
        $r2 = Reservasi::query()->where('id_anggota', $anggota2->id_anggota)->firstOrFail();

        $this->assertSame('Tersedia', $r1->status_reservasi);
        $this->assertSame('Menunggu', $r2->status_reservasi);
        $this->assertSame(0, $buku->fresh()->stok_tersedia);

        // Buku tidak bisa dihapus saat masih ada reservasi aktif.
        $this->actingAs($admin, 'petugas')
            ->delete('/admin/buku/'.$buku->id_buku)
            ->assertRedirect(route('admin.buku.index'))
            ->assertSessionHas('error');

        // Admin menonaktifkan anggota1: reservasi r1 dibatalkan dan r2 langsung dipromosikan.
        $this->actingAs($admin, 'petugas')
            ->put('/admin/anggota/'.$anggota1->id_anggota, [
                'nim_nidn' => $anggota1->nim_nidn,
                'nama_lengkap' => $anggota1->nama_lengkap,
                'jenis_anggota' => $anggota1->jenis_anggota,
                'status_aktif' => '0',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertSame('Batal', $r1->fresh()->status_reservasi);
        $this->assertSame('Anggota dinonaktifkan', $r1->fresh()->alasan_batal);
        $this->assertSame('Tersedia', $r2->fresh()->status_reservasi);
        $this->assertSame(0, $buku->fresh()->stok_tersedia);

        // Petugas melihat reservasi di halaman sirkulasi dan dapat membatalkannya.
        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/sirkulasi')
            ->assertOk()
            ->assertSee($r2->id_reservasi);

        $this->actingAs($petugas, 'petugas')
            ->post(route('petugas.sirkulasi.reservasi.cancel', $r2->id_reservasi))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame('Batal', $r2->fresh()->status_reservasi);
        $this->assertSame('Dibatalkan petugas', $r2->fresh()->alasan_batal);
        $this->assertSame(1, $buku->fresh()->stok_tersedia);
    }

    public function test_katalog_melepaskan_stok_reservasi_kedaluwarsa(): void
    {
        $anggota = $this->makeAnggota('AGT-E01', '250320840', true);
        $buku = $this->makeBuku('BK-R05', 0, 1);

        $reservasi = Reservasi::create([
            'id_reservasi' => 'RSV-20261201-001',
            'id_anggota' => $anggota->id_anggota,
            'id_buku' => $buku->id_buku,
            'tanggal_reservasi' => now()->subDays(2),
            'batas_ambil' => now()->subHour(),
            'status_reservasi' => 'Tersedia',
        ]);

        $this->getJson('/api/catalog/'.$buku->id_buku)
            ->assertOk()
            ->assertJsonPath('data.stok_tersedia', 1);

        $this->assertSame('Batal', $reservasi->fresh()->status_reservasi);
        $this->assertSame('Kedaluwarsa', $reservasi->fresh()->alasan_batal);
    }
}
