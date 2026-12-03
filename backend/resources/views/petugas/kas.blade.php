@extends('petugas.layouts.app')
@section('title', 'Kas & Denda')
@section('breadcrumb', 'Kas & Denda')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
@endpush

@section('content')

<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Kas &amp; Denda</span>
        <h1 id="page-title">Kas Denda Harian</h1>
        <p class="page-sub">
            Shift Pagi 07.30&ndash;15.30 WIB
            <span class="page-sub__sep">&bull;</span>
            Meja Sirkulasi A-02
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Ekspor Laporan
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/></svg>
            Catat Pembayaran
        </button>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Total Kas Hari Ini</span>
        <strong class="summary-card__value">Rp 245rb</strong>
        <span class="summary-card__sub">QRIS + Tunai</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Via QRIS</span>
        <strong class="summary-card__value">Rp 180rb</strong>
        <span class="summary-card__sub">12 transaksi</span>
    </div>
    <div class="summary-card">
        <span class="summary-card__label">Via Tunai</span>
        <strong class="summary-card__value">Rp 65rb</strong>
        <span class="summary-card__sub">5 transaksi</span>
    </div>
    <div class="summary-card summary-card--danger">
        <span class="summary-card__label">Denda Belum Lunas</span>
        <strong class="summary-card__value">Rp 87rb</strong>
        <span class="summary-card__sub">4 pemustaka</span>
    </div>
</div>

