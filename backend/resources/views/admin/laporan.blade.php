@extends('admin.layouts.app')

@section('title', request()->routeIs('kepala.*') ? 'Laporan & Rekap' : 'Laporan & Backup')
@section('breadcrumb', request()->routeIs('kepala.*') ? 'Laporan & Rekap' : 'Laporan & Backup')

@php
    $area = request()->routeIs('kepala.*') ? 'kepala' : 'admin';
    $canManage = $area === 'admin';
@endphp

@section('content')
<section class="page-head">
    <div>
        <span class="eyebrow">{{ $canManage ? 'Admin Panel' : 'Portal Pimpinan' }}</span>
        <h1>{{ $canManage ? 'Laporan & Backup' : 'Laporan & Rekap' }}</h1>
        <p class="page-sub">
            {{ $canManage
                ? 'Unduh laporan operasional (CSV/PDF), pantau audit trail, dan kelola arsip basis data perpustakaan.'
                : 'Pantau rekap operasional perpustakaan dan unduh laporan untuk kebutuhan evaluasi pimpinan.' }}
            <span class="status-inline"><span class="dot"></span>{{ $canManage && $lastBackup ? 'Backup terakhir '.$lastBackup['modified_at'] : 'Data siap dipantau' }}</span>
        </p>
    </div>
    <div class="page-actions">
        <a class="btn btn--secondary" href="{{ route($area . '.laporan.export', ['jenis' => 'sirkulasi', 'format' => 'csv', 'periode' => $periode]) }}">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                <path d="M14 3v6h6"/>
            </svg>
            Ekspor Sirkulasi CSV
        </a>
        @if ($canManage)
        <form method="POST" action="{{ route('admin.laporan.backup') }}">
            @csrf
            <button type="submit" class="btn btn--primary">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                </svg>
                Backup Sekarang
            </button>
        </form>
        @endif
    </div>
</section>

@if (session('status'))
    <div style="margin-bottom:18px;padding:12px 16px;border:1px solid #bbf7d0;border-radius:10px;background:#f0fdf4;color:#15803d;font-size:12px;font-weight:600;" role="status">
        {{ session('status') }}
    </div>
@endif

<section class="kpi-grid admin-kpi-grid" aria-label="{{ $canManage ? 'Ringkasan laporan dan backup' : 'Ringkasan laporan dan rekap' }}">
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
        <div class="kpi__value">{{ $unduhanBulanIni }} <small>berkas</small></div>
        <div class="kpi__meta">Tercatat di audit trail sistem</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Jenis Laporan Tersedia</span>
            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4"/><path d="M8 3v4"/>
                    <path d="M3 11h18"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">{{ $catalog->count() }} <small>laporan</small></div>
        <div class="kpi__meta">Format CSV &amp; Cetak PDF</div>
    </article>

    @if ($canManage)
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
        <div class="kpi__value">{{ $lastBackup ? $lastBackup['size_label'] : '-' }}</div>
        <div class="kpi__meta">{{ $lastBackup ? $lastBackup['modified_at'] : 'Belum ada backup' }}</div>
    </article>

    <article class="kpi">
        <div class="kpi__head">
            <span class="kpi__label">Total Arsip Backup</span>
            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 8v13H3V8"/><path d="M1 3h22v5H1z"/><path d="M10 12h4"/>
                </svg>
            </span>
        </div>
        <div class="kpi__value">{{ count($backupFiles) }} <small>file .sql</small></div>
        <div class="kpi__meta">Total ukuran {{ $totalBackupSizeLabel }}</div>
    </article>
    @endif
</section>

