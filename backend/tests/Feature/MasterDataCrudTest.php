<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Penerbit;
use App\Models\Penulis;
use App\Models\Petugas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterDataCrudTest extends TestCase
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

    public function test_admin_can_manage_master_categories(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/master/kategori', [
                'nama_kategori' => 'Sejarah',
                'deskripsi' => 'Buku bertema sejarah.',
            ])
            ->assertRedirect(route('admin.master.kategori.index'));

        $kategori = Kategori::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^KAT-\d{3}$/', $kategori->id_kategori);
        $this->assertSame('Sejarah', $kategori->nama_kategori);

        $this->actingAs($admin, 'petugas')
            ->put('/admin/master/kategori/'.$kategori->id_kategori, [
                'nama_kategori' => 'Sejarah Indonesia',
                'deskripsi' => 'Buku bertema sejarah Indonesia.',
            ])
            ->assertRedirect(route('admin.master.kategori.index'));

        $this->assertSame('Sejarah Indonesia', $kategori->fresh()->nama_kategori);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/kategori/'.$kategori->id_kategori)
            ->assertRedirect(route('admin.master.kategori.index'));

        $this->assertDatabaseMissing('kategori', ['id_kategori' => $kategori->id_kategori]);
    }

    public function test_admin_can_manage_master_publishers_and_authors(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/master/penerbit', [
                'nama_penerbit' => 'Penerbit Baru',
                'kota' => 'Yogyakarta',
                'no_telepon' => '0274000001',
            ])
            ->assertRedirect(route('admin.master.penerbit.index'));

        $penerbit = Penerbit::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^PUB-\d{3}$/', $penerbit->id_penerbit);

        $this->actingAs($admin, 'petugas')
            ->put('/admin/master/penerbit/'.$penerbit->id_penerbit, [
                'nama_penerbit' => 'Penerbit Baru Diperbarui',
                'kota' => 'Semarang',
                'no_telepon' => '0240000001',
            ])
            ->assertRedirect(route('admin.master.penerbit.index'));

        $this->assertSame('Semarang', $penerbit->fresh()->kota);

        $this->actingAs($admin, 'petugas')
            ->post('/admin/master/penulis', [
                'nama_penulis' => 'Penulis Baru',
                'biografi' => 'Biografi penulis baru.',
            ])
            ->assertRedirect(route('admin.master.penulis.index'));

        $penulis = Penulis::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^AUT-\d{3}$/', $penulis->id_penulis);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/penerbit/'.$penerbit->id_penerbit)
            ->assertRedirect(route('admin.master.penerbit.index'));

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/penulis/'.$penulis->id_penulis)
            ->assertRedirect(route('admin.master.penulis.index'));

        $this->assertDatabaseMissing('penerbit', ['id_penerbit' => $penerbit->id_penerbit]);
        $this->assertDatabaseMissing('penulis', ['id_penulis' => $penulis->id_penulis]);
    }

    public function test_admin_can_manage_master_shelves(): void
    {
        $admin = $this->makePetugas();

        $this->actingAs($admin, 'petugas')
            ->post('/admin/master/rak', [
                'kode_rak' => 'RAK-A-01',
                'nama_ruangan' => 'Ruang Referensi',
                'lantai' => 'Lantai 2',
                'baris' => 'Baris C',
            ])
            ->assertRedirect(route('admin.master.rak.index'));

        $rak = LokasiRak::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^RAK-\d{3}$/', $rak->id_rak);

        $this->actingAs($admin, 'petugas')
            ->put('/admin/master/rak/'.$rak->id_rak, [
                'kode_rak' => 'RAK-A-02',
                'nama_ruangan' => 'Ruang Referensi Baru',
                'lantai' => 'Lantai 3',
                'baris' => 'Baris D',
            ])
            ->assertRedirect(route('admin.master.rak.index'));

        $this->assertSame('RAK-A-02', $rak->fresh()->kode_rak);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/rak/'.$rak->id_rak)
            ->assertRedirect(route('admin.master.rak.index'));

        $this->assertDatabaseMissing('lokasi_rak', ['id_rak' => $rak->id_rak]);
    }

    public function test_master_data_cannot_be_deleted_when_used_by_a_book(): void
    {
        $admin = $this->makePetugas();
        [$kategori, $penerbit, $rak, $penulis] = $this->makeReferenceData();

        $buku = Buku::create([
            'id_buku' => 'BK-000001',
            'judul_buku' => 'Buku dengan Master Data',
            'jumlah_total' => 1,
            'stok_tersedia' => 1,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ]);
        $buku->penulis()->sync([$penulis->id_penulis]);

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/kategori/'.$kategori->id_kategori)
            ->assertRedirect(route('admin.master.kategori.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/penerbit/'.$penerbit->id_penerbit)
            ->assertRedirect(route('admin.master.penerbit.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/penulis/'.$penulis->id_penulis)
            ->assertRedirect(route('admin.master.penulis.index'))
            ->assertSessionHas('error');

        $this->actingAs($admin, 'petugas')
            ->delete('/admin/master/rak/'.$rak->id_rak)
            ->assertRedirect(route('admin.master.rak.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('kategori', ['id_kategori' => $kategori->id_kategori]);
        $this->assertDatabaseHas('penerbit', ['id_penerbit' => $penerbit->id_penerbit]);
        $this->assertDatabaseHas('penulis', ['id_penulis' => $penulis->id_penulis]);
        $this->assertDatabaseHas('lokasi_rak', ['id_rak' => $rak->id_rak]);
    }

    public function test_master_data_pages_can_be_rendered_for_admin(): void
    {
        $admin = $this->makePetugas();
        [$kategori, $penerbit, $rak, $penulis] = $this->makeReferenceData();

        $records = [
            'kategori' => $kategori,
            'penerbit' => $penerbit,
            'penulis' => $penulis,
            'rak' => $rak,
        ];

        foreach ($records as $type => $record) {
            foreach (['', '/create', '/'.$record->getKey().'/edit'] as $suffix) {
                $this->actingAs($admin, 'petugas')
                    ->get('/admin/master/'.$type.$suffix)
                    ->assertOk();
            }
        }
    }

    public function test_petugas_cannot_access_removed_master_data_routes(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');

        foreach (['/petugas/master/kategori', '/petugas/master/penerbit', '/petugas/master/penulis', '/petugas/master/rak'] as $url) {
            $this->actingAs($petugas, 'petugas')
                ->get($url)
                ->assertNotFound();
        }
    }

    public function test_non_admin_cannot_access_admin_master_data_routes(): void
    {
        $petugas = $this->makePetugas('petugas', 'Petugas');

        foreach (['/admin/master/kategori', '/admin/master/penerbit', '/admin/master/penulis', '/admin/master/rak'] as $url) {
            $this->actingAs($petugas, 'petugas')
                ->get($url)
                ->assertForbidden();
        }

        $this->actingAs($petugas, 'petugas')
            ->post('/admin/master/kategori', ['nama_kategori' => 'Ditolak'])
            ->assertForbidden();
    }
}
