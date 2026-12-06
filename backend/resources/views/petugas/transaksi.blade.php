@extends('petugas.layouts.app')
@section('title', 'Transaksi Shift')
@section('breadcrumb', 'Transaksi Shift')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=1">
@endpush

@section('content')

<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Transaksi Shift</span>
        <h1 id="page-title">Riwayat Transaksi</h1>
        <p class="page-sub">
            Shift Pagi 07.30&ndash;15.30 WIB
            <span class="page-sub__sep">&bull;</span>
            Petugas: {{ auth('petugas')->user()?->nama_petugas ?? 'Petugas' }}
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi.export', ['q' => $q, 'jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]) }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Ekspor CSV
        </a>
        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Transaksi Baru
        </a>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Total Transaksi</span>
        <strong class="summary-card__value">{{ $totalPinjam + $totalKembali }}</strong>
        <span class="summary-card__sub">Pinjam dan kembali tercatat</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Pinjam</span>
        <strong class="summary-card__value">{{ $totalPinjam }}</strong>
        <span class="summary-card__sub">Transaksi peminjaman</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Kembali</span>
        <strong class="summary-card__value">{{ $totalKembali }}</strong>
        <span class="summary-card__sub">Transaksi pengembalian</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Denda Tercatat</span>
        <strong class="summary-card__value">Rp{{ number_format($totalDenda, 0, ',', '.') }}</strong>
        <span class="summary-card__sub">Akumulasi seluruh denda</span>
    </div>
</div>

<div class="dashboard-grid">
    {{-- Tabel transaksi --}}
    <section class="panel" aria-labelledby="trx-title">
        <div class="panel__head">
            <div><h2 id="trx-title">Transaksi Terbaru</h2><p>Pencarian, filter jenis, rentang tanggal, dan paginasi</p></div>
            <span class="tag tag--info">{{ $transaksi->total() }} Transaksi</span>
        </div>

        {{-- Filter & Search --}}
        <form method="GET" action="{{ route('petugas.transaksi') }}" style="padding:0 21px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari ID, nama, NIM/NIDN, atau judul buku..."
                style="flex:1 1 200px;min-height:36px;padding:0 12px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:11.5px;outline:0;">
            <input type="date" name="dari" value="{{ $dari }}" aria-label="Dari tanggal"
                style="min-height:36px;padding:0 10px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:11px;">
            <input type="date" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal"
                style="min-height:36px;padding:0 10px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:11px;">
            <button type="submit" class="btn btn--secondary btn--xs">Cari</button>
            @if ($q !== '' || $jenis !== 'all' || $dari !== '' || $sampai !== '')
                <a href="{{ route('petugas.transaksi') }}" class="btn btn--ghost btn--xs">Reset</a>
            @endif
        </form>

        <div style="padding:0 21px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            @foreach (['all' => 'Semua', 'pinjam' => 'Pinjam', 'kembali' => 'Kembali', 'denda' => 'Denda'] as $key => $label)
                <a href="{{ route('petugas.transaksi', array_filter(['jenis' => $key === 'all' ? null : $key, 'q' => $q ?: null, 'dari' => $dari ?: null, 'sampai' => $sampai ?: null])) }}"
                   class="filter-btn {{ $jenis === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        <div class="table-wrap">
            <table class="data-table" aria-label="Riwayat transaksi shift">
                <thead>
                    <tr>
                        <th>ID Transaksi</th><th>Pemustaka</th><th>Jenis</th><th>Buku</th><th>Waktu</th><th>Status</th><th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transaksi as $t)
                    <tr>
                        <td style="font-size:10px;font-family:monospace;color:var(--color-text-muted);">{{ $t['id'] }}</td>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row">{{ strtoupper(substr($t['nama'], 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $t['nama'] }}</strong>
                                    <span>{{ $t['nim'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td><span class="service-pill service-pill--{{ $t['jenis'] }}">{{ $t['jenis_label'] }}</span></td>
                        <td style="font-size:10.5px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $t['buku'] }}</td>
                        <td class="cell-time">{{ $t['waktu'] }}</td>
                        <td>
                            <span class="status status--{{ $t['status_class'] }}"><span class="dot"></span>{{ $t['status_label'] }}</span>
                            @if ($t['total_denda'] > 0)
                                <br><span style="font-size:10px;color:var(--color-danger);font-weight:600;">Rp{{ number_format($t['total_denda'], 0, ',', '.') }}</span>
                            @endif
                        </td>
                        <td class="cell-actions">
                            <a href="{{ $t['url'] }}" class="btn btn--xs btn--soft">Buka</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <strong>Tidak ada transaksi yang cocok</strong>
                                <span>Ubah kata kunci pencarian atau filter untuk melihat transaksi lainnya.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel__foot" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
            <span style="font-size:10px;color:var(--color-text-muted);">
                Menampilkan {{ $transaksi->firstItem() ?? 0 }}&ndash;{{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} transaksi
            </span>
            {{ $transaksi->links('crud.pagination') }}
        </div>
    </section>

    {{-- Timeline --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="timeline-title">
            <div class="panel__head">
                <div><h2 id="timeline-title">Aktivitas Terkini</h2><p>8 transaksi terakhir</p></div>
            </div>
            <div class="timeline">
                @forelse($timeline as $t)
                @php($jenisIcon = $t['status_label'] === 'Denda' ? 'denda' : $t['jenis'])
                <div class="timeline__item">
                    <span class="timeline__icon timeline__icon--{{ $jenisIcon }}">
                        @if($jenisIcon === 'pinjam')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M4 7h13"/><path d="m13 3 4 4-4 4"/></svg>
                        @elseif($jenisIcon === 'kembali')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M20 17H7"/><path d="m11 13-4 4 4 4"/></svg>
                        @elseif($jenisIcon === 'denda')
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/></svg>
                        @else
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                        @endif
                    </span>
                    <div class="timeline__body">
                        <strong>{{ $t['nama'] }}</strong>
                        <span>{{ $t['jenis_label'] }} {{ $t['jumlah'] }} buku</span>
                    </div>
                    <span class="timeline__time">{{ $t['waktu'] }}</span>
                </div>
                @empty
                <div class="empty-state">
                    <strong>Belum ada aktivitas</strong>
                    <span>Transaksi terbaru akan tampil di sini.</span>
                </div>
                @endforelse
            </div>
        </section>
    </div>
</div>

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Shift Pagi</span>
    <span><a href="{{ route('petugas.dashboard') }}" style="color:var(--color-primary);">&larr; Kembali ke Dashboard</a></span>
</footer>
@endsection