<div class="dashboard-grid admin-page-grid">
    <div class="admin-dashboard-main">
        <section class="panel" aria-labelledby="report-catalog-title">
            <div class="panel__head">
                <div>
                    <h2 id="report-catalog-title">Katalog Laporan</h2>
                    <p>Pilih format dan rentang periode sebelum mengunduh</p>
                </div>
                <span class="tag tag--info">CSV &amp; PDF</span>
            </div>

            <form method="GET" action="{{ route($area . '.laporan') }}" class="queue-tools">
                <label class="search-field">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <span class="visually-hidden">Cari laporan</span>
                    <input type="search" name="q" value="{{ $q }}" placeholder="Cari jenis laporan..." autocomplete="off">
                </label>
                <select class="admin-select" name="periode" aria-label="Pilih periode" onchange="this.form.submit()">
                    <option value="bulan-ini" @selected($periode === 'bulan-ini')>Periode: Bulan Ini</option>
                    <option value="bulan-lalu" @selected($periode === 'bulan-lalu')>Periode: Bulan Lalu</option>
                    <option value="tahun-ini" @selected($periode === 'tahun-ini')>Periode: Tahun {{ now()->year }}</option>
                    <option value="semua" @selected($periode === 'semua')>Periode: Semua Data</option>
                </select>
                <button type="submit" class="btn btn--secondary btn--xs">Terapkan</button>
            </form>

            <div class="report-grid">
                @forelse ($catalog as $item)
                    <article class="report-card">
                        <span class="report-card__icon report-card__icon--{{ $item['warna'] }}" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                                <path d="M14 3v6h6"/><path d="M8 13h8"/><path d="M8 17h5"/>
                            </svg>
                        </span>
                        <div class="report-card__body">
                            <strong>{{ $item['judul'] }}</strong>
                            <span>{{ $item['deskripsi'] }}</span>
                        </div>
                        <div class="report-card__meta"><span>Terakhir: {{ $item['terakhir'] }}</span><span>CSV / PDF</span></div>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <a href="{{ route($area . '.laporan.export', ['jenis' => $item['jenis'], 'format' => 'csv', 'periode' => $periode]) }}" class="btn btn--soft btn--xs">Unduh CSV</a>
                            <a href="{{ route($area . '.laporan.export', ['jenis' => $item['jenis'], 'format' => 'pdf', 'periode' => $periode]) }}" target="_blank" class="btn btn--secondary btn--xs">Cetak PDF</a>
                        </div>
                    </article>
                @empty
                    <div class="empty-state" style="grid-column:1/-1;">
                        <strong>Jenis laporan tidak ditemukan</strong>
                        <span>Ubah kata kunci pencarian untuk melihat katalog laporan.</span>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="panel" id="log" aria-labelledby="audit-title">
            <div class="panel__head">
                <div>
                    <h2 id="audit-title">Audit Trail &amp; Riwayat Unduhan</h2>
                    <p>{{ $canManage ? 'Aktivitas terakhir pada modul laporan, backup, dan sistem' : 'Aktivitas terakhir pada modul laporan dan sistem' }}</p>
                </div>
                <span class="tag tag--ok">{{ $auditLogs->count() }} Tercatat</span>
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
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="cell-time">{{ $log->created_at ? $log->created_at->format('d M Y, H:i') : '-' }}</td>
                                <td><strong>{{ $log->judul }}</strong></td>
                                <td>{{ $log->pelaku ?: '-' }}</td>
                                <td>{{ $log->objek ?: '-' }}</td>
                                <td><span class="status status--ok"><span class="dot"></span>{{ $log->status }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <div class="empty-state">
                                        <strong>Belum ada riwayat unduhan{{ $canManage ? ' atau backup' : '' }}</strong>
                                        <span>Unduh laporan{{ $canManage ? ' atau jalankan backup' : '' }} untuk melihat audit trail di sini.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="panel__foot">
                <span>{{ $canManage ? 'Seluruh unduhan laporan dan backup tersimpan di tabel log_aktivitas.' : 'Seluruh unduhan laporan tersimpan di tabel log_aktivitas.' }}</span>
                <div class="panel__links">
                    @if ($canManage)
                        <a href="{{ route('admin.pengaturan') }}">Pengaturan Sistem</a>
                    @endif
                </div>
            </div>
        </section>
    </div>

    @if ($canManage)
    <aside class="side-stack" aria-label="Backup dan arsip">
        <section class="panel" id="backup" aria-labelledby="backup-title">
            <div class="panel__head">
                <div>
                    <h2 id="backup-title">Backup Database</h2>
                    <p>Arsip SQL basis data SiPustaka</p>
                </div>
                <span class="tag tag--ok">Siap</span>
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
                        <strong>{{ $lastBackup ? $lastBackup['name'] : 'Belum ada snapshot' }}</strong>
                        <span>{{ $lastBackup ? $lastBackup['modified_at'] : 'Klik tombol di bawah untuk membuat backup' }}</span>
                    </div>
                </div>
                <div class="backup-card__meta">
                    <div><span>Ukuran</span><strong>{{ $lastBackup ? $lastBackup['size_label'] : '-' }}</strong></div>
                    <div><span>Total Arsip</span><strong>{{ count($backupFiles) }}</strong></div>
                    <div><span>Format</span><strong>SQL Dump</strong></div>
                </div>
                <form method="POST" action="{{ route('admin.laporan.backup') }}">
                    @csrf
                    <button type="submit" class="btn btn--primary btn--block">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                        </svg>
                        Jalankan Backup Sekarang
                    </button>
                </form>
            </div>
        </section>

        <section class="panel">
            <div class="panel__head">
                <div>
                    <h2>Daftar File Backup</h2>
                    <p>Snapshot tersimpan di storage/app/backups</p>
                </div>
            </div>
            <div class="config-list">
                @forelse (array_slice($backupFiles, 0, 5) as $file)
                    <div class="config-row">
                        <div>
                            <span style="font-family:monospace;font-size:10.5px;">{{ $file['name'] }}</span>
                            <small>{{ $file['modified_at'] }} &bull; {{ $file['size_label'] }}</small>
                        </div>
                        <a href="{{ route('admin.laporan.backup.download', $file['name']) }}" class="btn btn--soft btn--xs">Unduh</a>
                    </div>
                @empty
                    <div class="config-row">
                        <div><span>Belum ada arsip</span><small>Jalankan backup untuk menghasilkan file .sql</small></div>
                    </div>
                @endforelse
            </div>
        </section>
    </aside>
    @endif
</div>
@endsection
