@extends('admin.layouts.app')

@section('title', 'Dashboard Sistem & Server Perpustakaan')
@section('breadcrumb', 'Portal Sistem')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Dashboard Sistem &amp; Server Perpustakaan</h1>
        <p class="page-sub">
            Pemantauan integritas basis data, status server, dan ringkasan aktivitas sivitas akademika
            secara real-time.
            <span class="status-inline"><span class="dot"></span>Sistem normal</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route('admin.laporan') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                <path d="M14 3v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>
            </svg>
            Buat Laporan
        </a>
        <a class="btn btn--primary" href="{{ route('admin.pengajuan') }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                <path d="m16 11 2 2 4-4"/>
            </svg>
            Tinjau Pengajuan
            @if(($pendingAnggotaCount ?? 0) > 0)<span class="admin-count-badge">{{ $pendingAnggotaCount }}</span>@endif
        </a>
    </div>
</section>

<section class="kpi-grid admin-kpi-grid" aria-label="Ringkasan sistem perpustakaan">
    <article class="kpi" id="anggota">
        <div class="kpi__head">
            <span class="kpi__label">Total Anggota Terdaftar</span>
            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">3.428 <small>Sivitas</small></div>
        <div class="kpi__meta"><b>+14</b> minggu ini</div>
    </article>

    <article class="kpi" id="sirkulasi">
        <div class="kpi__head">
            <span class="kpi__label">Sirkulasi Koleksi Aktif</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                    <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">1.240 <small>Buku Dipinjam</small></div>
        <div class="kpi__meta">Rak 82,4% terisi &bull; 14.820 eksemplar</div>
    </article>

    <article class="kpi" id="denda">
        <div class="kpi__head">
            <span class="kpi__label">Denda &amp; Pembukuan</span>
            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="6" width="18" height="13" rx="2"/>
                    <path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">Rp 142.000 <small>Menunggu</small></div>
        <div class="kpi__meta">Rp 85.000 kas hari ini (QRIS &amp; Tunai)</div>
    </article>

    <article class="kpi" id="server-kpi">
        <div class="kpi__head">
            <span class="kpi__label">Status Server &amp; Database</span>
            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="7" rx="2"/><rect x="3" y="14" width="18" height="7" rx="2"/>
                    <path d="M7 6.5h.01"/><path d="M7 17.5h.01"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">99.98% <small>Uptime</small></div>
        <div class="kpi__meta">18ms Latency &bull; Backup 02:00 WIB Sukses</div>
    </article>
</section>

