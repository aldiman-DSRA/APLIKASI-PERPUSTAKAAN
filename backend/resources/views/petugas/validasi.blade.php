@extends('petugas.layouts.app')
@section('title', 'Validasi & ACC Anggota')
@section('breadcrumb', 'Validasi & ACC Anggota')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
@endpush

@section('content')

<section class="page-head" aria-labelledby="page-title">
    <div>
        <span class="eyebrow">Validasi &amp; ACC Anggota</span>
        <h1 id="page-title">Pengajuan Kartu Aktif</h1>
        <p class="page-sub">
            Verifikasi data dan aktifkan status keanggotaan
            <span class="page-sub__sep">&bull;</span>
            <span class="info-chip info-chip--ok">
                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                Shift Aktif
            </span>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            Cari Anggota
        </button>
        <button type="button" class="btn btn--primary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="m16 11 2 2 4-4"/><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
            ACC Semua Layak
        </button>
    </div>
</section>

{{-- Summary --}}
<div class="summary-row">
    <div class="summary-card summary-card--accent">
        <span class="summary-card__label">Menunggu ACC</span>
        <strong class="summary-card__value">12</strong>
        <span class="summary-card__sub">Pengajuan hari ini</span>
    </div>
    <div class="summary-card summary-card--ok">
        <span class="summary-card__label">Sudah Disetujui</span>
        <strong class="summary-card__value">38</strong>
        <span class="summary-card__sub">Shift ini</span>
    </div>
    <div class="summary-card summary-card--danger">
        <span class="summary-card__label">Ditolak</span>
        <strong class="summary-card__value">3</strong>
        <span class="summary-card__sub">Perlu klarifikasi</span>
    </div>
    <div class="summary-card">
        <span class="summary-card__label">Total Anggota Aktif</span>
        <strong class="summary-card__value">1.247</strong>
        <span class="summary-card__sub">Seluruh kampus</span>
    </div>
</div>

{{-- Filter bar --}}
<div class="filter-bar">
    <button class="filter-btn is-active">Semua (12)</button>
    <button class="filter-btn">Mahasiswa S1 (7)</button>
    <button class="filter-btn">Pascasarjana (3)</button>
    <button class="filter-btn">Dosen (2)</button>
    <span style="margin-left:auto;">
        <label style="display:flex;align-items:center;gap:8px;min-height:36px;padding:0 11px;border:1px solid var(--color-border);border-radius:11px;background:var(--color-surface);">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" width="15" height="15" style="color:var(--color-text-muted)"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" placeholder="Cari nama / NIM…" style="border:0;background:transparent;font-size:11.5px;outline:0;width:180px;">
        </label>
    </span>
</div>

