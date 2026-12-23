<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\LokasiRak;
use App\Models\Penerbit;
use App\Models\Penulis;
use App\Services\ReservationService;
use App\Support\IdGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

trait ManagesBuku
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Buku::query()
            ->with(['kategori', 'penerbit', 'rak', 'penulis'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->whereLike('judul_buku', '%'.$search.'%')
                        ->orWhereLike('isbn', '%'.$search.'%')
                        ->orWhereLike('id_buku', '%'.$search.'%');
                });
            })
            ->orderBy('judul_buku')
            ->paginate(12)
            ->withQueryString();

        return view('crud.buku-index', [
            'items' => $items,
            'search' => $search,
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'indexRouteName' => $this->routePrefix.'.index',
            'pageTitle' => 'Data Buku',
            'breadcrumb' => 'Data Buku',
            'eyebrow' => $this->eyebrow,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Buku, 'Tambah Buku', 'Lengkapi data koleksi yang akan ditambahkan.', 'store', 'POST', 'Simpan Buku');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBuku($request);
        $penulis = $validated['penulis'] ?? [];
        unset($validated['penulis']);

        DB::transaction(function () use ($validated, $penulis) {
            $validated['id_buku'] = IdGenerator::next('buku', 'id_buku', 'BK-', 6);

            $buku = Buku::create($validated);
            $buku->penulis()->sync($penulis);
        });

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Buku berhasil ditambahkan.');
    }

    public function edit(Buku $buku): View
    {
        $buku->load('penulis');

        return $this->form($buku, 'Ubah Buku', 'Perbarui informasi koleksi perpustakaan.', 'update', 'PUT', 'Simpan Perubahan');
    }

    public function update(Request $request, Buku $buku): RedirectResponse
    {
        $validated = $this->validateBuku($request);
        $penulis = $validated['penulis'] ?? [];
        unset($validated['penulis']);

        DB::transaction(function () use ($buku, $validated, $penulis) {
            $buku->update($validated);
            $buku->penulis()->sync($penulis);
        });

        app(ReservationService::class)->syncBook($buku->id_buku);

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Buku berhasil diperbarui.');
    }

    public function destroy(Buku $buku): RedirectResponse
    {
        $dipakai = DB::table('detail_peminjaman')
            ->where('id_buku', $buku->id_buku)
            ->exists();

        if ($dipakai) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', 'Buku tidak dapat dihapus karena sudah memiliki riwayat peminjaman.');
        }

        $direservasi = DB::table('reservasi')
            ->where('id_buku', $buku->id_buku)
            ->whereIn('status_reservasi', ReservationService::ACTIVE_STATUSES)
            ->exists();

        if ($direservasi) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', 'Buku tidak dapat dihapus karena masih memiliki reservasi aktif.');
        }

        try {
            $buku->delete();
        } catch (QueryException) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', 'Buku tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Buku berhasil dihapus.');
    }

    private function validateBuku(Request $request): array
    {
        $validated = $request->validate([
            'isbn' => ['nullable', 'string', 'max:20'],
            'cover_url' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'judul_buku' => ['required', 'string', 'max:200'],
            'tahun_terbit' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'harga_satuan' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'jumlah_total' => ['required', 'integer', 'min:0', 'max:100000'],
            'stok_tersedia' => ['required', 'integer', 'min:0', 'max:100000', 'lte:jumlah_total'],
            'id_kategori' => ['required', 'string', 'exists:kategori,id_kategori'],
            'id_penerbit' => ['required', 'string', 'exists:penerbit,id_penerbit'],
            'id_rak' => ['required', 'string', 'exists:lokasi_rak,id_rak'],
            'penulis' => ['nullable', 'array'],
            'penulis.*' => ['string', 'exists:penulis,id_penulis'],
        ]);

        $coverUrl = trim((string) ($validated['cover_url'] ?? ''));
        $validated['cover_url'] = $coverUrl !== '' ? $coverUrl : null;

        return $validated;
    }

    private function form(Buku $buku, string $title, string $subtitle, string $action, string $method, string $submitLabel): View
    {
        return view('crud.buku-form', [
            'buku' => $buku,
            'kategoris' => Kategori::orderBy('nama_kategori')->get(),
            'penerbitList' => Penerbit::orderBy('nama_penerbit')->get(),
            'rakList' => LokasiRak::orderBy('kode_rak')->get(),
            'penulisList' => Penulis::orderBy('nama_penulis')->get(),
            'selectedPenulis' => old('penulis', $buku->exists ? $buku->penulis->pluck('id_penulis')->all() : []),
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'pageTitle' => $title,
            'breadcrumb' => 'Data Buku',
            'eyebrow' => $this->eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'action' => route($this->routePrefix.'.'.$action, $action === 'update' ? $buku : []),
            'cancelUrl' => route($this->routePrefix.'.index'),
            'method' => $method,
            'submitLabel' => $submitLabel,
        ]);
    }
}
