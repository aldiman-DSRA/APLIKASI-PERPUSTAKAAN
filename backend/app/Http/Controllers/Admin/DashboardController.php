<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\DetailPeminjaman;
use App\Models\LogAktivitas;
use App\Models\LokasiRak;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Support\LibrarySettings;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $totalAnggota = Anggota::query()->count();
        $anggotaAktifCount = Anggota::query()->where('status_aktif', true)->count();
        $pendingAnggotaCount = Anggota::query()->where('status_aktif', false)->count();

        $bukuDipinjamCount = DetailPeminjaman::query()
            ->whereDoesntHave('detailPengembalian')
            ->whereHas('peminjaman', function ($query) {
                $query->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian']);
            })
            ->count();

        $totalJudulBuku = Buku::query()->count();
        $totalEksemplar = (int) Buku::query()->sum('jumlah_total');
        $stokTersedia = (int) Buku::query()->sum('stok_tersedia');
        $totalRak = LokasiRak::query()->count();
        $persentaseDipinjam = $totalEksemplar > 0
            ? round(($bukuDipinjamCount / $totalEksemplar) * 100, 1)
            : 0.0;

        $dendaBelumLunas = (float) Denda::query()
            ->where('status_pembayaran', 'Belum Lunas')
            ->sum('total_denda');

        $kasHariIni = (float) Denda::query()
            ->where('status_pembayaran', 'Lunas')
            ->whereDate('tanggal_pembayaran', now()->toDateString())
            ->sum('total_denda');

        $dendaLunasTotal = (float) Denda::query()
            ->where('status_pembayaran', 'Lunas')
            ->sum('total_denda');

        $start = microtime(true);
        DB::select('SELECT 1');
        $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);

        $driver = DB::connection()->getDriverName();
        $dbLabel = match ($driver) {
            'mysql' => 'MySQL',
            'mariadb' => 'MariaDB',
            'sqlite' => 'SQLite',
            'pgsql' => 'PostgreSQL',
            default => strtoupper($driver),
        };

        $dbVersion = '-';
        try {
            if ($driver === 'mysql' || $driver === 'mariadb') {
                $row = DB::selectOne('SELECT VERSION() as v');
                $dbVersion = (string) ($row->v ?? '-');
            } elseif ($driver === 'pgsql') {
                $row = DB::selectOne('SHOW server_version');
                $dbVersion = (string) ($row->server_version ?? '-');
            } elseif ($driver === 'sqlite') {
                $row = DB::selectOne('SELECT sqlite_version() as v');
                $dbVersion = (string) ($row->v ?? '-');
            }
        } catch (\Throwable) {
            $dbVersion = '-';
        }

        $diskTotal = @disk_total_space(base_path()) ?: 0;
        $diskFree = @disk_free_space(base_path()) ?: 0;
        $diskUsed = max(0, $diskTotal - $diskFree);
        $diskUsedPercent = $diskTotal > 0 ? (int) round(($diskUsed / $diskTotal) * 100) : 0;
        $diskUsedGb = round($diskUsed / (1024 * 1024 * 1024), 1);
        $diskTotalGb = round($diskTotal / (1024 * 1024 * 1024), 1);

        $memoryUsageMb = round(memory_get_usage(true) / (1024 * 1024), 1);

        $backupDir = storage_path('app/backups');
        $lastBackupAt = null;
        if (is_dir($backupDir)) {
            $files = glob($backupDir.'/backup-sipustaka-*.sql') ?: [];
            if ($files !== []) {
                rsort($files);
                $lastBackupAt = date('d M Y H:i', filemtime($files[0]));
            }
        }

        $recentActivities = LogAktivitas::query()
            ->latest('id')
            ->limit(6)
            ->get()
            ->map(fn (LogAktivitas $log) => [
                'kategori' => $log->kategori,
                'judul' => $log->judul,
                'deskripsi' => $log->deskripsi ?: ($log->objek ?? '-'),
                'waktu' => $log->created_at ? $log->created_at->diffForHumans() : 'Baru saja',
            ]);

        if ($recentActivities->isEmpty()) {
            $fallback = collect();

            foreach (Peminjaman::query()->with('anggota')->orderByDesc('tanggal_pinjam')->orderByDesc('id_peminjaman')->limit(3)->get() as $p) {
                $fallback->push([
                    'kategori' => 'sirkulasi',
                    'judul' => 'Peminjaman '.$p->id_peminjaman.' ('.$p->status_peminjaman.')',
                    'deskripsi' => ($p->anggota?->nama_lengkap ?? 'Anggota').' • Jatuh tempo '.$p->tanggal_jatuh_tempo->format('d M Y'),
                    'waktu' => $p->tanggal_pinjam->format('d M Y'),
                ]);
            }

            foreach (Pengembalian::query()->with('peminjaman.anggota')->orderByDesc('tanggal_kembali')->orderByDesc('id_pengembalian')->limit(2)->get() as $k) {
                $fallback->push([
                    'kategori' => 'sirkulasi',
                    'judul' => 'Pengembalian '.$k->id_pengembalian,
                    'deskripsi' => ($k->peminjaman?->anggota?->nama_lengkap ?? 'Anggota').' mengembalikan koleksi.',
                    'waktu' => $k->tanggal_kembali->format('d M Y'),
                ]);
            }

            $recentActivities = $fallback;
        }

        return view('admin.dashboard', [
            'totalAnggota' => $totalAnggota,
            'anggotaAktifCount' => $anggotaAktifCount,
            'pendingAnggotaCount' => $pendingAnggotaCount,
            'bukuDipinjamCount' => $bukuDipinjamCount,
            'totalJudulBuku' => $totalJudulBuku,
            'totalEksemplar' => $totalEksemplar,
            'stokTersedia' => $stokTersedia,
            'totalRak' => $totalRak,
            'persentaseDipinjam' => $persentaseDipinjam,
            'dendaBelumLunas' => $dendaBelumLunas,
            'kasHariIni' => $kasHariIni,
            'dendaLunasTotal' => $dendaLunasTotal,
            'dbLabel' => $dbLabel,
            'dbVersion' => $dbVersion,
            'dbLatencyMs' => $dbLatencyMs,
            'diskUsedPercent' => $diskUsedPercent,
            'diskUsedGb' => $diskUsedGb,
            'diskTotalGb' => $diskTotalGb,
            'memoryUsageMb' => $memoryUsageMb,
            'phpVersion' => PHP_VERSION,
            'laravelVersion' => app()->version(),
            'lastBackupAt' => $lastBackupAt,
            'settings' => LibrarySettings::all(),
            'recentActivities' => $recentActivities,
        ]);
    }
}
