@extends('petugas.layouts.app')
@section('title', 'Penataan Rak & Stok')
@section('breadcrumb', 'Penataan Rak & Stok')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
@endpush

@section('content')

<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Penataan Rak &amp; Stok</span>
        <h1 id="page-title">Inventaris &amp; Kondisi Rak</h1>
        <p class="page-sub">
            Koleksi aktif perpustakaan
            <span class="page-sub__sep">&bull;</span>
            Diperbarui 10.00 WIB
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            Cari Buku
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Tambah Stok
        </button>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Total Koleksi</span>
        <strong class="summary-card__value">4.812</strong>
        <span class="summary-card__sub">Judul buku aktif</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Tersedia di Rak</span>
        <strong class="summary-card__value">3.247</strong>
        <span class="summary-card__sub">Siap dipinjam</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Sedang Dipinjam</span>
        <strong class="summary-card__value">1.401</strong>
        <span class="summary-card__sub">Di tangan pemustaka</span>
    </div>
    <div class="summary-card summary-card--danger">
        <span class="summary-card__label">Butuh Restorasi</span>
        <strong class="summary-card__value">12</strong>
        <span class="summary-card__sub">Perlu penanganan</span>
    </div>
</div>

{{-- Filter --}}
<div class="filter-bar">
    <button class="filter-btn is-active">Semua Rak</button>
    <button class="filter-btn">Ilmu Sosial</button>
    <button class="filter-btn">Sains &amp; Teknik</button>
    <button class="filter-btn">Humaniora</button>
    <button class="filter-btn">Referensi</button>
    <button class="filter-btn">Rusak</button>
    <span style="margin-left:auto;">
        <label style="display:flex;align-items:center;gap:8px;min-height:36px;padding:0 11px;border:1px solid var(--color-border);border-radius:11px;background:var(--color-surface);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="15" height="15" style="color:var(--color-text-muted)"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" placeholder="Cari rak atau judul…" style="border:0;background:transparent;font-size:11.5px;outline:0;width:180px;">
        </label>
    </span>
</div>

{{-- Rak grid --}}
<div class="rak-grid">
    @php
    $raks = [
        ['R-01','Ilmu Hukum','320','400',80,'ok'],
        ['R-02','Manajemen & Bisnis','280','350',80,'ok'],
        ['R-03','Teknik Informatika','310','400',77,'ok'],
        ['R-04','Ilmu Komunikasi','195','250',78,'ok'],
        ['R-05','Psikologi','165','200',82,'warn'],
        ['R-06','Kedokteran','290','350',82,'warn'],
        ['R-07','Matematika','145','200',72,'ok'],
        ['R-08','Bahasa & Sastra','218','280',77,'ok'],
        ['R-09','Sejarah & Budaya','92','150',61,'ok'],
        ['R-10','Biologi','175','200',87,'warn'],
        ['R-11','Fisika','88','150',58,'ok'],
        ['R-12','Referensi Khusus','48','80',60,'ok'],
    ];
    @endphp
    @foreach($raks as [$id,$nama,$isi,$maks,$pct,$type])
    <div class="rak-card">
        <div class="rak-card__head">
            <div>
                <div class="rak-card__id">{{ $id }}</div>
                <div class="rak-card__name">{{ $nama }}</div>
            </div>
            @if($type === 'warn')
                <span class="tag tag--warn">&gt;80%</span>
            @else
                <span class="tag" style="background:color-mix(in srgb,var(--color-primary) 8%,var(--color-surface));color:var(--color-primary);">Normal</span>
            @endif
        </div>
        <div class="rak-card__bar">
            <div class="rak-card__bar-fill {{ $type === 'warn' ? 'rak-card__bar-fill--warn' : '' }}" style="width:{{ $pct }}%;"></div>
        </div>
        <div class="rak-card__meta">
            <span>{{ $isi }} / {{ $maks }} buku</span>
            <span>{{ $pct }}% penuh</span>
        </div>
    </div>
    @endforeach
</div>

