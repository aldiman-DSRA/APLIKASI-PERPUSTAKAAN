@extends('petugas.layouts.app')
@section('title', 'Meja Sirkulasi')
@section('breadcrumb', 'Meja Sirkulasi')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
@endpush

@section('content')

{{-- Page head --}}
<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Meja Sirkulasi</span>
        <h1 id="page-title">Meja Sirkulasi A-02</h1>
        <p class="page-sub">
            Shift Pagi 07.30&ndash;15.30 WIB
            <span class="page-sub__sep">&bull;</span>
            <span class="status-inline"><span class="dot"></span>RFID &amp; Barcode Siap</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">Riwayat Transaksi</a>
        <a class="btn btn--primary" href="{{ route('petugas.dashboard') }}">Dashboard Meja</a>
    </div>
</section>

@if (session('status') || session('error') || $errors->any())
    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') || $errors->any() ? '#fecaca' : '#bbf7d0' }};border-radius:10px;background:{{ session('error') || $errors->any() ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') || $errors->any() ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
        @if ($errors->any())
            {{ $errors->first() }}
        @else
            {{ session('status') ?? session('error') }}
        @endif
    </div>
@endif

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Pinjaman Aktif</span>
        <strong class="summary-card__value">{{ $pinjamanAktif->count() }}</strong>
        <span class="summary-card__sub">Transaksi berjalan</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Buku di Tangan</span>
        <strong class="summary-card__value">{{ $bukuUntukKembali->count() }}</strong>
        <span class="summary-card__sub">Siap dikembalikan</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Denda Belum Lunas</span>
        <strong class="summary-card__value">Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</strong>
        <span class="summary-card__sub">{{ $anggota ? $anggota->nama_lengkap : 'Belum ada anggota' }}</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Status Anggota</span>
        <strong class="summary-card__value">{{ $anggota ? ($anggota->status_aktif ? 'Aktif' : 'Nonaktif') : '-' }}</strong>
        <span class="summary-card__sub">{{ $anggota ? $anggota->jenis_anggota : 'Scan NIM untuk memulai' }}</span>
    </div>
</div>

{{-- Pencarian anggota --}}
<section class="panel" aria-labelledby="scan-title" style="margin-bottom:20px;">
    <div class="panel__head">
        <div>
            <h2 id="scan-title">Scan / Cari Anggota</h2>
            <p>Masukkan NIM, NIDN, atau nama pemustaka</p>
        </div>
        <span class="tag tag--info">Langkah 1</span>
    </div>
    <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 18px;flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $search }}" placeholder="Contoh: 250320574 atau Aldiman" autocomplete="off"
            style="flex:1 1 240px;min-height:42px;padding:0 13px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:12px;outline:0;">
        <button type="submit" class="btn btn--primary">Cari Anggota</button>
        @if ($anggota)
            <a class="btn btn--secondary" href="{{ route('petugas.sirkulasi') }}">Reset</a>
        @endif
    </form>
    @if ($anggotaTidakDitemukan)
        <p style="padding:0 21px 16px;margin:0;color:#b91c1c;font-size:11.5px;font-weight:600;">Anggota tidak ditemukan. Periksa NIM/NIDN atau nama.</p>
    @endif
</section>

@if (! $anggota)
    <section class="panel">
        <div class="empty-state" style="padding:48px 24px;">
            <strong>Belum ada anggota di meja</strong>
            <span>Scan NIM/NIDN pada kolom di atas untuk melihat pinjaman dan memproses transaksi.</span>
        </div>
    </section>