@php
$pengajuan = [
    ['init'=>'NA','nama'=>'Nurul Aini Syahril','nim'=>'240710101099','prodi'=>'S1 Ilmu Hukum','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.42','catatan'=>'Dokumen lengkap'],
    ['init'=>'KW','nama'=>'Kadek Wisnu Aditya','nim'=>'242010204011','prodi'=>'S2 Manajemen','role'=>'pasca','role_text'=>'Pasca','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.44','catatan'=>'Perlu verifikasi KTM'],
    ['init'=>'RI','nama'=>'Dr. Ratna Indrayani','nim'=>'198804152019','prodi'=>'Dosen Fasilkom','role'=>'dosen','role_text'=>'Dosen','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.44','catatan'=>'NIDN sudah terverifikasi'],
    ['init'=>'BW','nama'=>'Bagas Wicaksono','nim'=>'210510103012','prodi'=>'T. Elektro','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'purple','status_text'=>'Baru Hadir','tgl'=>'09.47','catatan'=>'Dokumen lengkap'],
    ['init'=>'RA','nama'=>'Rizka Amanda','nim'=>'230910102077','prodi'=>'FIB','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.49','catatan'=>'Foto KTM buram'],
    ['init'=>'FM','nama'=>'Farhan Maulana, M.Kom.','nim'=>'198804152019','prodi'=>'P. Biologi','role'=>'dosen','role_text'=>'Dosen','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.51','catatan'=>'Dokumen lengkap'],
    ['init'=>'AL','nama'=>'Anindya Larasati','nim'=>'220810201048','prodi'=>'FISIP','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'info','status_text'=>'Dipanggil','tgl'=>'09.52','catatan'=>'Sudah dipanggil'],
    ['init'=>'DP','nama'=>'Dita Permatasari','nim'=>'241210105033','prodi'=>'S1 Farmasi','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.55','catatan'=>'Dokumen lengkap'],
    ['init'=>'YS','nama'=>'Yoga Saputra','nim'=>'220310302011','prodi'=>'T. Informatika','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'09.57','catatan'=>'Denda belum lunas'],
    ['init'=>'MP','nama'=>'Mega Putri Handayani','nim'=>'231410201044','prodi'=>'Akuntansi','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'10.01','catatan'=>'Dokumen lengkap'],
    ['init'=>'RH','nama'=>'Rizal Hakim','nim'=>'240110403021','prodi'=>'S2 Hukum','role'=>'pasca','role_text'=>'Pasca','status'=>'warn','status_text'=>'Menunggu','tgl'=>'10.03','catatan'=>'Dokumen lengkap'],
    ['init'=>'SN','nama'=>'Sinta Nurvitasari','nim'=>'221310104088','prodi'=>'Psikologi','role'=>'mhs','role_text'=>'Mahasiswa','status'=>'warn','status_text'=>'Menunggu','tgl'=>'10.05','catatan'=>'Dokumen lengkap'],
];
@endphp

<div class="dashboard-grid">
    <section class="panel" aria-labelledby="acc-title">
        <div class="panel__head">
            <div><h2 id="acc-title">Daftar Pengajuan ACC</h2><p>12 pengajuan menunggu verifikasi</p></div>
            <span class="tag tag--purple">12 Pending</span>
        </div>

        <div class="table-wrap">
            <table class="data-table" aria-label="Pengajuan ACC anggota">
                <thead>
                    <tr>
                        <th>No</th><th>Pemustaka</th><th>Program Studi</th><th>Waktu</th><th>Catatan</th><th>Status</th><th class="cell-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pengajuan as $i => $p)
                    <tr>
                        <td class="cell-no">{{ str_pad($i+1, 2, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            <div class="person">
                                <span class="avatar avatar--row">{{ $p['init'] }}</span>
                                <div>
                                    <strong>{{ $p['nama'] }}</strong>
                                    <span>{{ $p['nim'] }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="role-badge role-badge--{{ $p['role'] }}">{{ $p['role_text'] }}</span>
                            <span style="font-size:10.5px;margin-left:5px;">{{ $p['prodi'] }}</span>
                        </td>
                        <td class="cell-time">{{ $p['tgl'] }} WIB</td>
                        <td style="font-size:10px;color:var(--color-text-muted);">{{ $p['catatan'] }}</td>
                        <td><span class="status status--{{ $p['status'] }}"><span class="dot"></span>{{ $p['status_text'] }}</span></td>
                        <td class="cell-actions">
                            <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                            <button type="button" class="btn btn--xs btn--soft">ACC</button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="panel__foot">
            <span style="font-size:9.5px;color:var(--color-text-muted);">Menampilkan 12 dari 12 pengajuan</span>
            <div class="panel__links">
                <a href="{{ route('petugas.sirkulasi') }}">Kembali ke Meja Sirkulasi &rarr;</a>
            </div>
        </div>
    </section>

    {{-- Kolom kanan: panduan ACC --}}
    <div class="side-stack">
        <section class="panel" aria-labelledby="guide-title">
            <div class="panel__head">
                <div><h2 id="guide-title">Panduan Verifikasi</h2><p>Syarat ACC anggota aktif</p></div>
            </div>
            <div style="padding:0 21px 18px;">
                @foreach([
                    ['✓','KTM / ID kampus valid','ok'],
                    ['✓','Foto profil jelas','ok'],
                    ['✓','Program studi terdaftar aktif','ok'],
                    ['✗','Denda peminjaman harus lunas','danger'],
                    ['✗','Tidak sedang terkena sanksi','danger'],
                ] as [$icon,$teks,$type])
                <div style="display:flex;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid color-mix(in srgb, var(--color-border) 70%, transparent);font-size:11px;">
                    <span style="font-size:14px;color:var(--color-{{ $type === 'ok' ? 'primary' : 'danger' }});">{{ $icon }}</span>
                    <span>{{ $teks }}</span>
                </div>
                @endforeach
            </div>
        </section>

        <section class="panel" aria-labelledby="stat-title">
            <div class="panel__head">
                <div><h2 id="stat-title">Statistik Harian</h2><p>ACC &amp; Tolak hari ini</p></div>
            </div>
            <div style="padding:0 21px 18px;display:flex;flex-direction:column;gap:12px;">
                @foreach([
                    ['Disetujui','38','ok'],
                    ['Ditolak','3','danger'],
                    ['Menunggu','12','accent-text'],
                ] as [$label,$val,$color])
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <span style="font-size:11px;">{{ $label }}</span>
                    <strong style="font-size:18px;font-weight:700;color:var(--color-{{ $color }});">{{ $val }}</strong>
                </div>
                @endforeach
            </div>
        </section>
    </div>
</div>

<footer class="page-foot">
    <span>SiPustaka v2.4.0</span>
    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
</footer>
@endsection
