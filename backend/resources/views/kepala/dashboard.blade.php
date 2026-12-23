@extends('admin.layouts.app')

@section('title', 'Dashboard Pimpinan')
@section('breadcrumb', 'Dashboard Pimpinan')

@push('styles')
<style>
    .bi-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 20px;
        padding: 14px 18px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-card);
        background: var(--color-surface);
        box-shadow: var(--shadow-soft);
    }

    .bi-filter-form {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        gap: 10px;
    }

    .bi-field {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .bi-field label {
        font-size: 10px;
        font-weight: 600;
        color: var(--color-text-muted);
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .bi-field select,
    .bi-field input[type="date"],
    .bi-field input[type="number"] {
        height: 36px;
        padding: 0 10px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-background);
        color: var(--color-text);
        font-size: 12px;
        font-family: inherit;
    }

    .bi-filter-meta {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        color: var(--color-text-muted);
    }

    .bi-kpi-link {
        display: block;
        color: inherit;
        text-decoration: none;
    }

    .bi-kpi-link:hover .kpi {
        border-color: color-mix(in srgb, var(--color-primary) 38%, var(--color-border));
        transform: translateY(-1px);
    }

    .kpi {
        transition: border-color var(--motion) ease, transform var(--motion) ease;
    }

    .bi-kpi-row {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 10px;
        margin-top: 8px;
    }

    .bi-sparkline {
        width: 84px;
        height: 28px;
        flex: 0 0 84px;
    }

    .bi-delta {
        display: inline-flex;
        align-items: center;
        gap: 3px;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 10px;
        font-weight: 700;
    }

    .bi-delta--good {
        background: color-mix(in srgb, var(--color-success) 12%, var(--color-surface));
        color: var(--color-success);
    }

    .bi-delta--bad {
        background: color-mix(in srgb, var(--color-danger) 12%, var(--color-surface));
        color: var(--color-danger);
    }

    .bi-delta--neutral {
        background: color-mix(in srgb, var(--color-text-muted) 12%, var(--color-surface));
        color: var(--color-text-muted);
    }

    .bi-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        margin-bottom: 20px;
    }

    .bi-grid-main {
        display: grid;
        grid-template-columns: minmax(0, 1.35fr) minmax(0, 0.95fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .bi-chart-box {
        position: relative;
        height: 280px;
        padding: 0 21px 12px;
    }

    .bi-chart-box--tall {
        height: 310px;
    }

    .bi-implication {
        margin: 0 21px 18px;
        padding: 10px 12px;
        border-left: 3px solid var(--color-accent);
        border-radius: 8px;
        background: color-mix(in srgb, var(--color-background) 60%, var(--color-surface));
        font-size: 11px;
        color: var(--color-text);
        line-height: 1.5;
    }

    .bi-implication strong {
        color: var(--color-accent-text);
    }

    .bi-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        height: 230px;
        margin: 0 21px 18px;
        padding: 20px;
        border: 1px dashed var(--color-border);
        border-radius: 12px;
        text-align: center;
        color: var(--color-text-muted);
        font-size: 12px;
    }

    .bi-empty strong {
        color: var(--color-text);
        margin-bottom: 4px;
    }

    .bi-pills {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-background);
    }

    .bi-pill {
        border: 0;
        background: transparent;
        color: var(--color-text-muted);
        padding: 5px 10px;
        border-radius: 7px;
        font-size: 11px;
        font-weight: 600;
    }

    .bi-pill.is-active {
        background: var(--color-primary);
        color: #fff;
    }

    .bi-heatmap-wrap {
        padding: 0 21px 16px;
        overflow-x: auto;
    }

    .bi-heatmap {
        width: 100%;
        border-collapse: separate;
        border-spacing: 3px;
        font-size: 10px;
    }

    .bi-heatmap th {
        color: var(--color-text-muted);
        font-weight: 600;
        text-align: center;
        padding: 2px 3px;
    }

    .bi-heatmap th.bi-heatmap__day {
        text-align: left;
        width: 42px;
    }

    .bi-heatmap__cell {
        height: 26px;
        min-width: 24px;
        border-radius: 6px;
        text-align: center;
        font-weight: 600;
        font-size: 9.5px;
        border: 1px solid color-mix(in srgb, var(--color-border) 55%, transparent);
        cursor: pointer;
        transition: transform 150ms ease;
    }

    .bi-heatmap__cell:hover {
        transform: scale(1.06);
        outline: 2px solid var(--color-primary);
    }

    .bi-ratios-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(185px, 1fr));
        gap: 12px;
        padding: 0 21px 21px;
    }

    .bi-ratio-card {
        padding: 12px 14px;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        background: color-mix(in srgb, var(--color-background) 45%, var(--color-surface));
    }

    .bi-ratio-card__top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 6px;
    }

    .bi-ratio-card__code {
        font-size: 10px;
        font-weight: 700;
        color: var(--color-text-muted);
    }

    .bi-ratio-card__val {
        font-size: 20px;
        font-weight: 700;
        color: var(--color-text);
        letter-spacing: -0.02em;
    }

    .bi-ratio-card__name {
        font-size: 11px;
        font-weight: 600;
        margin-top: 2px;
    }

    .bi-ratio-card__note {
        font-size: 9.5px;
        color: var(--color-text-muted);
        margin-top: 4px;
        line-height: 1.4;
    }

    .bi-sens-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 10px;
        padding: 0 21px 14px;
    }

    .bi-sens-input {
        padding: 10px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-background);
    }

    .bi-sens-input label {
        display: block;
        font-size: 10px;
        font-weight: 700;
        color: var(--color-text);
        margin-bottom: 4px;
    }

    .bi-sens-input small {
        display: block;
        font-size: 9.5px;
        color: var(--color-text-muted);
        margin-bottom: 6px;
    }

    .bi-sens-input input {
        width: 100%;
        height: 32px;
        padding: 0 8px;
        border: 1px solid var(--color-border);
        border-radius: 8px;
        background: var(--color-surface);
        font-weight: 600;
    }

    .bi-sens-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        margin: 0 21px 14px;
        padding: 10px 14px;
        border-radius: 10px;
        background: color-mix(in srgb, var(--color-primary) 7%, var(--color-surface));
        font-size: 11.5px;
    }

    .bi-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        background: rgba(17, 29, 23, 0.48);
    }

    .bi-modal-backdrop.is-open {
        display: flex;
    }

    .bi-modal {
        width: min(960px, 100%);
        max-height: 85vh;
        display: flex;
        flex-direction: column;
        border-radius: 16px;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        box-shadow: var(--shadow-card);
        overflow: hidden;
    }

    .bi-modal__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 20px;
        border-bottom: 1px solid var(--color-border);
    }

    .bi-modal__head h3 {
        margin: 0 0 3px;
        font-size: 15px;
    }

    .bi-modal__head p {
        margin: 0;
        font-size: 11px;
        color: var(--color-text-muted);
    }

    .bi-modal__body {
        padding: 16px 20px;
        overflow: auto;
    }

    .bi-modal__foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 12px 20px;
        border-top: 1px solid var(--color-border);
        background: var(--color-background);
    }

    @media (max-width: 1080px) {
        .bi-grid-2,
        .bi-grid-main {
            grid-template-columns: 1fr;
        }

        .bi-sens-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .bi-sens-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
@php
    $summary = $bi['summary'];
    $trend = $bi['trend'];
    $categories = $bi['categories'];
    $topBooks = $bi['top_books'];
    $segments = $bi['segments'];
    $heatmap = $bi['heatmap'];
    $forecast = $bi['forecast'];
    $forecastTrend = $bi['forecast_trend'];
    $sparklines = $bi['sparklines'];

    $fmtDelta = function (?float $delta, bool $lowerIsBetter = false): array {
        if ($delta === null) {
            return ['text' => 'Pembanding belum ada', 'class' => 'bi-delta--neutral'];
        }
        $prefix = $delta > 0 ? '+' : '';
        $isPositiveGood = $lowerIsBetter ? $delta <= 0 : $delta >= 0;
        if (abs($delta) < 0.05) {
            return ['text' => '0,0% vs lalu', 'class' => 'bi-delta--neutral'];
        }

        return [
            'text' => $prefix.number_format($delta, 1, ',', '.').'% vs lalu',
            'class' => $isPositiveGood ? 'bi-delta--good' : 'bi-delta--bad',
        ];
    };

    $svgSpark = function (array $vals, string $stroke = '#2F5D46'): string {
        $nums = array_values(array_map('floatval', $vals));
        if (count($nums) < 2) {
            return '<svg class="bi-sparkline" viewBox="0 0 84 28" aria-hidden="true"><line x1="2" y1="22" x2="82" y2="22" stroke="'.$stroke.'" stroke-opacity="0.35" stroke-width="2"/></svg>';
        }
        $max = max($nums);
        $min = min($nums);
        $span = max(1.0, $max - $min);
        $stepX = 80 / max(1, count($nums) - 1);
        $pts = [];
        foreach ($nums as $i => $v) {
            $x = round(2 + ($i * $stepX), 1);
            $y = round(24 - (($v - $min) / $span) * 20, 1);
            $pts[] = $x.','.$y;
        }

        return '<svg class="bi-sparkline" viewBox="0 0 84 28" aria-hidden="true"><polyline fill="none" stroke="'.$stroke.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" points="'.implode(' ', $pts).'"/></svg>';
    };

    $pinjamDelta = $fmtDelta($summary['peminjaman_delta']);
    $dendaDelta = $fmtDelta($summary['denda_delta'], true);
    $rsvDelta = $fmtDelta($summary['reservasi_delta']);
    $kembaliDelta = $fmtDelta($summary['pengembalian_delta']);
@endphp

<section class="page-head">
    <div>
        <span class="eyebrow">Portal Pimpinan &bull; Business Intelligence</span>
        <h1>Dashboard Pimpinan Perpustakaan</h1>
        <p class="page-sub">
            Analitik 4 lapis (Descriptive, Diagnostic, Predictive, Prescriptive) berbasis agregat database.
            <span class="status-inline"><span class="dot"></span>Periode: {{ $periodeLabel }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('kepala.analitik.export', ['periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai'], 'dimensi' => $filter['dimensi'], 'horizon' => $filter['horizon'], 'metode' => $filter['metode']]) }}" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                <path d="M14 3v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>
            </svg>
            Export Ringkasan PDF
        </a>
        <a class="btn btn--secondary" href="{{ route('kepala.laporan') }}">
            Lihat Laporan
        </a>
        <a class="btn btn--primary" href="{{ route('kepala.spk.pengadaan.index') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>
            </svg>
            SPK Pengadaan
        </a>
    </div>