<div class="dashboard-grid admin-dashboard-grid">
    <div class="admin-dashboard-main">
        <section class="panel admin-server-panel" id="server" aria-labelledby="server-title">
            <div class="panel__head">
                <div>
                    <h2 id="server-title">Penggunaan Sumber Daya &amp; Sinkronisasi</h2>
                    <p>Pemantauan node komputasi dan klaster replikasi</p>
                </div>
                <span class="tag tag--info"><span class="dot"></span>PostgreSQL Synchronous Replicated</span>
            </div>

            <div class="admin-server-body">
                <div class="resource-list">
                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">Beban CPU <small>(8 Cores)</small></span>
                            <strong>24%</strong>
                        </div>
                        <div class="meter" role="progressbar" aria-label="Beban CPU" aria-valuemin="0" aria-valuemax="100" aria-valuenow="24">
                            <span class="meter__fill meter__fill--primary" style="width: 24%"></span>
                        </div>
                        <p class="resource-row__meta">Load avg: 0.42, 0.58, 0.61</p>
                    </div>

                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">RAM Terpakai</span>
                            <strong>6.2 / 16 GB</strong>
                        </div>
                        <div class="meter" role="progressbar" aria-label="RAM terpakai" aria-valuemin="0" aria-valuemax="16" aria-valuenow="6.2">
                            <span class="meter__fill meter__fill--info" style="width: 39%"></span>
                        </div>
                        <p class="resource-row__meta">Buffer pool cache: 4.1 GB</p>
                    </div>

                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">Kapasitas Storage <small>(NVMe)</small></span>
                            <strong>38%</strong>
                        </div>
                        <div class="meter" role="progressbar" aria-label="Kapasitas storage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="38">
                            <span class="meter__fill meter__fill--accent" style="width: 38%"></span>
                        </div>
                        <p class="resource-row__meta">190 GB terpakai dari 500 GB</p>
                    </div>
                </div>

                <div class="replication-card">
                    <div class="replication-card__head">
                        <div>
                            <span class="replication-card__eyebrow">Metrik Latensi Query &amp; Replikasi</span>
                            <strong>Master &rarr; Slave Standby</strong>
                        </div>
                        <span class="tag tag--ok">Sync</span>
                    </div>

                    <div class="replication-nodes">
                        <div class="replication-node replication-node--master">
                            <span class="replication-node__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/>
                                    <path d="M7 7.5h.01"/><path d="M7 16.5h.01"/>
                                </svg>
                            </span>
                            <div>
                                <strong>Master</strong>
                                <span>Read / Write</span>
                            </div>
                        </div>

                        <div class="replication-link" aria-hidden="true">
                            <span class="replication-link__line"></span>
                            <span class="replication-link__label">0.003s</span>
                        </div>

                        <div class="replication-node">
                            <span class="replication-node__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/>
                                    <path d="M7 7.5h.01"/><path d="M7 16.5h.01"/>
                                </svg>
                            </span>
                            <div>
                                <strong>Slave Standby</strong>
                                <span>Read Only</span>
                            </div>
                        </div>
                    </div>

                    <div class="replication-timeline" aria-label="Timeline replikasi">
                        <span>00:00 WIB</span>
                        <span>06:00 WIB</span>
                        <span>12:00 WIB</span>
                        <span>18:00 WIB</span>
                    </div>
                    <div class="replication-progress">
                        <span class="replication-progress__bar"></span>
                        <span class="replication-progress__pin"></span>
                    </div>
                    <p class="replication-lag"><span class="dot"></span>Sekarang &bull; Replikasi lag 0.003 detik</p>
                </div>
            </div>
        </section>

        <section class="panel admin-quick-panel" id="laporan" aria-labelledby="quick-title">
            <div class="panel__head">
                <div>
                    <h2 id="quick-title">Tindakan Cepat Admin</h2>
                    <p>Pintasan operasional darurat &amp; harian</p>
                </div>
                <span class="tag">5 aksi tersedia</span>
            </div>

            <div class="quick-grid">
                <a class="quick-card quick-card--primary" href="{{ route('admin.laporan') }}#backup">
                    <span class="quick-card__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                        </svg>
                    </span>
                    <span class="quick-card__body">
                        <strong>Backup Database Sekarang</strong>
                        <span>Ekspor snapshot pg_dump</span>
                    </span>
                    <span class="quick-card__arrow" aria-hidden="true">&rarr;</span>
                </a>

                <a class="quick-card" href="{{ route('admin.pengaturan') }}#kebijakan">
                    <span class="quick-card__icon quick-card__icon--accent" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 2v20"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                        </svg>
                    </span>
                    <span class="quick-card__body">
                        <strong>Kelola Kuota &amp; Denda</strong>
                        <span>Batas peminjaman &amp; tarif harian</span>
                    </span>
                    <span class="quick-card__arrow" aria-hidden="true">&rarr;</span>
                </a>

                <a class="quick-card" href="{{ route('admin.pengajuan') }}">
                    <span class="quick-card__icon quick-card__icon--purple" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                            <path d="m16 11 2 2 4-4"/>
                        </svg>
                    </span>
                    <span class="quick-card__body">
                        <strong>Verifikasi Anggota Baru</strong>
                        <span>{{ $pendingAnggotaCount ?? 0 }} anggota belum divalidasi</span>
                    </span>
                    <span class="quick-card__arrow" aria-hidden="true">&rarr;</span>
                </a>

                <a class="quick-card" href="{{ route('admin.laporan') }}#log">
                    <span class="quick-card__icon quick-card__icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                            <path d="M14 3v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>
                        </svg>
                    </span>
                    <span class="quick-card__body">
                        <strong>Download Log Sistem</strong>
                        <span>Format .csv / .gz audit trail</span>
                    </span>
                    <span class="quick-card__arrow" aria-hidden="true">&rarr;</span>
                </a>

                <a class="quick-card quick-card--link" href="{{ route('petugas.dashboard') }}">
                    <span class="quick-card__icon quick-card__icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>
                        </svg>
                    </span>
                    <span class="quick-card__body">
                        <strong>Pindah ke Portal Petugas</strong>
                        <span>Buka workspace sirkulasi</span>
                    </span>
                    <span class="quick-card__arrow" aria-hidden="true">&rarr;</span>
                </a>
            </div>
        </section>

        <section class="panel admin-activity-panel" id="aktivitas" aria-labelledby="activity-title">
            <div class="panel__head">
                <div>
                    <h2 id="activity-title">Aktivitas Log Sistem &amp; Audit Trail Terkini</h2>
                    <p>Rekaman transaksi sirkulasi, autentikasi, dan perubahan data</p>
                </div>
                <button type="button" class="btn btn--secondary btn--xs">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/>
                    </svg>
                    Refresh Log
                </button>
            </div>

            <ol class="activity-list">
                <li class="activity-item">
                    <span class="activity-icon activity-icon--ok" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                            <path d="m16 11 2 2 4-4"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head">
                            <strong>Verifikasi Anggota Baru Disetujui</strong>
                            <span>2 menit lalu</span>
                        </div>
                        <p>Admin Siti Rahmawati (NIP. 198901) menyetujui akun mahasiswa M. Fadhil &mdash; NIM 2108561022.</p>
                    </div>
                </li>

                <li class="activity-item">
                    <span class="activity-icon activity-icon--accent" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="6" width="18" height="13" rx="2"/>
                            <path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head">
                            <strong>Pembayaran Denda QRIS Terverifikasi</strong>
                            <span>14 menit lalu</span>
                        </div>
                        <p>Gateway Midtrans mengirimkan notifikasi settle Rp 15.000 (Ref: TRX-QRIS-99120) untuk denda keterlambatan 3 hari.</p>
                    </div>
                </li>

                <li class="activity-item">
                    <span class="activity-icon activity-icon--info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5z"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head">
                            <strong>Peminjaman Buku Melalui Drop-Box / Sirkulasi Mandiri</strong>
                            <span>28 menit lalu</span>
                        </div>
                        <p>Koleksi &ldquo;Algoritma dan Struktur Data C++&rdquo; (BARCODE: BUK-08412) dipinjam oleh Dewi Lestari (FT).</p>
                    </div>
                </li>

                <li class="activity-item">
                    <span class="activity-icon activity-icon--purple" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>
                            <path d="M12 15h.01"/>
                        </svg>
                    </span>
                    <div class="activity-item__body">
                        <div class="activity-item__head">
                            <strong>Autentikasi Staf Perpustakaan Sukses</strong>
                            <span>45 menit lalu</span>
                        </div>
                        <p>Petugas Meja Sirkulasi A (IP: 192.168.10.45) login ke Portal Layanan menggunakan 2FA.</p>
                    </div>
                </li>
            </ol>
        </section>
    </div>

    <aside class="side-stack admin-side-stack" aria-label="Ringkasan administrasi">
        <section class="panel approval-panel" id="pengajuan" aria-labelledby="approval-title">
            <div class="panel__head">
                <div>
                    <h2 id="approval-title">Pengajuan Anggota</h2>
                    <p>Antrean validasi akun baru</p>
                </div>
                <span class="tag tag--warn">{{ $pendingAnggotaCount ?? 0 }} Menunggu</span>
            </div>
            <div class="approval-panel__body">
                <span class="approval-panel__count">{{ $pendingAnggotaCount ?? 0 }}</span>
                <div class="approval-panel__body-text">
                    <strong>Menunggu verifikasi</strong>
                    <span>Anggota belum divalidasi</span>
                </div>
                <a class="btn btn--soft btn--xs" href="{{ route('admin.pengajuan') }}">Tinjau Pengajuan</a>
            </div>
        </section>

        <section class="panel config-panel" id="konfigurasi" aria-labelledby="config-title">
            <div class="panel__head">
                <div>
                    <h2 id="config-title">Status Konfigurasi</h2>
                    <p>Parameter aktif regulasi perpustakaan</p>
                </div>
                <span class="tag tag--ok">Valid</span>
            </div>

            <div class="config-list">
                <div class="config-row">
                    <div>
                        <span>Plafon Denda Maksimum</span>
                        <small>Batas pemblokiran pinjam baru</small>
                    </div>
                    <strong>Rp 31.000</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Durasi Pinjam Reguler</span>
                        <small>Maksimal perpanjangan 1x</small>
                    </div>
                    <strong>7 Hari</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Toleransi Drop-Box</span>
                        <small>Grace period pengembalian</small>
                    </div>
                    <strong>Aktif (+1 Hari)</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Maksimal Buku per Mahasiswa</span>
                        <small>Jenjang S1 / Sarjana</small>
                    </div>
                    <strong>3 Judul</strong>
                </div>
            </div>

            <div class="ssl-card">
                <span class="ssl-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                </span>
                <div>
                    <strong>Enkripsi &amp; SSL A+ Grade</strong>
                    <span>TLS 1.3 terpasang, sertifikat valid hingga 28 Feb 2026.</span>
                </div>
            </div>
        </section>

        <section class="integrity-card" aria-label="Integritas perpustakaan">
            <span class="integrity-card__badge">SiPustaka Integritas</span>
            <strong>Perpustakaan Terakreditasi A</strong>
            <p>Sinkronisasi data otomatis dengan PDDikti dan repositori riset perguruan tinggi berjalan tanpa kendala.</p>
        </section>
    </aside>
</div>
@endsection
