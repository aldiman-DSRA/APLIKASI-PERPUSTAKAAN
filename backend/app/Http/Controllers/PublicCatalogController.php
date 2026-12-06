<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Kategori;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicCatalogController extends Controller
{
    /**
     * Halaman katalog daring (OPAC) yang dapat diakses tanpa login.
     */
    public function index(Request $request, ReservationService $reservations): View
    {
        $reservations->expireDue();

        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $ketersediaan = trim((string) $request->query('ketersediaan', ''));
        $urut = trim((string) $request->query('urut', 'judul'));

        $query = Buku::query()
            ->with(['kategori', 'penerbit', 'rak', 'penulis'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($nested) use ($q) {
                    $nested->where('judul_buku', 'like', '%'.$q.'%')
                        ->orWhere('isbn', 'like', '%'.$q.'%')
                        ->orWhereHas('penulis', fn ($p) => $p->where('nama_penulis', 'like', '%'.$q.'%'))
                        ->orWhereHas('penerbit', fn ($p) => $p->where('nama_penerbit', 'like', '%'.$q.'%'))
                        ->orWhereHas('kategori', fn ($k) => $k->where('nama_kategori', 'like', '%'.$q.'%'));
                });
            })
            ->when($kategori !== '', fn ($query) => $query->where('id_kategori', $kategori))
            ->when($ketersediaan === 'tersedia', fn ($query) => $query->where('stok_tersedia', '>', 0))
            ->when($ketersediaan === 'habis', fn ($query) => $query->where('stok_tersedia', '<=', 0));

        match ($urut) {
            'terbaru' => $query->orderByDesc('tahun_terbit')->orderBy('judul_buku'),
            'stok' => $query->orderByDesc('stok_tersedia')->orderBy('judul_buku'),
            default => $query->orderBy('judul_buku'),
        };

        $buku = $query->paginate(12)->withQueryString();

        return view('opac.index', [
            'buku' => $buku,
            'categories' => Kategori::query()->orderBy('nama_kategori')->get(),
            'kategoriTeratas' => Kategori::query()
                ->has('buku')
                ->withCount('buku')
                ->orderByDesc('buku_count')
                ->orderBy('nama_kategori')
                ->limit(6)
                ->get(),
            'q' => $q,
            'kategori' => $kategori,
            'ketersediaan' => $ketersediaan,
            'urut' => in_array($urut, ['judul', 'terbaru', 'stok'], true) ? $urut : 'judul',
            'stats' => [
                'judul' => Buku::query()->count(),
                'eksemplar' => (int) Buku::query()->sum('jumlah_total'),
                'tersedia' => (int) Buku::query()->sum('stok_tersedia'),
            ],
        ]);
    }

    /**
     * Detail satu judul buku beserta ketersediaan dan rekomendasi terkait.
     */
    public function show(string $buku, ReservationService $reservations): View
    {
        $reservations->expireDue();

        $item = Buku::with(['kategori', 'penerbit', 'rak', 'penulis'])->findOrFail($buku);

        $terkait = Buku::query()
            ->with(['kategori', 'penerbit', 'penulis'])
            ->where('id_buku', '!=', $item->id_buku)
            ->when($item->id_kategori, fn ($query) => $query->where('id_kategori', $item->id_kategori))
            ->orderBy('judul_buku')
            ->limit(4)
            ->get();

        return view('opac.show', [
            'item' => $item,
            'terkait' => $terkait,
        ]);
    }
}
