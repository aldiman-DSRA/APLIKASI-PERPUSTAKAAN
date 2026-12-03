@extends('admin.layouts.app')

@section('title', 'Laporan & Backup')
@section('breadcrumb', 'Laporan & Backup')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Laporan &amp; Backup</h1>
        <p class="page-sub">
            Unduh laporan operasional, pantau audit trail, dan kelola arsip basis data perpustakaan.
            <span class="status-inline"><span class="dot"></span>Backup terakhir berhasil</span>
        </p>
    </div>
    <div class="page-actions">
        <button type="button" class="btn btn--secondary">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
            </svg>
            Jadwalkan Backup
        </button>
        <a class="btn btn--primary" href="#backup">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
            </svg>
            Backup Sekarang
        </a>
    </div>
</section>

<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan laporan dan backup">
    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Unduhan Bulan Ini</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">128 <small>berkas</small></div>
        <div class="kpi__meta">Didominasi laporan sirkulasi</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Laporan Terjadwal</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/>
                    <path d="M3 11h18"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">6 <small>jadwal</small></div>
        <div class="kpi__meta">Semua jadwal aktif</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Backup Terakhir</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
                    <path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">06:00 <small>WIB</small></div>
        <div class="kpi__meta">03 Des 2026 &middot; 1,8 GB</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Retensi Arsip</span>
            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">30 <small>hari</small></div>
        <div class="kpi__meta">Enkripsi AES-256</div>
    </article>
</section>

