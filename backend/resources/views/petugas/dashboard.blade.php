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

        .kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .scan-hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(320px, 560px) auto;
            align-items: center;
            gap: 18px 24px;
            margin-bottom: 20px;
            padding: 20px 22px;
            border: 1px solid color-mix(in srgb, var(--color-primary) 18%, var(--color-border));
            border-radius: var(--radius-card);
            background:
                linear-gradient(135deg, color-mix(in srgb, var(--color-primary) 7%, var(--color-surface)), var(--color-surface) 58%);
            box-shadow: var(--shadow-card);
        }

        .scan-hero__copy h2 {
            margin: 6px 0 4px;
            font-size: 17px;
        }

        .scan-hero__copy p {
            margin: 0;
            color: var(--color-text-muted);
            font-size: 11px;
        }

        .scan-hero__form {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .scan-hero__field {
            display: flex;
            align-items: center;
            gap: 9px;
            flex: 1 1 auto;
            min-width: 0;
            min-height: 44px;
            padding: 0 14px;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface);
        }

        .scan-hero__field:focus-within {
            border-color: var(--color-primary);
            box-shadow: var(--ring);
        }

        .scan-hero__field svg {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
            color: var(--color-text-muted);
        }

        .scan-hero__field input {
            width: 100%;
            min-width: 0;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--color-text);
            font-size: 12px;
            outline: 0;
        }

        .scan-hero__hint {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--color-text-muted);
            font-size: 10px;
            white-space: nowrap;
        }

        .scan-hero__hint .dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--color-success);
        }

        .serving-panel__body {
            display: grid;
            grid-template-columns: minmax(0, 1.4fr) minmax(150px, 0.7fr) minmax(160px, 0.8fr) auto;
            align-items: center;
            gap: 16px;
            padding: 16px 21px 20px;
        }

        .serving-person {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .serving-person strong {
            display: block;
            font-size: 12.5px;
        }

        .serving-person span:not(.avatar) {
            display: block;
            margin-top: 2px;
            color: var(--color-text-muted);
            font-size: 10px;
        }

        .serving-detail span {
            display: block;
            color: var(--color-text-muted);
            font-size: 9.5px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .serving-detail strong {
            display: block;
            margin-top: 4px;
            font-size: 11.5px;
        }

        .serving-detail .is-ok {
            color: var(--color-success);
        }

        .serving-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-end;
        }

        .queue-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        @media (max-width: 980px) {
            .scan-hero,
            .serving-panel__body {
                grid-template-columns: 1fr;
            }

            .serving-actions {
                justify-content: flex-start;
            }
        }

        @media (max-width: 720px) {
            .kpi-grid {
                grid-template-columns: 1fr;
            }

            .scan-hero__form {
                align-items: stretch;
                flex-direction: column;
            }
        }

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
                    <span class="avatar avatar--lg" aria-hidden="true">
                        {{ strtoupper(substr($petugas->nama_petugas ?? 'P', 0, 2)) }}
                    </span>
                    <div class="staff-card__body">
                        <strong>{{ $petugas->nama_petugas ?? 'Petugas' }}</strong>
                        <span>{{ $petugas->peran ?? 'Petugas' }} Sirkulasi</span>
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
                    <span class="nav__badge">{{ $tindakanCount }}</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.transaksi') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                        <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                    </svg>
                    <span>Riwayat Transaksi</span>
                </a>

            </nav>

            {{-- Footer sidebar --}}
            <div class="sidebar__foot">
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
                    ID: {{ $petugas->id_petugas ?? 'STF-000' }}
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

                    <span class="queue-chip queue-chip--live" aria-label="Tindakan sirkulasi aktif, {{ $tindakanCount }} item">
                        <span class="dot"></span>
                        Perlu Tindakan <b>{{ $tindakanCount }}</b>
                    </span>

                    <button type="button" class="icon-btn" aria-label="Notifikasi, 3 belum dibaca">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                        </svg>
                        <span class="notif-dot" aria-hidden="true"></span>
                    </button>

                    <span class="avatar avatar--top" aria-label="{{ $petugas->nama_petugas ?? 'Petugas' }}">
                        {{ strtoupper(substr($petugas->nama_petugas ?? 'P', 0, 2)) }}
                    </span>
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
                            07.30&ndash;15.30 WIB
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
                        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">
                            Riwayat Transaksi
                        </a>
                        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">
                            Buka Meja Sirkulasi
                            <kbd>F2</kbd>
                        </a>
                    </div>
                </section>

                {{-- ── KPI Grid ── --}}
                @if (session('status') || session('error'))
                    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') ? '#fecaca' : '#bbf7d0' }};border-radius:10px;background:{{ session('error') ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
                        {{ session('status') ?? session('error') }}
                    </div>
                @endif

                <section class="scan-hero" aria-labelledby="scan-title">
                    <div class="scan-hero__copy">
                        <span class="tag tag--info">Mulai Layanan</span>
                        <h2 id="scan-title">Scan NIM atau barcode anggota</h2>
                        <p>Validasi anggota, cek pinjaman, lalu proses pinjam atau kembali.</p>
                    </div>
                    <form class="scan-hero__form" method="GET" action="{{ route('petugas.sirkulasi') }}">
                        <label class="scan-hero__field">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                            </svg>
                            <span class="visually-hidden">Scan NIM atau barcode anggota</span>
                            <input type="search" name="q" id="dashboard-scan" placeholder="Scan NIM / barcode / cari nama..." autocomplete="off">
                        </label>
                        <button class="btn btn--primary" type="submit">Lanjutkan</button>
                    </form>
                    <span class="scan-hero__hint"><span class="dot"></span>Reader RFID siap</span>
                </section>

                <section class="kpi-grid" aria-label="Ringkasan meja kerja">

                    <article class="kpi" id="antrean">
                        <div class="kpi__head">
                            <span class="kpi__label">Perlu Tindakan</span>
                            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                                    <circle cx="9" cy="7" r="4"/>
                                    <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                                    <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">{{ $tindakanCount }} <small>item</small></div>
                        <div class="kpi__meta">{{ $terlambatCount }} terlambat &bull; {{ $reservasiSiapCount }} siap diambil</div>
                    </article>

                    <article class="kpi" id="dilayani">
                        <div class="kpi__head">
                            <span class="kpi__label">Sedang Dilayani</span>
                            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">{{ $anggota ? 1 : 0 }} <small>meja</small></div>
                        <div class="kpi__meta">{{ $anggota->nama_lengkap ?? 'Belum ada anggota di meja' }}</div>
                    </article>

                    <article class="kpi" id="transaksi">
                        <div class="kpi__head">
                            <span class="kpi__label">Transaksi Hari Ini</span>
                            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                                    <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">{{ $transaksiHariIni }} <small>transaksi</small></div>
                        <div class="kpi__meta">{{ $pinjamHariIni }} Pinjam &bull; {{ $kembaliHariIni }} Kembali</div>
                    </article>

                </section>

                {{-- ── Stat strip ringkasan shift ── --}}
                {{-- ══════════════ GRID UTAMA ══════════════ --}}
                <div class="dashboard-grid">

                    {{-- ── Kolom kiri: Antrean + ACC ── --}}
                    <div style="display:flex;flex-direction:column;gap:20px;min-width:0;">

                        <section class="panel serving-panel" aria-labelledby="serving-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="serving-title">Sedang Dilayani</h2>
                                    <p>Meja A-02 &bull; {{ now()->format('H:i') }} WIB</p>
                                </div>
                                <span class="tag {{ $anggota ? 'tag--info' : 'tag--warn' }}">{{ $anggota ? 'Berjalan' : 'Kosong' }}</span>
                            </div>
                            <div class="serving-panel__body">
                                @if ($anggota)
                                    <div class="serving-person">
                                        <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $anggota->nama_lengkap }}</strong>
                                            <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                                        </div>
                                    </div>
                                    <div class="serving-detail">
                                        <span>Pinjaman Aktif</span>
                                        <strong>{{ $pinjamanAnggota }} buku</strong>
                                    </div>
                                    <div class="serving-detail">
                                        <span>Status Anggota</span>
                                        <strong class="{{ $anggota->status_aktif && $dendaAnggota <= 0 ? 'is-ok' : '' }}">
                                            @if (! $anggota->status_aktif)
                                                Nonaktif
                                            @elseif ($dendaAnggota > 0)
                                                Denda Rp{{ number_format($dendaAnggota, 0, ',', '.') }}
                                            @else
                                                Aktif &bull; Bebas denda
                                            @endif
                                        </strong>
                                    </div>
                                    <div class="serving-actions">
                                        <form method="POST" action="{{ route('petugas.dashboard.selesai') }}">
                                            @csrf
                                            <button type="submit" class="btn btn--xs btn--secondary">Selesai</button>
                                        </form>
                                        <a class="btn btn--xs btn--primary" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}">Buka Meja</a>
                                    </div>
                                @else
                                    <div class="empty-state" style="grid-column:1/-1">
                                        <strong>Belum ada anggota di meja</strong>
                                        <span>Scan NIM pada kolom di atas untuk mulai melayani.</span>
                                    </div>
                                @endif
                            </div>
                        </section>

                        {{-- Panel tindakan sirkulasi --}}
                        <section class="panel queue-panel" aria-labelledby="queue-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="queue-title">Perlu Tindakan</h2>
                                    <p>Meja A-02 &bull; Diperbarui otomatis</p>
                                </div>
                                <span class="tag tag--info">{{ $tindakanCount }} item</span>
                            </div>

                            <div class="queue-tools">
                                <div class="queue-tabs" role="tablist" aria-label="Filter tindakan">
                                    <button type="button" class="filter-btn is-active" data-queue-filter="all">Semua</button>
                                    <button type="button" class="filter-btn" data-queue-filter="kembali">Kembali</button>
                                    <button type="button" class="filter-btn" data-queue-filter="reservasi">Reservasi</button>
                                </div>
                                <span class="queue-tools__hint">Pilih tab untuk memfilter layanan</span>
                            </div>

                            {{-- Tabel tindakan --}}
                            <div class="table-wrap">
                                <table class="data-table" aria-label="Daftar tindakan sirkulasi meja A-02">
                                    <thead>
                                        <tr>
                                            <th scope="col">No</th>
                                            <th scope="col">Pemustaka</th>
                                            <th scope="col">Layanan</th>
                                            <th scope="col">Keterangan</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="cell-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($tindakan as $row)
                                            <tr data-queue-row data-queue-type="{{ $row['jenis'] }}">
                                                <td class="cell-no">
                                                    <span class="queue-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                                </td>
                                                <td>
                                                    <div class="person">
                                                        <span class="avatar avatar--row" aria-hidden="true">{{ $row['inisial'] }}</span>
                                                        <div>
                                                            <strong>{{ $row['nama'] }}</strong>
                                                            <span>{{ $row['identitas'] }}</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="service-pill service-pill--{{ $row['jenis'] }}">{{ $row['layanan'] }}</span>
                                                </td>
                                                <td class="cell-time">{{ $row['detail'] }}</td>
                                                <td>
                                                    <span class="status {{ $row['status_class'] }}">
                                                        <span class="dot"></span>{{ $row['status'] }}
                                                    </span>
                                                </td>
                                                <td class="cell-actions">
                                                    <a href="{{ $row['url'] }}" class="btn btn--xs btn--primary">Layani</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6">
                                                    <div class="empty-state">
                                                        <strong>Tidak ada tindakan tertunda</strong>
                                                        <span>Semua peminjaman dan reservasi sudah tertangani.</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            <div class="panel__foot">
                                <span class="status-inline">
                                    <span class="dot"></span>RFID Tray Meja A-02: Aktif Siap Pindai
                                </span>
                                <div class="panel__links">
                                    <a href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi &rarr;</a>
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
                                @forelse ($holdShelf as $reservasi)
                                    <li>
                                        <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($reservasi->buku->judul_buku, 0, 2)) }}</span>
                                        <div class="hold-list__body">
                                            <strong>{{ $reservasi->buku->judul_buku }}</strong>
                                            <span>{{ $reservasi->anggota->nama_lengkap }} &bull; {{ $reservasi->tanggal_reservasi->format('d M, H:i') }}</span>
                                        </div>
                                        <a href="{{ route('petugas.sirkulasi', ['q' => $reservasi->anggota->nim_nidn]) }}" class="btn btn--xs btn--soft">Serahkan</a>
                                    </li>
                                @empty
                                    <li>
                                        <div class="hold-list__body">
                                            <strong>Tidak ada buku di hold shelf</strong>
                                            <span>Reservasi berstatus tersedia akan muncul di sini.</span>
                                        </div>
                                    </li>
                                @endforelse
                            </ul>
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
                    <span>SiPustaka v2.4.0 &bull; ID: {{ $petugas->id_petugas ?? 'STF-000' }}</span>
                    <span>Shift Pagi: 07.30&ndash;15.30 WIB</span>
                </footer>

            </main>{{-- /main --}}

            {{-- ── Shortcut bar bawah ── --}}
            <div class="shortcut-bar" role="toolbar" aria-label="Pintasan keyboard">
                <span class="shortcut-bar__label">Pintasan</span>
                <a href="{{ route('petugas.sirkulasi') }}" class="shortcut-item">
                    Mulai Transaksi <kbd>F2</kbd>
                </a>
                <a href="#dashboard-scan" class="shortcut-item" id="sc-cari">
                    Cari Anggota <kbd>F3</kbd>
                </a>
                <a href="{{ route('petugas.transaksi') }}" class="shortcut-item">
                    Riwayat Transaksi <kbd>F5</kbd>
                </a>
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

            var mejaUrl = @json(route('petugas.sirkulasi'));
            var riwayatUrl = @json(route('petugas.transaksi'));

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeNav(); return; }

                if (e.key === 'F2') {
                    e.preventDefault();
                    window.location.href = mejaUrl;
                }

                if (e.key === 'F3') {
                    e.preventDefault();
                    var scan = document.getElementById('dashboard-scan');
                    if (scan) { scan.focus(); scan.select(); }
                }

                if (e.key === 'F5') {
                    e.preventDefault();
                    window.location.href = riwayatUrl;
                }
            });

            var filterButtons = document.querySelectorAll('[data-queue-filter]');
            var queueRows = document.querySelectorAll('[data-queue-row]');

            filterButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var filter = button.getAttribute('data-queue-filter');

                    filterButtons.forEach(function (item) {
                        item.classList.toggle('is-active', item === button);
                    });

                    queueRows.forEach(function (row) {
                        var type = row.getAttribute('data-queue-type');
                        row.hidden = filter !== 'all' && type !== filter;
                    });
                });
            });
        })();
    </script>
</body>
</html>
