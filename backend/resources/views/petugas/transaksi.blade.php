@extends('petugas.layouts.app')
@section('title', 'Transaksi Shift')
@section('breadcrumb', 'Transaksi Shift')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
@endpush

@section('content')

<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Transaksi Shift</span>
        <h1 id="page-title">Riwayat Transaksi</h1>
        <p class="page-sub">
            Shift Pagi 07.30&ndash;15.30 WIB
            <span class="page-sub__sep">&bull;</span>
            Petugas: Tri Wardani, S.Hum.
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Ekspor Laporan
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Transaksi Baru
        </button>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Total Transaksi</span>
        <strong class="summary-card__value">84</strong>
        <span class="summary-card__sub">Buku diproses shift ini</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Pinjam</span>
        <strong class="summary-card__value">52</strong>
        <span class="summary-card__sub">Buku dipinjam</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Kembali</span>
        <strong class="summary-card__value">32</strong>
        <span class="summary-card__sub">Buku dikembalikan</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Denda Tercatat</span>
        <strong class="summary-card__value">Rp 245rb</strong>
        <span class="summary-card__sub">QRIS 180k &bull; Tunai 65k</span>
    </div>
</div>

<div class="dashboard-grid">
    {{-- Tabel transaksi --}}
    <section class="panel" aria-labelledby="trx-title">
        <div class="panel__head">
            <div><h2 id="trx-title">Transaksi Shift Ini</h2><p>Urut terbaru &bull; Per 10.05 WIB</p></div>
            <span class="tag tag--info">84 Transaksi</span>
        </div>

        {{-- Filter --}}
        <div style="padding:0 21px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <button class="filter-btn is-active">Semua</button>
            <button class="filter-btn">Pinjam</button>
            <button class="filter-btn">Kembali</button>
            <button class="filter-btn">Reservasi</button>
            <button class="filter-btn">Denda</button>
        </div>

        <div class="table-wrap">
            <table class="data-table" aria-label="Riwayat transaksi shift">
                <thead>
                    <tr>
                        <th>ID Transaksi</th><th>Pemustaka</th><th>Jenis</th><th>Buku</th><th>Waktu</th><th>Status</th><th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                    $trx = [
                        ['TRX-P-001','Anindya Larasati','pinjam','Pinjam','Hukum Perdata Indonesia','10.02 WIB','ok','Selesai'],
                        ['TRX-K-001','Kadek Wisnu Aditya','kembali','Kembali','Manajemen Strategik Ed.5','10.00 WIB','ok','Selesai'],
                        ['TRX-P-002','Bagas Wicaksono','reservasi','Reservasi','Pengantar Ilmu Hukum','09.58 WIB','info','Diambil'],
                        ['TRX-K-002','Rizka Amanda','kembali','Kembali','Kalkulus Multivariabel','09.55 WIB','warn','Denda'],
                        ['TRX-P-003','Dr. Ratna Indrayani','pinjam','Pinjam','Biologi Sel & Molekuler','09.50 WIB','ok','Selesai'],
                        ['TRX-P-004','Farhan Maulana','pinjam','Pinjam','Pedagogik Kontemporer','09.48 WIB','ok','Selesai'],
                        ['TRX-K-003','Yoga Saputra','kembali','Kembali','Algoritma & Pemrograman','09.44 WIB','ok','Selesai'],
                        ['TRX-P-005','Mega Putri Handayani','pinjam','Pinjam','Akuntansi Manajemen','09.40 WIB','ok','Selesai'],
                    ];
                    @endphp
                    @foreach($trx as $t)
                    <tr>
                        <td style="font-size:10px;font-family:monospace;color:var(--color-text-muted);">{{ $t[0] }}</td>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row">{{ strtoupper(substr($t[1],0,2)) }}</span>
                                <div><strong>{{ $t[1] }}</strong></div>
                            </div>
                        </td>
                        <td><span class="service-pill service-pill--{{ $t[2] }}">{{ $t[3] }}</span></td>
                        <td style="font-size:10.5px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $t[4] }}</td>
                        <td class="cell-time">{{ $t[5] }}</td>
                        <td><span class="status status--{{ $t[6] }}"><span class="dot"></span>{{ $t[7] }}</span></td>
                        <td class="cell-actions">
                            <button type="button" class="btn btn--xs btn--ghost">Resi</button>
                            <button type="button" class="btn btn--xs btn--soft">Detail</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span style="font-size:9.5px;color:var(--color-text-muted);">Menampilkan 8 dari 84 transaksi</span>
            <div class="panel__links">
                <a href="{{ route('petugas.kas') }}">Lihat Kas &amp; Denda &rarr;</a>
            </div>
        </div>
    </section>

    {{-- Timeline --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="timeline-title">
            <div class="panel__head">
                <div><h2 id="timeline-title">Aktivitas Terkini</h2><p>10 transaksi terakhir</p></div>
            </div>
            <div class="timeline">
                @foreach([
                    ['pinjam','Anindya Larasati','Pinjam 1 buku','10.02'],
                    ['kembali','Kadek Wisnu','Kembali 1 buku','10.00'],
                    ['reservasi','Bagas Wicaksono','Ambil reservasi','09.58'],
                    ['denda','Rizka Amanda','Bayar denda Rp 15.000','09.55'],
                    ['pinjam','Dr. Ratna I.','Pinjam 3 buku','09.50'],
                    ['pinjam','Farhan Maulana','Pinjam 2 buku','09.48'],
                    ['kembali','Yoga Saputra','Kembali 1 buku','09.44'],
                    ['pinjam','Mega Putri','Pinjam 1 buku','09.40'],
                ] as [$jenis,$nama,$aksi,$jam])
                <div class="timeline__item">
                    <span class="timeline__icon timeline__icon--{{ $jenis }}">
                        @if($jenis === 'pinjam')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M4 7h13"/><path d="m13 3 4 4-4 4"/></svg>
                        @elseif($jenis === 'kembali')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M20 17H7"/><path d="m11 13-4 4 4 4"/></svg>
                        @elseif($jenis === 'denda')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/></svg>
                        @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @endif
                    </span>
                    <div class="timeline__body">
                        <strong>{{ $nama }}</strong>
                        <span>{{ $aksi }}</span>
                    </div>
                    <span class="timeline__time">{{ $jam }} WIB</span>
                </div>
                @endforeach
            </div>
        </section>
    </div>
</div>

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Shift Pagi</span>
    <span><a href="{{ route('petugas.dashboard') }}" style="color:var(--color-primary);">&larr; Kembali ke Dashboard</a></span>
</footer>
@endsection
