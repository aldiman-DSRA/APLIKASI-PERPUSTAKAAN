<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(): View
    {
        $pending = Anggota::query()
            ->where('status_aktif', false)
            ->orderByDesc('id_anggota')
            ->get();

        $approved30 = Anggota::query()->where('status_aktif', true)->count();
        $totalAktif = $approved30;

        return view('admin.pengajuan', [
            'pending' => $pending,
            'totalAktif' => $totalAktif,
        ]);
    }

    public function approve(Anggota $anggota): RedirectResponse
    {
        if (! $anggota->status_aktif) {
            $anggota->update(['status_aktif' => true]);
        }

        return back()->with('status', 'Anggota '.$anggota->nama_lengkap.' berhasil di-ACC.');
    }

    public function reject(Anggota $anggota): RedirectResponse
    {
        if ($anggota->status_aktif) {
            return back()->with('error', 'Anggota aktif tidak dapat ditolak.');
        }
        $nama = $anggota->nama_lengkap;
        $anggota->delete();

        return back()->with('status', 'Pengajuan '.$nama.' ditolak dan dihapus.');
    }
}
