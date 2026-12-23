<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan Eksekutif BI Dashboard — SiPustaka</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; color: #1F3A2E; margin: 24px; font-size: 11.5px; line-height: 1.45; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #2F5D46; padding-bottom: 12px; margin-bottom: 16px; }
        .head h1 { margin: 0 0 4px; font-size: 18px; color: #2F5D46; }
        .meta { color: #55665D; font-size: 11px; }
        .actions { display: flex; gap: 8px; }
        .actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 7px 14px; border-radius: 8px; border: 1px solid #DDE5DF; background: #2F5D46; color: #fff; font-weight: 600; cursor: pointer; text-decoration: none; font-size: 11.5px; line-height: 1.2; white-space: nowrap; }
        .btn--ghost { background: #fff; color: #1F3A2E; }
        .head { gap: 16px; flex-wrap: wrap; }
        h2 { margin: 18px 0 8px; font-size: 13px; color: #2F5D46; border-left: 3px solid #E07B39; padding-left: 8px; }
        .kpi-strip { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
        .kpi-box { border: 1px solid #DDE5DF; border-radius: 10px; padding: 10px 12px; background: #FAF4EC; }
        .kpi-box span { display: block; font-size: 10px; color: #55665D; text-transform: uppercase; letter-spacing: 0.04em; }
        .kpi-box strong { display: block; font-size: 16px; margin-top: 3px; color: #1F3A2E; }
        .kpi-box small { display: block; font-size: 10px; color: #55665D; margin-top: 2px; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 6px; }
        th, td { border: 1px solid #DDE5DF; padding: 6px 8px; text-align: left; }
        th { background: #F1F5F2; font-weight: 700; font-size: 10.5px; color: #1F3A2E; }
        tr:nth-child(even) td { background: #FAFAFA; }
        .note { margin-top: 8px; padding: 9px 11px; border: 1px dashed #DDE5DF; border-radius: 8px; background: #FAF4EC; font-size: 10.5px; color: #55665D; }
        .num { text-align: right; font-variant-numeric: tabular-nums; }
        @media print {
            .actions { display: none; }
            body { margin: 0; }
            .page-break { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php
        $summary = $bi['summary'];
        $fmtDelta = function (?float $delta): string {
            if ($delta === null) {
                return 'Pembanding belum ada';
            }
            $prefix = $delta > 0 ? '+' : '';
            return $prefix.number_format($delta, 1, ',', '.').'% vs periode lalu';
        };
    @endphp

    <div class="head">
        <div>
            <h1>Ringkasan Eksekutif BI Dashboard Pimpinan</h1>
            <div class="meta">SiPustaka &bull; Periode: {{ $periodeLabel }} &bull; Dicetak: {{ $generatedAt }} oleh {{ $generatedBy }}</div>
        </div>
        <div class="actions">
            <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
            <a class="btn btn--ghost" href="{{ route('kepala.dashboard', ['periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}">Kembali ke Dashboard</a>
        </div>
    </div>

    <h2>1. Lapis Descriptive — Ringkasan Kinerja Utama</h2>
    <div class="kpi-strip">
        <div class="kpi-box">
            <span>Volume Peminjaman (K1)</span>
            <strong>{{ number_format($summary['peminjaman'], 0, ',', '.') }}</strong>
            <small>{{ $fmtDelta($summary['peminjaman_delta']) }}</small>
        </div>
        <div class="kpi-box">
            <span>Overdue Rate (K4)</span>
            <strong>{{ $summary['overdue_rate'] !== null ? number_format($summary['overdue_rate'], 1, ',', '.').'%' : '–' }}</strong>
            <small>{{ number_format($summary['overdue_aktif'], 0, ',', '.') }} dari {{ number_format($summary['peminjaman_aktif'], 0, ',', '.') }} pinjaman aktif</small>
        </div>
        <div class="kpi-box">
            <span>Denda Timbul (K5 / K6)</span>
            <strong>Rp{{ number_format($summary['denda_timbul'], 0, ',', '.') }}</strong>
            <small>Tertagih {{ $summary['collection_rate'] !== null ? number_format($summary['collection_rate'], 1, ',', '.').'%' : '–' }}</small>
        </div>
        <div class="kpi-box">
            <span>Reservasi (K7 / K8)</span>
            <strong>{{ number_format($summary['reservasi'], 0, ',', '.') }}</strong>
            <small>Fulfillment {{ $summary['fulfillment_rate'] !== null ? number_format($summary['fulfillment_rate'], 1, ',', '.').'%' : '–' }}</small>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Indikator Operasional</th>
                <th class="num">Nilai</th>
                <th>Ambang Indikatif (Asumsi Evaluasi)</th>
                <th>Interpretasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bi['ratios'] as $ratio)
                <tr>
                    <td><strong>{{ $ratio['kode'] }}</strong></td>
                    <td>{{ $ratio['label'] }}</td>
                    <td class="num">
                        @if ($ratio['nilai'] === null)
                            –
                        @elseif ($ratio['format'] === 'kali')
                            {{ number_format((float) $ratio['nilai'], 2, ',', '.') }}x
                        @else
                            {{ number_format((float) $ratio['nilai'], 1, ',', '.') }}%
                        @endif
                    </td>
                    <td>{{ $ratio['ambang'] }}</td>
                    <td>{{ $ratio['catatan'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="grid-2 page-break">
        <div>
            <h2>2. Lapis Diagnostic — Komposisi Kategori</h2>
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th class="num">Eksemplar</th>
                        <th class="num">Porsi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bi['categories'] as $cat)
                        <tr>
                            <td>{{ $cat['label'] }}</td>
                            <td class="num">{{ number_format($cat['total'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($cat['persen'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">Belum ada data peminjaman kategori.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            <h2>Segmentasi {{ $filter['dimensi'] === 'fakultas' ? 'Fakultas' : 'Program Studi' }}</h2>
            <table>
                <thead>
                    <tr>
                        <th>Segmen</th>
                        <th class="num">Eksemplar</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Overdue Rate</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bi['segments'] as $seg)
                        <tr>
                            <td>{{ $seg['label'] }}</td>
                            <td class="num">{{ number_format($seg['total'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($seg['transaksi'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($seg['overdue_rate'], 1, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada data segmentasi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="page-break">
        <h2>Top 10 Judul Buku &amp; Analisis Pareto</h2>
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th class="num">Dipinjam</th>
                    <th class="num">Kontribusi</th>
                    <th class="num">Kumulatif</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bi['top_books'] as $idx => $book)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $book['label'] }}</td>
                        <td>{{ $book['kategori'] }}</td>
                        <td class="num">{{ number_format($book['total'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($book['persen'], 1, ',', '.') }}%</td>
                        <td class="num">{{ number_format($book['kumulatif_persen'], 1, ',', '.') }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada data peminjaman buku pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="grid-2 page-break">
        <div>
            <h2>3. Lapis Predictive — Proyeksi Permintaan</h2>
            @if ($bi['forecast']['tersedia'])
                <table>
                    <thead>
                        <tr>
                            <th>Bulan Proyeksi</th>
                            <th class="num">Estimasi Peminjaman</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bi['forecast']['labels'] as $i => $lbl)
                            <tr>
                                <td>{{ $lbl }}</td>
                                <td class="num">{{ number_format($bi['forecast']['values'][$i] ?? 0, 0, ',', '.') }} transaksi</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="note">
                    <strong>Metode:</strong> {{ $bi['forecast']['metode_label'] }}.
                    Kebutuhan puncak diperkirakan <strong>{{ number_format($bi['forecast']['proyeksi_eksemplar'], 0, ',', '.') }} eksemplar</strong>
                    (estimasi selisih tambahan: {{ number_format($bi['forecast']['estimasi_tambahan_eksemplar'], 0, ',', '.') }} eksemplar).<br>
                    {{ $bi['forecast']['catatan'] }}
                </div>
            @else
                <div class="note">{{ $bi['forecast']['catatan'] }}</div>
            @endif
        </div>

        <div>
            <h2>4. Lapis Prescriptive — Top 5 SPK SAW ({{ $periodeSpk }} bln)</h2>
            <table>
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Judul Buku</th>
                        <th class="num">Skor</th>
                        <th>Rekomendasi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($prioritas as $row)
                        <tr>
                            <td>#{{ $row['peringkat'] }}</td>
                            <td>{{ $row['judul_buku'] }}</td>
                            <td class="num">{{ number_format((float) $row['skor'], 3, ',', '.') }}</td>
                            <td>{{ $row['rekomendasi'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Belum ada data buku untuk dinilai SAW.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="note">
                Bobot aktif: C1 {{ $bobotAktif['c1'] }}% &bull; C2 {{ $bobotAktif['c2'] }}% &bull; C3 {{ $bobotAktif['c3'] }}% &bull; C4 {{ $bobotAktif['c4'] }}% &bull; C5 {{ $bobotAktif['c5'] }}%.
            </div>
        </div>
    </div>
</body>
</html>
