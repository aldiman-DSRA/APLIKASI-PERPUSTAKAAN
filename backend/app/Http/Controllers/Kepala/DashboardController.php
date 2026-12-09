<?php

namespace App\Http\Controllers\Kepala;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Services\Analytics\DashboardAnalyticsService;
use App\Services\Spk\PengadaanDataService;
use App\Services\Spk\SawService;
use App\Support\LibrarySettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const PERIODE_VALID = ['6-bulan', '12-bulan', '24-bulan', 'bulan-ini', 'bulan-lalu', 'tahun-ini', 'kustom'];

    private const DRILLDOWN_METRICS = [
        'peminjaman',
        'pengembalian',
        'overdue',
        'denda',
        'reservasi',
        'kategori',
        'buku',
        'segmen',
        'heatmap',
    ];

    public function __construct(private DashboardAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $context = $this->resolveContext($request);
        $spk = $this->resolveSpk($request);

        $logPengadaan = LogAktivitas::query()
            ->where('kategori', 'spk')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('kepala.dashboard', [
            'bi' => $context['bi'],
            'filter' => $context['filter'],
            'periodeLabel' => $context['bounds']['label'],
            'prioritas' => collect($spk['hasil']['rows'])->take(5)->all(),
            'ringkasan' => $spk['data']['ringkasan'],
            'logPengadaan' => $logPengadaan,
            'periodeSpk' => $spk['periodeSpk'],
            'bobotAktif' => $spk['bobot'],
            'criteria' => SawService::CRITERIA,
            'sensitivity' => $spk['sensitivity'],
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $context = $this->resolveContext($request);
        $spk = $this->resolveSpk($request);

        return response()->json([
            'bi' => $context['bi'],
            'filter' => $context['filter'],
            'periode_label' => $context['bounds']['label'],
            'bobot_aktif' => $spk['bobot'],
            'saw_sensitivity' => $spk['sensitivity'],
        ]);
    }

    public function drilldown(Request $request, string $metrik): View|JsonResponse
    {
        if (! in_array($metrik, self::DRILLDOWN_METRICS, true)) {
            abort(404);
        }

        $context = $this->resolveContext($request);
        $result = $this->analytics->drilldown($metrik, $context['bounds'], [
            'bulan' => $request->query('bulan'),
            'id_kategori' => $request->query('id_kategori'),
            'id_buku' => $request->query('id_buku'),
            'segmen' => $request->query('segmen'),
            'dimensi' => $request->query('dimensi', 'program_studi'),
            'hari' => $request->query('hari'),
            'jam' => $request->query('jam'),
        ]);

        if ($request->expectsJson() || $request->query('format') === 'json') {
            return response()->json($result);
        }

        return view('kepala.drilldown', [
            'metrik' => $metrik,
            'drilldown' => $result,
            'filter' => $context['filter'],
            'periodeLabel' => $context['bounds']['label'],
        ]);
    }

    public function export(Request $request): View
    {
        $context = $this->resolveContext($request);
        $spk = $this->resolveSpk($request);
        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Kepala Perpustakaan';

        LogAktivitas::catat(
            'laporan',
            'Export Ringkasan BI Pimpinan (PDF)',
            $pelaku.' mencetak ringkasan eksekutif BI periode '.$context['bounds']['label'].'.',
            $pelaku,
            'bi-dashboard',
        );

        return view('kepala.export-pdf', [
            'bi' => $context['bi'],
            'filter' => $context['filter'],
            'periodeLabel' => $context['bounds']['label'],
            'prioritas' => collect($spk['hasil']['rows'])->take(5)->all(),
            'bobotAktif' => $spk['bobot'],
            'periodeSpk' => $spk['periodeSpk'],
            'generatedAt' => now()->format('d M Y H:i'),
            'generatedBy' => $pelaku,
        ]);
    }

    /**
     * @return array{bounds: array<string, mixed>, bi: array<string, mixed>, filter: array<string, mixed>}
     */
    private function resolveContext(Request $request): array
    {
        $periode = (string) $request->query('periode', '12-bulan');
        if (! in_array($periode, self::PERIODE_VALID, true)) {
            $periode = '12-bulan';
        }

        $dimensi = (string) $request->query('dimensi', 'program_studi');
        if (! in_array($dimensi, ['program_studi', 'fakultas'], true)) {
            $dimensi = 'program_studi';
        }

        $horizon = (int) $request->query('horizon', 3);
        if (! in_array($horizon, [3, 6], true)) {
            $horizon = 3;
        }

        $metode = (string) $request->query('metode', 'moving_average');
        if (! in_array($metode, ['moving_average', 'linear_regression'], true)) {
            $metode = 'moving_average';
        }

        $bounds = $this->analytics->periodBounds(
            $periode,
            $request->query('dari') !== null ? (string) $request->query('dari') : null,
            $request->query('sampai') !== null ? (string) $request->query('sampai') : null,
        );

        $bi = $this->analytics->build($bounds, [
            'dimensi' => $dimensi,
            'horizon' => $horizon,
            'metode' => $metode,
        ]);

        return [
            'bounds' => $bounds,
            'bi' => $bi,
            'filter' => [
                'periode' => $bounds['periode'],
                'dari' => $bounds['dari'],
                'sampai' => $bounds['sampai'],
                'dimensi' => $dimensi,
                'horizon' => $horizon,
                'metode' => $metode,
            ],
        ];
    }

    /**
     * @return array{periodeSpk: int, data: array<string, mixed>, bobot: array<string, float>, hasil: array<string, mixed>, sensitivity: array<string, mixed>}
     */
    private function resolveSpk(Request $request): array
    {
        $periodeSpk = (int) LibrarySettings::get('spk_periode_bulan', 12);
        if (! in_array($periodeSpk, [6, 12, 24], true)) {
            $periodeSpk = 12;
        }

        $data = app(PengadaanDataService::class)->build(
            now()->subMonthsNoOverflow($periodeSpk)->startOfDay(),
            now()->endOfDay(),
        );

        $bobot = [];
        foreach (array_keys(SawService::CRITERIA) as $key) {
            $bobot[$key] = (float) LibrarySettings::get('spk_'.$key.'_bobot', SawService::DEFAULT_WEIGHTS[$key]);
        }
        if (array_sum($bobot) <= 0) {
            $bobot = SawService::DEFAULT_WEIGHTS;
        }

        $hasil = app(SawService::class)->hitung($data['alternatives'], $bobot);

        $whatIf = $bobot;
        $hasCustomWhatIf = false;
        foreach (array_keys(SawService::CRITERIA) as $key) {
            if ($request->query('bobot_'.$key) !== null) {
                $whatIf[$key] = max(0.0, (float) $request->query('bobot_'.$key));
                $hasCustomWhatIf = true;
            }
        }
        if (! $hasCustomWhatIf || array_sum($whatIf) <= 0) {
            $whatIf = $bobot;
        }

        $sensitivity = $this->analytics->sawSensitivity($data['alternatives'], $bobot, $whatIf);

        return [
            'periodeSpk' => $periodeSpk,
            'data' => $data,
            'bobot' => $bobot,
            'hasil' => $hasil,
            'sensitivity' => $sensitivity,
        ];
    }
}
