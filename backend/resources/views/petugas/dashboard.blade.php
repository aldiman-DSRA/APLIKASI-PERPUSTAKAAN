@php($petugas = auth('petugas')->user())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Petugas — SiPustaka</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipustaka-petugas.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('css/sipustaka-pages.css') }}?v=1">
    <style>
        /* ── Komponen tambahan khusus halaman dashboard ── */

        /* Validasi ACC strip inline di panel */
        .acc-panel {
            border: 1px solid var(--color-border);
            border-radius: var(--radius-card);
            background: var(--color-surface);
            box-shadow: var(--shadow-card);
            overflow: hidden;
        }

        /* Row ACC list */
        .acc-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .acc-list__item {
            display: grid;
            grid-template-columns: 38px minmax(0, 1fr) auto auto;
            align-items: center;
            gap: 10px;
            padding: 11px 21px;
            border-top: 1px solid color-mix(in srgb, var(--color-border) 78%, transparent);
            transition: background-color var(--motion) ease;
        }

        .acc-list__item:first-child {
            border-top: 0;
        }

        .acc-list__item:hover {
            background: color-mix(in srgb, var(--color-secondary) 4%, var(--color-surface));
        }

        .acc-list__meta {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .acc-list__meta strong {
            overflow: hidden;
            font-size: 11px;
            font-weight: 600;
            line-height: 1.35;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .acc-list__meta span {
            margin-top: 2px;
            color: var(--color-text-muted);
            font-size: 9.5px;
        }

        .acc-list__badge {
            font-size: 9.5px;
            white-space: nowrap;
        }

        .acc-list__actions {
            display: flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }

        /* Role badge pemustaka */
        .role-badge {
            display: inline-flex;
            align-items: center;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 9px;
            font-weight: 600;
            white-space: nowrap;
        }

        .role-badge--mhs {
            background: color-mix(in srgb, var(--color-info) 10%, var(--color-surface));
            color: var(--color-info);
        }

        .role-badge--pasca {
            background: color-mix(in srgb, var(--color-purple) 10%, var(--color-surface));
            color: var(--color-purple);
        }

        .role-badge--dosen {
            background: color-mix(in srgb, var(--color-secondary) 20%, var(--color-surface));
            color: var(--color-primary);
        }

        /* Stat strip di bawah KPI */
        .stat-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1px;
            margin-bottom: 20px;
            border: 1px solid var(--color-border);
            border-radius: var(--radius-card);
            background: var(--color-border);
            overflow: hidden;
            box-shadow: var(--shadow-soft);
        }

        .stat-strip__item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 14px 18px;
            background: var(--color-surface);
            text-align: center;
        }

        .stat-strip__item span {
            color: var(--color-text-muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .stat-strip__item strong {
            font-size: 22px;
            font-weight: 700;
            letter-spacing: -0.03em;
            color: var(--color-text);
        }

        .stat-strip__item em {
            font-style: normal;
            font-size: 10px;
            color: var(--color-text-muted);
        }

        /* Waktu tunggu inline */
        .wait-time {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            color: var(--color-accent-text);
            font-size: 10px;
            font-weight: 500;
        }

        .wait-time--ok {
            color: var(--color-success);
        }

        /* Topbar antrean chip aktif */
        .queue-chip--live {
            border-color: color-mix(in srgb, var(--color-accent) 25%, var(--color-border));
            background: color-mix(in srgb, var(--color-accent) 8%, var(--color-surface));
        }

        .queue-chip--live .dot {
            background: var(--color-accent);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--color-accent) 18%, transparent);
            animation: pulse 2s ease-in-out infinite;
        }

        .queue-chip--live b {
            color: var(--color-accent-text);
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50%       { opacity: 0.5; }
        }

        /* Nomor antrean visual besar */
        .queue-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--color-primary) 8%, var(--color-surface));
            color: var(--color-primary);
            font-size: 11px;
            font-weight: 700;
        }

        /* Panel antrean: row dipanggil highlight */
        .data-table tbody tr.row--called {
            background: color-mix(in srgb, var(--color-info) 5%, var(--color-surface));
        }

        /* Layanan pill warna */
        .service-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: 600;
            white-space: nowrap;
        }

        .service-pill--pinjam {
            background: color-mix(in srgb, var(--color-primary) 9%, var(--color-surface));
            color: var(--color-primary);
        }

        .service-pill--kembali {
            background: color-mix(in srgb, var(--color-info) 9%, var(--color-surface));
            color: var(--color-info);
        }

        .service-pill--reservasi {
            background: color-mix(in srgb, var(--color-purple) 9%, var(--color-surface));
            color: var(--color-purple);
        }

        /* Summary bar kas denda */
        .kas-bar {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            padding: 0 21px 16px;
        }

        .kas-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
            padding: 13px;
            border: 1px solid var(--color-border);
            border-radius: var(--radius-small);
            background: color-mix(in srgb, var(--color-background) 50%, var(--color-surface));
        }

        .kas-item__label {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--color-text-muted);
            font-size: 9.5px;
            font-weight: 600;
        }

        .kas-item__label-dot {
            width: 8px;
            height: 8px;
            flex: 0 0 8px;
            border-radius: 50%;
        }

        .kas-item__label-dot--qris {
            background: var(--color-info);
        }

        .kas-item__label-dot--tunai {
            background: var(--color-secondary);
        }

        .kas-item__value {
            font-size: 18px;
            font-weight: 700;
            letter-spacing: -0.02em;
        }

        /* Header action bar section */
        .section-action-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .section-action-bar h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        /* Hover baris antrean disorot */
        .data-table tbody tr.row--new {
            background: color-mix(in srgb, var(--color-purple) 4%, var(--color-surface));
        }

        /* Chip info shift mini */
        .info-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: 600;
        }

        .info-chip--ok {
            background: color-mix(in srgb, var(--color-success) 9%, var(--color-surface));
            color: var(--color-success);
            border: 1px solid color-mix(in srgb, var(--color-success) 15%, transparent);
        }

        /* Tinggi baris acc lebih rapat */
        .data-table--compact td {
            padding: 9px 13px;
        }

        /* Bottom bar sticky shortcut */
        .shortcut-bar {
            position: sticky;
            bottom: 0;
            z-index: 20;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 32px;
            border-top: 1px solid color-mix(in srgb, var(--color-border) 85%, transparent);
            background: color-mix(in srgb, var(--color-surface) 94%, transparent);
            backdrop-filter: blur(14px);
            flex-wrap: wrap;
        }

        .shortcut-bar__label {
            color: var(--color-text-muted);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-right: 4px;
        }

        .shortcut-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 11px;
            border: 1px solid var(--color-border);
            border-radius: 9px;
            background: var(--color-surface);
            color: var(--color-text-muted);
            font-size: 10.5px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color var(--motion) ease, border-color var(--motion) ease, color var(--motion) ease;
            text-decoration: none;
        }

        .shortcut-item:hover {
            border-color: color-mix(in srgb, var(--color-primary) 24%, var(--color-border));
            background: color-mix(in srgb, var(--color-primary) 5%, var(--color-surface));
            color: var(--color-primary);
        }

        .shortcut-item kbd {
            display: inline-grid;
            place-items: center;
            min-width: 20px;
            height: 18px;
            padding: 0 4px;
            border: 1px solid var(--color-border);
            border-radius: 5px;
            background: color-mix(in srgb, var(--color-background) 70%, var(--color-surface));
            color: var(--color-primary);
            font-family: inherit;
            font-size: 9px;
            font-weight: 700;
        }

        @media (max-width: 1279px) {
            .stat-strip {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 767px) {
            .stat-strip {
                grid-template-columns: 1fr;
            }

            .kas-bar {
                grid-template-columns: 1fr;
            }

            .shortcut-bar {
                padding: 10px 16px;
            }

            .acc-list__item {
                grid-template-columns: 32px minmax(0, 1fr) auto;
                padding: 11px 17px;
            }

            .acc-list__badge {
                display: none;
            }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app" id="app">

        {{-- ══════════════ SIDEBAR ══════════════ --}}
        <aside class="sidebar" id="sidebar" aria-label="Navigasi petugas">

            <a class="brand" href="{{ url('/') }}" aria-label="SiPustaka — beranda">
                <span class="brand__mark" aria-hidden="true">S</span>
                <span class="brand__text">
                    <strong>SiPustaka</strong>
                    <small>Sistem Perpustakaan Terpadu</small>
                </span>
            </a>

            <span class="portal-label">Portal Staf &amp; Sirkulasi</span>

            {{-- Kartu petugas aktif --}}
            <div class="staff-card">
                <div class="staff-card__top">
                    <span class="avatar avatar--lg" aria-hidden="true">TW</span>
                    <div class="staff-card__body">
                        <strong>Tri Wardani, S.Hum.</strong>
                        <span>Staf Sirkulasi Utama</span>
                    </div>
                    <span class="status status--ok">
                        <span class="dot"></span>Aktif
                    </span>
                </div>
                <div class="staff-card__meta">
                    <span class="dot"></span>
                    Petugas Aktif Bertugas
                </div>
                <div class="staff-card__desk">Meja Sirkulasi A-02</div>
            </div>

            {{-- Navigasi --}}
            <nav class="nav" aria-label="Menu petugas">
                <span class="nav__label">Menu Petugas</span>

                <a class="nav__item is-active" href="{{ route('petugas.dashboard') }}" aria-current="page">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard Meja Kerja</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.sirkulasi') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>
                    </svg>
                    <span>Meja Sirkulasi</span>
                    <span class="nav__badge">6</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.validasi') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="m16 11 2 2 4-4"/>
                    </svg>
                    <span>Validasi &amp; ACC Anggota</span>
                    <span class="nav__badge nav__badge--warn">12</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.transaksi') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                        <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                    </svg>
                    <span>Transaksi Shift</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.kas') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="6" width="18" height="13" rx="2"/>
                        <path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>
                    </svg>
                    <span>Kas &amp; Denda</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.rak') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H11v18H5.5A1.5 1.5 0 0 1 4 19.5z"/>
                        <path d="M13 3h5.5A1.5 1.5 0 0 1 20 4.5v15a1.5 1.5 0 0 1-1.5 1.5H13z"/>
                    </svg>
                    <span>Penataan Rak &amp; Stok</span>
                </a>
            </nav>

            {{-- Footer sidebar --}}
            <div class="sidebar__foot">
                <div class="secondary-staff">
                    <span class="avatar avatar--sm" aria-hidden="true">DP</span>
                    <div class="secondary-staff__body">
                        <strong>Dimas Prasetyo, S.Sos.</strong>
                        <span>Shift Pagi</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>
                        </svg>
                        Keluar
                    </button>
                </form>

                <div class="sidebar__version">
                    SiPustaka v2.4.0<br>
                    ID: STF-0482
                </div>
            </div>
        </aside>

        <div class="drawer-overlay" data-drawer-close></div>

        {{-- ══════════════ KONTEN UTAMA ══════════════ --}}
        <div class="app__main">

            {{-- Topbar --}}
            <header class="topbar">
                <div class="topbar__left">
                    <button type="button" class="icon-btn menu-toggle" data-nav-toggle
                        aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>
                        </svg>
                    </button>

                    <nav class="breadcrumb" aria-label="Breadcrumb">
                        <span>SiPustaka</span>
                        <span class="breadcrumb__sep">/</span>
                        <span>Petugas</span>
                        <span class="breadcrumb__sep">/</span>
                        <strong>Dashboard Meja Kerja</strong>
                    </nav>
                </div>

                <div class="topbar__right">
                    <span class="shift-chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                        Shift Pagi: 07.30&ndash;15.30 WIB
                    </span>

                    <span class="queue-chip queue-chip--live" aria-label="Antrean sirkulasi aktif, 4 menunggu">
                        <span class="dot"></span>
                        Antrean Sirkulasi <b>4</b>
                    </span>

                    <label class="topbar__search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <span class="visually-hidden">Cari anggota atau pindai barcode</span>
                        <input type="search" placeholder="Scan barcode / cari NIM…" autocomplete="off">
                    </label>

                    <button type="button" class="icon-btn" aria-label="Notifikasi, 3 belum dibaca">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                        </svg>
                        <span class="notif-dot" aria-hidden="true"></span>
                    </button>

                    <span class="avatar avatar--top" aria-label="Tri Wardani">TW</span>
                </div>
            </header>

            {{-- ── MAIN ── --}}
            <main id="main-content" class="content">

                {{-- Page head --}}
                <section class="page-head" aria-labelledby="page-title">
                    <div>
                        <span class="eyebrow">Dashboard Meja Kerja</span>
                        <h1 id="page-title">Meja Sirkulasi A-02</h1>
                        <p class="page-sub">
                            08.00&ndash;16.00 WIB
                            <span class="page-sub__sep">&bull;</span>
                            <span class="status-inline">
                                <span class="dot"></span>RFID &amp; Barcode Siap
                            </span>
                            <span class="page-sub__sep">&bull;</span>
                            <span class="info-chip info-chip--ok">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                                Shift Aktif
                            </span>
                        </p>
                    </div>
                    <div class="page-actions">
                        <button type="button" class="btn btn--secondary" id="btn-cari-anggota" aria-keyshortcuts="F3">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                            </svg>
                            Cari Anggota
                            <kbd>F3</kbd>
                        </button>
                        <button type="button" class="btn btn--primary" id="btn-mulai-transaksi" aria-keyshortcuts="F2">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 5h5v14H4z"/><path d="M15 5h5v14h-5z"/><path d="M4 12h16"/>
                            </svg>
                            Mulai Transaksi
                            <kbd>F2</kbd>
                        </button>
                    </div>
                </section>

                {{-- ── KPI Grid ── --}}
                <section class="kpi-grid" aria-label="Ringkasan meja kerja">

                    <article class="kpi" id="antrean">
                        <div class="kpi__head">
                            <span class="kpi__label">Antrean Meja</span>
                            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">6 <small>pemustaka</small></div>
                        <div class="kpi__meta">Rata-rata 1.8 mnt</div>
                    </article>

                    <article class="kpi" id="transaksi">
                        <div class="kpi__head">
                            <span class="kpi__label">Transaksi Shift</span>
                            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                                    <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">84 <small>buku</small></div>
                        <div class="kpi__meta">52 Pinjam &bull; 32 Kembali</div>
                    </article>

                    <article class="kpi" id="validasi">
                        <div class="kpi__head">
                            <span class="kpi__label">Menunggu ACC</span>
                            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="m16 11 2 2 4-4"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">12 <small>pemohon</small></div>
                        <div class="kpi__meta kpi__meta--warn">Perlu verifikasi</div>
                    </article>

                    <article class="kpi" id="kas">
                        <div class="kpi__head">
                            <span class="kpi__label">Kas &amp; Denda</span>
                            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3" y="6" width="18" height="13" rx="2"/>
                                    <path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">Rp 245rb</div>
                        <div class="kpi__meta">QRIS 180k &bull; Tunai 65k</div>
                    </article>
                </section>

                {{-- ── Stat strip ringkasan shift ── --}}
                <div class="stat-strip" role="region" aria-label="Statistik shift hari ini">
                    <div class="stat-strip__item">
                        <span>Kas Denda Harian</span>
                        <strong>Rp 245rb</strong>
                        <em>QRIS 180k &bull; Tunai 65k</em>
                    </div>
                    <div class="stat-strip__item">
                        <span>Penataan Rak &amp; Stok</span>
                        <strong>Rata-rata 1.8 mnt</strong>
                        <em>52 Pinjam &bull; 32 Kembali</em>
                    </div>
                    <div class="stat-strip__item">
                        <span>Buku Rusak / Restorasi</span>
                        <strong>2 Item</strong>
                        <em>Perlu verifikasi</em>
                    </div>
                </div>

                {{-- ══════════════ GRID UTAMA ══════════════ --}}
                <div class="dashboard-grid">

                    {{-- ── Kolom kiri: Antrean + ACC ── --}}
                    <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">

                        {{-- Panel antrean sirkulasi --}}
                        <section class="panel queue-panel" aria-labelledby="queue-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="queue-title">Antrean Sirkulasi Aktif</h2>
                                    <p>Meja A-02</p>
                                </div>
                                <span class="tag tag--info">4 Menunggu</span>
                            </div>

                            <div class="queue-tools">
                                <label class="search-field">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                                    </svg>
                                    <span class="visually-hidden">Pindai barcode atau cari NIM</span>
                                    <input type="search" placeholder="Scan barcode / cari NIM…" autocomplete="off">
                                </label>
                                <span class="queue-tools__hint">Antrean diperbarui otomatis</span>
                            </div>

                            {{-- Strip validasi cepat --}}
                            <div class="validation-strip" role="region" aria-label="Validasi anggota cepat">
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

                            {{-- Tabel antrean --}}
                            <div class="table-wrap">
                                <table class="data-table" aria-label="Daftar antrean sirkulasi meja A-02">
                                    <thead>
                                        <tr>
                                            <th scope="col">No</th>
                                            <th scope="col">Pemustaka</th>
                                            <th scope="col">Layanan</th>
                                            <th scope="col">Waktu</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="cell-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        {{-- Baris 01 --}}
                                        <tr class="row--called">
                                            <td class="cell-no">
                                                <span class="queue-number">01</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">AL</span>
                                                    <div>
                                                        <strong>Anindya Larasati</strong>
                                                        <span>220810201048 &bull; FISIP</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--pinjam">Pinjam 2 Buku</span>
                                            </td>
                                            <td class="cell-time">09.42 WIB</td>
                                            <td>
                                                <span class="status status--info">
                                                    <span class="dot"></span>Dipanggil
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                                <button type="button" class="btn btn--xs btn--soft">Layani</button>
                                            </td>
                                        </tr>

                                        {{-- Baris 02 --}}
                                        <tr>
                                            <td class="cell-no">
                                                <span class="queue-number">02</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">KW</span>
                                                    <div>
                                                        <strong>Kadek Wisnu Aditya</strong>
                                                        <span>242010204011 &bull; S2 Manajemen &bull; <span class="role-badge role-badge--pasca">Pasca</span></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--reservasi">Ambil Reservasi</span>
                                            </td>
                                            <td class="cell-time">
                                                <span class="wait-time">
                                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                                    </svg>
                                                    Tunggu 1.2 mnt
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status status--warn">
                                                    <span class="dot"></span>Menunggu
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                            </td>
                                        </tr>

                                        {{-- Baris 03 --}}
                                        <tr>
                                            <td class="cell-no">
                                                <span class="queue-number">03</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">FM</span>
                                                    <div>
                                                        <strong>Farhan Maulana, M.Kom.</strong>
                                                        <span>198804152019 &bull; P. Biologi &bull; <span class="role-badge role-badge--dosen">Dosen</span></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--kembali">Kembali 1 Buku</span>
                                            </td>
                                            <td class="cell-time">09.44 WIB</td>
                                            <td>
                                                <span class="status status--warn">
                                                    <span class="dot"></span>Menunggu
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                            </td>
                                        </tr>

                                        {{-- Baris 04 --}}
                                        <tr>
                                            <td class="cell-no">
                                                <span class="queue-number">04</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">RI</span>
                                                    <div>
                                                        <strong>Dr. Ratna Indrayani</strong>
                                                        <span>198804152019 &bull; Dosen Fasilkom &bull; <span class="role-badge role-badge--dosen">Dosen</span></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--pinjam">Pinjam 3 Buku</span>
                                            </td>
                                            <td class="cell-time">
                                                <span class="wait-time">
                                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                                    </svg>
                                                    Tunggu 2.0 mnt
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status status--warn">
                                                    <span class="dot"></span>Menunggu
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                            </td>
                                        </tr>

                                        {{-- Baris 05 --}}
                                        <tr class="row--new">
                                            <td class="cell-no">
                                                <span class="queue-number">05</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">BW</span>
                                                    <div>
                                                        <strong>Bagas Wicaksono</strong>
                                                        <span>210510103012 &bull; T. Elektro &bull; <span class="role-badge role-badge--mhs">S1</span></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--reservasi">Ambil Reservasi</span>
                                            </td>
                                            <td class="cell-time">09.47 WIB</td>
                                            <td>
                                                <span class="status status--purple">
                                                    <span class="dot"></span>Baru Hadir
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                            </td>
                                        </tr>

                                        {{-- Baris 06 --}}
                                        <tr>
                                            <td class="cell-no">
                                                <span class="queue-number">06</span>
                                            </td>
                                            <td>
                                                <div class="person">
                                                    <span class="avatar avatar--row" aria-hidden="true">RA</span>
                                                    <div>
                                                        <strong>Rizka Amanda</strong>
                                                        <span>230910102077 &bull; FIB &bull; <span class="role-badge role-badge--mhs">S1</span></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="service-pill service-pill--kembali">Kembali 1 Buku</span>
                                            </td>
                                            <td class="cell-time">09.49 WIB</td>
                                            <td>
                                                <span class="status status--warn">
                                                    <span class="dot"></span>Menunggu
                                                </span>
                                            </td>
                                            <td class="cell-actions">
                                                <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                            </td>
                                        </tr>

                                    </tbody>
                                </table>
                            </div>

                            <div class="panel__foot">
                                <span class="status-inline">
                                    <span class="dot"></span>RFID Tray Meja A-02: Aktif Siap Pindai
                                </span>
                                <div class="panel__links">
                                    <a href="{{ route('petugas.validasi') }}">Semua Pengajuan ACC (12) &rarr;</a>
                                    <a href="{{ route('petugas.sirkulasi') }}">Lihat Antrean Penuh (6) &rarr;</a>
                                </div>
                            </div>
                        </section>

                        {{-- Panel validasi ACC --}}
                        <section class="acc-panel" aria-labelledby="acc-title" id="acc-section">
                            <div class="panel__head">
                                <div>
                                    <h2 id="acc-title">Semua Pengajuan ACC</h2>
                                    <p>Menunggu verifikasi petugas</p>
                                </div>
                                <span class="tag tag--purple">12 Pending</span>
                            </div>

                            <ul class="acc-list" aria-label="Daftar pengajuan ACC anggota">

                                {{-- Item 01 --}}
                                <li class="acc-list__item">
                                    <span class="avatar avatar--row" aria-hidden="true">NA</span>
                                    <div class="acc-list__meta">
                                        <strong>Nurul Aini Syahril</strong>
                                        <span>S1 Ilmu Hukum &bull; 240710101099 &bull; <span class="role-badge role-badge--mhs">Mahasiswa</span></span>
                                    </div>
                                    <span class="acc-list__badge">
                                        <span class="tag tag--warn">A&ndash;</span>
                                    </span>
                                    <div class="acc-list__actions">
                                        <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                        <button type="button" class="btn btn--xs btn--soft">ACC Aktif</button>
                                    </div>
                                </li>

                                {{-- Item 02 --}}
                                <li class="acc-list__item">
                                    <span class="avatar avatar--row" aria-hidden="true">KW</span>
                                    <div class="acc-list__meta">
                                        <strong>Kadek Wisnu Aditya</strong>
                                        <span>S2 Manajemen &bull; 242010204011 &bull; <span class="role-badge role-badge--pasca">Pasca</span></span>
                                    </div>
                                    <span class="acc-list__badge">
                                        <span class="tag tag--warn">A&ndash;</span>
                                    </span>
                                    <div class="acc-list__actions">
                                        <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                        <button type="button" class="btn btn--xs btn--soft">ACC Aktif</button>
                                    </div>
                                </li>

                                {{-- Item 03 --}}
                                <li class="acc-list__item">
                                    <span class="avatar avatar--row" aria-hidden="true">RI</span>
                                    <div class="acc-list__meta">
                                        <strong>Dr. Ratna Indrayani</strong>
                                        <span>P. Biologi &bull; NIDN: 0014088201 &bull; <span class="role-badge role-badge--dosen">Dosen</span></span>
                                    </div>
                                    <span class="acc-list__badge">
                                        <span class="tag tag--warn">A&ndash;</span>
                                    </span>
                                    <div class="acc-list__actions">
                                        <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                        <button type="button" class="btn btn--xs btn--soft">ACC Aktif</button>
                                    </div>
                                </li>

                            </ul>

                            <div class="panel__foot">
                                <span class="status-inline" style="color:var(--color-purple)">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                    </svg>
                                    9 pengajuan lain menunggu
                                </span>
                                <div class="panel__links">
                                    <a href="{{ route('petugas.validasi') }}">Lihat Semua Pengajuan (12) &rarr;</a>
                                </div>
                            </div>
                        </section>

                    </div>{{-- /kolom kiri --}}

                    {{-- ── Kolom kanan: Panel samping ── --}}
                    <div class="side-stack">

                        {{-- Hold shelf --}}
                        <section class="panel hold-panel" aria-labelledby="hold-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="hold-title">Buku Siap Diambil di Meja</h2>
                                    <p>Hold Shelf &bull; Batas 15.30 WIB</p>
                                </div>
                                <span class="tag tag--warn">Hold Shelf</span>
                            </div>

                            <ul class="hold-list" aria-label="Daftar buku hold shelf">
                                <li>
                                    <span class="book-mark" aria-hidden="true">PH</span>
                                    <div class="hold-list__body">
                                        <strong>Pengantar Ilmu Hukum</strong>
                                        <span>Bagas Wicaksono &bull; Loker R-03</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                                </li>
                                <li>
                                    <span class="book-mark" aria-hidden="true">KM</span>
                                    <div class="hold-list__body">
                                        <strong>Kalkulus Multivariabel Ed.8</strong>
                                        <span>Rizka Amanda &bull; Loker R-07</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                                </li>
                                <li>
                                    <span class="book-mark" aria-hidden="true">AI</span>
                                    <div class="hold-list__body">
                                        <strong>Artificial Intelligence: Modern Approach</strong>
                                        <span>Anindya Larasati &bull; Loker R-05</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                                </li>
                                <li>
                                    <span class="book-mark" aria-hidden="true">MR</span>
                                    <div class="hold-list__body">
                                        <strong>Metodologi Riset Kualitatif Komunikasi</strong>
                                        <span>Kadek Wisnu Aditya &bull; Loker R-02</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--soft">Serahkan</button>
                                </li>
                            </ul>
                        </section>

                        {{-- Buku rusak --}}
                        <section class="panel damage-panel" aria-labelledby="damage-title" id="rak">
                            <div class="panel__head">
                                <div>
                                    <h2 id="damage-title">Buku Rusak / Restorasi</h2>
                                    <p>Pemeriksaan fisik selesai</p>
                                </div>
                                <span class="tag tag--danger">2 Item</span>
                            </div>

                            <ul class="damage-list" aria-label="Daftar buku rusak perlu restorasi">
                                <li>
                                    <div>
                                        <strong>Pengantar Ilmu Hukum</strong>
                                        <span>Jilid Robek &bull; Denda Lunas</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--ghost">Kirim</button>
                                </li>
                                <li>
                                    <div>
                                        <strong>Kalkulus Multivariabel Ed.8</strong>
                                        <span>Basah Halaman 1&ndash;40</span>
                                    </div>
                                    <button type="button" class="btn btn--xs btn--ghost">Kirim</button>
                                </li>
                            </ul>
                        </section>

                        {{-- Kas denda --}}
                        <section class="panel" aria-labelledby="kas-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="kas-title">Kas Denda Harian</h2>
                                    <p>Shift Pagi &bull; Per 09.50 WIB</p>
                                </div>
                                <span class="tag tag--info">Rp 245rb</span>
                            </div>
                            <div class="kas-bar">
                                <div class="kas-item">
                                    <div class="kas-item__label">
                                        <span class="kas-item__label-dot kas-item__label-dot--qris"></span>
                                        QRIS
                                    </div>
                                    <div class="kas-item__value">Rp 180.000</div>
                                </div>
                                <div class="kas-item">
                                    <div class="kas-item__label">
                                        <span class="kas-item__label-dot kas-item__label-dot--tunai"></span>
                                        Tunai
                                    </div>
                                    <div class="kas-item__value">Rp 65.000</div>
                                </div>
                            </div>
                        </section>

                        {{-- Status perangkat --}}
                        <section class="panel device-panel" aria-labelledby="device-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="device-title">Status Perangkat</h2>
                                    <p>Meja Sirkulasi A-02</p>
                                </div>
                            </div>

                            <ul class="device-list" aria-label="Status perangkat meja sirkulasi">
                                <li>
                                    <span class="device-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M5 8a14 14 0 0 1 14 0"/>
                                            <path d="M8 12a9 9 0 0 1 8 0"/>
                                            <path d="M11 16a4 4 0 0 1 2 0"/>
                                            <circle cx="12" cy="19" r="1"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <strong>Koneksi RFID Reader</strong>
                                        <span>Reader meja A-02</span>
                                    </div>
                                    <span class="status status--ok">
                                        <span class="dot"></span>Terhubung
                                    </span>
                                </li>
                                <li>
                                    <span class="device-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M7 8V4h10v4"/>
                                            <rect x="4" y="8" width="16" height="8" rx="2"/>
                                            <path d="M7 16h10v4H7z"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <strong>Printer Resi Thermal</strong>
                                        <span>Resi transaksi</span>
                                    </div>
                                    <span class="status status--ok">
                                        <span class="dot"></span>Siap
                                    </span>
                                </li>
                            </ul>
                        </section>

                    </div>{{-- /side-stack --}}

                </div>{{-- /dashboard-grid --}}

                {{-- Footer halaman --}}
                <footer class="page-foot">
                    <span>SiPustaka v2.4.0 &bull; ID: STF-0482</span>
                    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
                </footer>

            </main>{{-- /main --}}

            {{-- ── Shortcut bar bawah ── --}}
            <div class="shortcut-bar" role="toolbar" aria-label="Pintasan keyboard">
                <span class="shortcut-bar__label">Pintasan</span>
                <button type="button" class="shortcut-item" id="sc-transaksi">
                    Mulai Transaksi <kbd>F2</kbd>
                </button>
                <button type="button" class="shortcut-item" id="sc-cari">
                    Cari Anggota <kbd>F3</kbd>
                </button>
                <button type="button" class="shortcut-item" id="sc-panggil">
                    Panggil Berikutnya <kbd>F4</kbd>
                </button>
                <button type="button" class="shortcut-item" id="sc-cetak">
                    Cetak Resi <kbd>F6</kbd>
                </button>
                <button type="button" class="shortcut-item" id="sc-denda">
                    Bayar Denda <kbd>F8</kbd>
                </button>
            </div>

        </div>{{-- /app__main --}}
    </div>{{-- /app --}}

    <script>
        (function () {
            var app     = document.getElementById('app');
            var toggle  = document.querySelector('[data-nav-toggle]');
            var overlay = document.querySelector('[data-drawer-close]');

            function closeNav() {
                app.classList.remove('is-nav-open');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    var open = app.classList.toggle('is-nav-open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }

            if (overlay) overlay.addEventListener('click', closeNav);

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeNav(); return; }

                /* Pintasan keyboard F2–F8 */
                var map = {
                    F2: 'btn-mulai-transaksi',
                    F3: 'btn-cari-anggota',
                    F4: null,   /* panggil berikutnya — klik tombol Panggil pertama */
                };

                if (e.key === 'F2' || e.key === 'F3') {
                    e.preventDefault();
                    var el = document.getElementById(map[e.key]);
                    if (el) el.focus();
                }

                if (e.key === 'F4') {
                    e.preventDefault();
                    var panggil = document.querySelector('.data-table .btn--soft');
                    if (panggil) panggil.click();
                }
            });

            /* Jalankan clock aktual di topbar (opsional) */
            var chips = document.querySelectorAll('.queue-chip b');
            /* data live akan digantikan Ajax/Livewire */
        })();
    </script>
</body>
</html>
