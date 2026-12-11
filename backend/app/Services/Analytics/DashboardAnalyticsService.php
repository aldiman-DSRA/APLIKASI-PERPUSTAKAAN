<?php

namespace App\Services\Analytics;

use App\Models\Anggota;
use App\Models\Buku;
use App\Models\Peminjaman;
use App\Models\Reservasi;
use App\Services\Spk\SawService;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Agregasi data untuk Business Intelligence Dashboard Pimpinan.
 *
 * Seluruh metrik Descriptive, Diagnostic, Predictive, dan Prescriptive
 * dihitung di satu tempat agar dashboard, endpoint JSON, drill-down,
 * snapshot bulanan, ekspor PDF, dan pengujian memakai definisi yang sama.
 */
class DashboardAnalyticsService
{
    private const BULAN = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    private const HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    private const HARI_SINGKAT = [
        1 => 'Sen',
        2 => 'Sel',
        3 => 'Rab',
        4 => 'Kam',
        5 => 'Jum',
        6 => 'Sab',
        7 => 'Min',
    ];

    /**
     * Tentukan rentang periode beserta periode pembanding yang panjangnya sama.
     *
     * @return array{start: Carbon, end: Carbon, label: string, months: int, previous_start: Carbon, previous_end: Carbon, periode: string, dari: string, sampai: string}
     */
    public function periodBounds(string $periode, ?string $dari = null, ?string $sampai = null): array
    {
        $now = Carbon::now();
        $start = null;
        $end = null;
        $months = 12;
        $label = '12 bulan terakhir';

        switch ($periode) {
            case 'bulan-ini':
                $start = $now->copy()->startOfMonth();
                $end = $now->copy()->endOfDay();
                $months = 1;
                $label = 'Bulan ini ('.$now->translatedFormat('F Y').')';
                break;

            case 'bulan-lalu':
                $start = $now->copy()->subMonthNoOverflow()->startOfMonth();
                $end = $now->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();
                $months = 1;
                $label = 'Bulan lalu ('.$start->translatedFormat('F Y').')';
                break;

            case 'tahun-ini':
                $start = $now->copy()->startOfYear();
                $end = $now->copy()->endOfDay();
                $months = $now->month;
                $label = 'Tahun '.$now->year;
                break;

            case '6-bulan':
                $months = 6;
                $start = $now->copy()->subMonthsNoOverflow($months - 1)->startOfMonth();
                $end = $now->copy()->endOfDay();
                $label = '6 bulan terakhir';
                break;

            case '24-bulan':
                $months = 24;
                $start = $now->copy()->subMonthsNoOverflow($months - 1)->startOfMonth();
                $end = $now->copy()->endOfDay();
                $label = '24 bulan terakhir';
                break;

            case 'kustom':
                $start = $this->parseDate($dari)?->startOfDay();
                $end = $this->parseDate($sampai)?->endOfDay();

                if ($start === null || $end === null) {
                    $start = $now->copy()->subMonthsNoOverflow(11)->startOfMonth();
                    $end = $now->copy()->endOfDay();
                    $label = '12 bulan terakhir (rentang kustom tidak valid)';
                } else {
                    if ($start->gt($end)) {
                        [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                    }
                    $months = (int) max(1, $start->diffInMonths($end) + 1);
                    $label = $start->translatedFormat('d M Y').' - '.$end->translatedFormat('d M Y');
                }
                break;

            case '12-bulan':
            default:
                $periode = '12-bulan';
                $months = 12;
                $start = $now->copy()->subMonthsNoOverflow($months - 1)->startOfMonth();
                $end = $now->copy()->endOfDay();
                $label = '12 bulan terakhir';
                break;
        }

        $days = max(1, $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();

        return [
            'start' => $start->copy(),
            'end' => $end->copy(),
            'label' => $label,
            'months' => max(1, $months),
            'previous_start' => $previousStart,
            'previous_end' => $previousEnd,
            'periode' => $periode,
            'dari' => $start->toDateString(),
            'sampai' => $end->toDateString(),
        ];
    }

    /**
     * Bangun seluruh payload BI untuk dashboard.
     *
     * @param  array<string, mixed>  $bounds
     * @param  array{dimensi?: string, horizon?: int, metode?: string}  $options
     * @return array<string, mixed>
     */
    public function build(array $bounds, array $options = []): array
    {
        $dimensi = ($options['dimensi'] ?? 'program_studi') === 'fakultas' ? 'fakultas' : 'program_studi';
        $horizon = (int) ($options['horizon'] ?? 3);
        if (! in_array($horizon, [3, 6], true)) {
            $horizon = 3;
        }
        $metode = ($options['metode'] ?? 'moving_average') === 'linear_regression'
            ? 'linear_regression'
            : 'moving_average';

        $cacheKey = 'bi-dashboard:v2:'.md5(json_encode([
            $bounds['start']->toDateTimeString(),
            $bounds['end']->toDateTimeString(),
            $dimensi,
            $horizon,
            $metode,
        ]) ?: '');

        $compute = fn (): array => $this->compute($bounds, $dimensi, $horizon, $metode);

        if (! $this->cacheEnabled()) {
            return $compute();
        }

        return Cache::remember($cacheKey, now()->addMinutes(5), $compute);
    }

    /**
     * Hitung ringkasan KPI K1-K12 beserta delta periode sebelumnya.
     *
     * @return array<string, mixed>
     */
    public function summary(
        CarbonInterface $start,
        CarbonInterface $end,
        ?CarbonInterface $previousStart = null,
        ?CarbonInterface $previousEnd = null,
    ): array {
        if ($previousStart === null || $previousEnd === null) {
            $days = max(1, Carbon::parse($start)->startOfDay()->diffInDays(Carbon::parse($end)->startOfDay()) + 1);
            $previousEnd = Carbon::parse($start)->subDay()->endOfDay();
            $previousStart = $previousEnd->copy()->subDays($days - 1)->startOfDay();
        }

        $peminjaman = $this->countPeminjaman($start, $end);
        $pengembalian = $this->countPengembalian($start, $end);
        $reservasi = $this->countReservasi($start, $end);
        $dendaTimbul = $this->sumDenda($start, $end);
        $dendaLunas = $this->sumDendaLunas($start, $end);

        $peminjamanPrevious = $this->countPeminjaman($previousStart, $previousEnd);
        $pengembalianPrevious = $this->countPengembalian($previousStart, $previousEnd);
        $reservasiPrevious = $this->countReservasi($previousStart, $previousEnd);
        $dendaPrevious = $this->sumDenda($previousStart, $previousEnd);

        $peminjamanAktif = Peminjaman::query()
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->count();
        $overdueAktif = Peminjaman::query()
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->whereDate('tanggal_jatuh_tempo', '<', Carbon::now()->toDateString())
            ->count();

        $reservasiSelesai = $this->countReservasiStatus($start, $end, 'Selesai');
        $reservasiBatal = $this->countReservasiStatus($start, $end, 'Batal');
        $reservasiMenunggu = Reservasi::query()
            ->whereIn('status_reservasi', ['Menunggu', 'Tersedia'])
            ->count();
        $reservasiSelesaiBatal = $reservasiSelesai + $reservasiBatal;

        $totalAnggota = Anggota::query()->count();
        $anggotaAktif = Anggota::query()->where('status_aktif', true)->count();

        $totalJudul = Buku::query()->count();
        $totalEksemplar = (int) Buku::query()->sum('jumlah_total');
        $totalTersedia = (int) Buku::query()->sum('stok_tersedia');

        $eksemplarDipinjam = $this->sumEksemplarDipinjam($start, $end);
        $topTen = $this->topBooks($start, $end, 10);
        $topTenTotal = array_sum(array_column($topTen, 'total'));

        return [
            'peminjaman' => $peminjaman,
            'peminjaman_delta' => $this->delta($peminjaman, $peminjamanPrevious),
            'peminjaman_previous' => $peminjamanPrevious,
            'pengembalian' => $pengembalian,
            'pengembalian_delta' => $this->delta($pengembalian, $pengembalianPrevious),
            'denda_timbul' => $dendaTimbul,
            'denda_delta' => $this->delta($dendaTimbul, $dendaPrevious),
            'denda_lunas' => $dendaLunas,
            'collection_rate' => $dendaTimbul > 0 ? round(($dendaLunas / $dendaTimbul) * 100, 1) : null,
            'reservasi' => $reservasi,
            'reservasi_delta' => $this->delta($reservasi, $reservasiPrevious),
            'reservasi_selesai' => $reservasiSelesai,
            'reservasi_batal' => $reservasiBatal,
            'reservasi_menunggu' => $reservasiMenunggu,
            'fulfillment_rate' => $reservasiSelesaiBatal > 0 ? round(($reservasiSelesai / $reservasiSelesaiBatal) * 100, 1) : null,
            'peminjaman_aktif' => $peminjamanAktif,
            'overdue_aktif' => $overdueAktif,
            'overdue_rate' => $peminjamanAktif > 0 ? round(($overdueAktif / $peminjamanAktif) * 100, 1) : null,
            'anggota_aktif' => $anggotaAktif,
            'total_anggota' => $totalAnggota,
            'active_member_rate' => $totalAnggota > 0 ? round(($anggotaAktif / $totalAnggota) * 100, 1) : null,
            'eksemplar_dipinjam' => $eksemplarDipinjam,
            'turnover' => $totalEksemplar > 0 ? round($eksemplarDipinjam / $totalEksemplar, 2) : null,
            'availability' => $totalEksemplar > 0 ? round(($totalTersedia / $totalEksemplar) * 100, 1) : null,
            'top10_concentration' => $eksemplarDipinjam > 0 ? round(($topTenTotal / $eksemplarDipinjam) * 100, 1) : null,
            'total_judul' => $totalJudul,
            'total_eksemplar' => $totalEksemplar,
            'total_tersedia' => $totalTersedia,
            'denda_belum_lunas' => (float) DB::table('denda')->where('status_pembayaran', 'Belum Lunas')->sum('total_denda'),
            'denda_lunas_total' => (float) DB::table('denda')->where('status_pembayaran', 'Lunas')->sum('total_denda'),
        ];
    }

    /**
     * @param  array<string, mixed>  $bounds
     * @return array<string, mixed>
     */
    private function compute(array $bounds, string $dimensi, int $horizon, string $metode): array
    {
        $start = $bounds['start'];
        $end = $bounds['end'];
        $previousStart = $bounds['previous_start'];
        $previousEnd = $bounds['previous_end'];

        $summary = $this->summary($start, $end, $previousStart, $previousEnd);
        $trend = $this->monthlyTrend($start, $end);
        $categories = $this->categoryComposition($start, $end);
        $topBooks = $this->topBooks($start, $end, 10);
        $segments = $this->segmentBy($dimensi, $start, $end);
        $heatmap = $this->busyHeatmap($start, $end);

        // Pastikan proyeksi selalu memakai minimal 12 bulan terakhir agar cukup titik historis.
        $trendForForecast = count($trend['keys']) >= 6
            ? $trend
            : $this->monthlyTrend(Carbon::now()->subMonthsNoOverflow(11)->startOfMonth(), Carbon::now()->endOfDay());
        $forecast = $this->forecast($trendForForecast, $horizon, $metode, $summary);

        $empty = ($summary['peminjaman'] + $summary['pengembalian'] + $summary['reservasi']) === 0
            && $summary['denda_timbul'] <= 0
            && $summary['eksemplar_dipinjam'] === 0;

        return [
            'summary' => $summary,
            'sparklines' => [
                'peminjaman' => array_slice($trend['peminjaman'], -6),
                'pengembalian' => array_slice($trend['pengembalian'], -6),
                'denda' => array_slice($trend['denda'], -6),
                'reservasi' => array_slice($trend['reservasi'], -6),
            ],
            'trend' => $trend,
            'categories' => $categories,
            'top_books' => $topBooks,
            'segments' => $segments,
            'segment_dimensi' => $dimensi,
            'heatmap' => $heatmap,
            'ratios' => $this->operationalRatios($summary),
            'forecast' => $forecast,
            'forecast_trend' => $trendForForecast,
            'period' => $bounds,
            'empty' => $empty,
        ];
    }

    /**
     * @return array{labels: array<int, string>, keys: array<int, string>, peminjaman: array<int, int>, pengembalian: array<int, int>, reservasi: array<int, int>, denda: array<int, float>}
     */
    public function monthlyTrend(CarbonInterface $start, CarbonInterface $end): array
    {
        $keys = [];
        $cursor = Carbon::parse($start)->startOfMonth();
        $last = Carbon::parse($end)->startOfMonth();

        while ($cursor->lte($last)) {
            $keys[] = $cursor->format('Y-m');
            $cursor->addMonthNoOverflow();
        }

        $peminjaman = $this->monthlyCount('peminjaman', 'tanggal_pinjam', $start, $end, function ($query): void {
            $query->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai']);
        });
        $pengembalian = $this->monthlyCount('pengembalian', 'tanggal_kembali', $start, $end);
        $reservasi = $this->monthlyCount('reservasi', 'tanggal_reservasi', $start, $end);

        $dendaRaw = DB::table('denda as d')
            ->join('pengembalian as pg', 'pg.id_pengembalian', '=', 'd.id_pengembalian')
            ->whereBetween('pg.tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($this->monthExpression('pg.tanggal_kembali').' as bulan, COALESCE(SUM(d.total_denda), 0) as total')
            ->groupBy('bulan')
            ->pluck('total', 'bulan');

        return [
            'labels' => array_map(fn (string $key): string => $this->labelForKey($key), $keys),
            'keys' => $keys,
            'peminjaman' => array_map('intval', $this->fillSeries($keys, $peminjaman)),
            'pengembalian' => array_map('intval', $this->fillSeries($keys, $pengembalian)),
            'reservasi' => array_map('intval', $this->fillSeries($keys, $reservasi)),
            'denda' => array_map(fn ($value): float => round((float) $value, 2), $this->fillSeries($keys, $dendaRaw)),
        ];
    }

    /**
     * @return array<int, array{id_kategori: string, label: string, total: int, persen: float}>
     */
    public function categoryComposition(CarbonInterface $start, CarbonInterface $end): array
    {
        $rows = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->join('buku as b', 'b.id_buku', '=', 'dp.id_buku')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("COALESCE(k.id_kategori, '') as id_kategori, COALESCE(k.nama_kategori, 'Tanpa kategori') as label, SUM(dp.jumlah) as total")
            ->groupBy('k.id_kategori', 'k.nama_kategori')
            ->orderByDesc('total')
            ->get();

        $total = (int) $rows->sum('total');

        $mapped = $rows->map(fn ($row): array => [
            'id_kategori' => (string) $row->id_kategori,
            'label' => (string) $row->label,
            'total' => (int) $row->total,
            'persen' => $total > 0 ? round(((int) $row->total / $total) * 100, 1) : 0.0,
        ])->values()->all();

        if (count($mapped) > 8) {
            $head = array_slice($mapped, 0, 7);
            $restTotal = array_sum(array_column(array_slice($mapped, 7), 'total'));
            $head[] = [
                'id_kategori' => 'others',
                'label' => 'Kategori lainnya',
                'total' => $restTotal,
                'persen' => $total > 0 ? round(($restTotal / $total) * 100, 1) : 0.0,
            ];
            $mapped = $head;
        }

        return $mapped;
    }

    /**
     * Top buku terpopuler beserta kontribusi Pareto 80/20.
     *
     * @return array<int, array{id_buku: string, label: string, kategori: string, total: int, stok_tersedia: int, jumlah_total: int, persen: float, kumulatif_persen: float}>
     */
    public function topBooks(CarbonInterface $start, CarbonInterface $end, int $limit = 10): array
    {
        $totalSemua = $this->sumEksemplarDipinjam($start, $end);

        $rows = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->join('buku as b', 'b.id_buku', '=', 'dp.id_buku')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("b.id_buku, b.judul_buku as label, COALESCE(k.nama_kategori, 'Tanpa kategori') as kategori, b.stok_tersedia, b.jumlah_total, SUM(dp.jumlah) as total")
            ->groupBy('b.id_buku', 'b.judul_buku', 'k.nama_kategori', 'b.stok_tersedia', 'b.jumlah_total')
            ->orderByDesc('total')
            ->orderBy('b.judul_buku')
            ->limit($limit)
            ->get();

        $kumulatif = 0;

        return $rows->map(function ($row) use ($totalSemua, &$kumulatif): array {
            $jumlah = (int) $row->total;
            $kumulatif += $jumlah;

            return [
                'id_buku' => (string) $row->id_buku,
                'label' => (string) $row->label,
                'kategori' => (string) $row->kategori,
                'total' => $jumlah,
                'stok_tersedia' => (int) $row->stok_tersedia,
                'jumlah_total' => (int) $row->jumlah_total,
                'persen' => $totalSemua > 0 ? round(($jumlah / $totalSemua) * 100, 1) : 0.0,
                'kumulatif_persen' => $totalSemua > 0 ? round(($kumulatif / $totalSemua) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Segmentasi agregat berdasarkan program_studi atau fakultas (tanpa data pribadi).
     *
     * @return array<int, array{label: string, total: int, transaksi: int, anggota_unik: int, aktif: int, overdue: int, overdue_rate: float}>
     */
    public function segmentBy(string $dimensi, CarbonInterface $start, CarbonInterface $end, int $limit = 8): array
    {
        $column = $dimensi === 'fakultas' ? 'a.fakultas' : 'a.program_studi';
        $today = Carbon::now()->toDateString();

        $sub = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("COALESCE(NULLIF(TRIM({$column}), ''), 'Tidak diisi') as label, dp.jumlah, p.id_peminjaman, p.id_anggota");

        $rows = DB::query()
            ->fromSub($sub, 'seg')
            ->selectRaw('label, SUM(jumlah) as total, COUNT(DISTINCT id_peminjaman) as transaksi, COUNT(DISTINCT id_anggota) as anggota_unik')
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();

        $overdueSub = DB::table('peminjaman as p')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->selectRaw("COALESCE(NULLIF(TRIM({$column}), ''), 'Tidak diisi') as label, CASE WHEN p.tanggal_jatuh_tempo < ? THEN 1 ELSE 0 END as is_overdue", [$today]);

        $overdueRows = DB::query()
            ->fromSub($overdueSub, 'ov')
            ->selectRaw('label, COUNT(*) as aktif, SUM(is_overdue) as overdue')
            ->groupBy('label')
            ->get()
            ->keyBy('label');

        return $rows->map(function ($row) use ($overdueRows): array {
            $label = (string) $row->label;
            $aktif = (int) ($overdueRows[$label]->aktif ?? 0);
            $overdue = (int) ($overdueRows[$label]->overdue ?? 0);

            return [
                'label' => $label,
                'total' => (int) $row->total,
                'transaksi' => (int) $row->transaksi,
                'anggota_unik' => (int) $row->anggota_unik,
                'aktif' => $aktif,
                'overdue' => $overdue,
                'overdue_rate' => $aktif > 0 ? round(($overdue / $aktif) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * Alias untuk kompatibilitas pemanggil lama.
     *
     * @return array<int, array<string, mixed>>
     */
    public function segmentByProdi(CarbonInterface $start, CarbonInterface $end, int $limit = 8): array
    {
        return $this->segmentBy('program_studi', $start, $end, $limit);
    }

    /**
     * Heatmap jam sibuk Hari (Sen-Min) × Jam (07-20) dari aktivitas sirkulasi & reservasi.
     *
     * @return array{days: array<int, string>, day_keys: array<int, int>, hours: array<int, int>, hour_labels: array<int, string>, matrix: array<int, array<int, int>>, max_value: int, total_events: int, peak: ?array{hari: string, jam: string, total: int}, peminjaman_per_hari: array<int, int>}
     */
    public function busyHeatmap(CarbonInterface $start, CarbonInterface $end): array
    {
        $hours = range(7, 20);
        $dayKeys = range(1, 7);

        $matrix = [];
        foreach ($dayKeys as $day) {
            $matrix[$day] = array_fill_keys($hours, 0);
        }

        $lower = $start->copy()->startOfDay()->toDateTimeString();
        $upper = $end->copy()->endOfDay()->toDateTimeString();

        // Aktivitas sirkulasi tercatat di log_aktivitas + pengajuan reservasi memiliki timestamp presisi.
        $logCounts = DB::table('log_aktivitas')
            ->where('kategori', 'sirkulasi')
            ->whereBetween('created_at', [$lower, $upper])
            ->selectRaw($this->dayOfWeekExpression('created_at').' as dow, '.$this->hourExpression('created_at').' as hr, COUNT(*) as total')
            ->groupBy('dow', 'hr')
            ->get();

        $rsvCounts = DB::table('reservasi')
            ->whereBetween('tanggal_reservasi', [$lower, $upper])
            ->selectRaw($this->dayOfWeekExpression('tanggal_reservasi').' as dow, '.$this->hourExpression('tanggal_reservasi').' as hr, COUNT(*) as total')
            ->groupBy('dow', 'hr')
            ->get();

        $totalEvents = 0;
        foreach ([$logCounts, $rsvCounts] as $dataset) {
            foreach ($dataset as $row) {
                $dow = (int) $row->dow;
                $isoDay = $dow === 0 ? 7 : $dow;
                $hr = (int) $row->hr;
                $count = (int) $row->total;

                if ($isoDay >= 1 && $isoDay <= 7 && in_array($hr, $hours, true)) {
                    $matrix[$isoDay][$hr] += $count;
                    $totalEvents += $count;
                }
            }
        }

        // Distribusi harian peminjaman (DATE) sebagai konteks pelengkap jika jam log belum padat.
        $loanPerDayRaw = DB::table('peminjaman')
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->selectRaw($this->dayOfWeekExpression('tanggal_pinjam').' as dow, COUNT(*) as total')
            ->groupBy('dow')
            ->pluck('total', 'dow');

        $loanPerDay = [];
        foreach ($dayKeys as $isoDay) {
            $dow = $isoDay === 7 ? 0 : $isoDay;
            $loanPerDay[$isoDay] = (int) ($loanPerDayRaw[$dow] ?? 0);
        }

        $maxValue = 0;
        $peak = null;
        foreach ($dayKeys as $day) {
            foreach ($hours as $hour) {
                $val = $matrix[$day][$hour];
                if ($val > $maxValue) {
                    $maxValue = $val;
                    $peak = [
                        'hari' => self::HARI[$day],
                        'hari_kode' => $day,
                        'jam' => sprintf('%02d:00', $hour),
                        'jam_kode' => $hour,
                        'total' => $val,
                    ];
                }
            }
        }

        return [
            'days' => array_values(self::HARI_SINGKAT),
            'day_names' => self::HARI,
            'day_keys' => $dayKeys,
            'hours' => $hours,
            'hour_labels' => array_map(fn (int $h): string => sprintf('%02d', $h), $hours),
            'matrix' => $matrix,
            'max_value' => $maxValue,
            'total_events' => $totalEvents,
            'peak' => $peak,
            'peminjaman_per_hari' => $loanPerDay,
        ];
    }

    /**
     * Rasio kesehatan operasional perpustakaan beserta ambang indikatif (asumsi evaluasi).
     *
     * @param  array<string, mixed>  $summary
     * @return array<int, array{kode: string, label: string, nilai: ?float, format: string, ambang: string, status: string, catatan: string}>
     */
    public function operationalRatios(array $summary): array
    {
        $overdue = $summary['overdue_rate'];
        $collection = $summary['collection_rate'];
        $fulfillment = $summary['fulfillment_rate'];
        $activeMember = $summary['active_member_rate'];
        $turnover = $summary['turnover'];
        $availability = $summary['availability'];
        $concentration = $summary['top10_concentration'];

        return [
            [
                'kode' => 'K4',
                'label' => 'Overdue Rate',
                'nilai' => $overdue,
                'format' => 'persen',
                'ambang' => 'Indikatif sehat < 10%',
                'status' => $overdue === null ? 'kosong' : ($overdue < 10 ? 'sehat' : ($overdue <= 20 ? 'perhatian' : 'waspada')),
                'catatan' => 'Transaksi aktif yang melewati jatuh tempo.',
            ],
            [
                'kode' => 'K6',
                'label' => 'Fine Collection',
                'nilai' => $collection,
                'format' => 'persen',
                'ambang' => 'Indikatif sehat > 85%',
                'status' => $collection === null ? 'kosong' : ($collection >= 85 ? 'sehat' : ($collection >= 60 ? 'perhatian' : 'waspada')),
                'catatan' => 'Denda periode yang sudah lunas.',
            ],
            [
                'kode' => 'K8',
                'label' => 'Reservation Fulfillment',
                'nilai' => $fulfillment,
                'format' => 'persen',
                'ambang' => 'Indikatif sehat >= 75%',
                'status' => $fulfillment === null ? 'kosong' : ($fulfillment >= 75 ? 'sehat' : ($fulfillment >= 50 ? 'perhatian' : 'waspada')),
                'catatan' => 'Reservasi selesai dibanding selesai + batal.',
            ],
            [
                'kode' => 'K9',
                'label' => 'Active Member Ratio',
                'nilai' => $activeMember,
                'format' => 'persen',
                'ambang' => 'Indikatif sehat >= 70%',
                'status' => $activeMember === null ? 'kosong' : ($activeMember >= 70 ? 'sehat' : 'perhatian'),
                'catatan' => 'Anggota aktif dibanding total anggota.',
            ],
            [
                'kode' => 'K10',
                'label' => 'Stock Turnover',
                'nilai' => $turnover,
                'format' => 'kali',
                'ambang' => 'Indikatif aktif >= 0,5x/periode',
                'status' => $turnover === null ? 'kosong' : ($turnover >= 0.5 ? 'sehat' : 'perhatian'),
                'catatan' => 'Eksemplar dipinjam dibanding total eksemplar.',
            ],
            [
                'kode' => 'K11',
                'label' => 'Availability Rate',
                'nilai' => $availability,
                'format' => 'persen',
                'ambang' => 'Indikatif sehat 60–80%',
                'status' => $availability === null ? 'kosong' : ($availability >= 60 && $availability <= 85 ? 'sehat' : ($availability < 50 ? 'waspada' : 'perhatian')),
                'catatan' => 'Stok tersedia di rak dibanding total eksemplar.',
            ],
            [
                'kode' => 'K12',
                'label' => 'Top-10 Concentration',
                'nilai' => $concentration,
                'format' => 'persen',
                'ambang' => 'Pantau Pareto jika > 50%',
                'status' => $concentration === null ? 'kosong' : ($concentration <= 50 ? 'sehat' : 'perhatian'),
                'catatan' => 'Kontribusi 10 judul teratas terhadap peminjaman.',
            ],
        ];
    }

    /**
     * Proyeksi peminjaman dan estimasi kebutuhan eksemplar (Moving Average / Regresi Linear).
     *
     * @param  array<string, mixed>  $trend
     * @param  array<string, mixed>  $summary
     * @return array{labels: array<int, string>, keys: array<int, string>, values: array<int, int>, metode: string, metode_label: string, catatan: string, tersedia: bool, sampel_bulan: int, proyeksi_eksemplar: int, estimasi_tambahan_eksemplar: int}
     */
    public function forecast(
        array $trend,
        int $horizon = 3,
        string $metode = 'moving_average',
        array $summary = [],
    ): array {
        $values = array_map('floatval', $trend['peminjaman'] ?? []);
        $keys = $trend['keys'] ?? [];
        $count = count($values);
        $nonZeroCount = count(array_filter($values, fn (float $v): bool => $v > 0));
        $metodeValid = $metode === 'linear_regression' ? 'linear_regression' : 'moving_average';
        $metodeLabel = $metodeValid === 'linear_regression'
            ? 'Regresi Linear Sederhana'
            : 'Simple Moving Average (SMA 3 bulan)';

        if ($count < 3 || $nonZeroCount === 0) {
            return [
                'labels' => [],
                'keys' => [],
                'values' => [],
                'metode' => $metodeValid,
                'metode_label' => $metodeLabel,
                'catatan' => $nonZeroCount === 0
                    ? 'Belum ada transaksi peminjaman historis pada rentang data untuk membuat proyeksi.'
                    : 'Butuh minimal 3 bulan data historis untuk membuat proyeksi.',
                'tersedia' => false,
                'sampel_bulan' => $nonZeroCount,
                'proyeksi_eksemplar' => 0,
                'estimasi_tambahan_eksemplar' => 0,
            ];
        }

        if ($count > 12) {
            $values = array_slice($values, -12);
            $keys = array_slice($keys, -12);
            $count = 12;
        }

        $lastKey = $keys === [] ? now()->format('Y-m') : (string) end($keys);
        $labels = [];
        $nextKeys = [];
        $projected = [];

        if ($metodeValid === 'moving_average') {
            $window = array_slice($values, -min(3, $count));
            for ($step = 1; $step <= $horizon; $step++) {
                $avg = count($window) > 0 ? array_sum($window) / count($window) : 0.0;
                $nextVal = max(0, (int) round($avg));
                $projected[] = $nextVal;
                $window[] = (float) $nextVal;
                if (count($window) > 3) {
                    array_shift($window);
                }
            }
        } else {
            $sumX = 0;
            $sumY = 0;
            $sumXY = 0;
            $sumXX = 0;

            foreach ($values as $index => $value) {
                $sumX += $index;
                $sumY += $value;
                $sumXY += $index * $value;
                $sumXX += $index * $index;
            }

            $denominator = ($count * $sumXX) - ($sumX * $sumX);
            $slope = $denominator !== 0 ? (($count * $sumXY) - ($sumX * $sumY)) / $denominator : 0.0;
            $intercept = ($sumY - ($slope * $sumX)) / $count;

            for ($step = 1; $step <= $horizon; $step++) {
                $projected[] = max(0, (int) round($intercept + ($slope * ($count + $step - 1))));
            }
        }

        for ($step = 1; $step <= $horizon; $step++) {
            $key = Carbon::createFromFormat('Y-m', $lastKey)
                ->startOfMonth()
                ->addMonthsNoOverflow($step)
                ->format('Y-m');

            $nextKeys[] = $key;
            $labels[] = $this->labelForKey($key);
        }

        $totalProyeksiTransaksi = array_sum($projected);
        $rataEksemplarPerPinjam = ($summary['peminjaman'] ?? 0) > 0 && ($summary['eksemplar_dipinjam'] ?? 0) > 0
            ? $summary['eksemplar_dipinjam'] / $summary['peminjaman']
            : 1.0;
        $puncakBulanan = $projected === [] ? 0 : max($projected);
        $proyeksiEksemplarBulanPuncak = (int) ceil($puncakBulanan * $rataEksemplarPerPinjam);
        $stokTersedia = (int) ($summary['total_tersedia'] ?? Buku::query()->sum('stok_tersedia'));
        $reservasiMenunggu = (int) ($summary['reservasi_menunggu'] ?? 0);
        $tambahanEksemplar = max(0, ($proyeksiEksemplarBulanPuncak + $reservasiMenunggu) - $stokTersedia);

        return [
            'labels' => $labels,
            'keys' => $nextKeys,
            'values' => $projected,
            'metode' => $metodeValid,
            'metode_label' => $metodeLabel,
            'catatan' => 'Estimasi bersifat indikatif berbasis '.$metodeLabel.' (sampel aktif '.$nonZeroCount.' dari '.$count.' bulan). Batasan: tidak memodelkan perubahan kalender akademik, promosi koleksi, atau kebijakan durasi pinjam.',
            'tersedia' => true,
            'sampel_bulan' => $nonZeroCount,
            'total_proyeksi_transaksi' => $totalProyeksiTransaksi,
            'proyeksi_eksemplar' => $proyeksiEksemplarBulanPuncak,
            'estimasi_tambahan_eksemplar' => $tambahanEksemplar,
        ];
    }

    /**
     * Simulasi What-If sensitivitas bobot SAW terhadap ranking top buku pengadaan.
     *
     * @param  array<int, array<string, mixed>>  $alternatives
     * @param  array<string, float>  $baseWeights
     * @param  array<string, float>  $whatIfWeights
     * @return array{rows: array<int, array<string, mixed>>, changed_count: int, top_changed: bool, base_weights: array<string, float>, what_if_weights: array<string, float>}
     */
    public function sawSensitivity(array $alternatives, array $baseWeights, array $whatIfWeights): array
    {
        $saw = app(SawService::class);
        $base = $saw->hitung($alternatives, $baseWeights);
        $simulated = $saw->hitung($alternatives, $whatIfWeights);

        $baseRankById = [];
        $baseScoreById = [];
        foreach ($base['rows'] as $row) {
            $baseRankById[$row['id_buku']] = (int) $row['peringkat'];
            $baseScoreById[$row['id_buku']] = (float) $row['skor'];
        }

        $changedCount = 0;
        $rows = [];
        foreach (array_slice($simulated['rows'], 0, 10) as $row) {
            $id = $row['id_buku'];
            $rankAwal = $baseRankById[$id] ?? (int) $row['peringkat'];
            $rankBaru = (int) $row['peringkat'];
            $delta = $rankAwal - $rankBaru;
            if ($delta !== 0) {
                $changedCount++;
            }

            $rows[] = [
                'id_buku' => $id,
                'judul_buku' => $row['judul_buku'],
                'kategori' => $row['kategori'],
                'peringkat_awal' => $rankAwal,
                'peringkat_baru' => $rankBaru,
                'delta_peringkat' => $delta,
                'skor_awal' => round($baseScoreById[$id] ?? 0.0, 4),
                'skor_baru' => round((float) $row['skor'], 4),
                'rekomendasi' => $row['rekomendasi'],
            ];
        }

        $baseTopId = $base['rows'][0]['id_buku'] ?? null;
        $simTopId = $simulated['rows'][0]['id_buku'] ?? null;

        return [
            'rows' => $rows,
            'changed_count' => $changedCount,
            'top_changed' => $baseTopId !== null && $simTopId !== null && $baseTopId !== $simTopId,
            'base_weights' => $base['weights'],
            'what_if_weights' => $simulated['weights'],
        ];
    }

    /**
     * Drill-down data transaksi/agregat dari klik kartu KPI atau elemen grafik.
     *
     * @param  array<string, mixed>  $bounds
     * @param  array<string, mixed>  $params
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    public function drilldown(string $metrik, array $bounds, array $params = []): array
    {
        $start = $bounds['start'];
        $end = $bounds['end'];
        $bulan = trim((string) ($params['bulan'] ?? ''));
        $idKategori = trim((string) ($params['id_kategori'] ?? ''));
        $idBuku = trim((string) ($params['id_buku'] ?? ''));
        $segmen = trim((string) ($params['segmen'] ?? ''));
        $dimensi = ($params['dimensi'] ?? 'program_studi') === 'fakultas' ? 'fakultas' : 'program_studi';
        $hari = (int) ($params['hari'] ?? 0);
        $jamRaw = $params['jam'] ?? null;
        $jam = $jamRaw !== null && $jamRaw !== '' ? (int) $jamRaw : null;

        if (preg_match('/^\d{4}-\d{2}$/', $bulan)) {
            $monthStart = Carbon::createFromFormat('Y-m', $bulan)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth()->endOfDay();
            if ($monthStart->gt($start)) {
                $start = $monthStart;
            }
            if ($monthEnd->lt($end)) {
                $end = $monthEnd;
            }
        }

        return match ($metrik) {
            'overdue' => $this->drilldownOverdue($dimensi, $segmen),
            'pengembalian' => $this->drilldownPengembalian($start, $end),
            'denda' => $this->drilldownDenda($start, $end),
            'reservasi' => $this->drilldownReservasi($start, $end, $idBuku),
            'kategori' => $this->drilldownKategori($start, $end, $idKategori),
            'buku' => $this->drilldownBuku($start, $end, $idBuku),
            'segmen' => $this->drilldownSegmen($dimensi, $segmen, $start, $end),
            'heatmap' => $this->drilldownHeatmap($start, $end, $hari, $jam),
            default => $this->drilldownPeminjaman($start, $end, $idKategori, $idBuku, $dimensi, $segmen),
        };
    }

    /**
     * Simpan snapshot KPI bulanan K1..K12 ke tabel dashboard_snapshots.
     */
    public function recordMonthlySnapshot(?CarbonInterface $month = null): int
    {
        $target = ($month ? Carbon::parse($month) : Carbon::now())->startOfMonth();
        $end = $target->copy()->endOfMonth()->endOfDay();
        $periodeKey = $target->format('Y-m');
        $summary = $this->summary($target, $end);
        $now = Carbon::now();

        $map = [
            'K1' => $summary['peminjaman'],
            'K2' => $summary['pengembalian'],
            'K3' => $summary['peminjaman_aktif'],
            'K4' => $summary['overdue_rate'],
            'K5' => $summary['denda_timbul'],
            'K6' => $summary['collection_rate'],
            'K7' => $summary['reservasi'],
            'K8' => $summary['fulfillment_rate'],
            'K9' => $summary['active_member_rate'],
            'K10' => $summary['turnover'],
            'K11' => $summary['availability'],
            'K12' => $summary['top10_concentration'],
        ];

        $rows = [];
        foreach ($map as $kode => $nilai) {
            $rows[] = [
                'periode' => $periodeKey,
                'kode_kpi' => $kode,
                'nilai' => $nilai !== null ? round((float) $nilai, 4) : null,
                'meta' => json_encode(['label' => $target->translatedFormat('F Y')]),
                'dihitung_pada' => $now,
            ];
        }

        DB::table('dashboard_snapshots')->upsert(
            $rows,
            ['periode', 'kode_kpi'],
            ['nilai', 'meta', 'dihitung_pada'],
        );

        return count($rows);
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownPeminjaman(
        CarbonInterface $start,
        CarbonInterface $end,
        string $idKategori,
        string $idBuku,
        string $dimensi,
        string $segmen,
    ): array {
        $query = DB::table('peminjaman as p')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->join('detail_peminjaman as dp', 'dp.id_peminjaman', '=', 'p.id_peminjaman')
            ->join('buku as b', 'b.id_buku', '=', 'dp.id_buku')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()]);

        if ($idKategori !== '' && $idKategori !== 'others') {
            $query->where('b.id_kategori', $idKategori);
        }
        if ($idBuku !== '') {
            $query->where('b.id_buku', $idBuku);
        }
        if ($segmen !== '') {
            $col = $dimensi === 'fakultas' ? 'a.fakultas' : 'a.program_studi';
            if ($segmen === 'Tidak diisi') {
                $query->whereRaw("NULLIF(TRIM({$col}), '') IS NULL");
            } else {
                $query->where($col, $segmen);
            }
        }

        $items = $query
            ->selectRaw("p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.status_peminjaman, COALESCE(NULLIF(TRIM(a.program_studi), ''), 'Tidak diisi') as prodi, b.judul_buku, COALESCE(k.nama_kategori, 'Tanpa kategori') as kategori, dp.jumlah")
            ->orderByDesc('p.tanggal_pinjam')
            ->orderByDesc('p.id_peminjaman')
            ->limit(100)
            ->get();

        return [
            'title' => 'Detail Transaksi Peminjaman',
            'subtitle' => 'Periode '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').' (maks. 100 baris terbaru, tanpa identitas pribadi anggota).',
            'headers' => ['ID Transaksi', 'Tanggal Pinjam', 'Jatuh Tempo', 'Program Studi', 'Judul Buku', 'Kategori', 'Eksemplar', 'Status'],
            'rows' => $items->map(fn ($r): array => [
                $r->id_peminjaman,
                Carbon::parse($r->tanggal_pinjam)->format('d M Y'),
                Carbon::parse($r->tanggal_jatuh_tempo)->format('d M Y'),
                $r->prodi,
                $r->judul_buku,
                $r->kategori,
                (int) $r->jumlah,
                $r->status_peminjaman,
            ])->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownPengembalian(CarbonInterface $start, CarbonInterface $end): array
    {
        $items = DB::table('pengembalian as pg')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'pg.id_peminjaman')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->leftJoin('detail_pengembalian as dk', 'dk.id_pengembalian', '=', 'pg.id_pengembalian')
            ->whereBetween('pg.tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("pg.id_pengembalian, pg.id_peminjaman, pg.tanggal_kembali, COALESCE(NULLIF(TRIM(a.program_studi), ''), 'Tidak diisi') as prodi, COUNT(dk.id_detail_pengembalian) as item_kembali")
            ->groupBy('pg.id_pengembalian', 'pg.id_peminjaman', 'pg.tanggal_kembali', 'a.program_studi')
            ->orderByDesc('pg.tanggal_kembali')
            ->limit(100)
            ->get();

        return [
            'title' => 'Detail Transaksi Pengembalian',
            'subtitle' => 'Periode '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').'.',
            'headers' => ['ID Pengembalian', 'ID Peminjaman', 'Tanggal Kembali', 'Program Studi', 'Jumlah Item'],
            'rows' => $items->map(fn ($r): array => [
                $r->id_pengembalian,
                $r->id_peminjaman,
                Carbon::parse($r->tanggal_kembali)->format('d M Y'),
                $r->prodi,
                (int) $r->item_kembali,
            ])->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownOverdue(string $dimensi, string $segmen): array
    {
        $today = Carbon::now()->toDateString();
        $query = DB::table('peminjaman as p')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->join('detail_peminjaman as dp', 'dp.id_peminjaman', '=', 'p.id_peminjaman')
            ->join('buku as b', 'b.id_buku', '=', 'dp.id_buku')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian'])
            ->whereDate('p.tanggal_jatuh_tempo', '<', $today);

        if ($segmen !== '') {
            $col = $dimensi === 'fakultas' ? 'a.fakultas' : 'a.program_studi';
            if ($segmen === 'Tidak diisi') {
                $query->whereRaw("NULLIF(TRIM({$col}), '') IS NULL");
            } else {
                $query->where($col, $segmen);
            }
        }

        $items = $query
            ->selectRaw("p.id_peminjaman, p.tanggal_pinjam, p.tanggal_jatuh_tempo, p.status_peminjaman, COALESCE(NULLIF(TRIM(a.program_studi), ''), 'Tidak diisi') as prodi, b.judul_buku")
            ->orderBy('p.tanggal_jatuh_tempo')
            ->limit(100)
            ->get();

        return [
            'title' => 'Daftar Peminjaman Melewati Jatuh Tempo (Overdue)',
            'subtitle' => 'Transaksi aktif dengan jatuh tempo sebelum '.Carbon::now()->translatedFormat('d M Y').'.',
            'headers' => ['ID Transaksi', 'Tanggal Pinjam', 'Jatuh Tempo', 'Terlambat (Hari)', 'Program Studi', 'Judul Buku', 'Status'],
            'rows' => $items->map(function ($r): array {
                $tempo = Carbon::parse($r->tanggal_jatuh_tempo)->startOfDay();
                $hari = max(1, $tempo->diffInDays(Carbon::now()->startOfDay()));

                return [
                    $r->id_peminjaman,
                    Carbon::parse($r->tanggal_pinjam)->format('d M Y'),
                    $tempo->format('d M Y'),
                    $hari,
                    $r->prodi,
                    $r->judul_buku,
                    $r->status_peminjaman,
                ];
            })->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownDenda(CarbonInterface $start, CarbonInterface $end): array
    {
        $items = DB::table('denda as d')
            ->join('pengembalian as pg', 'pg.id_pengembalian', '=', 'd.id_pengembalian')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'pg.id_peminjaman')
            ->join('anggota as a', 'a.id_anggota', '=', 'p.id_anggota')
            ->whereBetween('pg.tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->selectRaw("d.id_denda, pg.tanggal_kembali, d.jenis_denda, d.hari_terlambat, d.total_denda, d.status_pembayaran, COALESCE(d.metode_pembayaran, '-') as metode_pembayaran, COALESCE(NULLIF(TRIM(a.program_studi), ''), 'Tidak diisi') as prodi")
            ->orderByDesc('pg.tanggal_kembali')
            ->limit(100)
            ->get();

        return [
            'title' => 'Detail Denda Periode Terpilih',
            'subtitle' => 'Denda timbul berdasarkan tanggal pengembalian '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').'.',
            'headers' => ['ID Denda', 'Tanggal Kembali', 'Program Studi', 'Jenis Denda', 'Hari Terlambat', 'Total Denda', 'Status', 'Metode'],
            'rows' => $items->map(fn ($r): array => [
                $r->id_denda,
                Carbon::parse($r->tanggal_kembali)->format('d M Y'),
                $r->prodi,
                $r->jenis_denda,
                (int) $r->hari_terlambat,
                'Rp'.number_format((float) $r->total_denda, 0, ',', '.'),
                $r->status_pembayaran,
                $r->metode_pembayaran,
            ])->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownReservasi(CarbonInterface $start, CarbonInterface $end, string $idBuku): array
    {
        $query = DB::table('reservasi as r')
            ->join('buku as b', 'b.id_buku', '=', 'r.id_buku')
            ->join('anggota as a', 'a.id_anggota', '=', 'r.id_anggota')
            ->whereBetween('r.tanggal_reservasi', [$start->copy()->startOfDay()->toDateTimeString(), $end->copy()->endOfDay()->toDateTimeString()]);

        if ($idBuku !== '') {
            $query->where('r.id_buku', $idBuku);
        }

        $items = $query
            ->selectRaw("r.id_reservasi, r.tanggal_reservasi, r.status_reservasi, COALESCE(r.alasan_batal, '-') as alasan_batal, b.judul_buku, COALESCE(NULLIF(TRIM(a.program_studi), ''), 'Tidak diisi') as prodi")
            ->orderByDesc('r.tanggal_reservasi')
            ->limit(100)
            ->get();

        return [
            'title' => 'Detail Antrean & Riwayat Reservasi',
            'subtitle' => 'Periode '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').'.',
            'headers' => ['ID Reservasi', 'Tanggal Reservasi', 'Program Studi', 'Judul Buku', 'Status', 'Keterangan'],
            'rows' => $items->map(fn ($r): array => [
                $r->id_reservasi,
                Carbon::parse($r->tanggal_reservasi)->format('d M Y H:i'),
                $r->prodi,
                $r->judul_buku,
                $r->status_reservasi,
                $r->alasan_batal,
            ])->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownKategori(CarbonInterface $start, CarbonInterface $end, string $idKategori): array
    {
        $query = DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->join('buku as b', 'b.id_buku', '=', 'dp.id_buku')
            ->leftJoin('kategori as k', 'k.id_kategori', '=', 'b.id_kategori')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()]);

        if ($idKategori !== '' && $idKategori !== 'others') {
            $query->where('b.id_kategori', $idKategori);
        }

        $items = $query
            ->selectRaw("b.id_buku, b.judul_buku, COALESCE(k.nama_kategori, 'Tanpa kategori') as kategori, b.stok_tersedia, b.jumlah_total, SUM(dp.jumlah) as total_pinjam")
            ->groupBy('b.id_buku', 'b.judul_buku', 'k.nama_kategori', 'b.stok_tersedia', 'b.jumlah_total')
            ->orderByDesc('total_pinjam')
            ->limit(100)
            ->get();

        return [
            'title' => 'Judul Buku per Kategori',
            'subtitle' => 'Akumulasi peminjaman buku pada periode '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').'.',
            'headers' => ['ID Buku', 'Judul Buku', 'Kategori', 'Total Dipinjam', 'Stok Tersedia', 'Total Eksemplar'],
            'rows' => $items->map(fn ($r): array => [
                $r->id_buku,
                $r->judul_buku,
                $r->kategori,
                (int) $r->total_pinjam,
                (int) $r->stok_tersedia,
                (int) $r->jumlah_total,
            ])->all(),
            'total' => $items->count(),
        ];
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownBuku(CarbonInterface $start, CarbonInterface $end, string $idBuku): array
    {
        return $this->drilldownPeminjaman($start, $end, '', $idBuku, 'program_studi', '');
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownSegmen(string $dimensi, string $segmen, CarbonInterface $start, CarbonInterface $end): array
    {
        return $this->drilldownPeminjaman($start, $end, '', '', $dimensi, $segmen);
    }

    /**
     * @return array{title: string, subtitle: string, headers: array<int, string>, rows: array<int, array<int, string|int>>, total: int}
     */
    private function drilldownHeatmap(CarbonInterface $start, CarbonInterface $end, int $hari, ?int $jam): array
    {
        $lower = $start->copy()->startOfDay()->toDateTimeString();
        $upper = $end->copy()->endOfDay()->toDateTimeString();

        $logs = DB::table('log_aktivitas')
            ->where('kategori', 'sirkulasi')
            ->whereBetween('created_at', [$lower, $upper])
            ->orderByDesc('created_at')
            ->get()
            ->filter(function ($row) use ($hari, $jam): bool {
                $dt = Carbon::parse($row->created_at);
                $matchHari = $hari === 0 || $dt->dayOfWeekIso === $hari;
                $matchJam = $jam === null || (int) $dt->format('G') === $jam;

                return $matchHari && $matchJam;
            })
            ->take(80)
            ->map(fn ($row): array => [
                Carbon::parse($row->created_at)->format('d M Y H:i'),
                'Sirkulasi',
                $row->judul,
                $row->objek ?? '-',
                $row->status,
            ]);

        $rsvs = DB::table('reservasi as r')
            ->join('buku as b', 'b.id_buku', '=', 'r.id_buku')
            ->whereBetween('r.tanggal_reservasi', [$lower, $upper])
            ->select('r.id_reservasi', 'r.tanggal_reservasi', 'r.status_reservasi', 'b.judul_buku')
            ->orderByDesc('r.tanggal_reservasi')
            ->get()
            ->filter(function ($row) use ($hari, $jam): bool {
                $dt = Carbon::parse($row->tanggal_reservasi);
                $matchHari = $hari === 0 || $dt->dayOfWeekIso === $hari;
                $matchJam = $jam === null || (int) $dt->format('G') === $jam;

                return $matchHari && $matchJam;
            })
            ->take(40)
            ->map(fn ($row): array => [
                Carbon::parse($row->tanggal_reservasi)->format('d M Y H:i'),
                'Reservasi',
                $row->judul_buku,
                $row->id_reservasi,
                $row->status_reservasi,
            ]);

        $rows = $logs->concat($rsvs)->values()->all();
        $hariLabel = self::HARI[$hari] ?? 'Semua Hari';
        $jamLabel = $jam !== null ? sprintf('%02d:00–%02d:59', $jam, $jam) : 'Semua Jam';

        return [
            'title' => 'Detail Aktivitas Slot '.$hariLabel.' ('.$jamLabel.')',
            'subtitle' => 'Aktivitas sirkulasi dan reservasi pada rentang '.$start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y').'.',
            'headers' => ['Waktu', 'Sumber', 'Aktivitas / Judul', 'Referensi', 'Status'],
            'rows' => $rows,
            'total' => count($rows),
        ];
    }

    private function countPeminjaman(CarbonInterface $start, CarbonInterface $end): int
    {
        return Peminjaman::query()
            ->whereIn('status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->count();
    }

    private function countPengembalian(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) DB::table('pengembalian')
            ->whereBetween('tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->count();
    }

    private function countReservasi(CarbonInterface $start, CarbonInterface $end): int
    {
        return Reservasi::query()
            ->whereBetween('tanggal_reservasi', [$start->copy()->startOfDay()->toDateTimeString(), $end->copy()->endOfDay()->toDateTimeString()])
            ->count();
    }

    private function countReservasiStatus(CarbonInterface $start, CarbonInterface $end, string $status): int
    {
        return Reservasi::query()
            ->where('status_reservasi', $status)
            ->whereBetween('tanggal_reservasi', [$start->copy()->startOfDay()->toDateTimeString(), $end->copy()->endOfDay()->toDateTimeString()])
            ->count();
    }

    private function sumDenda(CarbonInterface $start, CarbonInterface $end): float
    {
        return (float) DB::table('denda as d')
            ->join('pengembalian as pg', 'pg.id_pengembalian', '=', 'd.id_pengembalian')
            ->whereBetween('pg.tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->sum('d.total_denda');
    }

    private function sumDendaLunas(CarbonInterface $start, CarbonInterface $end): float
    {
        return (float) DB::table('denda as d')
            ->join('pengembalian as pg', 'pg.id_pengembalian', '=', 'd.id_pengembalian')
            ->where('d.status_pembayaran', 'Lunas')
            ->whereBetween('pg.tanggal_kembali', [$start->toDateString(), $end->toDateString()])
            ->sum('d.total_denda');
    }

    private function sumEksemplarDipinjam(CarbonInterface $start, CarbonInterface $end): int
    {
        return (int) DB::table('detail_peminjaman as dp')
            ->join('peminjaman as p', 'p.id_peminjaman', '=', 'dp.id_peminjaman')
            ->whereIn('p.status_peminjaman', ['Dipinjam', 'Sebagian', 'Selesai'])
            ->whereBetween('p.tanggal_pinjam', [$start->toDateString(), $end->toDateString()])
            ->sum('dp.jumlah');
    }

    /**
     * @param  callable(Builder): void|null  $scope
     * @return Collection<string, int>
     */
    private function monthlyCount(string $table, string $column, CarbonInterface $start, CarbonInterface $end, ?callable $scope = null)
    {
        $isDateTime = $column === 'tanggal_reservasi';
        $lower = $isDateTime ? $start->copy()->startOfDay()->toDateTimeString() : $start->toDateString();
        $upper = $isDateTime ? $end->copy()->endOfDay()->toDateTimeString() : $end->toDateString();

        $query = DB::table($table)
            ->whereBetween($column, [$lower, $upper])
            ->selectRaw($this->monthExpression($column).' as bulan, COUNT(*) as total')
            ->groupBy('bulan');

        if ($scope !== null) {
            $scope($query);
        }

        return $query->pluck('total', 'bulan');
    }

    /**
     * @param  array<int, string>  $keys
     * @param  Collection<string, mixed>|array<string, mixed>  $values
     * @return array<int, int>
     */
    private function fillSeries(array $keys, $values): array
    {
        $series = [];
        foreach ($keys as $key) {
            $series[] = $values[$key] ?? 0;
        }

        return $series;
    }

    private function monthExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }

    private function dayOfWeekExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%w', {$column}) AS INTEGER)",
            // EXTRACT(DOW) sudah memakai 0 = Minggu, sama seperti strftime('%w').
            'pgsql' => "EXTRACT(DOW FROM {$column})::int",
            default => "(DAYOFWEEK({$column}) - 1)",
        };
    }

    private function hourExpression(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%H', {$column}) AS INTEGER)",
            'pgsql' => "EXTRACT(HOUR FROM {$column})::int",
            default => "HOUR({$column})",
        };
    }

    private function labelForKey(string $key): string
    {
        $parts = explode('-', $key);
        $month = (int) ($parts[1] ?? 1);
        $year = (string) ($parts[0] ?? '');

        return (self::BULAN[$month] ?? 'Jan').' '.substr($year, 2);
    }

    private function delta(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function parseDate(?string $value): ?Carbon
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }

    private function cacheEnabled(): bool
    {
        return ! app()->environment('testing') && config('cache.default') !== 'array';
    }
}
