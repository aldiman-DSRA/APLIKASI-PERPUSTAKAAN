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
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            Cari Anggota
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" width="16" height="16"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            Transaksi Baru
        </button>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Antrean Aktif</span>
        <strong class="summary-card__value">6</strong>
        <span class="summary-card__sub">Pemustaka menunggu</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Pinjam Hari Ini</span>
        <strong class="summary-card__value">52</strong>
        <span class="summary-card__sub">Buku dipinjam shift ini</span>
    </div>
    <div class="summary-card summary-card--info">
        <span class="summary-card__label">Kembali Hari Ini</span>
        <strong class="summary-card__value">32</strong>
        <span class="summary-card__sub">Buku dikembalikan</span>
    </div>
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Rata-rata Tunggu</span>
        <strong class="summary-card__value">1.8</strong>
        <span class="summary-card__sub">Menit per pemustaka</span>
    </div>
</div>

<div class="dashboard-grid">
    {{-- Tabel antrean --}}
    <section class="panel" aria-labelledby="antrean-title">
        <div class="panel__head">
            <div>
                <h2 id="antrean-title">Antrean Sirkulasi Aktif</h2>
                <p>Meja A-02 &bull; Diperbarui otomatis</p>
            </div>
            <span class="tag tag--info">6 Menunggu</span>
        </div>

        <div class="queue-tools" style="display:flex;gap:10px;padding:0 21px 14px;flex-wrap:wrap;align-items:center;">
            <label style="display:flex;align-items:center;gap:8px;flex:1 1 230px;min-height:40px;padding:0 11px;border:1px solid var(--color-border);border-radius:11px;background:color-mix(in srgb,var(--color-background) 55%,var(--color-surface));">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="17" height="17" style="flex:0 0 17px;color:var(--color-text-muted)"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                <span class="visually-hidden">Scan barcode atau cari NIM</span>
                <input type="search" placeholder="Scan barcode / cari NIM…" autocomplete="off" style="width:100%;border:0;background:transparent;font-size:11.5px;outline:0;color:var(--color-text);">
            </label>
            <span style="font-size:9.5px;color:var(--color-text-muted);">RFID Tray: Aktif</span>
        </div>

        {{-- Validasi cepat --}}
        <div class="validation-strip">
            <div class="validation-strip__info">
                <span class="tag tag--purple">12 Pending</span>
                <div>
                    <strong>Validasi Anggota Cepat</strong>
                    <span>Nurul Aini Syahril &bull; S1 Ilmu Hukum &bull; 240710101099</span>
                </div>
            </div>
            <div class="validation-strip__actions">
                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                <button type="button" class="btn btn--xs btn--soft">ACC Aktif</button>
            </div>
        </div>

        <div class="table-wrap">
            <table class="data-table" aria-label="Antrean sirkulasi">
                <thead>
                    <tr>
                        <th>No</th><th>Pemustaka</th><th>Layanan</th><th>Waktu</th><th>Status</th><th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                    $rows = [
                        ['no'=>'01','init'=>'AL','nama'=>'Anindya Larasati','nim'=>'220810201048','prodi'=>'FISIP','layanan'=>'pinjam','layanan_text'=>'Pinjam 2 Buku','waktu'=>'09.42 WIB','status'=>'info','status_text'=>'Dipanggil','row'=>'row--called','aksi'=>'layani'],
                        ['no'=>'02','init'=>'KW','nama'=>'Kadek Wisnu Aditya','nim'=>'242010204011','prodi'=>'S2 Manajemen','layanan'=>'reservasi','layanan_text'=>'Ambil Reservasi','waktu'=>'1.2 mnt','status'=>'warn','status_text'=>'Menunggu','row'=>'','aksi'=>'panggil'],
                        ['no'=>'03','init'=>'FM','nama'=>'Farhan Maulana, M.Kom.','nim'=>'198804152019','prodi'=>'P. Biologi','layanan'=>'kembali','layanan_text'=>'Kembali 1 Buku','waktu'=>'09.44 WIB','status'=>'warn','status_text'=>'Menunggu','row'=>'','aksi'=>'panggil'],
                        ['no'=>'04','init'=>'RI','nama'=>'Dr. Ratna Indrayani','nim'=>'198804152019','prodi'=>'Dosen Fasilkom','layanan'=>'pinjam','layanan_text'=>'Pinjam 3 Buku','waktu'=>'2.0 mnt','status'=>'warn','status_text'=>'Menunggu','row'=>'','aksi'=>'panggil'],
                        ['no'=>'05','init'=>'BW','nama'=>'Bagas Wicaksono','nim'=>'210510103012','prodi'=>'T. Elektro','layanan'=>'reservasi','layanan_text'=>'Ambil Reservasi','waktu'=>'09.47 WIB','status'=>'purple','status_text'=>'Baru Hadir','row'=>'row--new','aksi'=>'panggil'],
                        ['no'=>'06','init'=>'RA','nama'=>'Rizka Amanda','nim'=>'230910102077','prodi'=>'FIB','layanan'=>'kembali','layanan_text'=>'Kembali 1 Buku','waktu'=>'09.49 WIB','status'=>'warn','status_text'=>'Menunggu','row'=>'','aksi'=>'panggil'],
                    ];
                    @endphp
                    @foreach($rows as $r)
                    <tr class="{{ $r['row'] }}">
                        <td class="cell-no"><span class="queue-number">{{ $r['no'] }}</span></td>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row" aria-hidden="true">{{ $r['init'] }}</span>
                                <div>
                                    <strong>{{ $r['nama'] }}</strong>
                                    <span>{{ $r['nim'] }} &bull; {{ $r['prodi'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td><span class="service-pill service-pill--{{ $r['layanan'] }}">{{ $r['layanan_text'] }}</span></td>
                        <td class="cell-time">{{ $r['waktu'] }}</td>
                        <td><span class="status status--{{ $r['status'] }}"><span class="dot"></span>{{ $r['status_text'] }}</span></td>
                        <td class="cell-actions">
                            @if($r['aksi'] === 'layani')
                                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                <button type="button" class="btn btn--xs btn--soft">Layani</button>
                            @else
                                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span class="status-inline"><span class="dot"></span>RFID Tray Meja A-02: Aktif</span>
            <div class="panel__links">
                <a href="{{ route('petugas.validasi') }}">Semua ACC (12) &rarr;</a>
                <a href="{{ route('petugas.transaksi') }}">Riwayat Transaksi &rarr;</a>
            </div>
        </div>
    </section>

    {{-- Kolom kanan --}}
    <div class="side-stack">
        {{-- Hold shelf --}}
        <section class="panel" aria-labelledby="hold-title">
            <div class="panel__head">
                <div><h2 id="hold-title">Buku Siap Diambil</h2><p>Hold Shelf &bull; Batas 15.30 WIB</p></div>
                <span class="tag tag--warn">4 Buku</span>
            </div>
            <ul class="hold-list">
                @foreach([
                    ['PH','Pengantar Ilmu Hukum','Bagas Wicaksono','R-03'],
                    ['KM','Kalkulus Multivariabel Ed.8','Rizka Amanda','R-07'],
                    ['AI','Artificial Intelligence: Modern Approach','Anindya Larasati','R-05'],
                    ['MR','Metodologi Riset Kualitatif','Kadek Wisnu Aditya','R-02'],
                ] as [$init,$judul,$nama,$loker])
                <li>
                    <span class="book-mark" aria-hidden="true">{{ $init }}</span>
                    <div class="hold-list__body">
                        <strong>{{ $judul }}</strong>
                        <span>{{ $nama }} &bull; Loker {{ $loker }}</span>
                    </div>
                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                </li>
                @endforeach
            </ul>
        </section>

        {{-- Status perangkat --}}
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

<footer class="page-foot">
    <span>SiPustaka v2.4.0 &bull; Meja A-02</span>
    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
</footer>
@endsection
