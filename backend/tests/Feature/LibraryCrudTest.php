<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Penerbit;
use App\Models\Penulis;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LibraryCrudTest extends TestCase
{
    use RefreshDatabase;

    private function makePetugas(string $username = 'admin', string $peran = 'Admin'): Petugas
    {
        return Petugas::create([
            'id_petugas' => 'STF-'.substr(md5($username), 0, 3),
            'username' => $username,
            'password_hash' => Hash::make($username.'12345'),
            'nama_petugas' => ucfirst($username).' SiPustaka',
            'peran' => $peran,
            'no_telepon' => '081200000001',
        ]);
    }

    private function makeReferenceData(): array
    {
        $kategori = Kategori::create([
            'id_kategori' => 'KAT-T1',
            'nama_kategori' => 'Kategori Uji',
            'deskripsi' => 'Kategori untuk pengujian.',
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

        $penulis = Penulis::create([
            'id_penulis' => 'AUT-T1',
            'nama_penulis' => 'Penulis Uji',
            'biografi' => 'Penulis untuk pengujian.',
        ]);

        return [$kategori, $penerbit, $rak, $penulis];
    }

    private function bookPayload(array $reference, array $overrides = []): array
    {
        [$kategori, $penerbit, $rak, $penulis] = $reference;

        return array_merge([
            'isbn' => '9780000000001',
            'judul_buku' => 'Buku Uji CRUD',
            'tahun_terbit' => 2024,
            'jumlah_total' => 5,
            'stok_tersedia' => 4,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
            'penulis' => [$penulis->id_penulis],
        ], $overrides);
    }

    public function test_admin_can_create_update_and_delete_a_book(): void
    {
        $admin = $this->makePetugas();
        $reference = $this->makeReferenceData();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/buku', $this->bookPayload($reference))
            ->assertRedirect(route('admin.buku.index'));

        $buku = Buku::query()->firstOrFail();

        $this->assertSame('Buku Uji CRUD', $buku->judul_buku);
        $this->assertSame('KAT-T1', $buku->id_kategori);
        $this->assertSame([$reference[3]->id_penulis], $buku->penulis->pluck('id_penulis')->all());

        $this->actingAs($admin, 'petugas')
            ->put('/admin/buku/'.$buku->id_buku, $this->bookPayload($reference, [
                'judul_buku' => 'Buku Uji Diperbarui',
                'jumlah_total' => 8,
                'stok_tersedia' => 7,
            ]))
            ->assertRedirect(route('admin.buku.index'));

        $this->assertSame('Buku Uji Diperbarui', $buku->fresh()->judul_buku);
        $this->assertSame(7, $buku->fresh()->stok_tersedia);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/buku/'.$buku->id_buku)
            ->assertRedirect(route('admin.buku.index'));

        $this->assertDatabaseMissing('buku', ['id_buku' => $buku->id_buku]);
    }

    public function test_admin_can_create_update_and_delete_a_member(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/anggota', [
                'nim_nidn' => '250320999',
                'nama_lengkap' => 'Anggota Uji',
                'password' => 'rahasia123',
                'jenis_anggota' => 'Mahasiswa',
                'program_studi' => 'Sains Data',
                'fakultas' => 'Fakultas Sains dan Teknologi',
                'email' => 'Anggota.Uji@Example.TEST',
                'no_telepon' => '081234567999',
                'status_aktif' => '1',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $anggota = Anggota::query()->firstOrFail();

        $this->assertSame('anggota.uji@example.test', $anggota->email);
        $this->assertTrue($anggota->status_aktif);
        $this->assertTrue(Hash::check('rahasia123', $anggota->password_hash));

        $this->actingAs($admin, 'petugas')
            ->put('/admin/anggota/'.$anggota->id_anggota, [
                'nim_nidn' => '250320999',
                'nama_lengkap' => 'Anggota Uji Diperbarui',
                'jenis_anggota' => 'Dosen',
                'program_studi' => 'Informatika',
                'fakultas' => 'Fakultas Teknik',
                'email' => 'anggota.uji@example.test',
                'no_telepon' => '081234567998',
                'status_aktif' => '0',
            ])
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertSame('Anggota Uji Diperbarui', $anggota->fresh()->nama_lengkap);
        $this->assertSame('Dosen', $anggota->fresh()->jenis_anggota);
        $this->assertFalse($anggota->fresh()->status_aktif);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/anggota/'.$anggota->id_anggota)
            ->assertRedirect(route('admin.anggota.index'));

        $this->assertDatabaseMissing('anggota', ['id_anggota' => $anggota->id_anggota]);
    }

    public function test_admin_can_create_update_and_delete_a_staff_account(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/akun', [
                'username' => 'StafBaru',
                'nama_petugas' => 'Staf Baru',
                'peran' => 'Petugas',
                'no_telepon' => '081300000001',
                'password' => 'sandi12345',
            ])
            ->assertRedirect(route('admin.akun'));

        $akun = Petugas::query()->where('username', 'stafbaru')->firstOrFail();

        $this->assertTrue(Hash::check('sandi12345', $akun->password_hash));

        $this->actingAs($admin, 'petugas')
            ->put('/admin/akun/'.$akun->id_petugas, [
                'username' => 'stafbaru',
                'nama_petugas' => 'Staf Baru Diperbarui',
                'peran' => 'Kepala',
                'no_telepon' => '081300000002',
            ])
            ->assertRedirect(route('admin.akun'));

        $this->assertSame('Kepala', $akun->fresh()->peran);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/akun/'.$akun->id_petugas)
            ->assertRedirect(route('admin.akun'));

        $this->assertDatabaseMissing('petugas', ['id_petugas' => $akun->id_petugas]);
    }

    public function test_petugas_pages_only_expose_the_circulation_workspace(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');

        foreach (['/petugas/dashboard', '/petugas/sirkulasi', '/petugas/transaksi'] as $url) {
            $this->actingAs($petugas, 'petugas')->get($url)->assertOk();
        }

        $this->actingAs($petugas, 'petugas')
            ->get('/petugas/dashboard')
            ->assertOk()
            ->assertDontSee('Data Buku')
            ->assertDontSee('Data Anggota')
            ->assertDontSee('Master Data')
            ->assertDontSee('Kas Denda Harian')
            ->assertDontSee('Validasi Anggota Cepat');
    }

    public function test_petugas_cannot_access_removed_back_office_routes(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');

        $urls = [
            '/petugas/buku',
            '/petugas/buku/create',
            '/petugas/anggota',
            '/petugas/anggota/create',
            '/petugas/master/kategori',
            '/petugas/validasi',
            '/petugas/kas',
            '/petugas/rak',
        ];

        foreach ($urls as $url) {
            $this->actingAs($petugas, 'petugas')->get($url)->assertNotFound();
        }

        $this->actingAs($petugas, 'petugas')
            ->post('/petugas/buku', [])
            ->assertNotFound();
    }

    public function test_crud_pages_can_be_rendered(): void
    {
        $admin = $this->makePetugas();
        [$kategori, $penerbit, $rak, $penulis] = $this->makeReferenceData();

        $buku = Buku::create([
            'id_buku' => 'BK-000001',
            'judul_buku' => 'Buku Render',
            'jumlah_total' => 1,
            'stok_tersedia' => 1,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
        $buku->penulis()->sync([$penulis->id_penulis]);

        $anggota = Anggota::create([
            'id_anggota' => 'AGT-2026-0001',
            'nim_nidn' => '250320900',
            'nama_lengkap' => 'Anggota Render',
            'password_hash' => 'rahasia123',
            'jenis_anggota' => 'Mahasiswa',
            'status_aktif' => true,
        ]);

        foreach (['/admin/buku', '/admin/buku/create', '/admin/buku/'.$buku->id_buku.'/edit'] as $url) {
            $this->actingAs($admin, 'petugas')->get($url)->assertOk();
        }

        foreach (['/admin/anggota', '/admin/anggota/create', '/admin/anggota/'.$anggota->id_anggota.'/edit'] as $url) {
            $this->actingAs($admin, 'petugas')->get($url)->assertOk();
        }

        foreach (['/admin/akun', '/admin/akun/create', '/admin/akun/'.$admin->id_petugas.'/edit'] as $url) {
            $this->actingAs($admin, 'petugas')->get($url)->assertOk();
        }
    }

    public function test_crud_index_paginates_and_search_filters(): void
    {
        $admin = $this->makePetugas('admin2', 'Admin');
        [$kategori, $penerbit, $rak] = $this->makeReferenceData();

        for ($i = 1; $i <= 15; $i++) {
            Buku::create([
                'id_buku' => sprintf('BK-0000%02d', $i),
                'judul_buku' => 'Buku Paginasi '.$i,
                'jumlah_total' => 1,
                'stok_tersedia' => 1,
                'id_kategori' => $kategori->id_kategori,
                'id_penerbit' => $penerbit->id_penerbit,
                'id_rak' => $rak->id_rak,
            ]);
        }

        $this->actingAs($admin, 'petugas')
            ->get('/admin/buku?page=2')
            ->assertOk()
            ->assertSee('Buku Paginasi 7')
            ->assertDontSee('Buku Paginasi 1');

        $this->actingAs($admin, 'petugas')
            ->get('/admin/buku?q=Paginasi+3')
            ->assertOk()
            ->assertSee('Buku Paginasi 3')
            ->assertDontSee('Buku Paginasi 4');
    }

    public function test_non_admin_cannot_access_admin_crud_routes(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');
        $reference = $this->makeReferenceData();

        foreach (['/admin/buku', '/admin/anggota', '/admin/akun'] as $url) {
            $this->actingAs($petugas, 'petugas')
                ->get($url)
                ->assertForbidden();
        }

        $this->actingAs($petugas, 'petugas')
            ->post('/admin/buku', $this->bookPayload($reference))
            ->assertForbidden();
    }
}
