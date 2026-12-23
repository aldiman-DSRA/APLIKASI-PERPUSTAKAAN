<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\Petugas;
use App\Support\IdGenerator;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AkunController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $items = Petugas::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($nested) use ($search) {
                    $nested->whereLike('id_petugas', '%'.$search.'%')
                        ->orWhereLike('username', '%'.$search.'%')
                        ->orWhereLike('nama_petugas', '%'.$search.'%')
                        ->orWhereLike('peran', '%'.$search.'%');
                });
            })
            ->orderBy('nama_petugas')
            ->paginate(12)
            ->withQueryString();

        return view('crud.akun-index', [
            'items' => $items,
            'search' => $search,
            'layout' => 'admin.layouts.app',
            'routePrefix' => 'admin.akun',
            'indexRouteName' => 'admin.akun',
            'pageTitle' => 'Akun & Hak Akses',
            'breadcrumb' => 'Akun & Hak Akses',
            'eyebrow' => 'Admin Panel',
        ]);
    }

    public function create(): View
    {
        return $this->form(new Petugas, 'Tambah Akun', 'Buat kredensial staf baru beserta perannya.', 'store', 'POST', 'Simpan Akun');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);

        $validated = $request->validate([
            'username' => ['required', 'string', 'max:30', 'unique:petugas,username'],
            'nama_petugas' => ['required', 'string', 'max:100'],
            'peran' => ['required', Rule::in(['Admin', 'Petugas', 'Kepala'])],
            'no_telepon' => ['nullable', 'string', 'max:15'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $created = Petugas::create([
            'id_petugas' => IdGenerator::next('petugas', 'id_petugas', 'STF-', 3),
            'username' => $validated['username'],
            'nama_petugas' => $validated['nama_petugas'],
            'peran' => $validated['peran'],
            'no_telepon' => $validated['no_telepon'] ?? null,
            'password_hash' => Hash::make($validated['password']),
        ]);

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'akun',
            'Akun staf ditambahkan',
            $pelaku.' membuat akun '.$created->username.' dengan peran '.$created->peran.'.',
            $pelaku,
            $created->id_petugas,
        );

        return redirect()
            ->route('admin.akun')
            ->with('status', 'Akun staf berhasil ditambahkan.');
    }

    public function edit(Petugas $petugas): View
    {
        return $this->form($petugas, 'Ubah Akun', 'Perbarui kredensial dan hak akses staf.', 'update', 'PUT', 'Simpan Perubahan');
    }

    public function update(Request $request, Petugas $petugas): RedirectResponse
    {
        $request->merge([
            'username' => Str::lower(trim((string) $request->input('username'))),
        ]);

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'max:30',
                Rule::unique('petugas', 'username')->ignore($petugas->getKey(), 'id_petugas'),
            ],
            'nama_petugas' => ['required', 'string', 'max:100'],
            'peran' => ['required', Rule::in(['Admin', 'Petugas', 'Kepala'])],
            'no_telepon' => ['nullable', 'string', 'max:15'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($petugas->peran === 'Admin' && $validated['peran'] !== 'Admin' && $this->adminCount() <= 1) {
            return back()
                ->withErrors(['peran' => 'Minimal harus ada satu akun admin yang aktif.'])
                ->withInput();
        }

        if (auth('petugas')->id() === $petugas->id_petugas && $validated['peran'] !== 'Admin') {
            return back()
                ->withErrors(['peran' => 'Anda tidak dapat menurunkan peran akun sendiri.'])
                ->withInput();
        }

        $data = $validated;
        unset($data['password']);

        $oldRole = $petugas->peran;
        $passwordChanged = ! empty($validated['password']);

        if ($passwordChanged) {
            $data['password_hash'] = Hash::make($validated['password']);
        }

        $petugas->update($data);

        if ($passwordChanged && config('session.driver') === 'database') {
            try {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $petugas->id_petugas)
                    ->when(
                        auth('petugas')->id() === $petugas->id_petugas,
                        fn ($query) => $query->where('id', '!=', $request->session()->getId()),
                    )
                    ->delete();
            } catch (\Throwable) {
                // Abaikan jika tabel sessions belum tersedia pada lingkungan pengujian.
            }
        }

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        $changes = [];
        if ($oldRole !== $petugas->peran) {
            $changes[] = 'peran '.$oldRole.' -> '.$petugas->peran;
        }
        if ($passwordChanged) {
            $changes[] = 'password direset';
        }
        LogAktivitas::catat(
            'akun',
            'Akun staf diperbarui',
            $pelaku.' memperbarui akun '.$petugas->username.($changes !== [] ? ' ('.implode(', ', $changes).')' : '').'.',
            $pelaku,
            $petugas->id_petugas,
        );

        return redirect()
            ->route('admin.akun')
            ->with('status', 'Akun staf berhasil diperbarui.');
    }

    public function destroy(Petugas $petugas): RedirectResponse
    {
        if (auth('petugas')->id() === $petugas->id_petugas) {
            return redirect()
                ->route('admin.akun')
                ->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if ($petugas->peran === 'Admin' && $this->adminCount() <= 1) {
            return redirect()
                ->route('admin.akun')
                ->with('error', 'Minimal harus ada satu akun admin yang aktif.');
        }

        $dipakai = DB::table('peminjaman')
            ->where('id_petugas', $petugas->id_petugas)
            ->exists();

        if ($dipakai) {
            return redirect()
                ->route('admin.akun')
                ->with('error', 'Akun tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        }

        $deletedId = $petugas->id_petugas;
        $deletedUsername = $petugas->username;

        try {
            $petugas->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.akun')
                ->with('error', 'Akun tidak dapat dihapus karena masih terhubung dengan data lain.');
        }

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'akun',
            'Akun staf dihapus',
            $pelaku.' menghapus akun '.$deletedUsername.'.',
            $pelaku,
            $deletedId,
        );

        return redirect()
            ->route('admin.akun')
            ->with('status', 'Akun staf berhasil dihapus.');
    }

    private function adminCount(): int
    {
        return Petugas::query()->where('peran', 'Admin')->count();
    }

    private function form(Petugas $petugas, string $title, string $subtitle, string $action, string $method, string $submitLabel): View
    {
        return view('crud.akun-form', [
            'petugas' => $petugas,
            'layout' => 'admin.layouts.app',
            'routePrefix' => 'admin.akun',
            'pageTitle' => $title,
            'breadcrumb' => 'Akun & Hak Akses',
            'eyebrow' => 'Admin Panel',
            'title' => $title,
            'subtitle' => $subtitle,
            'action' => route('admin.akun.'.$action, $action === 'update' ? $petugas : []),
            'cancelUrl' => route('admin.akun'),
            'method' => $method,
            'submitLabel' => $submitLabel,
        ]);
    }
}