</section>

<section class="bi-filter-bar" aria-label="Filter periode analitik">
    <form class="bi-filter-form" method="GET" action="{{ route('kepala.dashboard') }}" id="bi-filter-form">
        <div class="bi-field">
            <label for="bi-periode">Periode Analitik</label>
            <select id="bi-periode" name="periode">
                <option value="12-bulan" @selected($filter['periode'] === '12-bulan')>12 bulan terakhir</option>
                <option value="6-bulan" @selected($filter['periode'] === '6-bulan')>6 bulan terakhir</option>
                <option value="24-bulan" @selected($filter['periode'] === '24-bulan')>24 bulan terakhir</option>
                <option value="bulan-ini" @selected($filter['periode'] === 'bulan-ini')>Bulan ini</option>
                <option value="bulan-lalu" @selected($filter['periode'] === 'bulan-lalu')>Bulan lalu</option>
                <option value="tahun-ini" @selected($filter['periode'] === 'tahun-ini')>Tahun ini</option>
                <option value="kustom" @selected($filter['periode'] === 'kustom')>Rentang kustom</option>
            </select>
        </div>

        <div class="bi-field" id="bi-custom-dates" style="{{ $filter['periode'] === 'kustom' ? '' : 'display:none;' }}">
            <label for="bi-dari">Dari</label>
            <input type="date" id="bi-dari" name="dari" value="{{ $filter['dari'] }}">
        </div>

        <div class="bi-field" id="bi-custom-dates-end" style="{{ $filter['periode'] === 'kustom' ? '' : 'display:none;' }}">
            <label for="bi-sampai">Sampai</label>
            <input type="date" id="bi-sampai" name="sampai" value="{{ $filter['sampai'] }}">
        </div>

        <input type="hidden" name="dimensi" id="bi-input-dimensi" value="{{ $filter['dimensi'] }}">
        <input type="hidden" name="horizon" id="bi-input-horizon" value="{{ $filter['horizon'] }}">
        <input type="hidden" name="metode" id="bi-input-metode" value="{{ $filter['metode'] }}">

        <button type="submit" class="btn btn--primary">Terapkan</button>
    </form>

    <div class="bi-filter-meta">
        <span>Data per {{ now()->translatedFormat('d F Y') }}</span>
        <span>&bull;</span>
        <span>{{ number_format($summary['total_judul'], 0, ',', '.') }} judul / {{ number_format($summary['total_eksemplar'], 0, ',', '.') }} eksemplar</span>
    </div>