<div class="dashboard-grid">
    {{-- Tabel buku perlu restorasi --}}
    <section class="panel" aria-labelledby="restorasi-title">
        <div class="panel__head">
            <div><h2 id="restorasi-title">Buku Butuh Restorasi</h2><p>Kondisi fisik perlu penanganan</p></div>
            <span class="tag tag--danger">12 Item</span>
        </div>
        <div class="table-wrap">
            <table class="data-table" aria-label="Buku butuh restorasi">
                <thead>
                    <tr><th>Judul Buku</th><th>Lokasi Rak</th><th>Kondisi</th><th>Prioritas</th><th class="cell-right">Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach([
                        ['Pengantar Ilmu Hukum','R-01','Jilid Robek','Tinggi'],
                        ['Kalkulus Multivariabel Ed.8','R-07','Basah Hal. 1-40','Tinggi'],
                        ['Biologi Sel & Molekuler','R-10','Sampul Rusak','Sedang'],
                        ['Manajemen Strategik','R-02','Halaman Sobek','Sedang'],
                        ['Psikologi Sosial Terapan','R-05','Tulisan di Halaman','Rendah'],
                        ['Algoritma & Pemrograman','R-03','Spine Retak','Sedang'],
                    ] as [$judul,$rak,$kondisi,$prioritas])
                    <tr>
                        <td style="font-size:11px;font-weight:600;">{{ $judul }}</td>
                        <td><span class="tag">{{ $rak }}</span></td>
                        <td style="font-size:10.5px;color:var(--color-accent-text);">{{ $kondisi }}</td>
                        <td>
                            @if($prioritas === 'Tinggi')
                                <span class="status status--danger"><span class="dot"></span>Tinggi</span>
                            @elseif($prioritas === 'Sedang')
                                <span class="status status--warn"><span class="dot"></span>Sedang</span>
                            @else
                                <span class="status status--info"><span class="dot"></span>Rendah</span>
                            @endif
                        </td>
                        <td class="cell-actions">
                            <button type="button" class="btn btn--xs btn--ghost">Catat</button>
                            <button type="button" class="btn btn--xs btn--soft">Kirim</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="panel__foot">
            <span style="font-size:9.5px;color:var(--color-text-muted);">6 dari 12 item ditampilkan</span>
            <div class="panel__links">
                <a href="{{ route('petugas.transaksi') }}">Lihat Transaksi Terkait &rarr;</a>
            </div>
        </div>
    </section>

    {{-- Hold shelf --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="hold-title">
            <div class="panel__head">
                <div><h2 id="hold-title">Buku Siap Diambil</h2><p>Hold Shelf &bull; Batas 15.30</p></div>
                <span class="tag tag--warn">4 Buku</span>
            </div>
            <ul class="hold-list">
                @foreach([
                    ['PH','Pengantar Ilmu Hukum','Bagas Wicaksono','R-03'],
                    ['KM','Kalkulus Multivariabel','Rizka Amanda','R-07'],
                    ['AI','AI: Modern Approach','Anindya Larasati','R-05'],
                    ['MR','Metodologi Riset Kualitatif','Kadek Wisnu','R-02'],
                ] as [$init,$judul,$nama,$loker])
                <li>
                    <span class="book-mark">{{ $init }}</span>
                    <div class="hold-list__body">
                        <strong>{{ $judul }}</strong>
                        <span>{{ $nama }} &bull; Loker {{ $loker }}</span>
                    </div>
                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                </li>
                @endforeach
            </ul>
        </section>

        <section class="panel" aria-labelledby="newbook-title">
            <div class="panel__head">
                <div><h2 id="newbook-title">Buku Baru Masuk</h2><p>Belum disusun di rak</p></div>
                <span class="tag tag--purple">3 Judul</span>
            </div>
            <ul class="hold-list">
                @foreach([
                    ['DS','Data Science dengan Python','Hendi Mulyawan, M.Kom.'],
                    ['PH','Psikologi Positif Kontemporer','Prof. Sri Handayani'],
                    ['HI','Hukum Internasional Ed.4','Dr. Fajar Nugroho, S.H.'],
                ] as [$init,$judul,$penulis])
                <li>
                    <span class="book-mark">{{ $init }}</span>
                    <div class="hold-list__body">
                        <strong>{{ $judul }}</strong>
                        <span>{{ $penulis }}</span>
                    </div>
                    <button type="button" class="btn btn--xs btn--ghost">Susun</button>
                </li>
                @endforeach
            </ul>
        </section>
    </div>
</div>

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Inventaris Rak</span>
    <span><a href="{{ route('petugas.dashboard') }}" style="color:var(--color-primary);">&larr; Kembali ke Dashboard</a></span>
</footer>
@endsection
