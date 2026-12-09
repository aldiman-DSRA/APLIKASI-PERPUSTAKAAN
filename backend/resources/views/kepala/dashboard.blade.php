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

{{-- LAPIS 1 & 2: TREN BULANAN + KOMPOSISI KATEGORI --}}
<div class="bi-grid-main">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Tren Kinerja Bulanan</h2>
                <p>Peminjaman, pengembalian, reservasi, dan denda timbul. Klik titik bulan untuk drill-down.</p>
            </div>
            <div class="bi-pills" role="group" aria-label="Tampilkan seri denda">
                <button type="button" class="bi-pill is-active" data-trend-mode="volume">Volume Sirkulasi</button>
                <button type="button" class="bi-pill" data-trend-mode="denda">Denda (Rp)</button>
            </div>
        </div>
        @if (array_sum($trend['peminjaman']) + array_sum($trend['pengembalian']) + array_sum($trend['reservasi']) > 0)
            <div class="bi-chart-box"><canvas id="chartTrend"></canvas></div>
            <p class="bi-implication">
                <strong>Implikasi keputusan:</strong> Pantau selisih garis peminjaman dan pengembalian untuk mendeteksi penumpukan beban sirkulasi musiman di kalender akademik.
            </p>
        @else
            <div class="bi-empty">
                <strong>Belum ada data tren pada periode ini</strong>
                <span>Pilih rentang periode lebih panjang atau catat transaksi peminjaman terlebih dahulu.</span>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Komposisi Kategori Koleksi</h2>
                <p>Porsi peminjaman per kategori. Klik irisan untuk daftar judul terkait.</p>
            </div>
        </div>
        @if (count($categories) > 0)
            <div class="bi-chart-box"><canvas id="chartCategory"></canvas></div>
            <p class="bi-implication">
                <strong>Implikasi keputusan:</strong> Kategori <strong>{{ $categories[0]['label'] }}</strong> menyerap <strong>{{ number_format($categories[0]['persen'], 1, ',', '.') }}%</strong> permintaan; prioritaskan penyediaan stok di klaster ini.
            </p>
        @else
            <div class="bi-empty">
                <strong>Belum ada komposisi kategori</strong>
                <span>Belum terdapat peminjaman buku pada rentang tanggal terpilih.</span>
            </div>
        @endif
    </section>
</div>

{{-- LAPIS 2: TOP 10 PARETO + SEGMENTASI PRODI/FAKULTAS --}}
<div class="bi-grid-2">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Top 10 Buku &amp; Analisis Pareto 80/20</h2>
                <p>Kontribusi kumulatif judul terpopuler (K12: {{ $summary['top10_concentration'] !== null ? number_format($summary['top10_concentration'], 1, ',', '.').'%' : '–' }}).</p>
            </div>
            <span class="tag tag--info">Pareto</span>
        </div>
        @if (count($topBooks) > 0)
            <div class="bi-chart-box bi-chart-box--tall"><canvas id="chartPareto"></canvas></div>
            <p class="bi-implication">
                <strong>Implikasi keputusan:</strong> 10 judul teratas menyumbang <strong>{{ number_format((float) ($summary['top10_concentration'] ?? 0), 1, ',', '.') }}%</strong> total pinjaman; cek ketersediaan rak judul peringkat atas sebelum puncak semester.
            </p>
        @else
            <div class="bi-empty">
                <strong>Belum ada data buku terpopuler</strong>
                <span>Belum ada transaksi peminjaman buku pada periode terpilih.</span>
            </div>
        @endif
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Segmentasi Agregat Pemustaka</h2>
                <p id="bi-segment-subtitle">Volume &amp; tingkat keterlambatan per {{ $filter['dimensi'] === 'fakultas' ? 'fakultas' : 'program studi' }} (tanpa NIM/nama).</p>
            </div>
            <div class="bi-pills" role="group" aria-label="Dimensi segmentasi">
                <button type="button" class="bi-pill {{ $filter['dimensi'] === 'program_studi' ? 'is-active' : '' }}" data-segment-dim="program_studi">Prodi</button>
                <button type="button" class="bi-pill {{ $filter['dimensi'] === 'fakultas' ? 'is-active' : '' }}" data-segment-dim="fakultas">Fakultas</button>
            </div>
        </div>
        <div id="bi-segment-body">
            @if (count($segments) > 0)
                <div class="bi-chart-box"><canvas id="chartSegment"></canvas></div>
                <div class="table-wrap" style="padding: 0 21px 14px;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Segmen</th>
                                <th>Eksemplar</th>
                                <th>Transaksi</th>
                                <th>Overdue Aktif</th>
                            </tr>
                        </thead>
                        <tbody id="bi-segment-rows">
                            @foreach ($segments as $seg)
                                <tr>
                                    <td>
                                        <a href="{{ route('kepala.analitik.drilldown', ['metrik' => 'segmen', 'dimensi' => $filter['dimensi'], 'segmen' => $seg['label'], 'periode' => $filter['periode'], 'dari' => $filter['dari'], 'sampai' => $filter['sampai']]) }}"
                                           data-drilldown="segmen"
                                           data-dimensi="{{ $filter['dimensi'] }}"
                                           data-segmen="{{ $seg['label'] }}">
                                            <strong>{{ $seg['label'] }}</strong>
                                        </a>
                                    </td>
                                    <td>{{ number_format($seg['total'], 0, ',', '.') }}</td>
                                    <td>{{ number_format($seg['transaksi'], 0, ',', '.') }}</td>
                                    <td>
                                        <span class="tag {{ $seg['overdue_rate'] >= 15 ? 'tag--accent' : 'tag--ok' }}">
                                            {{ number_format($seg['overdue_rate'], 1, ',', '.') }}% ({{ $seg['overdue'] }}/{{ $seg['aktif'] }})
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="bi-empty">
                    <strong>Belum ada data segmentasi</strong>
                    <span>Data segmen akan muncul setelah anggota meminjam buku.</span>
                </div>
            @endif
        </div>
    </section>