</section>

{{-- LAPIS 1: DESCRIPTIVE KPI CARDS --}}
<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan KPI eksekutif">
    <a class="bi-kpi-link" href="{{ route('kepala.analitik.drilldown', ['metrik' => 'peminjaman', 'periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}" data-drilldown="peminjaman">
        <article class="kpi">
            <div class="kpi__head">
                <span class="kpi__label">Volume Peminjaman (K1)</span>
                <span class="bi-delta {{ $pinjamDelta['class'] }}">{{ $pinjamDelta['text'] }}</span>
            </div>
            <div class="bi-kpi-row">
                <div>
                    <div class="kpi__value">{{ number_format($summary['peminjaman'], 0, ',', '.') }} <small>transaksi</small></div>
                    <div class="kpi__meta">{{ number_format($summary['pengembalian'], 0, ',', '.') }} pengembalian ({{ $kembaliDelta['text'] }})</div>
                </div>
                {!! $svgSpark($sparklines['peminjaman'], '#2F5D46') !!}
            </div>
        </article>
    </a>

    <a class="bi-kpi-link" href="{{ route('kepala.analitik.drilldown', ['metrik' => 'overdue', 'periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}" data-drilldown="overdue">
        <article class="kpi">
            <div class="kpi__head">
                <span class="kpi__label">Overdue Rate Aktif (K4)</span>
                <span class="bi-delta {{ $summary['overdue_rate'] !== null && $summary['overdue_rate'] < 10 ? 'bi-delta--good' : ($summary['overdue_rate'] === null ? 'bi-delta--neutral' : 'bi-delta--bad') }}">
                    {{ $summary['overdue_rate'] !== null && $summary['overdue_rate'] < 10 ? 'Sehat (<10%)' : ($summary['overdue_rate'] === null ? 'Kosong' : 'Perlu pantau') }}
                </span>
            </div>
            <div class="bi-kpi-row">
                <div>
                    <div class="kpi__value">{{ $summary['overdue_rate'] !== null ? number_format($summary['overdue_rate'], 1, ',', '.').'%' : '–' }}</div>
                    <div class="kpi__meta">{{ number_format($summary['overdue_aktif'], 0, ',', '.') }} terlambat dari {{ number_format($summary['peminjaman_aktif'], 0, ',', '.') }} pinjaman aktif</div>
                </div>
            </div>
        </article>
    </a>

    <a class="bi-kpi-link" href="{{ route('kepala.analitik.drilldown', ['metrik' => 'denda', 'periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}" data-drilldown="denda">
        <article class="kpi">
            <div class="kpi__head">
                <span class="kpi__label">Denda Timbul (K5)</span>
                <span class="bi-delta {{ $dendaDelta['class'] }}">{{ $dendaDelta['text'] }}</span>
            </div>
            <div class="bi-kpi-row">
                <div>
                    <div class="kpi__value">Rp{{ number_format($summary['denda_timbul'], 0, ',', '.') }}</div>
                    <div class="kpi__meta">Tertagih {{ $summary['collection_rate'] !== null ? number_format($summary['collection_rate'], 1, ',', '.').'%' : '–' }} &bull; Piutang Rp{{ number_format($summary['denda_belum_lunas'], 0, ',', '.') }}</div>
                </div>
                {!! $svgSpark($sparklines['denda'], '#E07B39') !!}
            </div>
        </article>
    </a>

    <a class="bi-kpi-link" href="{{ route('kepala.analitik.drilldown', ['metrik' => 'reservasi', 'periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}" data-drilldown="reservasi">
        <article class="kpi">
            <div class="kpi__head">
                <span class="kpi__label">Reservasi Baru (K7)</span>
                <span class="bi-delta {{ $rsvDelta['class'] }}">{{ $rsvDelta['text'] }}</span>
            </div>
            <div class="bi-kpi-row">
                <div>
                    <div class="kpi__value">{{ number_format($summary['reservasi'], 0, ',', '.') }} <small>antrean</small></div>
                    <div class="kpi__meta">Fulfillment {{ $summary['fulfillment_rate'] !== null ? number_format($summary['fulfillment_rate'], 1, ',', '.').'%' : '–' }} &bull; {{ number_format($summary['reservasi_menunggu'], 0, ',', '.') }} aktif</div>
                </div>
                {!! $svgSpark($sparklines['reservasi'], '#3E6EC4') !!}
            </div>
        </article>
    </a>
