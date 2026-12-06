@extends('petugas.layouts.app')
@section('title', 'Ringkasan Kepala Perpustakaan')
@section('breadcrumb', 'Ringkasan Kepala')

@push('styles')
<link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=1">
@endpush

@section('content')
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Laporan Eksekutif Kepala</span>
        <h1 id="page-title">Ringkasan Operasional Perpustakaan</h1>
        <p class="page-sub">
            Ikhtisar koleksi, sirkulasi bulanan, kondisi pengembalian, dan pembukuan denda.
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi.export') }}">Ekspor Transaksi CSV</a>
        <a class="btn btn--primary" href="{{ route('petugas.dashboard') }}">Dashboard Meja Kerja</a>
    </div>
</section>

<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Anggota Aktif</span>
        <strong class="summary-card__value">{{ $anggotaAktif }}</strong>
        <span class="summary-card__sub">Dari {{ $totalAnggota }} sivitas terdaftar</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Koleksi Tersedia</span>
        <strong class="summary-card__value">{{ $stokTersedia }}</strong>
        <span class="summary-card__sub">{{ $totalJudul }} judul &bull; {{ $totalEksemplar }} eksemplar ({{ $bukuDipinjam }} dipinjam)</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Sirkulasi Bulan Ini</span>
        <strong class="summary-card__value">{{ $pinjamanBulanIni + $pengembalianBulanIni }}</strong>
        <span class="summary-card__sub">{{ $pinjamanBulanIni }} pinjam &bull; {{ $pengembalianBulanIni }} kembali</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Kas Denda Lunas</span>
        <strong class="summary-card__value">Rp{{ number_format($dendaLunas, 0, ',', '.') }}</strong>
        <span class="summary-card__sub">Belum lunas: Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</span>
    </div>
</div>

<div class="dashboard-grid">
    <section class="panel">
        <div class="panel__head">
            <div>
                <h2>Pinjaman Melewati Jatuh Tempo</h2>
                <p>Daftar pinjaman aktif yang perlu tindak lanjut</p>
            </div>
            <span class="tag {{ $terlambat->isNotEmpty() ? 'tag--warn' : 'tag--ok' }}">{{ $terlambat->count() }} terlambat</span>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Pemustaka</th>
                        <th>Buku</th>
                        <th>Jatuh Tempo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($terlambat as $p)
                        <tr>
                            <td style="font-family:monospace;font-size:10.5px;">{{ $p->id_peminjaman }}</td>
                            <td>
                                <strong>{{ $p->anggota?->nama_lengkap ?? '-' }}</strong><br>
                                <span style="font-size:10px;color:var(--color-text-muted);">{{ $p->anggota?->nim_nidn ?? '-' }}</span>
                            </td>
                            <td>{{ $p->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: '-' }}</td>
                            <td class="cell-time">{{ $p->tanggal_jatuh_tempo->format('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <strong>Tidak ada keterlambatan aktif</strong>
                                    <span>Seluruh peminjaman berjalan tepat waktu.</span>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="side-stack">
        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Kondisi Pengembalian Koleksi</h2>
                    <p>Rekap inspeksi fisik buku saat kembali</p>
                </div>
            </div>
            <ul class="hold-list">
                <li>
                    <div class="hold-list__body"><strong>Baik</strong><span>Layak sirkulasi kembali</span></div>
                    <span class="status status--ok"><span class="dot"></span>{{ $kondisiCounts['Baik'] }} buku</span>
                </li>
                <li>
                    <div class="hold-list__body"><strong>Rusak</strong><span>Tercatat denda kerusakan</span></div>
                    <span class="status status--warn"><span class="dot"></span>{{ $kondisiCounts['Rusak'] }} buku</span>
                </li>
                <li>
                    <div class="hold-list__body"><strong>Hilang</strong><span>Tercatat denda kehilangan</span></div>
                    <span class="status status--danger"><span class="dot"></span>{{ $kondisiCounts['Hilang'] }} buku</span>
                </li>
            </ul>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Status Operasional Lainnya</h2>
                    <p>Antrean dan pinjaman berjalan</p>
                </div>
            </div>
            <ul class="hold-list">
                <li>
                    <div class="hold-list__body"><strong>Pinjaman Berjalan</strong><span>Status Dipinjam / Sebagian</span></div>
                    <strong>{{ $pinjamanAktif }}</strong>
                </li>
                <li>
                    <div class="hold-list__body"><strong>Reservasi Aktif</strong><span>Menunggu &amp; Siap Diambil</span></div>
                    <strong>{{ $reservasiAktif }}</strong>
                </li>
            </ul>
        </section>
    </div>
</div>
@endsection