<div class="dashboard-grid admin-page-grid">
    <div class="admin-dashboard-main">
        <section class="panel" aria-labelledby="report-catalog-title">
            <div class="panel__head">
                <div>
                    <h2 id="report-catalog-title">Katalog Laporan</h2>
                    <p>Pilih format dan rentang periode sebelum mengunduh</p>
                </div>
                <span class="tag tag--info">PDF &amp; CSV</span>
            </div>

            <div class="queue-tools">
                <label class="search-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <span class="visually-hidden">Cari laporan</span>
                    <input type="search" placeholder="Cari jenis laporan..." autocomplete="off">
                </label>
                <select class="admin-select" aria-label="Pilih periode">
                    <option>Periode: Desember 2026</option>
                    <option>Periode: November 2026</option>
                    <option>Periode: 2026</option>
                </select>
            </div>

            <div class="report-grid">
                <article class="report-card">
                    <span class="report-card__icon report-card__icon--primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Sirkulasi</strong>
                        <span>Peminjaman, pengembalian, dan perpanjangan.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 03 Des 2026</span><span>CSV</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>

                <article class="report-card">
                    <span class="report-card__icon report-card__icon--accent" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Keterlambatan</strong>
                        <span>Daftar tunggakan dan akumulasi denda.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 02 Des 2026</span><span>PDF</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>

                <article class="report-card">
                    <span class="report-card__icon report-card__icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Keanggotaan</strong>
                        <span>Pertumbuhan anggota dan status sivitas.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 01 Des 2026</span><span>CSV</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>

                <article class="report-card">
                    <span class="report-card__icon report-card__icon--purple" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2 2 7l10 5 10-5-10-5z"/><path d="m2 17 10 5 10-5"/><path d="m2 12 10 5 10-5"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Koleksi</strong>
                        <span>Inventaris, kondisi, dan koleksi populer.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 30 Nov 2026</span><span>PDF</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>

                <article class="report-card">
                    <span class="report-card__icon report-card__icon--primary" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Kinerja</strong>
                        <span>Indikator layanan dan pemanfaatan fasilitas.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 30 Nov 2026</span><span>PDF</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>

                <article class="report-card">
                    <span class="report-card__icon report-card__icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                    <div class="report-card__body">
                        <strong>Laporan Audit</strong>
                        <span>Jejak aktivitas administrator dan petugas.</span>
                    </div>
                    <div class="report-card__meta"><span>Terakhir: 03 Des 2026</span><span>CSV</span></div>
                    <button type="button" class="btn btn--soft btn--xs">Unduh</button>
                </article>
            </div>
        </section>

        <section class="panel" id="log" aria-labelledby="audit-title">
            <div class="panel__head">
                <div>
                    <h2 id="audit-title">Audit Trail &amp; Riwayat Unduhan</h2>
                    <p>Aktivitas terakhir pada modul laporan dan backup</p>
                </div>
                <span class="tag tag--ok">Tercatat</span>
            </div>

            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Aktivitas</th>
                            <th>Pelaku</th>
                            <th>Objek</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="cell-time">03 Des 2026, 08:42</td>
                            <td><strong>Backup database</strong></td>
                            <td>Admin Sistem IT</td>
                            <td>Scheduler harian</td>
                            <td><span class="status status--ok"><span class="dot"></span>Berhasil</span></td>
                        </tr>
                        <tr>
                            <td class="cell-time">03 Des 2026, 07:28</td>
                            <td><strong>Unduh laporan sirkulasi</strong></td>
                            <td>Petugas Sirkulasi</td>
                            <td>sirkulasi-des-2026.csv</td>
                            <td><span class="status status--ok"><span class="dot"></span>Berhasil</span></td>
                        </tr>
                        <tr>
                            <td class="cell-time">02 Des 2026, 16:11</td>
                            <td><strong>Unduh laporan audit</strong></td>
                            <td>Kepala Perpustakaan</td>
                            <td>audit-nov-2026.csv</td>
                            <td><span class="status status--ok"><span class="dot"></span>Berhasil</span></td>
                        </tr>
                        <tr>
                            <td class="cell-time">02 Des 2026, 06:00</td>
                            <td><strong>Backup database</strong></td>
                            <td>Admin Sistem IT</td>
                            <td>Scheduler harian</td>
                            <td><span class="status status--ok"><span class="dot"></span>Berhasil</span></td>
                        </tr>
                        <tr>
                            <td class="cell-time">01 Des 2026, 14:35</td>
                            <td><strong>Unduh laporan koleksi</strong></td>
                            <td>Petugas Sirkulasi</td>
                            <td>koleksi-nov-2026.pdf</td>
                            <td><span class="status status--warn"><span class="dot"></span>Kedaluwarsa</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                <span>Audit trail disimpan selama 90 hari sesuai kebijakan retensi.</span>
                <div class="panel__links">
                    <a href="{{ route('admin.pengaturan') }}">Atur retensi</a>
                </div>
            </div>
        </section>
    </div>

    <aside class="side-stack" aria-label="Backup dan jadwal">
        <section class="panel" id="backup" aria-labelledby="backup-title">
            <div class="panel__head">
                <div>
                    <h2 id="backup-title">Backup Database</h2>
                    <p>Arsip penuh basis data SiPustaka</p>
                </div>
                <span class="tag tag--ok">Sehat</span>
            </div>
            <div class="backup-card">
                <div class="backup-card__head">
                    <span class="backup-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
                            <path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>
                        </svg>
                    </span>
                    <div>
                        <strong>Backup harian terakhir</strong>
                        <span>03 Des 2026 &middot; 06:00 WIB</span>
                    </div>
                </div>
                <div class="backup-card__meta">
                    <div><span>Ukuran</span><strong>1,8 GB</strong></div>
                    <div><span>Durasi</span><strong>2 m 14 s</strong></div>
                    <div><span>Lokasi</span><strong>Node standby</strong></div>
                </div>
                <div class="backup-card__meter">
                    <div class="backup-card__meter-head"><span>Kapasitas penyimpanan</span><strong>18%</strong></div>
                    <div class="meter"><span class="meter__fill meter__fill--primary" style="width: 18%"></span></div>
                    <small>1,8 GB dari 10 GB terpakai &middot; retensi 30 hari</small>
                </div>
                <button type="button" class="btn btn--primary btn--block">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                    </svg>
                    Jalankan Backup Sekarang
                </button>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Jadwal Otomatis</h2>
                    <p>Backup berkala dan retensi arsip</p>
                </div>
            </div>
            <div class="config-list">
                <div class="config-row">
                    <div><span>Backup Harian</span><small>Setiap hari pukul 02:00 WIB</small></div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
                <div class="config-row">
                    <div><span>Backup Mingguan</span><small>Minggu pukul 01:00 WIB</small></div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
                <div class="config-row">
                    <div><span>Retensi</span><small>30 hari &middot; arsip lebih lama dihapus</small></div>
                    <strong>30 Hari</strong>
                </div>
                <div class="config-row">
                    <div><span>Enkripsi</span><small>AES-256 sebelum dikirim ke storage</small></div>
                    <strong>AES-256</strong>
                </div>
            </div>
            <div class="panel__foot">
                <span>Backup berikutnya: 04 Des 2026, 02:00</span>
                <div class="panel__links">
                    <a href="#backup">Ubah jadwal</a>
                </div>
            </div>
        </section>

        <section class="integrity-card">
            <span class="integrity-card__badge">Arsip Aman</span>
            <strong>Enkripsi end-to-end</strong>
            <p>Seluruh berkas laporan dan backup ditandatangani digital serta direplikasi ke node standby perpustakaan.</p>
        </section>
    </aside>
</div>
@endsection
