<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;

class LibrarySettings
{
    public const DEFAULTS = [
        'durasi_pinjam_reguler' => '7',
        'maksimal_buku_per_anggota' => '3',
        'batas_perpanjangan' => '1',
        'toleransi_drop_box' => '1',
        'tarif_denda_per_hari' => '1000',
        'plafon_denda_maksimum' => '31000',
        'metode_pembayaran' => 'QRIS & Tunai',
        'denda_kerusakan' => '25000',
        'denda_kehilangan' => '50000',
        'batas_idle_sesi' => '30',
        'ip_whitelist' => '192.168.10.0/24',
        'two_factor_enabled' => '1',
        'force_logout_other_sessions' => '1',
        'limit_login_attempts' => '1',
        'nama_perpustakaan' => 'SiPustaka — Perpustakaan Universitas',
        'node_id' => 'cluster-pustaka-01',
        'zona_waktu' => 'UTC+7 (WIB)',
        'kontak_bantuan' => 'Ext. 3120 — Divisi IT',
        'maintenance_mode' => '0',
        'siakad_sync_auto' => '1',
        'spk_c1_bobot' => '35',
        'spk_c2_bobot' => '20',
        'spk_c3_bobot' => '15',
        'spk_c4_bobot' => '10',
        'spk_c5_bobot' => '20',
        'spk_periode_bulan' => '12',
    ];

    public static function all(): array
    {
        $stored = [];

        try {
            if (Schema::hasTable('pengaturan')) {
                $stored = Pengaturan::query()->pluck('nilai', 'kunci')->all();
            }
        } catch (QueryException) {
            $stored = [];
        }

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }

            Pengaturan::query()->updateOrCreate(
                ['kunci' => $key],
                ['nilai' => is_bool($value) ? ($value ? '1' : '0') : (string) $value],
            );
        }
    }

    public static function resetDefaults(): void
    {
        self::setMany(self::DEFAULTS);
    }

    public static function durasiPinjamReguler(): int
    {
        return max(1, min(30, (int) self::get('durasi_pinjam_reguler', 7)));
    }

    public static function maksimalBukuPerAnggota(): int
    {
        return max(1, min(10, (int) self::get('maksimal_buku_per_anggota', 3)));
    }

    public static function batasPerpanjangan(): int
    {
        return max(0, min(5, (int) self::get('batas_perpanjangan', 1)));
    }

    public static function toleransiDropBox(): int
    {
        return max(0, min(7, (int) self::get('toleransi_drop_box', 1)));
    }

    public static function tarifDendaPerHari(): float
    {
        return max(0.0, (float) self::get('tarif_denda_per_hari', 1000));
    }

    public static function plafonDendaMaksimum(): float
    {
        return max(0.0, (float) self::get('plafon_denda_maksimum', 31000));
    }

    public static function metodePembayaran(): string
    {
        return (string) self::get('metode_pembayaran', 'QRIS & Tunai');
    }

    public static function dendaKerusakan(): float
    {
        return max(0.0, (float) self::get('denda_kerusakan', 25000));
    }

    public static function dendaKehilangan(): float
    {
        return max(0.0, (float) self::get('denda_kehilangan', 50000));
    }

    public static function namaPerpustakaan(): string
    {
        return (string) self::get('nama_perpustakaan', 'SiPustaka — Perpustakaan Universitas');
    }

    public static function nodeId(): string
    {
        return (string) self::get('node_id', 'cluster-pustaka-01');
    }

    public static function zonaWaktu(): string
    {
        return (string) self::get('zona_waktu', 'UTC+7 (WIB)');
    }
}
