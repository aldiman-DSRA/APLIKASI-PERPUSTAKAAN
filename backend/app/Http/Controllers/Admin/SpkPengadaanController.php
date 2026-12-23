<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HitungSpkRequest;
use App\Models\LogAktivitas;
use App\Services\Spk\PengadaanDataService;
use App\Services\Spk\SawService;
use App\Support\CsvSanitizer;
use App\Support\LibrarySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpkPengadaanController extends Controller
{
    public function __construct(
        private readonly PengadaanDataService $dataService,
        private readonly SawService $sawService,
    ) {}

    private function indexRouteName(): string
    {
        return request()->routeIs('kepala.*') ? 'kepala.spk.pengadaan.index' : 'admin.spk.pengadaan.index';
    }

    public function index(): View
    {
        $periode = (int) LibrarySettings::get('spk_periode_bulan', 12);
        if (! in_array($periode, [6, 12, 24], true)) {
            $periode = 12;
        }

        $mulai = now()->subMonthsNoOverflow($periode)->startOfDay();
        $selesai = now()->endOfDay();
        $data = $this->dataService->build($mulai, $selesai);

        $bobot = [];
        foreach (array_keys(SawService::CRITERIA) as $key) {
            $bobot[$key] = (float) LibrarySettings::get('spk_'.$key.'_bobot', SawService::DEFAULT_WEIGHTS[$key]);
        }

        return view('admin.spk.pengadaan.index', [
            'criteria' => SawService::CRITERIA,
            'bobotDefault' => $bobot,
            'periodeDefault' => $periode,
            'ringkasan' => $data['ringkasan'],
            'mulaiDefault' => $mulai->toDateString(),
            'selesaiDefault' => $selesai->toDateString(),
        ]);
    }

    public function hitung(HitungSpkRequest $request): View
    {
        [$mulai, $selesai] = $request->range();
        $data = $this->dataService->build($mulai, $selesai);
        $hasil = $this->sawService->hitung($data['alternatives'], $request->bobotFraksi());

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        $bobotPersen = $request->bobotPersen();
        $payload = [
            'rows' => $hasil['rows'],
            'criteria' => SawService::CRITERIA,
            'bobotPersen' => $bobotPersen,
            'weights' => $hasil['weights'],
            'maxBenefit' => $hasil['max_benefit'],
            'minCost' => $hasil['min_cost'],
            'semuaCostNol' => $hasil['semua_cost_nol'],
            'ringkasan' => $data['ringkasan'],
            'periode' => (string) $request->input('periode'),
            'mulai' => $mulai->toDateString(),
            'selesai' => $selesai->toDateString(),
            'periodeLabel' => $request->labelPeriode(),
            'dihitungPada' => now()->format('d M Y H:i'),
            'dihitungOleh' => $pelaku,
        ];

        $request->session()->put('spk.hasil', $payload);

        if ($request->routeIs('admin.*')) {
            LibrarySettings::setMany([
                'spk_c1_bobot' => $bobotPersen['c1'],
                'spk_c2_bobot' => $bobotPersen['c2'],
                'spk_c3_bobot' => $bobotPersen['c3'],
                'spk_c4_bobot' => $bobotPersen['c4'],
                'spk_c5_bobot' => $bobotPersen['c5'],
                'spk_periode_bulan' => $request->input('periode') === 'custom' ? 12 : (int) $request->input('periode'),
            ]);
        }

        LogAktivitas::catat(
            'spk',
            'Hitung SPK Pengadaan',
            $pelaku.' menghitung prioritas pengadaan periode '.$payload['periodeLabel']
                .' dengan bobot C1 '.$bobotPersen['c1'].'%, C2 '.$bobotPersen['c2']
                .'%, C3 '.$bobotPersen['c3'].'%, C4 '.$bobotPersen['c4']
                .'%, C5 '.$bobotPersen['c5'].'% untuk '.$data['ringkasan']['total_buku'].' judul.',
            $pelaku,
            'spk-pengadaan',
        );

        return view('admin.spk.pengadaan.hasil', $payload);
    }

    public function hasil(Request $request): View|RedirectResponse
    {
        $payload = $request->session()->get('spk.hasil');

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route($this->indexRouteName())
                ->with('error', 'Belum ada hasil perhitungan. Silakan jalankan SPK terlebih dahulu.');
        }

        return view('admin.spk.pengadaan.hasil', $payload);
    }

    public function export(Request $request): StreamedResponse|RedirectResponse
    {
        $payload = $request->session()->get('spk.hasil');

        if (! is_array($payload) || empty($payload['rows'])) {
            return redirect()
                ->route($this->indexRouteName())
                ->with('error', 'Belum ada hasil perhitungan yang dapat diekspor.');
        }

        $pelaku = auth('petugas')->user()?->nama_petugas ?? 'Admin';
        LogAktivitas::catat(
            'spk',
            'Ekspor CSV SPK Pengadaan',
            $pelaku.' mengekspor hasil SPK pengadaan periode '.$payload['periodeLabel'].'.',
            $pelaku,
            'spk-pengadaan',
        );

        $filename = 'spk-pengadaan-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($payload): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Peringkat',
                'ID Buku',
                'Judul Buku',
                'Kategori',
                'Penerbit',
                'C1 Frekuensi Peminjaman',
                'C2 Antrean Reservasi',
                'C3 Tekanan Stok',
                'C4 Kerusakan/Kehilangan',
                'C5 Harga Satuan (Rp)',
                'Keterangan Harga',
                'Skor SAW',
                'Rekomendasi',
            ]);

            foreach ($payload['rows'] as $row) {
                fputcsv($handle, CsvSanitizer::row([
                    $row['peringkat'],
                    $row['id_buku'],
                    $row['judul_buku'],
                    $row['kategori'],
                    $row['penerbit'],
                    $row['c1'],
                    $row['c2'],
                    number_format((float) $row['c3'], 4, '.', ''),
                    $row['c4'],
                    $row['c5'] !== null ? number_format((float) $row['c5'], 0, '.', '') : '',
                    $row['harga_estimasi'] ? 'Estimasi median kategori' : ($row['harga_tersedia'] ? 'Data aktual' : 'Tidak diketahui'),
                    number_format((float) $row['skor'], 6, '.', ''),
                    $row['rekomendasi'],
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
