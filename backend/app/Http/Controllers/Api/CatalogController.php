<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Buku;
use App\Models\Kategori;
use App\Services\ReservationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request, ReservationService $reservations): JsonResponse
    {
        $reservations->expireDue();
        $search = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $items = Buku::query()
            ->with(['kategori', 'penerbit', 'rak', 'penulis'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->whereLike('judul_buku', '%'.$search.'%')
                        ->orWhereLike('isbn', '%'.$search.'%')
                        ->orWhereHas('penulis', fn ($q) => $q->whereLike('nama_penulis', '%'.$search.'%'))
                        ->orWhereHas('kategori', fn ($q) => $q->whereLike('nama_kategori', '%'.$search.'%'));
                });
            })
            ->when($kategori !== '', fn ($q) => $q->where('id_kategori', $kategori))
            ->orderBy('judul_buku')
            ->paginate(12);

        return response()->json([
            'data' => $items->getCollection()->map(fn (Buku $b) => $this->book($b))->values(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
            'categories' => Kategori::orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
        ]);
    }

    public function show(string $id, ReservationService $reservations): JsonResponse
    {
        $reservations->expireDue();
        $buku = Buku::with(['kategori', 'penerbit', 'rak', 'penulis'])->findOrFail($id);

        return response()->json(['data' => $this->book($buku)]);
    }

    private function book(Buku $b): array
    {
        return [
            'id_buku' => $b->id_buku,
            'isbn' => $b->isbn,
            'cover_url' => $b->coverImageUrl(),
            'judul_buku' => $b->judul_buku,
            'tahun_terbit' => $b->tahun_terbit,
            'jumlah_total' => $b->jumlah_total,
            'stok_tersedia' => $b->stok_tersedia,
            'kategori' => $b->kategori?->nama_kategori,
            'id_kategori' => $b->id_kategori,
            'penerbit' => $b->penerbit?->nama_penerbit,
            'rak' => $b->rak?->kode_rak,
            'lokasi_rak' => $b->rak ? trim(($b->rak->nama_ruangan ?? '').' '.($b->rak->lantai ?? '')) : null,
            'penulis' => $b->penulis->pluck('nama_penulis')->values(),
        ];
    }
}