</section>

{{-- VISUALISASI UTAMA: GRAFIK BATANG, LINGKARAN, PERINGKAT --}}
<div class="bi-grid-2">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Grafik Batang Peminjaman per Kategori</h2>
                <p>Jumlah peminjaman berdasarkan kategori buku pada periode {{ $periodeLabel }}.</p>
            </div>
        </div>
        <div class="panel__body">
            @if (count($categories) > 0)
                <div class="bi-chart-box bi-chart-box--tall"><canvas id="chartCategoryBar"></canvas></div>
            @else
                <div class="bi-empty"><strong>Belum ada data kategori</strong><span>Belum terdapat peminjaman pada periode terpilih.</span></div>
            @endif
        </div>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Grafik Lingkaran Komposisi Peminjaman</h2>
                <p>Proporsi kontribusi peminjaman per kategori buku.</p>
            </div>
        </div>
        <div class="panel__body">
            @if (count($categories) > 0)
                <div class="bi-chart-box bi-chart-box--tall"><canvas id="chartCategoryPie"></canvas></div>
            @else
                <div class="bi-empty"><strong>Belum ada data komposisi</strong><span>Belum terdapat peminjaman pada periode terpilih.</span></div>
            @endif
        </div>
    </section>
</div>

<section class="panel" style="margin-top:20px;">
    <div class="panel__head panel__head--split">
        <div>
            <h2>Prioritas Pengadaan Buku</h2>
            <p>Peringkat prioritas pengadaan berdasarkan hasil SPK SAW (periode {{ $periodeSpk }} bulan).</p>
        </div>
        <a class="btn btn--soft btn--xs" href="{{ route('kepala.spk.pengadaan.hasil') }}">Lihat detail SPK</a>
    </div>
    <div class="panel__body panel__body--flush">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th>Skor SAW</th>
                    <th>Stok</th>
                    <th>Harga</th>
                    <th>Rekomendasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prioritas as $row)
                    <tr>
                        <td><span class="tag {{ $row['peringkat'] <= 3 ? 'tag--ok' : 'tag--info' }}">#{{ $row['peringkat'] }}</span></td>
                        <td>
                            <div class="member-cell">
                                <strong>{{ $row['judul_buku'] }}</strong>
                                <span>ID: {{ $row['id_buku'] }}</span>
                            </div>
                        </td>
                        <td>{{ $row['kategori'] }}</td>
                        <td><span class="spk-score">{{ number_format((float) $row['skor'], 3, ',', '.') }}</span></td>
                        <td>{{ number_format((int) $row['stok_tersedia'], 0, ',', '.') }}/{{ number_format((int) $row['jumlah_total'], 0, ',', '.') }}</td>
                        <td>{{ $row['c5'] !== null ? 'Rp '.number_format((float) $row['c5'], 0, ',', '.') : '-' }}</td>
                        <td style="font-size:10px;line-height:1.5;">{{ $row['rekomendasi'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty-state">Belum ada data prioritas pengadaan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

</div>

<div class="bi-grid-side">
    <aside class="side-stack">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Akses Cepat</h2>
                    <p>Menu utama pimpinan</p>
                </div>
            </div>
            <div class="config-list">
                <a class="config-row" href="{{ route('kepala.analitik.export', ['periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}" target="_blank" rel="noopener">
                    <div>
                        <span>Export Ringkasan BI (PDF)</span>
                        <small>Cetak atau simpan ringkasan eksekutif</small>
                    </div>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
                <a class="config-row" href="{{ route('kepala.laporan') }}">
                    <div>
                        <span>Laporan &amp; Rekap</span>
                        <small>Pantau dan unduh laporan operasional</small>
                    </div>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
                <a class="config-row" href="{{ route('kepala.spk.pengadaan.hasil') }}">
                    <div>
                        <span>Hasil SPK Terakhir</span>
                        <small>Lihat ranking prioritas pengadaan</small>
                    </div>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </a>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Ringkasan Data SPK</h2>
                    <p>Periode {{ $periodeSpk }} bulan terakhir</p>
                </div>
            </div>
            <div class="config-list">
                <div class="config-row">
                    <div><span>Judul dinilai</span><small>Alternatif pengadaan</small></div>
                    <strong>{{ number_format($ringkasan['total_buku'], 0, ',', '.') }}</strong>
                </div>
                <div class="config-row">
                    <div><span>Harga terdata</span><small>Estimasi median kategori</small></div>
                    <strong>{{ number_format($ringkasan['buku_berharga'], 0, ',', '.') }}</strong>
                </div>
                <div class="config-row">
                    <div><span>Peminjaman</span><small>Akumulasi periode</small></div>
                    <strong>{{ number_format($ringkasan['total_peminjaman'], 0, ',', '.') }}</strong>
                </div>
                <div class="config-row">
                    <div><span>Kerusakan/kehilangan</span><small>Eksemplar</small></div>
                    <strong>{{ number_format($ringkasan['total_kerusakan'], 0, ',', '.') }}</strong>
                </div>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Aktivitas SPK Terakhir</h2>
                    <p>Riwayat perhitungan dan ekspor hasil prioritas pengadaan.</p>
                </div>
            </div>
            <div class="config-list">
                @forelse ($logPengadaan as $log)
                    <div class="config-row">
                        <div>
                            <span>{{ $log->judul }}</span>
                            <small>{{ $log->created_at?->format('d M Y H:i') }} &bull; {{ $log->pelaku ?? '-' }}</small>
                        </div>
                        <span class="tag tag--info">{{ $log->kategori }}</span>
                    </div>
                @empty
                    <div class="config-row">
                        <div>
                            <span>Belum ada aktivitas SPK</span>
                            <small>Jalankan perhitungan melalui menu SPK Pengadaan.</small>
                        </div>
                    </div>
                @endforelse
            </div>
        </section>
    </aside>
</div>

{{-- DRILL-DOWN MODAL --}}
<div class="bi-modal-backdrop" id="bi-drill-modal" role="dialog" aria-modal="true" aria-labelledby="bi-drill-title">
    <div class="bi-modal">
        <div class="bi-modal__head">
            <div>
                <h3 id="bi-drill-title">Memuat detail...</h3>
                <p id="bi-drill-subtitle"></p>
            </div>
            <button type="button" class="btn btn--secondary btn--xs" id="bi-drill-close">Tutup</button>
        </div>
        <div class="bi-modal__body">
            <div class="table-wrap">
                <table class="data-table" id="bi-drill-table">
                    <thead></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
        <div class="bi-modal__foot">
            <span id="bi-drill-count" style="font-size:11px; color:var(--color-text-muted);"></span>
            <a href="#" id="bi-drill-full" class="btn btn--soft btn--xs">Buka Halaman Penuh</a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="/js/chart.umd.min.js"></script>
<script>
(function () {
    const initialBi = @json($bi);
    const state = { bi: initialBi };

    if (typeof window.Chart === 'undefined') return;
    Chart.defaults.font.family = "'Poppins', 'Nunito', 'Inter', sans-serif";
    Chart.defaults.color = '#55665D';

    const cats = (state.bi && state.bi.categories) ? state.bi.categories : [];
    const labels = cats.map(c => c.label);
    const values = cats.map(c => Number(c.total || 0));
    const colors = ['#2F5D46', '#4E7F67', '#E07B39', '#3E6EC4', '#6B8F7D', '#D4A853', '#8FB39E', '#C96A2B', '#7DA6D8', '#A8C5B5'];

    const barCanvas = document.getElementById('chartCategoryBar');
    if (barCanvas && labels.length) {
        new Chart(barCanvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Jumlah Peminjaman',
                    data: values,
                    backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 52,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    const pieCanvas = document.getElementById('chartCategoryPie');
    if (pieCanvas && labels.length) {
        new Chart(pieCanvas, {
            type: 'doughnut',
            data: {
                labels,
                datasets: [{
                    data: values,
                    backgroundColor: labels.map((_, i) => colors[i % colors.length]),
                    borderColor: '#FFFFFF',
                    borderWidth: 2,
                    hoverOffset: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } }
                }
            }
        });
    }
})();
</script>
@endpush
