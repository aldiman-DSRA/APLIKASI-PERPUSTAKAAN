<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Penerbit;
use App\Models\Penulis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OpacTest extends TestCase
{
    use RefreshDatabase;

    private int $sequence = 0;

    private function makeReference(): array
    {
        $this->sequence++;

        $kategori = Kategori::create([
            'id_kategori' => 'KAT-OPAC-'.$this->sequence,
            'nama_kategori' => 'Kategori OPAC '.$this->sequence,
            'deskripsi' => 'Kategori pengujian OPAC.',
        ]);

        $penerbit = Penerbit::create([
            'id_penerbit' => 'PUB-OPAC-'.$this->sequence,
            'nama_penerbit' => 'Penerbit OPAC '.$this->sequence,
            'kota' => 'Bandung',
            'no_telepon' => '022000000',
        ]);

        $rak = LokasiRak::create([
            'id_rak' => 'RAK-OPAC-'.$this->sequence,
            'kode_rak' => 'RAK-0'.$this->sequence,
            'nama_ruangan' => 'Ruang Baca',
            'lantai' => 'Lantai 2',
            'baris' => 'Baris A',
        ]);

        $penulis = Penulis::create([
            'id_penulis' => 'AUT-OPAC-'.$this->sequence,
            'nama_penulis' => 'Penulis OPAC '.$this->sequence,
            'biografi' => 'Penulis untuk pengujian OPAC.',
        ]);

        return [$kategori, $penerbit, $rak, $penulis];
    }

    private function makeBuku(string $judul, array $overrides = []): Buku
    {
        [$kategori, $penerbit, $rak, $penulis] = $this->makeReference();

        $buku = Buku::create(array_merge([
            'id_buku' => 'BK-OPAC-'.$this->sequence,
            'isbn' => '9780000000'.$this->sequence,
            'judul_buku' => $judul,
            'tahun_terbit' => 2025,
            'jumlah_total' => 5,
            'stok_tersedia' => 3,
            'id_kategori' => $kategori->id_kategori,
            'id_penerbit' => $penerbit->id_penerbit,
            'id_rak' => $rak->id_rak,
        ], $overrides));

        $buku->penulis()->attach($penulis->id_penulis);

        return $buku;
    }

    public function test_katalog_publik_dapat_diakses_tanpa_login(): void
    {
        $buku = $this->makeBuku('Buku Alpha Terbuka');

        $this->get('/')
            ->assertOk()
            ->assertSee('Katalog Daring')
            ->assertSee('Buku Alpha Terbuka');

        $this->get('/katalog')
            ->assertOk()
            ->assertSee('Buku Alpha Terbuka');

        $this->assertTrue($buku->stok_tersedia > 0);
    }

    public function test_pencarian_judul_menyaring_koleksi(): void
    {
        $this->makeBuku('Buku Alpha Unik');
        $this->makeBuku('Buku Beta Biasa');

        $this->get('/katalog?q=Alpha')
            ->assertOk()
            ->assertSee('Buku Alpha Unik')
            ->assertDontSee('Buku Beta Biasa');
    }

    public function test_pencarian_berdasarkan_penulis_dan_isbn(): void
    {
        $buku = $this->makeBuku('Buku Pencarian Khusus');

        $this->get('/katalog?q='.urlencode((string) $buku->isbn))
            ->assertOk()
            ->assertSee('Buku Pencarian Khusus');

        $this->get('/katalog?q='.urlencode('Penulis OPAC 1'))
            ->assertOk()
            ->assertSee('Buku Pencarian Khusus');
    }

    public function test_filter_ketersediaan_habis(): void
    {
        $this->makeBuku('Buku Masih Tersedia', ['stok_tersedia' => 2]);
        $this->makeBuku('Buku Sedang Habis', ['stok_tersedia' => 0]);

        $this->get('/katalog?ketersediaan=habis')
            ->assertOk()
            ->assertSee('Buku Sedang Habis')
            ->assertDontSee('Buku Masih Tersedia');

        $this->get('/katalog?ketersediaan=tersedia')
            ->assertOk()
            ->assertSee('Buku Masih Tersedia')
            ->assertDontSee('Buku Sedang Habis');
    }

    public function test_detail_buku_menampilkan_metadata_dan_lokasi(): void
    {
        $buku = $this->makeBuku('Buku Detail Lengkap');

        $this->get('/katalog/'.$buku->id_buku)
            ->assertOk()
            ->assertSee('Buku Detail Lengkap')
            ->assertSee($buku->isbn)
            ->assertSee('Penulis OPAC 1')
            ->assertSee('Penerbit OPAC 1')
            ->assertSee('RAK-01')
            ->assertSee('Ruang Baca')
            ->assertSee('Lantai 2');
    }

    public function test_detail_buku_menampilkan_status_habis(): void
    {
        $buku = $this->makeBuku('Buku Tanpa Stok', ['stok_tersedia' => 0]);

        $this->get('/katalog/'.$buku->id_buku)
            ->assertOk()
            ->assertSee('Sedang habis dipinjam');
    }

    public function test_detail_buku_yang_tidak_ada_mengembalikan_404(): void
    {
        $this->get('/katalog/BK-TIDAK-ADA')->assertNotFound();
    }
}