</div>

{{-- LAPIS 2 & 3: HEATMAP JAM SIBUK + PROYEKSI PERMINTAAN --}}
<div class="bi-grid-2">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Heatmap Hari &times; Jam Sibuk</h2>
                <p>Aktivitas sirkulasi &amp; reservasi ({{ number_format($heatmap['total_events'], 0, ',', '.') }} kejadian tercatat). Klik sel untuk detail slot.</p>
            </div>
            @if ($heatmap['peak'])
                <span class="tag tag--ok">Puncak: {{ $heatmap['peak']['hari'] }} {{ $heatmap['peak']['jam'] }}</span>
            @endif
        </div>
        <div class="bi-heatmap-wrap">
            <table class="bi-heatmap" aria-label="Matriks kepadatan layanan hari dan jam">
                <thead>
                    <tr>
                        <th class="bi-heatmap__day">Hari</th>
                        @foreach ($heatmap['hour_labels'] as $hrLabel)
                            <th>{{ $hrLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @php
                        $heatMax = max(1, (int) $heatmap['max_value']);
                    @endphp
                    @foreach ($heatmap['day_keys'] as $idx => $dayKey)
                        <tr>
                            <th class="bi-heatmap__day" scope="row">{{ $heatmap['days'][$idx] }}</th>
                            @foreach ($heatmap['hours'] as $hour)
                                @php
                                    $val = (int) ($heatmap['matrix'][$dayKey][$hour] ?? 0);
                                    $ratio = $val / $heatMax;
                                    $alpha = $val === 0 ? 0.04 : round(0.18 + ($ratio * 0.78), 2);
                                    $textColor = $alpha > 0.55 ? '#FFFFFF' : '#1F3A2E';
                                @endphp
                                <td class="bi-heatmap__cell"
                                    style="background: rgba(47, 93, 70, {{ $alpha }}); color: {{ $textColor }};"
                                    title="{{ $heatmap['day_names'][$dayKey] }} {{ sprintf('%02d:00', $hour) }}: {{ $val }} aktivitas"
                                    data-drilldown="heatmap"
                                    data-hari="{{ $dayKey }}"
                                    data-jam="{{ $hour }}">
                                    {{ $val > 0 ? $val : '' }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="bi-implication">
            <strong>Implikasi keputusan:</strong>
            @if ($heatmap['peak'])
                Beban layanan tertinggi terjadi pada hari <strong>{{ $heatmap['peak']['hari'] }} pukul {{ $heatmap['peak']['jam'] }}</strong>; pastikan petugas meja sirkulasi terjadwal penuh pada slot tersebut.
            @else
                Belum ada log jam sirkulasi pada rentang ini; distribusi akan terisi otomatis saat petugas mencatat transaksi.
            @endif
        </p>
    </section>

    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Proyeksi Peminjaman (Predictive)</h2>
                <p id="bi-forecast-subtitle">{{ $forecast['metode_label'] }} &bull; Horizon {{ $filter['horizon'] }} bulan ke depan.</p>
            </div>
            <div style="display:flex; gap:6px; flex-wrap:wrap;">
                <div class="bi-pills" role="group" aria-label="Metode proyeksi">
                    <button type="button" class="bi-pill {{ $filter['metode'] === 'moving_average' ? 'is-active' : '' }}" data-forecast-method="moving_average">SMA</button>
                    <button type="button" class="bi-pill {{ $filter['metode'] === 'linear_regression' ? 'is-active' : '' }}" data-forecast-method="linear_regression">Regresi</button>
                </div>
                <div class="bi-pills" role="group" aria-label="Horizon proyeksi">
                    <button type="button" class="bi-pill {{ (int) $filter['horizon'] === 3 ? 'is-active' : '' }}" data-forecast-horizon="3">+3 bln</button>
                    <button type="button" class="bi-pill {{ (int) $filter['horizon'] === 6 ? 'is-active' : '' }}" data-forecast-horizon="6">+6 bln</button>
                </div>
            </div>
        </div>
        <div id="bi-forecast-body">
            @if ($forecast['tersedia'])
                <div class="bi-chart-box"><canvas id="chartForecast"></canvas></div>
                <p class="bi-implication" id="bi-forecast-note">
                    <strong>Estimasi kebutuhan eksemplar:</strong> Proyeksi puncak membutuhkan sekitar <strong>{{ number_format($forecast['proyeksi_eksemplar'], 0, ',', '.') }} eksemplar</strong>/bulan
                    (estimasi selisih tambahan stok: <strong>{{ number_format($forecast['estimasi_tambahan_eksemplar'], 0, ',', '.') }} eksemplar</strong>).
                    <br><span style="color:var(--color-text-muted);">{{ $forecast['catatan'] }}</span>
                </p>
            @else
                <div class="bi-empty">
                    <strong>Proyeksi belum dapat dihitung</strong>
                    <span>{{ $forecast['catatan'] }}</span>
                </div>
            @endif
        </div>
    </section>
</div>

{{-- INDIKATOR OPERASIONAL K4-K12 --}}
<section class="panel" style="margin-bottom: 20px;">
    <div class="panel__head">
        <div>
            <h2>Indikator Kesehatan Operasional &amp; Koleksi</h2>
            <p>Nilai ambang "sehat" bersifat indikatif sebagai asumsi evaluasi layanan, bukan standar mutlak.</p>
        </div>
    </div>
    <div class="bi-ratios-grid">
        @foreach ($bi['ratios'] as $ratio)
            @php
                $badgeClass = match ($ratio['status']) {
                    'sehat' => 'tag--ok',
                    'waspada' => 'tag--accent',
                    default => 'tag--info',
                };
                $statusLabel = match ($ratio['status']) {
                    'sehat' => 'Sehat',
                    'perhatian' => 'Perhatian',
                    'waspada' => 'Waspada',
                    default => 'Kosong',
                };
            @endphp
            <article class="bi-ratio-card">
                <div class="bi-ratio-card__top">
                    <span class="bi-ratio-card__code">{{ $ratio['kode'] }}</span>
                    <span class="tag {{ $badgeClass }}">{{ $statusLabel }}</span>
                </div>
                <div class="bi-ratio-card__val">
                    @if ($ratio['nilai'] === null)
                        –
                    @elseif ($ratio['format'] === 'kali')
                        {{ number_format((float) $ratio['nilai'], 2, ',', '.') }}x
                    @else
                        {{ number_format((float) $ratio['nilai'], 1, ',', '.') }}%
                    @endif
                </div>
                <div class="bi-ratio-card__name">{{ $ratio['label'] }}</div>
                <div class="bi-ratio-card__note">{{ $ratio['ambang'] }} &bull; {{ $ratio['catatan'] }}</div>
            </article>
        @endforeach
    </div>
</section>

{{-- LAPIS 4: PRESCRIPTIVE — SPK SAW & ANALISIS SENSITIVITAS --}}
<div class="dashboard-grid admin-dashboard-grid">
    <div class="admin-dashboard-main">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Prioritas Pengadaan Buku (SPK SAW)</h2>
                    <p>Top 5 rekomendasi SAW berdasarkan bobot aktif dan periode {{ $periodeSpk }} bulan terakhir.</p>
                </div>
                <div style="display:flex; gap:8px;">
                    <a class="btn btn--soft btn--xs" href="#panel-sensitivitas">Analisis Sensitivitas</a>
                    <a class="btn btn--soft btn--xs" href="{{ route('kepala.spk.pengadaan.index') }}">Lihat semua</a>
                </div>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank</th>
                            <th>Buku</th>
                            <th>Skor SAW</th>
                            <th>Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($prioritas as $row)
                            <tr>
                                <td><span class="tag {{ $row['peringkat'] <= 3 ? 'tag--ok' : 'tag--info' }}">#{{ $row['peringkat'] }}</span></td>
                                <td>
                                    <strong>{{ $row['judul_buku'] }}</strong><br>
                                    <small>{{ $row['id_buku'] }} &bull; {{ $row['kategori'] }}</small>
                                </td>
                                <td><strong>{{ number_format((float) $row['skor'], 3, ',', '.') }}</strong></td>
                                <td>{{ $row['rekomendasi'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">
                                    <div class="crud-empty">
                                        <strong>Belum ada buku yang dapat dinilai</strong>
                                        <span>Tambahkan data buku dan transaksi terlebih dahulu.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" id="panel-sensitivitas">
            <div class="panel__head">
                <div>
                    <h2>Analisis Sensitivitas Bobot SAW (Simulasi What-If)</h2>
                    <p>Uji dampak perubahan bobot kriteria terhadap peringkat tanpa mengubah bobot tersimpan di sistem.</p>
                </div>
                <span class="tag tag--info" id="bi-sens-status">Bobot Aktif</span>
            </div>

            <div class="bi-sens-grid">
                @foreach ($criteria as $key => $info)
                    <div class="bi-sens-input">
                        <label for="sens-{{ $key }}">{{ $info['kode'] }} {{ $info['nama'] }}</label>
                        <small>{{ $info['jenis'] }} (aktif: {{ number_format($bobotAktif[$key], 0) }}%)</small>
                        <input type="number" id="sens-{{ $key }}" min="0" max="100" step="1" value="{{ number_format($bobotAktif[$key], 0, '.', '') }}" data-sens-weight="{{ $key }}">
                    </div>
                @endforeach
            </div>

            <div class="bi-sens-bar">
                <div>
                    Total bobot simulasi: <strong id="bi-sens-total">{{ number_format(array_sum($bobotAktif), 0) }}%</strong>
                    <span id="bi-sens-summary" style="color:var(--color-text-muted); margin-left:8px;">Sesuaikan angka lalu klik Simulasikan untuk melihat pergeseran peringkat.</span>
                </div>
                <div style="display:flex; gap:8px;">
                    <button type="button" class="btn btn--secondary btn--xs" id="bi-sens-reset">Reset Bobot Aktif</button>
                    <button type="button" class="btn btn--primary btn--xs" id="bi-sens-run">Simulasikan Ranking</button>
                </div>
            </div>

            <div class="table-wrap" style="padding: 0 21px 18px;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Rank Simulasi</th>
                            <th>Rank Awal</th>
                            <th>Pergeseran</th>
                            <th>Judul Buku</th>
                            <th>Skor Awal &rarr; Baru</th>
                        </tr>
                    </thead>
                    <tbody id="bi-sens-rows">
                        @forelse ($sensitivity['rows'] as $row)
                            <tr>
                                <td><strong>#{{ $row['peringkat_baru'] }}</strong></td>
                                <td>#{{ $row['peringkat_awal'] }}</td>
                                <td>
                                    @if ($row['delta_peringkat'] > 0)
                                        <span class="tag tag--ok">+{{ $row['delta_peringkat'] }} Naik</span>
                                    @elseif ($row['delta_peringkat'] < 0)
                                        <span class="tag tag--accent">{{ $row['delta_peringkat'] }} Turun</span>
                                    @else
                                        <span class="tag tag--info">Tetap</span>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $row['judul_buku'] }}</strong><br>
                                    <small>{{ $row['kategori'] }}</small>
                                </td>
                                <td>{{ number_format($row['skor_awal'], 3, ',', '.') }} &rarr; <strong>{{ number_format($row['skor_baru'], 3, ',', '.') }}</strong></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">Belum ada data buku untuk disimulasikan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>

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
    const initialFilter = @json($filter);
    const baseWeights = @json($bobotAktif);
    const dataEndpoint = @json(route('kepala.analitik.data'));
    const drillBaseUrl = @json(url('/kepala/analitik/drilldown'));

    const state = {
        periode: initialFilter.periode,
        dari: initialFilter.dari,
        sampai: initialFilter.sampai,
        dimensi: initialFilter.dimensi,
        horizon: Number(initialFilter.horizon || 3),
        metode: initialFilter.metode || 'moving_average',
        trendMode: 'volume',
        bi: initialBi
    };

    const periodeSelect = document.getElementById('bi-periode');
    const customStart = document.getElementById('bi-custom-dates');
    const customEnd = document.getElementById('bi-custom-dates-end');

    if (periodeSelect) {
        periodeSelect.addEventListener('change', function () {
            const isCustom = periodeSelect.value === 'kustom';
            customStart.style.display = isCustom ? '' : 'none';
            customEnd.style.display = isCustom ? '' : 'none';
        });
    }

    function fmtNum(val, decimals = 0) {
        return Number(val || 0).toLocaleString('id-ID', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── Drill-down modal helper ──
    const modal = document.getElementById('bi-drill-modal');
    const modalTitle = document.getElementById('bi-drill-title');
    const modalSub = document.getElementById('bi-drill-subtitle');
    const modalTable = document.getElementById('bi-drill-table');
    const modalCount = document.getElementById('bi-drill-count');
    const modalFullLink = document.getElementById('bi-drill-full');
    const modalClose = document.getElementById('bi-drill-close');

    function openDrilldown(metrik, extraParams = {}) {
        const qs = new URLSearchParams({
            periode: state.periode,
            dari: state.dari || '',
            sampai: state.sampai || '',
            ...extraParams
        });
        const fullUrl = `${drillBaseUrl}/${encodeURIComponent(metrik)}?${qs.toString()}`;
        qs.set('format', 'json');
        const jsonUrl = `${drillBaseUrl}/${encodeURIComponent(metrik)}?${qs.toString()}`;

        modalTitle.textContent = 'Memuat detail transaksi...';
        modalSub.textContent = '';
        modalTable.querySelector('thead').innerHTML = '';
        modalTable.querySelector('tbody').innerHTML = '';
        modalCount.textContent = '';
        modalFullLink.setAttribute('href', fullUrl);
        modal.classList.add('is-open');

        fetch(jsonUrl, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(payload => {
                modalTitle.textContent = payload.title || 'Detail Analitik';
                modalSub.textContent = payload.subtitle || '';
                modalCount.textContent = `Menampilkan ${fmtNum(payload.total)} baris`;

                const theadHtml = '<tr>' + (payload.headers || []).map(h => `<th>${escapeHtml(h)}</th>`).join('') + '</tr>';
                modalTable.querySelector('thead').innerHTML = theadHtml;

                if (!payload.rows || payload.rows.length === 0) {
                    const cols = (payload.headers || []).length || 1;
                    modalTable.querySelector('tbody').innerHTML = `<tr><td colspan="${cols}" style="text-align:center;color:var(--color-text-muted);padding:18px;">Tidak ada data yang cocok dengan filter ini.</td></tr>`;
                    return;
                }

                modalTable.querySelector('tbody').innerHTML = payload.rows
                    .map(row => '<tr>' + row.map(cell => `<td>${escapeHtml(cell)}</td>`).join('') + '</tr>')
                    .join('');
            })
            .catch(() => {
                window.location.href = fullUrl;
            });
    }

    if (modalClose) {
        modalClose.addEventListener('click', () => modal.classList.remove('is-open'));
    }
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) modal.classList.remove('is-open');
        });
    }

    document.addEventListener('click', function (e) {
        const trigger = e.target.closest('[data-drilldown]');
        if (!trigger) return;
        e.preventDefault();
        const metrik = trigger.getAttribute('data-drilldown');
        const extra = {};
        if (trigger.dataset.dimensi) extra.dimensi = trigger.dataset.dimensi;
        if (trigger.dataset.segmen) extra.segmen = trigger.dataset.segmen;
        if (trigger.dataset.hari) extra.hari = trigger.dataset.hari;
        if (trigger.dataset.jam) extra.jam = trigger.dataset.jam;
        openDrilldown(metrik, extra);
    });

    if (typeof window.Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'Poppins', 'Nunito', 'Inter', sans-serif";
    Chart.defaults.color = '#55665D';

    let chartTrend = null;
    let chartCategory = null;
    let chartPareto = null;
    let chartSegment = null;
    let chartForecast = null;

    // ── 1. Trend Chart ──
    function renderTrendChart() {
        const canvas = document.getElementById('chartTrend');
        if (!canvas) return;
        const t = state.bi.trend;
        if (chartTrend) chartTrend.destroy();

        const datasets = state.trendMode === 'denda'
            ? [{
                label: 'Denda Timbul (Rp)',
                data: t.denda,
                borderColor: '#E07B39',
                backgroundColor: 'rgba(224, 123, 57, 0.16)',
                fill: true,
                tension: 0.32,
                pointRadius: 4
            }]
            : [
                {
                    label: 'Peminjaman',
                    data: t.peminjaman,
                    borderColor: '#2F5D46',
                    backgroundColor: 'rgba(47, 93, 70, 0.12)',
                    fill: true,
                    tension: 0.32,
                    pointRadius: 4
                },
                {
                    label: 'Pengembalian',
                    data: t.pengembalian,
                    borderColor: '#7FA05F',
                    backgroundColor: 'transparent',
                    tension: 0.32,
                    pointRadius: 3
                },
                {
                    label: 'Reservasi',
                    data: t.reservasi,
                    borderColor: '#3E6EC4',
                    backgroundColor: 'transparent',
                    borderDash: [4, 4],
                    tension: 0.32,
                    pointRadius: 3
                }
            ];

        chartTrend = new Chart(canvas, {
            type: 'line',
            data: { labels: t.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'end' },
                    tooltip: {
                        callbacks: {
                            label: (ctx) => state.trendMode === 'denda'
                                ? `${ctx.dataset.label}: Rp${fmtNum(ctx.parsed.y)}`
                                : `${ctx.dataset.label}: ${fmtNum(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(221,229,223,0.6)' } },
                    x: { grid: { display: false } }
                },
                onClick: (_, elements) => {
                    if (!elements.length) return;
                    const idx = elements[0].index;
                    const bulan = t.keys[idx];
                    if (bulan) {
                        openDrilldown(state.trendMode === 'denda' ? 'denda' : 'peminjaman', { bulan });
                    }
                }
            }
        });
    }

    document.querySelectorAll('[data-trend-mode]').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-trend-mode]').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            state.trendMode = btn.getAttribute('data-trend-mode');
            renderTrendChart();
        });
    });

    // ── 2. Category Donut ──
    function renderCategoryChart() {
        const canvas = document.getElementById('chartCategory');
        if (!canvas) return;
        const cats = state.bi.categories || [];
        if (!cats.length) return;
        if (chartCategory) chartCategory.destroy();

        const palette = ['#2F5D46', '#7FA05F', '#E07B39', '#3E6EC4', '#6E4FC7', '#4B8B73', '#C9975B', '#8FA399'];

        chartCategory = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: cats.map(c => `${c.label} (${fmtNum(c.persen, 1)}%)`),
                datasets: [{
                    data: cats.map(c => c.total),
                    backgroundColor: cats.map((_, i) => palette[i % palette.length]),
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '58%',
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 11, font: { size: 11 } } }
                },
                onClick: (_, elements) => {
                    if (!elements.length) return;
                    const cat = cats[elements[0].index];
                    if (cat) openDrilldown('kategori', { id_kategori: cat.id_kategori });
                }
            }
        });
    }

    // ── 3. Top 10 Pareto ──
    function renderParetoChart() {
        const canvas = document.getElementById('chartPareto');
        if (!canvas) return;
        const books = state.bi.top_books || [];
        if (!books.length) return;
        if (chartPareto) chartPareto.destroy();

        chartPareto = new Chart(canvas, {
            data: {
                labels: books.map(b => b.label.length > 26 ? b.label.slice(0, 24) + '…' : b.label),
                datasets: [
                    {
                        type: 'bar',
                        label: 'Eksemplar Dipinjam',
                        data: books.map(b => b.total),
                        backgroundColor: 'rgba(47, 93, 70, 0.85)',
                        borderRadius: 6,
                        yAxisID: 'y'
                    },
                    {
                        type: 'line',
                        label: 'Kumulatif (%)',
                        data: books.map(b => b.kumulatif_persen),
                        borderColor: '#E07B39',
                        backgroundColor: '#E07B39',
                        tension: 0.25,
                        pointRadius: 3,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', align: 'end' },
                    tooltip: {
                        callbacks: {
                            title: (items) => {
                                const b = books[items[0].dataIndex];
                                return b ? b.label : '';
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true, title: { display: true, text: 'Pinjaman' } },
                    y1: {
                        beginAtZero: true,
                        max: 100,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        title: { display: true, text: 'Kumulatif %' }
                    },
                    x: { ticks: { font: { size: 10 } }, grid: { display: false } }
                },
                onClick: (_, elements) => {
                    if (!elements.length) return;
                    const book = books[elements[0].index];
                    if (book) openDrilldown('buku', { id_buku: book.id_buku });
                }
            }
        });
    }

    // ── 4. Segmentasi Prodi / Fakultas ──
    function renderSegmentChart() {
        const canvas = document.getElementById('chartSegment');
        if (!canvas) return;
        const segs = state.bi.segments || [];
        if (!segs.length) return;
        if (chartSegment) chartSegment.destroy();

        chartSegment = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: segs.map(s => s.label),
                datasets: [{
                    label: 'Eksemplar Dipinjam',
                    data: segs.map(s => s.total),
                    backgroundColor: '#7FA05F',
                    borderRadius: 6
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { beginAtZero: true },
                    y: { grid: { display: false } }
                },
                onClick: (_, elements) => {
                    if (!elements.length) return;
                    const seg = segs[elements[0].index];
                    if (seg) openDrilldown('segmen', { dimensi: state.dimensi, segmen: seg.label });
                }
            }
        });
    }

    function updateSegmentTable() {
        const tbody = document.getElementById('bi-segment-rows');
        const sub = document.getElementById('bi-segment-subtitle');
        if (sub) {
            sub.textContent = `Volume & tingkat keterlambatan per ${state.dimensi === 'fakultas' ? 'fakultas' : 'program studi'} (tanpa NIM/nama).`;
        }
        if (!tbody) return;
        const segs = state.bi.segments || [];
        tbody.innerHTML = segs.map(seg => `
            <tr>
                <td>
                    <a href="${drillBaseUrl}/segmen?dimensi=${encodeURIComponent(state.dimensi)}&segmen=${encodeURIComponent(seg.label)}&periode=${encodeURIComponent(state.periode)}"
                       data-drilldown="segmen"
                       data-dimensi="${escapeHtml(state.dimensi)}"
                       data-segmen="${escapeHtml(seg.label)}">
                        <strong>${escapeHtml(seg.label)}</strong>
                    </a>
                </td>
                <td>${fmtNum(seg.total)}</td>
                <td>${fmtNum(seg.transaksi)}</td>
                <td><span class="tag ${seg.overdue_rate >= 15 ? 'tag--accent' : 'tag--ok'}">${fmtNum(seg.overdue_rate, 1)}% (${seg.overdue}/${seg.aktif})</span></td>
            </tr>
        `).join('');
    }

    // ── 5. Forecast Chart ──
    function renderForecastChart() {
        const canvas = document.getElementById('chartForecast');
        if (!canvas) return;
        const f = state.bi.forecast;
        const ft = state.bi.forecast_trend;
        if (!f || !f.tersedia) return;
        if (chartForecast) chartForecast.destroy();

        const histLabels = ft.labels || [];
        const histVals = ft.peminjaman || [];
        const allLabels = [...histLabels, ...f.labels];
        const actualSeries = [...histVals, ...f.values.map(() => null)];
        const projSeries = [
            ...histVals.map((_, i) => i === histVals.length - 1 ? histVals[histVals.length - 1] : null),
            ...f.values
        ];

        chartForecast = new Chart(canvas, {
            type: 'line',
            data: {
                labels: allLabels,
                datasets: [
                    {
                        label: 'Aktual Peminjaman',
                        data: actualSeries,
                        borderColor: '#2F5D46',
                        backgroundColor: 'rgba(47, 93, 70, 0.1)',
                        fill: true,
                        tension: 0.3,
                        pointRadius: 3
                    },
                    {
                        label: `Proyeksi (${f.metode_label})`,
                        data: projSeries,
                        borderColor: '#E07B39',
                        backgroundColor: 'rgba(224, 123, 57, 0.12)',
                        borderDash: [6, 5],
                        tension: 0.25,
                        pointRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top', align: 'end' } },
                scales: {
                    y: { beginAtZero: true },
                    x: { grid: { display: false } }
                }
            }
        });

        const sub = document.getElementById('bi-forecast-subtitle');
        if (sub) {
            sub.textContent = `${f.metode_label} • Horizon ${state.horizon} bulan ke depan.`;
        }
        const note = document.getElementById('bi-forecast-note');
        if (note) {
            note.innerHTML = `<strong>Estimasi kebutuhan eksemplar:</strong> Proyeksi puncak membutuhkan sekitar <strong>${fmtNum(f.proyeksi_eksemplar)} eksemplar</strong>/bulan (estimasi selisih tambahan stok: <strong>${fmtNum(f.estimasi_tambahan_eksemplar)} eksemplar</strong>).<br><span style="color:var(--color-text-muted);">${escapeHtml(f.catatan)}</span>`;
        }
    }

    function refreshAnalytics(extra = {}) {
        const qs = new URLSearchParams({
            periode: state.periode,
            dari: state.dari || '',
            sampai: state.sampai || '',
            dimensi: state.dimensi,
            horizon: String(state.horizon),
            metode: state.metode,
            ...extra
        });

        return fetch(`${dataEndpoint}?${qs.toString()}`, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(payload => {
                state.bi = payload.bi;
                renderSegmentChart();
                updateSegmentTable();
                renderForecastChart();
                return payload;
            });
    }

    document.querySelectorAll('[data-segment-dim]').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-segment-dim]').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            state.dimensi = btn.getAttribute('data-segment-dim');
            const hidden = document.getElementById('bi-input-dimensi');
            if (hidden) hidden.value = state.dimensi;
            refreshAnalytics();
        });
    });

    document.querySelectorAll('[data-forecast-method]').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-forecast-method]').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            state.metode = btn.getAttribute('data-forecast-method');
            const hidden = document.getElementById('bi-input-metode');
            if (hidden) hidden.value = state.metode;
            refreshAnalytics();
        });
    });

    document.querySelectorAll('[data-forecast-horizon]').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-forecast-horizon]').forEach(b => b.classList.remove('is-active'));
            btn.classList.add('is-active');
            state.horizon = Number(btn.getAttribute('data-forecast-horizon'));
            const hidden = document.getElementById('bi-input-horizon');
            if (hidden) hidden.value = String(state.horizon);
            refreshAnalytics();
        });
    });

    // ── 6. Analisis Sensitivitas Bobot SAW ──
    const weightInputs = document.querySelectorAll('[data-sens-weight]');
    const sensTotalEl = document.getElementById('bi-sens-total');
    const sensSummaryEl = document.getElementById('bi-sens-summary');
    const sensStatusEl = document.getElementById('bi-sens-status');
    const sensRowsEl = document.getElementById('bi-sens-rows');
    const sensRunBtn = document.getElementById('bi-sens-run');
    const sensResetBtn = document.getElementById('bi-sens-reset');

    function updateSensTotal() {
        let sum = 0;
        weightInputs.forEach(inp => { sum += Math.max(0, Number(inp.value || 0)); });
        if (sensTotalEl) sensTotalEl.textContent = `${fmtNum(sum)}%`;
    }

    weightInputs.forEach(inp => inp.addEventListener('input', updateSensTotal));

    function runSensitivitySimulation(isReset = false) {
        const extra = {};
        weightInputs.forEach(inp => {
            const key = inp.getAttribute('data-sens-weight');
            extra[`bobot_${key}`] = inp.value || '0';
        });

        refreshAnalytics(extra).then(payload => {
            const sens = payload.saw_sensitivity;
            if (!sens || !sensRowsEl) return;

            if (sensStatusEl) {
                sensStatusEl.textContent = isReset ? 'Bobot Aktif' : `Simulasi (${sens.changed_count} judul bergeser)`;
            }
            if (sensSummaryEl) {
                sensSummaryEl.textContent = sens.changed_count > 0
                    ? `${sens.changed_count} dari 10 judul teratas berubah peringkat.${sens.top_changed ? ' Peringkat #1 ikut berubah!' : ''}`
                    : 'Peringkat 10 besar tetap stabil terhadap perubahan bobot ini.';
            }

            sensRowsEl.innerHTML = (sens.rows || []).map(row => {
                let shiftTag = '<span class="tag tag--info">Tetap</span>';
                if (row.delta_peringkat > 0) {
                    shiftTag = `<span class="tag tag--ok">+${row.delta_peringkat} Naik</span>`;
                } else if (row.delta_peringkat < 0) {
                    shiftTag = `<span class="tag tag--accent">${row.delta_peringkat} Turun</span>`;
                }
                return `
                    <tr>
                        <td><strong>#${row.peringkat_baru}</strong></td>
                        <td>#${row.peringkat_awal}</td>
                        <td>${shiftTag}</td>
                        <td><strong>${escapeHtml(row.judul_buku)}</strong><br><small>${escapeHtml(row.kategori)}</small></td>
                        <td>${fmtNum(row.skor_awal, 3)} &rarr; <strong>${fmtNum(row.skor_baru, 3)}</strong></td>
                    </tr>
                `;
            }).join('');
        });
    }

    if (sensRunBtn) {
        sensRunBtn.addEventListener('click', () => runSensitivitySimulation(false));
    }
    if (sensResetBtn) {
        sensResetBtn.addEventListener('click', () => {
            weightInputs.forEach(inp => {
                const key = inp.getAttribute('data-sens-weight');
                inp.value = Math.round(Number(baseWeights[key] || 0));
            });
            updateSensTotal();
            runSensitivitySimulation(true);
        });
    }

    renderTrendChart();
    renderCategoryChart();
    renderParetoChart();
    renderSegmentChart();
    renderForecastChart();
})();
</script>
@endpush
