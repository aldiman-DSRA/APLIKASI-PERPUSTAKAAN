<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\LogAktivitas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PengajuanController extends Controller
{
    public function index(): View
    {
        $pending = Anggota::query()
            ->where('status_aktif', false)
            ->orderByDesc('id_anggota')
            ->get();

        $totalAktif = Anggota::query()->where('status_aktif', true)->count();

        return view('admin.pengajuan', [
            'pending' => $pending,
            'totalAktif' => $totalAktif,
        ]);
    }

    public function approve(Anggota $anggota): RedirectResponse
    {
        if (! $anggota->status_aktif) {
            $anggota->update(['status_aktif' => true]);

            $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
            LogAktivitas::catat(
                'keanggotaan',
                'Pengajuan anggota disetujui',
                $pelaku.' menyetujui pengajuan anggota '.$anggota->nama_lengkap.' ('.$anggota->nim_nidn.').',
                $pelaku,
                $anggota->id_anggota,
            );
        }

        return back()->with('status', 'Anggota '.$anggota->nama_lengkap.' berhasil di-ACC.');
    }

    public function reject(Anggota $anggota): RedirectResponse
    {
        if ($anggota->status_aktif) {
            return back()->with('error', 'Anggota aktif tidak dapat ditolak.');
        }

        $hasHistory = DB::table('peminjaman')
            ->where('id_anggota', $anggota->id_anggota)
            ->exists()
            || DB::table('reservasi')
                ->where('id_anggota', $anggota->id_anggota)
                ->exists();

        if ($hasHistory) {
            return back()->with('error', 'Akun '.$anggota->nama_lengkap.' tidak dapat dihapus karena sudah memiliki riwayat transaksi atau reservasi.');
        }

        $nama = $anggota->nama_lengkap;
        $nim = $anggota->nim_nidn;
        $idAnggota = $anggota->id_anggota;
        $foto = $anggota->foto;

        $anggota->delete();

        if ($foto !== null && ! str_starts_with($foto, 'http://') && ! str_starts_with($foto, 'https://') && Storage::disk('public')->exists($foto)) {
            Storage::disk('public')->delete($foto);
        }

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'keanggotaan',
            'Pengajuan anggota ditolak',
            $pelaku.' menolak dan menghapus pengajuan '.$nama.' ('.$nim.').',
            $pelaku,
            $idAnggota,
        );

        return back()->with('status', 'Pengajuan '.$nama.' ditolak dan dihapus.');
    }
}
