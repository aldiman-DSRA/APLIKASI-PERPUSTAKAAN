<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Support\LibrarySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        $riwayat = LogAktivitas::query()
            ->where('kategori', 'pengaturan')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('admin.pengaturan', [
            'settings' => LibrarySettings::all(),
            'riwayat' => $riwayat,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'durasi_pinjam_reguler' => ['required', 'integer', 'min:1', 'max:30'],
            'maksimal_buku_per_anggota' => ['required', 'integer', 'min:1', 'max:10'],
            'batas_perpanjangan' => ['required', 'integer', 'min:0', 'max:5'],
            'toleransi_drop_box' => ['required', 'integer', 'min:0', 'max:7'],
            'tarif_denda_per_hari' => ['required', 'numeric', 'min:0'],
            'plafon_denda_maksimum' => ['required', 'numeric', 'min:0'],
            'metode_pembayaran' => ['required', Rule::in(['QRIS & Tunai', 'QRIS saja', 'Tunai saja', 'Transfer bank'])],
            'denda_kerusakan' => ['required', 'numeric', 'min:0'],
            'denda_kehilangan' => ['required', 'numeric', 'min:0'],
            'batas_idle_sesi' => ['required', 'integer', Rule::in([15, 30, 60, 120])],
            'ip_whitelist' => ['nullable', 'string', 'max:100'],
            'two_factor_enabled' => ['nullable', 'boolean'],
            'force_logout_other_sessions' => ['nullable', 'boolean'],
            'limit_login_attempts' => ['nullable', 'boolean'],
            'nama_perpustakaan' => ['required', 'string', 'max:120'],
            'node_id' => ['required', 'string', 'max:60'],
            'zona_waktu' => ['required', Rule::in(['UTC+7 (WIB)', 'UTC+8 (WITA)', 'UTC+9 (WIT)'])],
            'kontak_bantuan' => ['nullable', 'string', 'max:100'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'siakad_sync_auto' => ['nullable', 'boolean'],
        ]);

        $validated['two_factor_enabled'] = $request->boolean('two_factor_enabled') ? '1' : '0';
        $validated['force_logout_other_sessions'] = $request->boolean('force_logout_other_sessions') ? '1' : '0';
        $validated['limit_login_attempts'] = $request->boolean('limit_login_attempts') ? '1' : '0';
        $validated['maintenance_mode'] = $request->boolean('maintenance_mode') ? '1' : '0';
        $validated['siakad_sync_auto'] = $request->boolean('siakad_sync_auto') ? '1' : '0';
        $validated['ip_whitelist'] = (string) ($validated['ip_whitelist'] ?? '');
        $validated['kontak_bantuan'] = (string) ($validated['kontak_bantuan'] ?? '');

        LibrarySettings::setMany($validated);

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'pengaturan',
            'Konfigurasi sistem diperbarui',
            $pelaku.' memperbarui parameter sirkulasi (maks '.$validated['maksimal_buku_per_anggota'].' buku, durasi '.$validated['durasi_pinjam_reguler'].' hari, denda Rp'.number_format((float) $validated['tarif_denda_per_hari'], 0, ',', '.').'/hari).',
            $pelaku,
            'pengaturan',
        );

        return redirect()
            ->route('admin.pengaturan')
            ->with('status', 'Pengaturan sistem berhasil disimpan dan langsung berlaku.');
    }

    public function reset(): RedirectResponse
    {
        LibrarySettings::resetDefaults();

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'pengaturan',
            'Konfigurasi direset ke default',
            $pelaku.' mengembalikan seluruh parameter sistem ke nilai bawaan.',
            $pelaku,
            'pengaturan',
        );

        return redirect()
            ->route('admin.pengaturan')
            ->with('status', 'Pengaturan sistem berhasil dikembalikan ke nilai default.');
    }
}