@else
    {{-- Kartu anggota --}}
    <section class="panel" aria-labelledby="member-title" style="margin-bottom:20px;">
        <div class="panel__head">
            <div>
                <h2 id="member-title">Anggota di Meja</h2>
                <p>Validasi identitas sebelum memproses pinjam atau kembali</p>
            </div>
            <span class="tag {{ $anggota->status_aktif ? 'tag--info' : 'tag--warn' }}">
                {{ $anggota->status_aktif ? 'Aktif' : 'Nonaktif' }}
            </span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 21px 20px;flex-wrap:wrap;">
            <div class="serving-person">
                <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                <div>
                    <strong>{{ $anggota->nama_lengkap }}</strong>
                    <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                    <span>{{ $anggota->email ?: 'Email belum diisi' }} &bull; {{ $anggota->no_telepon ?: 'Telepon belum diisi' }}</span>
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                <div class="serving-detail">
                    <span>Pinjaman Aktif</span>
                    <strong>{{ $pinjamanAktif->count() }} transaksi</strong>
                </div>
                <div class="serving-detail">
                    <span>Denda</span>
                    <strong class="{{ $dendaBelumLunas > 0 ? '' : 'is-ok' }}">Rp{{ number_format($dendaBelumLunas, 0, ',', '.') }}</strong>
                </div>
                <form method="POST" action="{{ route('petugas.dashboard.selesai') }}">
                    @csrf
                    <button type="submit" class="btn btn--xs btn--secondary">Selesai</button>
                </form>
            </div>
        </div>
    </section>

    <div class="dashboard-grid">
        {{-- Kolom kiri: pinjam buku --}}
        <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">
            <section class="panel" aria-labelledby="pinjam-title">
                <div class="panel__head">
                    <div>
                        <h2 id="pinjam-title">Pinjam Buku</h2>
                        <p>Scan barcode/ISBN atau cari judul koleksi</p>
                    </div>
                    <span class="tag tag--info">Langkah 2</span>
                </div>

                <form method="GET" action="{{ route('petugas.sirkulasi') }}" style="display:flex;gap:10px;padding:0 21px 16px;flex-wrap:wrap;">
                    <input type="hidden" name="q" value="{{ $anggota->nim_nidn }}">
                    <input type="search" name="buku" value="{{ $searchBuku }}" placeholder="Contoh: BK-000003, ISBN, atau judul..." autocomplete="off"
                        style="flex:1 1 220px;min-height:40px;padding:0 12px;border:1px solid var(--color-border);border-radius:10px;background:var(--color-surface);color:var(--color-text);font-size:11.5px;outline:0;">
                    <button type="submit" class="btn btn--secondary">Cari Buku</button>
                </form>

                <div class="table-wrap">
                    <table class="data-table" aria-label="Koleksi tersedia untuk dipinjam">
                        <thead>
                            <tr>
                                <th>Buku</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th class="cell-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($bukuList as $buku)
                                <tr>
                                    <td>
                                        <div class="person">
                                            <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($buku->judul_buku, 0, 2)) }}</span>
                                            <div>
                                                <strong>{{ $buku->judul_buku }}</strong>
                                                <span>{{ $buku->id_buku }} &bull; {{ $buku->isbn ?: 'Tanpa ISBN' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $buku->kategori->nama_kategori ?? '-' }}</td>
                                    <td><span class="status status--ok"><span class="dot"></span>{{ $buku->stok_tersedia }} tersedia</span></td>
                                    <td class="cell-actions">
                                        <form method="POST" action="{{ route('petugas.sirkulasi.pinjam') }}">
                                            @csrf
                                            <input type="hidden" name="id_anggota" value="{{ $anggota->id_anggota }}">
                                            <input type="hidden" name="id_buku" value="{{ $buku->id_buku }}">
                                            <button type="submit" class="btn btn--xs btn--primary">Pinjamkan</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4">
                                        <div class="empty-state">
                                            <strong>Buku tidak ditemukan</strong>
                                            <span>Coba barcode, ISBN, atau kata kunci judul lain.</span>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- Kolom kanan: kembali buku --}}
        <div class="side-stack">
            <section class="panel" aria-labelledby="kembali-title">
                <div class="panel__head">
                    <div>
                        <h2 id="kembali-title">Kembalikan Buku</h2>
                        <p>Pilih buku yang diserahkan pemustaka</p>
                    </div>
                    <span class="tag tag--info">Langkah 3</span>
                </div>

                <ul class="hold-list" aria-label="Daftar buku yang dapat dikembalikan">
                    @forelse ($bukuUntukKembali as $detail)
                        <li>
                            <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($detail->buku->judul_buku, 0, 2)) }}</span>
                            <div class="hold-list__body">
                                <strong>{{ $detail->buku->judul_buku }}</strong>
                                <span>{{ $detail->id_detail_peminjaman }} &bull; Jatuh tempo {{ $detail->peminjaman->tanggal_jatuh_tempo->format('d M Y') }}</span>
                            </div>
                            <form method="POST" action="{{ route('petugas.sirkulasi.kembali') }}">
                                @csrf
                                <input type="hidden" name="id_detail_peminjaman" value="{{ $detail->id_detail_peminjaman }}">
                                <button type="submit" class="btn btn--xs btn--soft">Kembalikan</button>
                            </form>
                        </li>
                    @empty
                        <li>
                            <div class="hold-list__body">
                                <strong>Tidak ada buku untuk dikembalikan</strong>
                                <span>Semua pinjaman anggota ini sudah kembali.</span>
                            </div>
                        </li>
                    @endforelse
                </ul>
            </section>

            <section class="panel" aria-labelledby="device-title">
                <div class="panel__head">
                    <div><h2 id="device-title">Status Perangkat</h2><p>Meja A-02</p></div>
                </div>
                <ul class="device-list">
                    <li>
                        <span class="device-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8a14 14 0 0 1 14 0"/><path d="M8 12a9 9 0 0 1 8 0"/><path d="M11 16a4 4 0 0 1 2 0"/><circle cx="12" cy="19" r="1"/></svg></span>
                        <div><strong>Koneksi RFID Reader</strong><span>Reader meja A-02</span></div>
                        <span class="status status--ok"><span class="dot"></span>Terhubung</span>
                    </li>
                    <li>
                        <span class="device-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8V4h10v4"/><rect x="4" y="8" width="16" height="8" rx="2"/><path d="M7 16h10v4H7z"/></svg></span>
                        <div><strong>Printer Resi Thermal</strong><span>Resi transaksi</span></div>
                        <span class="status status--ok"><span class="dot"></span>Siap</span>
                    </li>
                </ul>
            </section>
        </div>
    </div>
@endif

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Meja A-02</span>
    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
</footer>

@push('scripts')
<script>
    (function () {
        var input = document.querySelector('input[name="q"]');
        if (input && !input.value) input.focus();
    })();
</script>
@endpush
@endsection
