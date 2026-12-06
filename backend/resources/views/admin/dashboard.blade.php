@extends('admin.layouts.app')

@section('title', 'Dashboard Sistem & Server Perpustakaan')
@section('breadcrumb', 'Portal Sistem')

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">Admin Panel</span>
        <h1>Dashboard Sistem &amp; Server Perpustakaan</h1>
        <p class="page-sub">
            Pemantauan basis data {{ $dbLabel }}, status server, dan ringkasan aktivitas sivitas akademika secara real-time.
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
        <div class="kpi__value">{{ number_format($totalAnggota, 0, ',', '.') }} <small>Sivitas</small></div>
        <div class="kpi__meta"><b>{{ number_format($anggotaAktifCount, 0, ',', '.') }}</b> aktif &bull; {{ $pendingAnggotaCount }} menunggu ACC</div>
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
        <div class="kpi__value">{{ number_format($bukuDipinjamCount, 0, ',', '.') }} <small>Buku Dipinjam</small></div>
        <div class="kpi__meta">{{ number_format($totalJudulBuku, 0, ',', '.') }} judul &bull; {{ number_format($totalEksemplar, 0, ',', '.') }} eksemplar ({{ $stokTersedia }} tersedia)</div>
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
        <div class="kpi__value">Rp {{ number_format($dendaBelumLunas, 0, ',', '.') }} <small>Belum Lunas</small></div>
        <div class="kpi__meta">Rp {{ number_format($kasHariIni, 0, ',', '.') }} kas hari ini &bull; Rp {{ number_format($dendaLunasTotal, 0, ',', '.') }} total lunas</div>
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
        <div class="kpi__value">{{ $dbLatencyMs }} <small>ms Latency</small></div>
        <div class="kpi__meta">{{ $dbLabel }} {{ $dbVersion }} &bull; Backup {{ $lastBackupAt ? $lastBackupAt : 'belum ada' }}</div>
    </article>
</section>

