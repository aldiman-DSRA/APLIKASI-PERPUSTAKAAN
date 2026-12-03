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
            Petugas: {{ auth('petugas')->user()?->nama_petugas ?? 'Petugas' }}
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
            <div><h2 id="trx-title">Transaksi Terbaru</h2><p>Urut terbaru &bull; Diperbarui otomatis</p></div>
            <span class="tag tag--info">{{ $transaksi->count() }} Transaksi</span>
        </div>

        {{-- Filter --}}
        <div style="padding:0 21px 14px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
            <button type="button" class="filter-btn is-active" data-transaction-filter="all">Semua</button>
            <button type="button" class="filter-btn" data-transaction-filter="pinjam">Pinjam</button>
            <button type="button" class="filter-btn" data-transaction-filter="kembali">Kembali</button>
            <button type="button" class="filter-btn" data-transaction-filter="denda">Denda</button>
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
                    <tr data-transaction-row data-transaction-type="{{ $t['jenis'] }}" data-transaction-status="{{ strtolower($t['status_label']) }}">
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
                        <td><span class="status status--{{ $t['status_class'] }}"><span class="dot"></span>{{ $t['status_label'] }}</span></td>
                        <td class="cell-actions">
                            <a href="{{ $t['url'] }}" class="btn btn--xs btn--soft">Buka</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7">
                            <div class="empty-state">
                                <strong>Belum ada transaksi</strong>
                                <span>Transaksi pinjam dan kembali akan muncul di sini.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span style="font-size:9.5px;color:var(--color-text-muted);">Menampilkan {{ $transaksi->count() }} transaksi terbaru</span>
        </div>
    </section>

    {{-- Timeline --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="timeline-title">
            <div class="panel__head">
                <div><h2 id="timeline-title">Aktivitas Terkini</h2><p>10 transaksi terakhir</p></div>
            </div>
            <div class="timeline">
                @forelse($transaksi->take(8) as $t)
                @php($jenis = $t['status_label'] === 'Denda' ? 'denda' : $t['jenis'])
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
@push('scripts')
<script>
    (function () {
        var buttons = document.querySelectorAll('[data-transaction-filter]');
        var rows = document.querySelectorAll('[data-transaction-row]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                var filter = button.getAttribute('data-transaction-filter');

                buttons.forEach(function (item) {
                    item.classList.toggle('is-active', item === button);
                });

                rows.forEach(function (row) {
                    var type = row.getAttribute('data-transaction-type');
                    var status = row.getAttribute('data-transaction-status');
                    row.hidden = filter !== 'all' && type !== filter && status !== filter;
                });
            });
        });
    })();
</script>
@endpush
@endsection
