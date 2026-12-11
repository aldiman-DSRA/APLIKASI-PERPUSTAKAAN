<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Anggota;
use App\Services\ReservationService;
use App\Support\IdGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

trait ManagesAnggota
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Anggota::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->whereLike('id_anggota', '%'.$search.'%')
                        ->orWhereLike('nim_nidn', '%'.$search.'%')
                        ->orWhereLike('nama_lengkap', '%'.$search.'%')
                        ->orWhereLike('email', '%'.$search.'%');
                });
            })
            ->orderBy('nama_lengkap')
            ->paginate(12)
            ->withQueryString();

        return view('crud.anggota-index', [
            'items' => $items,
            'search' => $search,
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'indexRouteName' => $this->routePrefix.'.index',
            'pageTitle' => 'Data Anggota',
            'breadcrumb' => 'Data Anggota',
            'eyebrow' => $this->eyebrow,
        ]);
    }

    public function create(): View
    {
        return $this->form(new Anggota, 'Tambah Anggota', 'Daftarkan anggota perpustakaan baru.', 'store', 'POST', 'Simpan Anggota');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAnggota($request);

        $data = $validated;
        unset($data['password'], $data['foto']);

        $data['id_anggota'] = IdGenerator::next('anggota', 'id_anggota', 'AGT-'.now()->year.'-', 4);
        $data['password_hash'] = $validated['password'];
        $data['status_aktif'] = $request->boolean('status_aktif');
        $data['foto'] = $request->hasFile('foto')
            ? $request->file('foto')->store('anggota', 'public')
            : null;

        Anggota::create($data);

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Anggota berhasil ditambahkan.');
    }

    public function edit(Anggota $anggota): View
    {
        return $this->form($anggota, 'Ubah Anggota', 'Perbarui profil dan status anggota.', 'update', 'PUT', 'Simpan Perubahan');
    }

    public function update(Request $request, Anggota $anggota): RedirectResponse
    {
        $validated = $this->validateAnggota($request, $anggota);

        $data = $validated;
        unset($data['password'], $data['foto']);

        $data['status_aktif'] = $request->boolean('status_aktif');

        if (! empty($validated['password'])) {
            $data['password_hash'] = $validated['password'];
        }

        if ($request->hasFile('foto')) {
            if ($anggota->foto !== null && Storage::disk('public')->exists($anggota->foto)) {
                Storage::disk('public')->delete($anggota->foto);
            }

            $data['foto'] = $request->file('foto')->store('anggota', 'public');
        }

        $anggota->update($data);

        if (! $anggota->status_aktif) {
            app(ReservationService::class)->cancelForInactiveMember($anggota);
        }

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota): RedirectResponse
    {
        $dipakai = DB::table('peminjaman')
            ->where('id_anggota', $anggota->id_anggota)
            ->exists();

        if ($dipakai) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', 'Anggota tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
        }

        try {
            if ($anggota->foto !== null && Storage::disk('public')->exists($anggota->foto)) {
                Storage::disk('public')->delete($anggota->foto);
            }

            $anggota->delete();
        } catch (QueryException) {
            return redirect()
                ->route($this->routePrefix.'.index')
                ->with('error', 'Anggota tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        return redirect()
            ->route($this->routePrefix.'.index')
            ->with('status', 'Anggota berhasil dihapus.');
    }

    private function validateAnggota(Request $request, ?Anggota $anggota = null): array
    {
        $ignore = $anggota?->getKey();

        $request->merge([
            'nim_nidn' => trim((string) $request->input('nim_nidn')),
            'email' => $request->filled('email')
                ? Str::lower(trim((string) $request->input('email')))
                : null,
        ]);

        return $request->validate([
            'nim_nidn' => [
                'required',
                'string',
                'max:20',
                Rule::unique('anggota', 'nim_nidn')->ignore($ignore, 'id_anggota'),
            ],
            'nama_lengkap' => ['required', 'string', 'max:100'],
            'password' => [$anggota === null ? 'required' : 'nullable', 'string', 'min:8'],
            'jenis_anggota' => ['required', Rule::in(['Mahasiswa', 'Dosen', 'Tendik'])],
            'program_studi' => ['nullable', 'string', 'max:50'],
            'fakultas' => ['nullable', 'string', 'max:50'],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('anggota', 'email')->ignore($ignore, 'id_anggota'),
            ],
            'no_telepon' => ['nullable', 'string', 'max:15'],
            'status_aktif' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    private function form(Anggota $anggota, string $title, string $subtitle, string $action, string $method, string $submitLabel): View
    {
        return view('crud.anggota-form', [
            'anggota' => $anggota,
            'layout' => $this->layout,
            'routePrefix' => $this->routePrefix,
            'pageTitle' => $title,
            'breadcrumb' => 'Data Anggota',
            'eyebrow' => $this->eyebrow,
            'title' => $title,
            'subtitle' => $subtitle,
            'action' => route($this->routePrefix.'.'.$action, $action === 'update' ? $anggota : []),
            'cancelUrl' => route($this->routePrefix.'.index'),
            'method' => $method,
            'submitLabel' => $submitLabel,
        ]);
    }
}