<div class="dashboard-grid admin-dashboard-grid">
    <div class="admin-dashboard-main">
        <section class="panel admin-server-panel" id="server" aria-labelledby="server-title">
            <div class="panel__head">
                <div>
                    <h2 id="server-title">Sumber Daya Sistem &amp; Koneksi Basis Data</h2>
                    <p>Metrik aktual server aplikasi dan basis data {{ $dbLabel }}</p>
                </div>
                <span class="tag tag--info"><span class="dot"></span>{{ $dbLabel }} {{ $dbVersion }}</span>
            </div>

            <div class="admin-server-body">
                <div class="resource-list">
                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">Penggunaan Memori PHP</span>
                            <strong>{{ $memoryUsageMb }} MB</strong>
                        </div>
                        @php
                            $memPercent = min(100, max(5, (int) round(($memoryUsageMb / 256) * 100)));
                        @endphp
                        <div class="meter" role="progressbar" aria-label="Memori PHP" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $memPercent }}">
                            <span class="meter__fill meter__fill--primary" style="width: {{ $memPercent }}%"></span>
                        </div>
                        <p class="resource-row__meta">PHP {{ $phpVersion }} &bull; Laravel {{ $laravelVersion }}</p>
                    </div>

                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">Rasio Koleksi Dipinjam</span>
                            <strong>{{ $persentaseDipinjam }}%</strong>
                        </div>
                        @php
                            $loanWidth = min(100, max(4, (int) round($persentaseDipinjam)));
                        @endphp
                        <div class="meter" role="progressbar" aria-label="Rasio koleksi dipinjam" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $loanWidth }}">
                            <span class="meter__fill meter__fill--info" style="width: {{ $loanWidth }}%"></span>
                        </div>
                        <p class="resource-row__meta">{{ $bukuDipinjamCount }} dari {{ $totalEksemplar }} eksemplar tersebar di {{ $totalRak }} rak</p>
                    </div>

                    <div class="resource-row">
                        <div class="resource-row__top">
                            <span class="resource-row__label">Kapasitas Storage Server</span>
                            <strong>{{ $diskUsedPercent }}%</strong>
                        </div>
                        <div class="meter" role="progressbar" aria-label="Kapasitas storage" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $diskUsedPercent }}">
                            <span class="meter__fill meter__fill--accent" style="width: {{ max(4, $diskUsedPercent) }}%"></span>
                        </div>
                        <p class="resource-row__meta">{{ $diskUsedGb }} GB terpakai dari {{ $diskTotalGb }} GB</p>
                    </div>
                </div>

                <div class="replication-card">
                    <div class="replication-card__head">
                        <div>
                            <span class="replication-card__eyebrow">Koneksi Basis Data Aktif</span>
                            <strong>{{ $dbLabel }} ({{ config('database.default') }})</strong>
                        </div>
                        <span class="tag tag--ok">Terhubung</span>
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
                                <strong>App Node</strong>
                                <span>{{ $settings['node_id'] ?? 'cluster-pustaka-01' }}</span>
                            </div>
                        </div>

                        <div class="replication-link" aria-hidden="true">
                            <span class="replication-link__line"></span>
                            <span class="replication-link__label">{{ $dbLatencyMs }}ms</span>
                        </div>

                        <div class="replication-node">
                            <span class="replication-node__icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/>
                                </svg>
                            </span>
                            <div>
                                <strong>{{ $dbLabel }}</strong>
                                <span>Read / Write</span>
                            </div>
                        </div>
                    </div>

                    <p class="replication-lag"><span class="dot"></span>Latensi query {{ $dbLatencyMs }} ms &bull; Zona {{ $settings['zona_waktu'] ?? 'UTC+7 (WIB)' }}</p>
                </div>
            </div>
        </section>

        <section class="panel admin-quick-panel" id="laporan" aria-labelledby="quick-title">
            <div class="panel__head">
                <div>
                    <h2 id="quick-title">Tindakan Cepat Admin</h2>
                    <p>Pintasan operasional harian</p>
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
                        <span>Ekspor snapshot .sql</span>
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
                        <span>Maks {{ $settings['maksimal_buku_per_anggota'] ?? 3 }} buku &bull; Rp{{ number_format((float) ($settings['tarif_denda_per_hari'] ?? 1000), 0, ',', '.') }}/hari</span>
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
                        <strong>Download Laporan &amp; Audit</strong>
                        <span>Format CSV &amp; Cetak PDF</span>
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
                    <p>Rekaman langsung dari database sistem</p>
                </div>
                <a href="{{ route('admin.dashboard') }}" class="btn btn--secondary btn--xs">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/>
                    </svg>
                    Refresh Log
                </a>
            </div>

            <ol class="activity-list">
                @forelse ($recentActivities as $act)
                    @php
                        $iconClass = match ($act['kategori']) {
                            'pengaturan', 'backup' => 'activity-icon--purple',
                            'laporan' => 'activity-icon--info',
                            default => 'activity-icon--ok',
                        };
                    @endphp
                    <li class="activity-item">
                        <span class="activity-icon {{ $iconClass }}" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 6 9 17l-5-5"/>
                            </svg>
                        </span>
                        <div class="activity-item__body">
                            <div class="activity-item__head">
                                <strong>{{ $act['judul'] }}</strong>
                                <span>{{ $act['waktu'] }}</span>
                            </div>
                            <p>{{ $act['deskripsi'] }}</p>
                        </div>
                    </li>
                @empty
                    <li class="activity-item">
                        <div class="activity-item__body">
                            <div class="activity-item__head">
                                <strong>Belum ada aktivitas tercatat</strong>
                                <span>-</span>
                            </div>
                            <p>Aktivitas sirkulasi, pengaturan, dan ekspor laporan akan tampil di sini.</p>
                        </div>
                    </li>
                @endforelse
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
                <span class="tag tag--ok">Aktif</span>
            </div>

            <div class="config-list">
                <div class="config-row">
                    <div>
                        <span>Tarif Denda Harian</span>
                        <small>Plafon maks. Rp {{ number_format((float) ($settings['plafon_denda_maksimum'] ?? 31000), 0, ',', '.') }}</small>
                    </div>
                    <strong>Rp {{ number_format((float) ($settings['tarif_denda_per_hari'] ?? 1000), 0, ',', '.') }}</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Durasi Pinjam Reguler</span>
                        <small>Maksimal perpanjangan {{ $settings['batas_perpanjangan'] ?? 1 }}x</small>
                    </div>
                    <strong>{{ $settings['durasi_pinjam_reguler'] ?? 7 }} Hari</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Denda Kerusakan / Hilang</span>
                        <small>Default saat pengembalian</small>
                    </div>
                    <strong>Rp {{ number_format((float) ($settings['denda_kerusakan'] ?? 25000), 0, ',', '.') }}</strong>
                </div>
                <div class="config-row">
                    <div>
                        <span>Maksimal Buku per Anggota</span>
                        <small>Pinjaman + reservasi aktif</small>
                    </div>
                    <strong>{{ $settings['maksimal_buku_per_anggota'] ?? 3 }} Judul</strong>
                </div>
            </div>

            <div class="ssl-card">
                <span class="ssl-card__icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                </span>
                <div>
                    <strong>{{ $settings['nama_perpustakaan'] ?? 'SiPustaka' }}</strong>
                    <span>Kontak: {{ $settings['kontak_bantuan'] ?? '-' }}</span>
                </div>
            </div>
        </section>

        <section class="integrity-card" aria-label="Integritas perpustakaan">
            <span class="integrity-card__badge">SiPustaka Integritas</span>
            <strong>Perpustakaan Terintegrasi</strong>
            <p>Terhubung langsung dengan basis data {{ $dbLabel }} dan aplikasi mobile anggota.</p>
        </section>
    </aside>
</div>
@endsection
