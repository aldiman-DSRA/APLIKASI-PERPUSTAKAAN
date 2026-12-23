<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Denda;
use App\Models\LogAktivitas;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Support\CsvSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $periode = trim((string) $request->query('periode', 'bulan-ini'));

        $unduhanBulanIni = LogAktivitas::query()
            ->where('kategori', 'laporan')
            ->whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $backupFiles = $this->listBackups();
        $lastBackup = $backupFiles[0] ?? null;
        $totalBackupBytes = array_sum(array_column($backupFiles, 'bytes'));

        $auditLogs = LogAktivitas::query()
            ->whereIn('kategori', ['laporan', 'backup', 'pengaturan', 'sirkulasi'])
            ->latest('id')
            ->limit(15)
            ->get();

        $lastByType = LogAktivitas::query()
            ->where('kategori', 'laporan')
            ->latest('id')
            ->get()
            ->groupBy('objek');

        $catalog = collect([
            [
                'jenis' => 'sirkulasi',
                'judul' => 'Laporan Sirkulasi',
                'deskripsi' => 'Peminjaman, pengembalian, dan perpanjangan.',
                'warna' => 'primary',
                'default_format' => 'csv',
            ],
            [
                'jenis' => 'keterlambatan',
                'judul' => 'Laporan Keterlambatan & Denda',
                'deskripsi' => 'Daftar tunggakan, kerusakan, kehilangan, dan status pelunasan.',
                'warna' => 'accent',
                'default_format' => 'pdf',
            ],
            [
                'jenis' => 'keanggotaan',
                'judul' => 'Laporan Keanggotaan',
                'deskripsi' => 'Data sivitas terdaftar, program studi, dan status keaktifan.',
                'warna' => 'info',
                'default_format' => 'csv',
            ],
            [
                'jenis' => 'koleksi',
                'judul' => 'Laporan Koleksi',
                'deskripsi' => 'Inventaris judul buku, total eksemplar, dan stok tersedia.',
                'warna' => 'purple',
                'default_format' => 'pdf',
            ],
            [
                'jenis' => 'kinerja',
                'judul' => 'Laporan Kinerja',
                'deskripsi' => 'Ringkasan indikator layanan sirkulasi dan kas denda.',
                'warna' => 'primary',
                'default_format' => 'pdf',
            ],
            [
                'jenis' => 'audit',
                'judul' => 'Laporan Audit',
                'deskripsi' => 'Jejak aktivitas administrator, petugas, dan perubahan sistem.',
                'warna' => 'info',
                'default_format' => 'csv',
            ],
        ])->map(function (array $item) use ($lastByType) {
            $latest = $lastByType->get($item['jenis'])?->first();
            $item['terakhir'] = $latest?->created_at ? $latest->created_at->format('d M Y') : 'Belum pernah';

            return $item;
        })->when($q !== '', function ($collection) use ($q) {
            $needle = mb_strtolower($q);

            return $collection->filter(fn (array $item) => str_contains(mb_strtolower($item['judul'].' '.$item['deskripsi']), $needle));
        })->values();

        return view('admin.laporan', [
            'q' => $q,
            'periode' => $periode,
            'unduhanBulanIni' => $unduhanBulanIni,
            'backupFiles' => $backupFiles,
            'lastBackup' => $lastBackup,
            'totalBackupSizeLabel' => $this->formatBytes($totalBackupBytes),
            'auditLogs' => $auditLogs,
            'catalog' => $catalog,
        ]);
    }

    public function export(Request $request, string $jenis): StreamedResponse|View
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        if (! in_array($format, ['csv', 'pdf'], true)) {
            $format = 'csv';
        }

        $periode = trim((string) $request->query('periode', 'bulan-ini'));
        [$startDate, $endDate, $periodeLabel] = $this->resolvePeriod($periode);

        $data = match ($jenis) {
            'sirkulasi' => $this->reportSirkulasi($startDate, $endDate),
            'keterlambatan' => $this->reportKeterlambatan($startDate, $endDate),
            'keanggotaan' => $this->reportKeanggotaan(),
            'koleksi' => $this->reportKoleksi(),
            'kinerja' => $this->reportKinerja($startDate, $endDate),
            'audit' => $this->reportAudit($startDate, $endDate),
            default => abort(404),
        };

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'laporan',
            'Unduh '.$data['title'].' ('.strtoupper($format).')',
            $pelaku.' mengekspor '.$data['title'].' periode '.$periodeLabel.'.',
            $pelaku,
            $jenis,
        );

        if ($format === 'pdf') {
            return view('admin.laporan-print', [
                'title' => $data['title'],
                'periodeLabel' => $periodeLabel,
                'headers' => $data['headers'],
                'rows' => $data['rows'],
                'generatedAt' => now()->format('d M Y H:i'),
                'generatedBy' => $pelaku,
            ]);
        }

        $filename = 'laporan-'.$jenis.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, CsvSanitizer::row($data['headers']));

            foreach ($data['rows'] as $row) {
                fputcsv($handle, CsvSanitizer::row($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function backup(): RedirectResponse
    {
        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $filename = 'backup-sipustaka-'.now()->format('Ymd-His').'.sql';
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $tables = [
            'pengaturan',
            'petugas',
            'anggota',
            'kategori',
            'penerbit',
            'penulis',
            'lokasi_rak',
            'buku',
            'buku_penulis',
            'peminjaman',
            'detail_peminjaman',
            'pengembalian',
            'detail_pengembalian',
            'denda',
            'reservasi',
            'log_aktivitas',
            'dashboard_snapshots',
            'app_releases',
            'id_sequences',
        ];

        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        // PostgreSQL memakai tanda kutip ganda; MySQL/MariaDB/SQLite memakai backtick.
        $quoteIdentifier = function (string $identifier) use ($driver): string {
            $quote = $driver === 'pgsql' ? '"' : '`';

            return $quote.str_replace($quote, $quote.$quote, $identifier).$quote;
        };

        $handle = fopen($path, 'wb');
        if ($handle === false) {
            return redirect()
                ->route('admin.laporan')
                ->with('error', 'Gagal membuat file backup database.');
        }

        try {
            fwrite($handle, "-- SiPustaka Database Backup\n");
            fwrite($handle, '-- Generated at: '.now()->toIso8601String()."\n");
            fwrite($handle, '-- Driver: '.$driver."\n\n");

            foreach ($tables as $table) {
                try {
                    $rowCount = DB::table($table)->count();
                } catch (\Throwable) {
                    continue;
                }

                if ($rowCount === 0) {
                    continue;
                }

                fwrite($handle, "-- Table: {$table} ({$rowCount} rows)\n");

                foreach (DB::table($table)->cursor() as $row) {
                    $arr = (array) $row;
                    $cols = implode(', ', array_map($quoteIdentifier, array_keys($arr)));
                    $vals = implode(', ', array_map(function ($v) use ($pdo, $driver) {
                        if ($v === null) {
                            return 'NULL';
                        }
                        if (is_bool($v)) {
                            return $driver === 'pgsql'
                                ? ($v ? 'TRUE' : 'FALSE')
                                : ($v ? '1' : '0');
                        }
                        if (is_int($v) || is_float($v)) {
                            return (string) $v;
                        }

                        return $pdo->quote((string) $v);
                    }, array_values($arr)));

                    fwrite($handle, 'INSERT INTO '.$quoteIdentifier($table)." ({$cols}) VALUES ({$vals});\n");
                }

                fwrite($handle, "\n");
            }
        } finally {
            fclose($handle);
        }
        $sizeLabel = $this->formatBytes((int) File::size($path));

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'backup',
            'Backup database manual',
            'Snapshot basis data berhasil dibuat ('.$filename.', '.$sizeLabel.').',
            $pelaku,
            $filename,
        );

        return redirect()
            ->route('admin.laporan')
            ->with('status', 'Backup database berhasil dibuat: '.$filename.' ('.$sizeLabel.').');
    }

    public function downloadBackup(string $filename): BinaryFileResponse
    {
        if (! preg_match('/^backup-sipustaka-\d{8}-\d{6}\.sql$/', $filename)) {
            abort(404);
        }

        $path = storage_path('app/backups/'.$filename);
        if (! is_file($path)) {
            abort(404);
        }

        return response()->download($path, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
        ]);
    }

    private function resolvePeriod(string $periode): array
    {
        return match ($periode) {
            'bulan-lalu' => [
                now()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                now()->subMonthNoOverflow()->endOfMonth()->toDateString(),
                now()->subMonthNoOverflow()->translatedFormat('F Y'),
            ],
            'tahun-ini' => [
                now()->startOfYear()->toDateString(),
                now()->endOfYear()->toDateString(),
                'Tahun '.now()->year,
            ],
            'semua' => [null, null, 'Semua Periode'],
            default => [
                now()->startOfMonth()->toDateString(),
                now()->endOfMonth()->toDateString(),
                now()->translatedFormat('F Y'),
            ],
        };
    }

    private function reportSirkulasi(?string $start, ?string $end): array
    {
        $items = Peminjaman::query()
            ->with(['anggota', 'details.buku'])
            ->when($start && $end, fn ($q) => $q->whereBetween('tanggal_pinjam', [$start, $end]))
            ->orderByDesc('tanggal_pinjam')
            ->get();

        return [
            'title' => 'Laporan Sirkulasi',
            'headers' => ['ID Peminjaman', 'NIM/NIDN', 'Nama Anggota', 'Judul Buku', 'Tanggal Pinjam', 'Jatuh Tempo', 'Perpanjangan', 'Status'],
            'rows' => $items->map(fn (Peminjaman $p) => [
                $p->id_peminjaman,
                $p->anggota?->nim_nidn ?? '-',
                $p->anggota?->nama_lengkap ?? '-',
                $p->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join('; ') ?: '-',
                $p->tanggal_pinjam->format('Y-m-d'),
                $p->tanggal_jatuh_tempo->format('Y-m-d'),
                (int) ($p->jumlah_perpanjangan ?? 0),
                $p->status_peminjaman,
            ])->all(),
        ];
    }

    private function reportKeterlambatan(?string $start, ?string $end): array
    {
        $items = Denda::query()
            ->with(['pengembalian.peminjaman.anggota', 'pengembalian.peminjaman.details.buku'])
            ->when($start && $end, function ($q) use ($start, $end) {
                $q->whereHas('pengembalian', fn ($p) => $p->whereBetween('tanggal_kembali', [$start, $end]));
            })
            ->orderByDesc('id_denda')
            ->get();

        return [
            'title' => 'Laporan Keterlambatan & Denda',
            'headers' => ['ID Denda', 'NIM/NIDN', 'Nama Anggota', 'Jenis Denda', 'Hari Terlambat', 'Total Denda', 'Status', 'Metode Bayar', 'Tanggal Bayar'],
            'rows' => $items->map(fn (Denda $d) => [
                $d->id_denda,
                $d->pengembalian?->peminjaman?->anggota?->nim_nidn ?? '-',
                $d->pengembalian?->peminjaman?->anggota?->nama_lengkap ?? '-',
                $d->jenis_denda,
                $d->hari_terlambat,
                (float) $d->total_denda,
                $d->status_pembayaran,
                $d->metode_pembayaran ?? '-',
                optional($d->tanggal_pembayaran)->format('Y-m-d') ?? '-',
            ])->all(),
        ];
    }

    private function reportKeanggotaan(): array
    {
        $items = Anggota::query()->orderBy('nama_lengkap')->get();

        return [
            'title' => 'Laporan Keanggotaan',
            'headers' => ['ID Anggota', 'NIM/NIDN', 'Nama Lengkap', 'Jenis', 'Program Studi', 'Fakultas', 'Email', 'Status'],
            'rows' => $items->map(fn (Anggota $a) => [
                $a->id_anggota,
                $a->nim_nidn,
                $a->nama_lengkap,
                $a->jenis_anggota,
                $a->program_studi ?? '-',
                $a->fakultas ?? '-',
                $a->email ?? '-',
                $a->status_aktif ? 'Aktif' : 'Menunggu/Nonaktif',
            ])->all(),
        ];
    }

    private function reportKoleksi(): array
    {
        $items = Buku::query()->with(['kategori', 'penerbit', 'rak'])->orderBy('judul_buku')->get();

        return [
            'title' => 'Laporan Koleksi',
            'headers' => ['ID Buku', 'ISBN', 'Judul Buku', 'Kategori', 'Penerbit', 'Rak', 'Total', 'Tersedia'],
            'rows' => $items->map(fn (Buku $b) => [
                $b->id_buku,
                $b->isbn ?? '-',
                $b->judul_buku,
                $b->kategori?->nama_kategori ?? '-',
                $b->penerbit?->nama_penerbit ?? '-',
                $b->rak?->kode_rak ?? '-',
                $b->jumlah_total,
                $b->stok_tersedia,
            ])->all(),
        ];
    }

    private function reportKinerja(?string $start, ?string $end): array
    {
        $pinjamCount = Peminjaman::query()
            ->when($start && $end, fn ($q) => $q->whereBetween('tanggal_pinjam', [$start, $end]))
            ->count();
        $kembaliCount = Pengembalian::query()
            ->when($start && $end, fn ($q) => $q->whereBetween('tanggal_kembali', [$start, $end]))
            ->count();
        $dendaLunas = (float) Denda::query()
            ->where('status_pembayaran', 'Lunas')
            ->when($start && $end, fn ($q) => $q->whereBetween('tanggal_pembayaran', [$start, $end]))
            ->sum('total_denda');
        $dendaBelumLunas = (float) Denda::query()
            ->where('status_pembayaran', 'Belum Lunas')
            ->sum('total_denda');

        return [
            'title' => 'Laporan Kinerja Layanan',
            'headers' => ['Indikator', 'Nilai'],
            'rows' => [
                ['Total Anggota Terdaftar', Anggota::query()->count()],
                ['Anggota Aktif', Anggota::query()->where('status_aktif', true)->count()],
                ['Total Judul Koleksi', Buku::query()->count()],
                ['Total Eksemplar Koleksi', (int) Buku::query()->sum('jumlah_total')],
                ['Transaksi Peminjaman (Periode)', $pinjamCount],
                ['Transaksi Pengembalian (Periode)', $kembaliCount],
                ['Pemasukan Denda Lunas (Periode)', 'Rp'.number_format($dendaLunas, 0, ',', '.')],
                ['Piutang Denda Belum Lunas', 'Rp'.number_format($dendaBelumLunas, 0, ',', '.')],
            ],
        ];
    }

    private function reportAudit(?string $start, ?string $end): array
    {
        $logs = LogAktivitas::query()
            ->when($start && $end, fn ($q) => $q->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59']))
            ->latest('id')
            ->get();

        return [
            'title' => 'Laporan Audit Aktivitas',
            'headers' => ['Waktu', 'Kategori', 'Aktivitas', 'Pelaku', 'Objek', 'Deskripsi', 'Status'],
            'rows' => $logs->map(fn (LogAktivitas $l) => [
                optional($l->created_at)->format('Y-m-d H:i:s') ?? '-',
                $l->kategori,
                $l->judul,
                $l->pelaku ?? '-',
                $l->objek ?? '-',
                $l->deskripsi ?? '-',
                $l->status,
            ])->all(),
        ];
    }

    private function listBackups(): array
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            return [];
        }

        $files = glob($dir.'/backup-sipustaka-*.sql') ?: [];
        rsort($files);

        return array_map(function (string $path) {
            $bytes = (int) filesize($path);

            return [
                'name' => basename($path),
                'bytes' => $bytes,
                'size_label' => $this->formatBytes($bytes),
                'modified_at' => date('d M Y, H:i', filemtime($path)),
            ];
        }, $files);
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes.' B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 1).' KB';
        }

        return round($bytes / 1048576, 2).' MB';
    }
}