<div class="dashboard-grid">
    {{-- Tabel denda --}}
    <section class="panel" aria-labelledby="denda-title">
        <div class="panel__head">
            <div><h2 id="denda-title">Rincian Denda &amp; Pembayaran</h2><p>Shift Pagi &bull; Per 10.05 WIB</p></div>
            <span class="tag tag--warn">4 Belum Lunas</span>
        </div>

        <div style="padding:0 21px 14px;display:flex;gap:8px;flex-wrap:wrap;">
            <button class="filter-btn is-active">Semua</button>
            <button class="filter-btn">Belum Lunas</button>
            <button class="filter-btn">Lunas</button>
            <button class="filter-btn">QRIS</button>
            <button class="filter-btn">Tunai</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" aria-label="Rincian denda">
                <thead>
                    <tr>
                        <th>Pemustaka</th><th>Jenis Denda</th><th>Jumlah</th><th>Metode</th><th>Waktu</th><th>Status</th><th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                    $dendas = [
                        ['Rizka Amanda','230910102077','Keterlambatan 3 hari','Rp 15.000','QRIS','09.55','ok','Lunas'],
                        ['Yoga Saputra','220310302011','Keterlambatan 5 hari','Rp 25.000','Tunai','09.30','ok','Lunas'],
                        ['Mega Putri H.','231410201044','Kerusakan halaman','Rp 20.000','QRIS','09.20','ok','Lunas'],
                        ['Dita Permata','241210105033','Keterlambatan 2 hari','Rp 10.000','QRIS','09.10','ok','Lunas'],
                        ['Nurul Aini S.','240710101099','Keterlambatan 7 hari','Rp 35.000','-','—','danger','Belum'],
                        ['Bagas Wicaksono','210510103012','Kehilangan buku','Rp 85.000','-','—','danger','Belum'],
                        ['Sinta Nurvitasari','221310104088','Keterlambatan 4 hari','Rp 20.000','-','—','danger','Belum'],
                        ['Rizal Hakim','240110403021','Keterlambatan 6 hari','Rp 30.000','-','—','danger','Belum'],
                    ];
                    @endphp
                    @foreach($dendas as $d)
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row">{{ strtoupper(substr($d[0],0,2)) }}</span>
                                <div>
                                    <strong>{{ $d[0] }}</strong>
                                    <span>{{ $d[1] }}</span>
                                </div>
                            </div>
                        </td>
                        <td style="font-size:10.5px;">{{ $d[2] }}</td>
                        <td style="font-size:11px;font-weight:600;color:{{ $d[7]==='Lunas'?'var(--color-primary)':'var(--color-danger)' }};">{{ $d[3] }}</td>
                        <td>
                            @if($d[4] === 'QRIS')
                                <span class="tag tag--info">QRIS</span>
                            @elseif($d[4] === 'Tunai')
                                <span class="tag">Tunai</span>
                            @else
                                <span style="font-size:10px;color:var(--color-text-muted);">—</span>
                            @endif
                        </td>
                        <td class="cell-time">{{ $d[5] }}</td>
                        <td><span class="status status--{{ $d[6] }}"><span class="dot"></span>{{ $d[7] }}</span></td>
                        <td class="cell-actions">
                            @if($d[7] === 'Belum')
                                <button type="button" class="btn btn--xs btn--ghost">Resi</button>
                                <button type="button" class="btn btn--xs btn--primary" style="min-height:28px;font-size:10px;padding:4px 10px;">Bayar</button>
                            @else
                                <button type="button" class="btn btn--xs btn--ghost">Resi</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span style="font-size:9.5px;color:var(--color-text-muted);">17 transaksi denda hari ini</span>
            <div class="panel__links">
                <a href="{{ route('petugas.transaksi') }}">Lihat Semua Transaksi &rarr;</a>
            </div>
        </div>
    </section>

    {{-- Kolom kanan --}}
    <div class="side-stack">
        {{-- Rekap kas --}}
        <section class="panel" aria-labelledby="rekap-title">
            <div class="panel__head">
                <div><h2 id="rekap-title">Rekap Kas Shift</h2><p>Rincian per metode bayar</p></div>
            </div>
            <div class="kas-bar">
                <div class="kas-item">
                    <div class="kas-item__label">
                        <span class="kas-item__label-dot kas-item__label-dot--qris"></span>QRIS
                    </div>
                    <div class="kas-item__value">Rp 180.000</div>
                    <span style="font-size:9.5px;color:var(--color-text-muted);">12 transaksi</span>
                </div>
                <div class="kas-item">
                    <div class="kas-item__label">
                        <span class="kas-item__label-dot kas-item__label-dot--tunai"></span>Tunai
                    </div>
                    <div class="kas-item__value">Rp 65.000</div>
                    <span style="font-size:9.5px;color:var(--color-text-muted);">5 transaksi</span>
                </div>
            </div>
            <div style="padding:0 21px 16px;border-top:1px solid var(--color-border);margin-top:4px;padding-top:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:12px;font-weight:600;">Total Kas</span>
                    <strong style="font-size:20px;font-weight:700;color:var(--color-primary);">Rp 245.000</strong>
                </div>
            </div>
        </section>

        {{-- QRIS widget --}}
        <section class="panel" aria-labelledby="qris-title">
            <div class="panel__head">
                <div><h2 id="qris-title">Pembayaran QRIS</h2><p>Scan untuk bayar denda</p></div>
                <span class="tag tag--ok" style="background:color-mix(in srgb,var(--color-primary) 9%,var(--color-surface));color:var(--color-primary);">Aktif</span>
            </div>
            <div style="padding:0 21px 20px;display:flex;flex-direction:column;align-items:center;gap:14px;">
                <div style="width:100px;height:100px;border:2px solid var(--color-border);border-radius:12px;display:grid;place-items:center;background:var(--color-background);">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" width="52" height="52" style="color:var(--color-text-muted);opacity:.4"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3"/><path d="M17 20v1"/><path d="M20 14v3h1"/><path d="M20 20v1"/><path d="M14 20h3"/></svg>
                </div>
                <span style="font-size:10px;color:var(--color-text-muted);text-align:center;">QRIS SiPustaka Meja A-02<br>Perpustakaan Kampus</span>
                <button type="button" class="btn btn--soft" style="width:100%;justify-content:center;">Tampilkan QRIS</button>
            </div>
        </section>
    </div>
</div>

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Kas Denda Harian</span>
    <span><a href="{{ route('petugas.dashboard') }}" style="color:var(--color-primary);">&larr; Kembali ke Dashboard</a></span>
</footer>
@endsection
