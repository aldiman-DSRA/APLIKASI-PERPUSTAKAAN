<?php

namespace App\Http\Controllers\Petugas;

use App\Http\Controllers\Controller;
use App\Models\Denda;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Support\CsvSanitizer;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TransaksiController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = trim((string) $request->query('jenis', 'all'));
        if (! in_array($jenis, ['all', 'pinjam', 'kembali', 'denda'], true)) {
            $jenis = 'all';
        }
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));

        $allRows = $this->collectRows($q, $jenis, $dari, $sampai);

        $perPage = 15;
        $page = max(1, (int) $request->query('page', 1));
        $pagedRows = $allRows->slice(($page - 1) * $perPage, $perPage)->values();

        $paginator = new LengthAwarePaginator(
            $pagedRows,
            $allRows->count(),
            $perPage,
            $page,
            [
                'path' => route('petugas.transaksi'),
                'query' => $request->query(),
            ]
        );

        $timeline = ($q === '' && $jenis === 'all' && $dari === '' && $sampai === '')
            ? $allRows->take(8)->values()
            : $this->collectRows('', 'all', '', '')->take(8)->values();

        return view('petugas.transaksi', [
            'transaksi' => $paginator,
            'timeline' => $timeline,
            'q' => $q,
            'jenis' => $jenis,
            'dari' => $dari,
            'sampai' => $sampai,
            'totalPinjam' => Peminjaman::query()->count(),
            'totalKembali' => Pengembalian::query()->count(),
            'totalDenda' => (float) Denda::query()->sum('total_denda'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $jenis = trim((string) $request->query('jenis', 'all'));
        if (! in_array($jenis, ['all', 'pinjam', 'kembali', 'denda'], true)) {
            $jenis = 'all';
        }
        $dari = trim((string) $request->query('dari', ''));
        $sampai = trim((string) $request->query('sampai', ''));

        $rows = $this->collectRows($q, $jenis, $dari, $sampai);
        $filename = 'riwayat-transaksi-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['ID Transaksi', 'Nama Pemustaka', 'NIM/NIDN', 'Jenis', 'Buku', 'Jumlah', 'Tanggal', 'Status', 'Denda']);

            foreach ($rows as $row) {
                fputcsv($handle, CsvSanitizer::row([
                    $row['id'],
                    $row['nama'],
                    $row['nim'],
                    $row['jenis_label'],
                    $row['buku'],
                    $row['jumlah'],
                    $row['waktu'],
                    $row['status_label'],
                    $row['total_denda'] > 0 ? 'Rp'.number_format($row['total_denda'], 0, ',', '.') : '-',
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function collectRows(string $q, string $jenis, string $dari, string $sampai): Collection
    {
        $rows = collect();

        if (in_array($jenis, ['all', 'pinjam'], true)) {
            $peminjaman = Peminjaman::query()
                ->with(['anggota', 'details.buku'])
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($nested) use ($q) {
                        $nested->whereLike('id_peminjaman', '%'.$q.'%')
                            ->orWhereHas('anggota', function ($a) use ($q) {
                                $a->whereLike('nama_lengkap', '%'.$q.'%')
                                    ->orWhereLike('nim_nidn', '%'.$q.'%');
                            })
                            ->orWhereHas('details.buku', function ($b) use ($q) {
                                $b->whereLike('judul_buku', '%'.$q.'%');
                            });
                    });
                })
                ->when($dari !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '>=', $dari))
                ->when($sampai !== '', fn ($query) => $query->whereDate('tanggal_pinjam', '<=', $sampai))
                ->orderByDesc('tanggal_pinjam')
                ->orderByDesc('id_peminjaman')
                ->get();

            foreach ($peminjaman as $item) {
                if ($item->anggota === null) {
                    continue;
                }

                $judul = $item->details
                    ->map(fn ($detail) => $detail->buku?->judul_buku)
                    ->filter()
                    ->join(', ');

                $statusClass = match ($item->status_peminjaman) {
                    'Ditolak', 'Dibatalkan' => 'danger',
                    'Menunggu' => 'warn',
                    default => 'ok',
                };

                $rows->push([
                    'id' => $item->id_peminjaman,
                    'nama' => $item->anggota->nama_lengkap,
                    'nim' => $item->anggota->nim_nidn,
                    'jenis' => 'pinjam',
                    'jenis_label' => 'Pinjam',
                    'buku' => $judul !== '' ? $judul : '-',
                    'jumlah' => $item->details->sum('jumlah'),
                    'waktu' => $item->tanggal_pinjam->format('d M Y'),
                    'waktu_sort' => $item->tanggal_pinjam->timestamp,
                    'status_class' => $statusClass,
                    'status_label' => $item->status_peminjaman,
                    'total_denda' => 0.0,
                    'url' => route('petugas.sirkulasi', ['q' => $item->anggota->nim_nidn]),
                ]);
            }
        }

        if (in_array($jenis, ['all', 'kembali', 'denda'], true)) {
            $pengembalian = Pengembalian::query()
                ->with(['peminjaman.anggota', 'details.detailPeminjaman.buku', 'denda'])
                ->when($jenis === 'denda', fn ($query) => $query->whereHas('denda'))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($nested) use ($q) {
                        $nested->whereLike('id_pengembalian', '%'.$q.'%')
                            ->orWhereHas('peminjaman.anggota', function ($a) use ($q) {
                                $a->whereLike('nama_lengkap', '%'.$q.'%')
                                    ->orWhereLike('nim_nidn', '%'.$q.'%');
                            })
                            ->orWhereHas('details.detailPeminjaman.buku', function ($b) use ($q) {
                                $b->whereLike('judul_buku', '%'.$q.'%');
                            });
                    });
                })
                ->when($dari !== '', fn ($query) => $query->whereDate('tanggal_kembali', '>=', $dari))
                ->when($sampai !== '', fn ($query) => $query->whereDate('tanggal_kembali', '<=', $sampai))
                ->orderByDesc('tanggal_kembali')
                ->orderByDesc('id_pengembalian')
                ->get();

            foreach ($pengembalian as $item) {
                $anggota = $item->peminjaman?->anggota;

                if ($anggota === null) {
                    continue;
                }

                $judul = $item->details
                    ->map(fn ($detail) => $detail->detailPeminjaman?->buku?->judul_buku)
                    ->filter()
                    ->join(', ');

                $kondisi = $item->details
                    ->map(fn ($detail) => $detail->kondisi_buku)
                    ->filter()
                    ->unique()
                    ->join(', ');

                $totalDenda = (float) $item->denda->sum('total_denda');

                $rows->push([
                    'id' => $item->id_pengembalian,
                    'nama' => $anggota->nama_lengkap,
                    'nim' => $anggota->nim_nidn,
                    'jenis' => 'kembali',
                    'jenis_label' => 'Kembali'.($kondisi !== '' && $kondisi !== 'Baik' ? ' ('.$kondisi.')' : ''),
                    'buku' => $judul !== '' ? $judul : '-',
                    'jumlah' => $item->details->count(),
                    'waktu' => $item->tanggal_kembali->format('d M Y'),
                    'waktu_sort' => $item->tanggal_kembali->timestamp,
                    'status_class' => $totalDenda > 0 ? 'warn' : 'ok',
                    'status_label' => $totalDenda > 0 ? 'Denda' : 'Selesai',
                    'total_denda' => $totalDenda,
                    'url' => route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]),
                ]);
            }
        }

        return $rows
            ->sortByDesc(fn ($row) => $row['waktu_sort'].'-'.$row['id'])
            ->values();
    }
}
