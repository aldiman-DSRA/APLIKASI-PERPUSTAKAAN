@extends('petugas.layouts.app')
@section('title', 'Riwayat Transaksi')
@section('breadcrumb', 'Riwayat Transaksi')

@push('styles')
<style>
    .trx-kpi-4 {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

    .trx-filter-wrap {
        display: flex;
        flex-direction: column;
        gap: 12px;
        padding: 0 21px 16px;
    }

    .trx-filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
    }

    .trx-input {
        min-height: 38px;
        padding: 0 12px;
        border: 1px solid var(--color-border);
        border-radius: 10px;
        background: var(--color-background);
        color: var(--color-text);
        font-size: 12px;
        outline: 0;
    }

    .trx-input:focus {
        border-color: var(--color-primary);
        background: var(--color-surface);
    }

    .trx-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .timeline-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        gap: 12px;
        padding: 0 21px 20px;
    }

    .timeline-card {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 12px 14px;
        border: 1px solid color-mix(in srgb, var(--color-border) 80%, transparent);
        border-radius: 12px;
        background: color-mix(in srgb, var(--color-background) 45%, var(--color-surface));
    }

    @media (max-width: 1100px) {
        .trx-kpi-4 {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .trx-kpi-4 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('content')
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Riwayat Sirkulasi</span>
        <h1 id="page-title">Riwayat Transaksi</h1>
        <p class="page-sub">
            Petugas: {{ auth('petugas')->user()?->nama_petugas ?? 'Petugas' }}
            <span class="page-sub__sep">&bull;</span>
            Cari, filter, dan ekspor catatan transaksi
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi.export', ['q' => $q, 'jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]) }}">
            Ekspor CSV
        </a>
        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">
            Buka Meja Sirkulasi
        </a>
    </div>
</section>

<section class="kpi-grid trx-kpi-4" aria-label="Ringkasan transaksi">
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Total Transaksi</span></div>
        <div class="kpi__value">{{ $totalPinjam + $totalKembali }}</div>
        <div class="kpi__meta">Pinjam &amp; kembali tercatat</div>
    </article>
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Pinjam</span></div>
        <div class="kpi__value">{{ $totalPinjam }}</div>
        <div class="kpi__meta">Transaksi peminjaman</div>
    </article>
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Kembali</span></div>
        <div class="kpi__value">{{ $totalKembali }}</div>
        <div class="kpi__meta">Transaksi pengembalian</div>
    </article>
    <article class="kpi">
        <div class="kpi__head"><span class="kpi__label">Denda Tercatat</span></div>
        <div class="kpi__value" style="font-size:24px;">Rp{{ number_format($totalDenda, 0, ',', '.') }}</div>
        <div class="kpi__meta">Akumulasi seluruh denda</div>
    </article>
</section>

<section class="panel" aria-labelledby="trx-title" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2 id="trx-title">Daftar Transaksi</h2>
            <p>Filter berdasarkan kata kunci, jenis layanan, dan rentang tanggal</p>
        </div>
        <span class="tag tag--info">{{ $transaksi->total() }} Transaksi</span>
    </div>

    <div class="trx-filter-wrap">
        <form method="GET" action="{{ route('petugas.transaksi') }}" class="trx-filter-form">
            <input type="hidden" name="jenis" value="{{ $jenis }}">
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari ID, nama, NIM/NIDN, atau judul buku..."
                class="trx-input" style="flex:1 1 240px;">
            <input type="date" name="dari" value="{{ $dari }}" aria-label="Dari tanggal" class="trx-input">
            <input type="date" name="sampai" value="{{ $sampai }}" aria-label="Sampai tanggal" class="trx-input">
            <button type="submit" class="btn btn--secondary btn--xs" style="min-height:38px;">Cari</button>
            @if ($q !== '' || $jenis !== 'all' || $dari !== '' || $sampai !== '')
                <a href="{{ route('petugas.transaksi') }}" class="btn btn--ghost btn--xs" style="min-height:38px;">Reset</a>
            @endif
        </form>

        <div class="trx-pills">
            @foreach (['all' => 'Semua', 'pinjam' => 'Pinjam', 'kembali' => 'Kembali', 'denda' => 'Denda'] as $key => $label)
                <a href="{{ route('petugas.transaksi', array_filter(['jenis' => $key === 'all' ? null : $key, 'q' => $q ?: null, 'dari' => $dari ?: null, 'sampai' => $sampai ?: null])) }}"
                   class="filter-btn {{ $jenis === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table" aria-label="Riwayat transaksi sirkulasi">
            <thead>
                <tr>
                    <th>ID Transaksi</th>
                    <th>Pemustaka</th>
                    <th>Jenis</th>
                    <th>Buku</th>
                    <th>Waktu</th>
                    <th>Status</th>
                    <th class="cell-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $t)
                    <tr>
                        <td style="font-size:10.5px;font-family:monospace;color:var(--color-text-muted);">{{ $t['id'] }}</td>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($t['nama'], 0, 2)) }}</span>
                                <div>
                                    <strong>{{ $t['nama'] }}</strong>
                                    <span>{{ $t['nim'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td><span class="service-pill service-pill--{{ $t['jenis'] }}">{{ $t['jenis_label'] }}</span></td>
                        <td style="font-size:11.5px;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $t['buku'] }}</td>
                        <td class="cell-time">{{ $t['waktu'] }}</td>
                        <td>
                            <span class="status status--{{ $t['status_class'] }}"><span class="dot"></span>{{ $t['status_label'] }}</span>
                            @if ($t['total_denda'] > 0)
                                <br><span style="font-size:10.5px;color:var(--color-danger);font-weight:600;">Rp{{ number_format($t['total_denda'], 0, ',', '.') }}</span>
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
        <span style="font-size:11px;color:var(--color-text-muted);">
            Menampilkan {{ $transaksi->firstItem() ?? 0 }}&ndash;{{ $transaksi->lastItem() ?? 0 }} dari {{ $transaksi->total() }} transaksi
        </span>
        {{ $transaksi->links('crud.pagination') }}
    </div>
</section>

@if ($timeline->isNotEmpty())
    <section class="panel" aria-labelledby="timeline-title">
        <div class="panel__head">
            <div>
                <h2 id="timeline-title">Aktivitas Terkini</h2>
                <p>8 transaksi terakhir</p>
            </div>
        </div>
        <div class="timeline-grid">
            @foreach ($timeline as $t)
                @php
                    $jenisIcon = $t['status_label'] === 'Denda' ? 'denda' : $t['jenis'];
                @endphp
                <div class="timeline-card">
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
                    <div class="timeline__body" style="flex:1;">
                        <strong>{{ $t['nama'] }}</strong>
                        <span>{{ $t['jenis_label'] }} {{ $t['jumlah'] }} buku &bull; {{ $t['waktu'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
