@php($petugas = auth('petugas')->user())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Dashboard Meja Kerja — SiPustaka</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ '/css/sipustaka-petugas.css' }}?v=2">
    <link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=1">
    <style>
        /* ── Komponen tambahan khusus halaman dashboard ── */

        .kpi-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .kpi__icon--danger {
            background: color-mix(in srgb, var(--color-danger) 10%, var(--color-surface));
            color: var(--color-danger);
        }

        .kpi__value--money {
            font-size: 26px;
        }

        .scan-hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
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

        .scan-hero__actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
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

        /* ── Alur meja & aksi cepat ── */
        .desk-flow {
            grid-column: 1 / -1;
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
            padding-top: 4px;
        }

        .desk-flow__step {
            display: flex;
            align-items: center;
            gap: 10px;
            min-height: 58px;
            padding: 10px 12px;
            border: 1px solid var(--color-border);
            border-radius: 12px;
            background: var(--color-surface);
            color: inherit;
            text-decoration: none;
            transition: border-color var(--motion) ease, background-color var(--motion) ease;
        }

        .desk-flow__step:hover {
            border-color: color-mix(in srgb, var(--color-primary) 32%, var(--color-border));
            background: color-mix(in srgb, var(--color-primary) 4%, var(--color-surface));
        }

        .desk-flow__num {
            display: grid;
            place-items: center;
            flex: 0 0 30px;
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: color-mix(in srgb, var(--color-text) 7%, var(--color-surface));
            color: var(--color-text-muted);
            font-size: 12px;
            font-weight: 700;
        }

        .desk-flow__body {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .desk-flow__body strong {
            font-size: 11.5px;
            line-height: 1.25;
        }

        .desk-flow__body span {
            color: var(--color-text-muted);
            font-size: 9.5px;
            line-height: 1.3;
        }

        .desk-flow__count {
            margin-left: auto;
            flex: 0 0 auto;
            font-size: 17px;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
        }

        .desk-flow__step.is-active {
            border-color: color-mix(in srgb, var(--color-primary) 32%, var(--color-border));
            background: color-mix(in srgb, var(--color-primary) 6%, var(--color-surface));
        }

        .desk-flow__step.is-active .desk-flow__num {
            background: var(--color-primary);
            color: #fff;
        }

        .desk-flow__step.is-done .desk-flow__num {
            background: color-mix(in srgb, var(--color-success) 16%, var(--color-surface));
            color: var(--color-success);
        }

        .desk-flow__step.is-alert {
            border-color: color-mix(in srgb, var(--color-danger) 30%, var(--color-border));
            background: color-mix(in srgb, var(--color-danger) 5%, var(--color-surface));
        }

        .desk-flow__step.is-alert .desk-flow__num {
            background: color-mix(in srgb, var(--color-danger) 14%, var(--color-surface));
            color: var(--color-danger);
        }

        .desk-flow__step.is-alert .desk-flow__count {
            color: var(--color-danger);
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

        .serving-detail .is-danger {
            color: var(--color-danger);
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

        @media (max-width: 1120px) {
            .kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .desk-flow {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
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

            .desk-flow {
                grid-template-columns: 1fr;
            }

            .scan-hero__actions {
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

        .service-pill--denda {
            background: color-mix(in srgb, var(--color-danger) 9%, var(--color-surface));
            color: var(--color-danger);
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

        /* ── Peningkatan Navbar Dashboard Meja Sirkulasi ── */
        .sidebar {
            transition: width var(--motion) ease, padding var(--motion) ease, transform var(--motion) ease;
        }

        .app__main {
            transition: margin-left var(--motion) ease;
        }

        .sidebar__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .sidebar-collapse-btn {
            display: inline-grid;
            place-items: center;
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            padding: 0;
            border: 1px solid var(--color-border);
            border-radius: 10px;
            background: var(--color-surface);
            color: var(--color-text-muted);
            transition: background-color var(--motion) ease, color var(--motion) ease, border-color var(--motion) ease, transform var(--motion) ease;
        }

        .sidebar-collapse-btn:hover {
            border-color: color-mix(in srgb, var(--color-primary) 28%, var(--color-border));
            background: color-mix(in srgb, var(--color-primary) 6%, var(--color-surface));
            color: var(--color-primary);
        }

        .sidebar-collapse-btn svg {
            width: 16px;
            height: 16px;
            transition: transform var(--motion) ease;
        }

        @media (min-width: 1024px) {
            .app.is-sidebar-collapsed {
                --sidebar-width: 84px;
            }

            .app.is-sidebar-collapsed .sidebar {
                padding: 20px 12px 16px;
                align-items: center;
            }

            .app.is-sidebar-collapsed .sidebar__head {
                flex-direction: column;
                gap: 10px;
                width: 100%;
            }

            .app.is-sidebar-collapsed .brand {
                justify-content: center;
                padding: 0;
            }

            .app.is-sidebar-collapsed .brand__text,
            .app.is-sidebar-collapsed .portal-label,
            .app.is-sidebar-collapsed .staff-card,
            .app.is-sidebar-collapsed .nav__label,
            .app.is-sidebar-collapsed .nav__item span:not(.nav__badge),
            .app.is-sidebar-collapsed .sidebar__version {
                display: none;
            }

            .app.is-sidebar-collapsed .sidebar-collapse-btn svg {
                transform: rotate(180deg);
            }

            .app.is-sidebar-collapsed .nav {
                width: 100%;
                align-items: center;
                gap: 6px;
            }

            .app.is-sidebar-collapsed .nav__item {
                grid-template-columns: 1fr;
                justify-items: center;
                width: 48px;
                height: 48px;
                padding: 0;
            }

            .app.is-sidebar-collapsed .nav__badge {
                position: absolute;
                top: 4px;
                right: 4px;
                min-width: 18px;
                height: 18px;
                padding: 0 5px;
                font-size: 10px;
            }

            .app.is-sidebar-collapsed .sidebar__foot {
                width: 100%;
            }

            .app.is-sidebar-collapsed .logout-btn {
                padding: 0;
                width: 48px;
                height: 44px;
                margin: 0 auto;
                font-size: 0;
                gap: 0;
            }
        }

        @media (max-width: 1023px) {
            .sidebar-collapse-btn {
                display: none;
            }
        }

        /* Ukuran minimal 12px & target klik >= 44px pada navbar */
        .nav__item {
            font-size: 13px;
            min-height: 44px;
        }

        .breadcrumb {
            font-size: 12.5px;
        }

        .icon-btn {
            width: 44px;
            height: 44px;
            flex-basis: 44px;
        }

        .topbar__search {
            width: clamp(210px, 24vw, 320px);
            min-height: 44px;
            padding: 0 12px;
        }

        .topbar__search input {
            font-size: 12.5px;
        }

        .topbar__search-kbd {
            display: inline-grid;
            place-items: center;
            min-width: 22px;
            height: 22px;
            padding: 0 6px;
            border: 1px solid var(--color-border);
            border-radius: 6px;
            background: var(--color-surface);
            color: var(--color-text-muted);
            font-size: 11px;
            font-weight: 600;
            flex: 0 0 auto;
        }

        .shift-chip,
        .queue-chip {
            min-height: 36px;
            padding: 6px 12px;
            font-size: 12px;
            text-decoration: none;
        }

        .queue-chip {
            transition: transform var(--motion) ease, border-color var(--motion) ease, background-color var(--motion) ease;
        }

        .queue-chip:hover {
            transform: translateY(-1px);
            border-color: color-mix(in srgb, var(--color-primary) 28%, var(--color-border));
        }

        .queue-chip--ok {
            border-color: color-mix(in srgb, var(--color-success) 24%, var(--color-border));
            background: color-mix(in srgb, var(--color-success) 8%, var(--color-surface));
            color: var(--color-primary);
        }

        .queue-chip--ok .dot {
            background: var(--color-success);
        }

        .queue-chip--ok b {
            color: var(--color-primary);
        }

        /* Dropdown Notifikasi & Profil di Topbar */
        .topbar-pop {
            position: relative;
        }

        .avatar-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 44px;
            padding: 3px 10px 3px 3px;
            border: 1px solid var(--color-border);
            border-radius: 999px;
            background: var(--color-surface);
            color: var(--color-text);
            transition: border-color var(--motion) ease, background-color var(--motion) ease;
        }

        .avatar-btn:hover,
        .avatar-btn[aria-expanded="true"] {
            border-color: color-mix(in srgb, var(--color-primary) 30%, var(--color-border));
            background: color-mix(in srgb, var(--color-primary) 4%, var(--color-surface));
        }

        .avatar-btn__meta {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.2;
            text-align: left;
        }

        .avatar-btn__meta strong {
            font-size: 12px;
            font-weight: 600;
            max-width: 12ch;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .avatar-btn__meta small {
            font-size: 10.5px;
            color: var(--color-text-muted);
        }

        .avatar-btn__chev {
            width: 14px;
            height: 14px;
            color: var(--color-text-muted);
        }

        .popover-menu {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            z-index: 60;
            width: min(320px, calc(100vw - 32px));
            padding: 12px;
            border: 1px solid var(--color-border);
            border-radius: 16px;
            background: var(--color-surface);
            box-shadow: 0 18px 42px -18px rgba(31, 58, 46, 0.25);
        }

        .popover-menu--sm {
            width: 248px;
        }

        .popover-menu[hidden] {
            display: none;
        }

        .popover-menu__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 4px 6px 10px;
            border-bottom: 1px solid var(--color-border);
        }

        .popover-menu__head strong {
            font-size: 13px;
            font-weight: 600;
        }

        .popover-menu__head span {
            font-size: 12px;
            color: var(--color-text-muted);
        }

        .notif-list {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin: 10px 0 0;
            padding: 0;
            list-style: none;
        }

        .notif-item {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 12px;
            color: var(--color-text);
            text-decoration: none;
            transition: background-color var(--motion) ease;
        }

        .notif-item:hover {
            background: color-mix(in srgb, var(--color-primary) 6%, var(--color-surface));
        }

        .notif-item strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
        }

        .notif-item small {
            display: block;
            margin-top: 2px;
            font-size: 12px;
            color: var(--color-text-muted);
        }

        .notif-item__count {
            display: inline-grid;
            place-items: center;
            min-width: 24px;
            height: 24px;
            padding: 0 7px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--color-primary) 10%, var(--color-surface));
            color: var(--color-primary);
            font-size: 12px;
            font-weight: 700;
            flex: 0 0 auto;
        }

        .notif-item__count--warn {
            background: color-mix(in srgb, var(--color-accent) 14%, var(--color-surface));
            color: var(--color-accent-text);
        }

        .profile-links {
            display: flex;
            flex-direction: column;
            gap: 4px;
            margin-top: 8px;
        }

        .profile-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 40px;
            padding: 8px 10px;
            border: 0;
            border-radius: 10px;
            background: transparent;
            color: var(--color-text);
            font-size: 12.5px;
            font-weight: 500;
            text-align: left;
            text-decoration: none;
            width: 100%;
            transition: background-color var(--motion) ease, color var(--motion) ease;
        }

        .profile-link:hover {
            background: color-mix(in srgb, var(--color-primary) 6%, var(--color-surface));
            color: var(--color-primary);
        }

        .profile-link--danger {
            color: var(--color-danger);
        }

        .profile-link--danger:hover {
            background: color-mix(in srgb, var(--color-danger) 7%, var(--color-surface));
            color: var(--color-danger);
        }

        /* Sub-navbar kontekstual di dashboard */
        .subnav {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            padding: 6px;
            border: 1px solid var(--color-border);
            border-radius: 14px;
            background: var(--color-surface);
            box-shadow: var(--shadow-soft);
            overflow-x: auto;
            scrollbar-width: none;
        }

        .subnav::-webkit-scrollbar {
            display: none;
        }

        .subnav__link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            min-height: 36px;
            padding: 6px 13px;
            border-radius: 10px;
            color: var(--color-text-muted);
            font-size: 12.5px;
            font-weight: 500;
            text-decoration: none;
            white-space: nowrap;
            transition: background-color var(--motion) ease, color var(--motion) ease;
        }

        .subnav__link:hover {
            background: color-mix(in srgb, var(--color-primary) 6%, var(--color-surface));
            color: var(--color-primary);
        }

        .subnav__link.is-active {
            background: var(--color-primary);
            color: #FFFFFF;
            font-weight: 600;
        }

        .subnav__count {
            display: inline-grid;
            place-items: center;
            min-width: 20px;
            height: 20px;
            padding: 0 6px;
            border-radius: 999px;
            background: color-mix(in srgb, var(--color-primary) 12%, var(--color-surface));
            color: var(--color-primary);
            font-size: 11px;
            font-weight: 700;
        }

        .subnav__link.is-active .subnav__count {
            background: rgba(255, 255, 255, 0.22);
            color: #FFFFFF;
        }

        .shortcut-bar__label,
        .shortcut-item {
            font-size: 12px;
        }

        @media (max-width: 1120px) {
            .avatar-btn__meta {
                display: none;
            }

            .avatar-btn {
                padding: 3px;
            }

            .avatar-btn__chev {
                display: none;
            }
        }

        @media (max-width: 900px) {
            .topbar__search {
                display: flex;
                flex: 1 1 auto;
                width: auto;
                max-width: 260px;
            }

            .topbar__search-kbd {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .topbar__search {
                display: none;
            }
        }

        /* ── Rincian denda anggota di meja ── */
        .serving-denda {
            padding: 14px 21px 18px;
            border-top: 1px solid color-mix(in srgb, var(--color-danger) 26%, var(--color-border));
            background: color-mix(in srgb, var(--color-danger) 4%, var(--color-surface));
        }

        .serving-denda__head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px 14px;
        }

        .serving-denda__head strong {
            display: block;
            color: var(--color-danger);
            font-size: 12.5px;
            font-weight: 600;
        }

        .serving-denda__head span {
            display: block;
            margin-top: 3px;
            color: var(--color-text-muted);
            font-size: 11px;
            line-height: 1.5;
        }

        .serving-denda__list {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin: 10px 0 0;
            padding: 10px 0 0;
            border-top: 1px dashed color-mix(in srgb, var(--color-danger) 24%, var(--color-border));
            list-style: none;
        }

        .serving-denda__list li {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 11.5px;
        }

        .serving-denda__list span {
            min-width: 0;
            overflow: hidden;
            color: var(--color-text-muted);
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .serving-denda__list strong {
            color: var(--color-text);
            font-size: 11.5px;
            white-space: nowrap;
        }

        /* ── Daftar denda belum lunas di panel samping ── */
        .denda-list {
            margin: 0;
            padding: 0 21px 16px;
            list-style: none;
        }

        .denda-list li {
            display: grid;
            grid-template-columns: 38px minmax(0, 1fr) auto;
            align-items: center;
            gap: 10px;
            padding: 11px 0;
            border-top: 1px solid color-mix(in srgb, var(--color-border) 78%, transparent);
        }

        .denda-list li:first-child {
            border-top: 0;
        }

        .denda-mark {
            display: grid;
            place-items: center;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: color-mix(in srgb, var(--color-danger) 9%, var(--color-surface));
            color: var(--color-danger);
            font-size: 10px;
            font-weight: 700;
        }

        .denda-list__body {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        .denda-list__body strong {
            overflow: hidden;
            font-size: 10.5px;
            font-weight: 600;
            line-height: 1.35;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .denda-list__body span {
            overflow: hidden;
            margin-top: 2px;
            color: var(--color-text-muted);
            font-size: 9.5px;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .denda-list__amount {
            text-align: right;
            white-space: nowrap;
        }

        .denda-list__amount strong {
            display: block;
            color: var(--color-danger);
            font-size: 11px;
        }

        .denda-list__amount a {
            display: inline-block;
            margin-top: 2px;
            color: var(--color-primary);
            font-size: 9.5px;
            font-weight: 600;
            text-decoration: none;
        }

        .denda-list__amount a:hover {
            text-decoration: underline;
            text-underline-offset: 2px;
        }

        /* ── Ringkasan Pinjaman Anggota di Meja & Data Pinjam Aplikasi ── */
        .serving-summary {
            padding: 14px 21px 18px;
            border-top: 1px solid color-mix(in srgb, var(--color-border) 78%, transparent);
            background: color-mix(in srgb, var(--color-background) 42%, var(--color-surface));
        }

        .serving-summary__head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 12px;
            margin-bottom: 10px;
        }

        .serving-summary__head h3 {
            margin: 0;
            font-size: 13px;
            font-weight: 600;
            color: var(--color-text);
        }

        .serving-summary__badges {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
        }

        .serving-loan-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin: 0;
            padding: 0;
            list-style: none;
        }

        .serving-loan-item {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto auto;
            align-items: center;
            gap: 10px 14px;
            padding: 10px 12px;
            border: 1px solid var(--color-border);
            border-radius: 12px;
            background: var(--color-surface);
        }

        .serving-loan-item__title strong {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--color-text);
        }

        .serving-loan-item__title span {
            display: block;
            margin-top: 2px;
            font-size: 11.5px;
            color: var(--color-text-muted);
        }

        .serving-loan-item__due {
            text-align: right;
            font-size: 11.5px;
            color: var(--color-text-muted);
            white-space: nowrap;
        }

        .serving-loan-item__due strong {
            display: block;
            font-size: 12px;
            color: var(--color-text);
        }

        .serving-summary__empty {
            padding: 12px 14px;
            border: 1px dashed var(--color-border);
            border-radius: 12px;
            background: var(--color-surface);
            color: var(--color-text-muted);
            font-size: 12px;
        }

        @media (max-width: 720px) {
            .serving-loan-item {
                grid-template-columns: 1fr;
                gap: 6px;
            }

            .serving-loan-item__due {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app" id="app">

        {{-- ══════════════ SIDEBAR ══════════════ --}}
        <aside class="sidebar" id="sidebar" aria-label="Navigasi petugas">

            <div class="sidebar__head">
                <a class="brand" href="{{ route('petugas.dashboard') }}" aria-label="SiPustaka — beranda petugas">
                    <span class="brand__mark" aria-hidden="true">S</span>
                    <span class="brand__text">
                        <strong>SiPustaka</strong>
                        <small>Sistem Perpustakaan Terpadu</small>
                    </span>
                </a>

                <button type="button" class="sidebar-collapse-btn" data-sidebar-collapse
                    aria-label="Ciutkan atau lebarkan sidebar" aria-expanded="true" title="Ciutkan sidebar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
            </div>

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
                    RFID &amp; Barcode Siap
                </div>
                <div class="staff-card__desk">Meja Sirkulasi</div>
            </div>

            {{-- Navigasi --}}
            <nav class="nav" aria-label="Menu petugas">
                <span class="nav__label">Menu Petugas</span>

                <a class="nav__item is-active" href="{{ route('petugas.dashboard') }}" aria-current="page" title="Dashboard Meja Kerja">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard Meja Kerja</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.sirkulasi') }}" title="Meja Sirkulasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>
                    </svg>
                    <span>Meja Sirkulasi</span>
                    <span class="nav__badge {{ ($tindakanCount ?? 0) > 0 ? 'nav__badge--warn' : '' }}">{{ $tindakanCount ?? 0 }}</span>
                </a>

                <a class="nav__item" href="{{ route('petugas.transaksi') }}" title="Transaksi Shift">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                        <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                    </svg>
                    <span>Transaksi Shift</span>
                </a>

                @if ($petugas?->peran === 'Kepala')
                    <a class="nav__item" href="{{ route('petugas.ringkasan') }}" title="Ringkasan Kepala">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>
                        </svg>
                        <span>Ringkasan Kepala</span>
                    </a>
                @endif

            </nav>

            {{-- Footer sidebar --}}
            <div class="sidebar__foot">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="logout-btn" title="Keluar">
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

            @php($notifTotal = ($pengajuanPinjamCount ?? 0) + ($terlambatCount ?? 0) + ($reservasiSiapCount ?? 0) + ($dendaBelumLunasAnggotaCount ?? 0))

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

                <form class="topbar__search" method="GET" action="{{ route('petugas.sirkulasi') }}" role="search" aria-label="Cari anggota berdasarkan NIM atau nama untuk dibuka di Meja Sirkulasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>
                    </svg>
                    <input type="search" name="q" id="topbar-quick-search" placeholder="Cari NIM / nama anggota..." autocomplete="off" aria-label="Cari anggota berdasarkan NIM atau nama">
                    <kbd class="topbar__search-kbd" aria-hidden="true">/</kbd>
                </form>

                <div class="topbar__right">
                    <span class="shift-chip" data-shift-chip title="Jadwal shift aktif meja sirkulasi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                        <span data-shift-label>Shift Pagi</span>
                        <strong data-live-clock>{{ now()->format('H:i') }} WIB</strong>
                    </span>

                    <a href="{{ route('petugas.sirkulasi') }}"
                       class="queue-chip {{ ($tindakanCount ?? 0) > 0 ? 'queue-chip--live' : 'queue-chip--ok' }}"
                       aria-label="{{ ($tindakanCount ?? 0) > 0 ? 'Perlu tindakan sirkulasi, ' . $tindakanCount . ' item. Klik untuk membuka Meja Sirkulasi' : 'Antrean sirkulasi bersih. Klik untuk membuka Meja Sirkulasi' }}">
                        <span class="dot"></span>
                        @if (($tindakanCount ?? 0) > 0)
                            Perlu Tindakan <b>{{ $tindakanCount }}</b>
                        @else
                            Antrean Bersih
                        @endif
                    </a>

                    <div class="topbar-pop" data-popover-root>
                        <button type="button" class="icon-btn" data-popover-trigger="notif-menu"
                            aria-expanded="false" aria-controls="notif-menu"
                            aria-label="Notifikasi, {{ $notifTotal }} item perlu perhatian">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                            </svg>
                            @if ($notifTotal > 0)
                                <span class="notif-dot" aria-hidden="true"></span>
                            @endif
                        </button>

                        <div class="popover-menu" id="notif-menu" role="region" aria-label="Ringkasan notifikasi loket" hidden>
                            <div class="popover-menu__head">
                                <strong>Notifikasi Loket</strong>
                                <span>{{ $notifTotal }} item aktif</span>
                            </div>
                            <ul class="notif-list">
                                <li>
                                    <a class="notif-item" href="{{ route('petugas.sirkulasi') }}">
                                        <div>
                                            <strong>Pengajuan Pinjam Mobile</strong>
                                            <small>Menunggu ACC / tolak di meja</small>
                                        </div>
                                        <span class="notif-item__count {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'notif-item__count--warn' : '' }}">{{ $pengajuanPinjamCount ?? 0 }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="notif-item" href="#queue-title" data-popover-close>
                                        <div>
                                            <strong>Peminjaman Terlambat</strong>
                                            <small>Perlu tindak lanjut pengembalian</small>
                                        </div>
                                        <span class="notif-item__count {{ ($terlambatCount ?? 0) > 0 ? 'notif-item__count--warn' : '' }}">{{ $terlambatCount ?? 0 }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="notif-item" href="#denda-title" data-popover-close>
                                        <div>
                                            <strong>Denda Belum Lunas</strong>
                                            <small>Pinjam &amp; ACC terkunci sampai lunas</small>
                                        </div>
                                        <span class="notif-item__count {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'notif-item__count--warn' : '' }}">{{ $dendaBelumLunasAnggotaCount ?? 0 }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="notif-item" href="{{ route('petugas.sirkulasi') }}#panel-reservasi">
                                        <div>
                                            <strong>Hold Shelf Siap Diambil</strong>
                                            <small>Batas ambil 1x24 jam</small>
                                        </div>
                                        <span class="notif-item__count">{{ $reservasiSiapCount ?? 0 }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="topbar-pop" data-popover-root>
                        <button type="button" class="avatar-btn" data-popover-trigger="profile-menu"
                            aria-expanded="false" aria-controls="profile-menu"
                            aria-label="Menu akun {{ $petugas->nama_petugas ?? 'Petugas' }}">
                            <span class="avatar avatar--top" aria-hidden="true">
                                {{ strtoupper(substr($petugas->nama_petugas ?? 'P', 0, 2)) }}
                            </span>
                            <span class="avatar-btn__meta">
                                <strong>{{ $petugas->nama_petugas ?? 'Petugas' }}</strong>
                                <small>Meja Sirkulasi</small>
                            </span>
                            <svg class="avatar-btn__chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m6 9 6 6 6-6"/>
                            </svg>
                        </button>

                        <div class="popover-menu popover-menu--sm" id="profile-menu" role="region" aria-label="Menu petugas aktif" hidden>
                            <div class="popover-menu__head">
                                <div>
                                    <strong>{{ $petugas->nama_petugas ?? 'Petugas' }}</strong>
                                    <span style="display:block;">{{ $petugas->peran ?? 'Petugas' }} &bull; {{ $petugas->id_petugas ?? 'STF-000' }}</span>
                                </div>
                            </div>
                            <div class="profile-links">
                                <a class="profile-link" href="{{ route('petugas.sirkulasi') }}">
                                    <span>Buka Meja Sirkulasi</span>
                                    <span>&rarr;</span>
                                </a>
                                <a class="profile-link" href="{{ route('petugas.transaksi') }}">
                                    <span>Transaksi Shift</span>
                                    <span>&rarr;</span>
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="profile-link profile-link--danger">
                                        <span>Keluar dari Sesi</span>
                                        <span>&times;</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            {{-- ── MAIN ── --}}
            <main id="main-content" class="content">

                {{-- Page head --}}
                <section class="page-head" aria-labelledby="page-title">
                    <div>
                        <span class="eyebrow">Dashboard Meja Kerja</span>
                        <h1 id="page-title">Ringkasan Operasional Petugas</h1>
                        <p class="page-sub">
                            Pantau seluruh aktivitas sirkulasi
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

                {{-- Sub-navigasi cepat halaman dashboard --}}
                <nav class="subnav" aria-label="Lompat ke bagian dashboard">
                    <a class="subnav__link is-active" href="#antrean" data-subnav-link>Ringkasan KPI</a>
                    <a class="subnav__link" href="#serving-title" data-subnav-link>Sedang Dilayani</a>
                    <a class="subnav__link" href="#approval-title" data-subnav-link>
                        Persetujuan Mobile
                        <span class="subnav__count">{{ $pengajuanPinjamCount ?? 0 }}</span>
                    </a>
                    <a class="subnav__link" href="#queue-title" data-subnav-link>
                        Perlu Tindakan
                        <span class="subnav__count">{{ $tindakanCount ?? 0 }}</span>
                    </a>
                    <a class="subnav__link" href="#denda-title" data-subnav-link>
                        Denda
                        <span class="subnav__count">{{ $dendaBelumLunasAnggotaCount ?? 0 }}</span>
                    </a>
                    <a class="subnav__link" href="#hold-title" data-subnav-link>
                        Hold Shelf
                        <span class="subnav__count">{{ $reservasiSiapCount ?? 0 }}</span>
                    </a>
                    <a class="subnav__link" href="#device-title" data-subnav-link>Status Perangkat</a>
                </nav>

                {{-- ── KPI Grid ── --}}
                @if (session('status') || session('error'))
                    <div style="margin-bottom:20px;padding:12px 16px;border:1px solid {{ session('error') ? '#fecaca' : '#bbf7d0' }};border-radius:10px;background:{{ session('error') ? '#fef2f2' : '#f0fdf4' }};color:{{ session('error') ? '#b91c1c' : '#15803d' }};font-size:12px;font-weight:600;">
                        {{ session('status') ?? session('error') }}
                    </div>
                @endif

                <section class="scan-hero" aria-labelledby="overview-title">
                    <div class="scan-hero__copy">
                        <span class="tag tag--info">Ringkasan Operasional</span>
                        <h2 id="overview-title">Ringkasan operasional dalam satu halaman</h2>
                        <p>Lihat KPI, anggota yang sedang dilayani, pengajuan mobile, tindakan sirkulasi, denda, dan hold shelf dalam satu tampilan. Proses tetap dilakukan di Meja Sirkulasi.</p>
                    </div>
                    <div class="scan-hero__actions">
                        <a class="btn btn--primary" href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi</a>
                        <a class="btn btn--secondary" href="{{ route('petugas.transaksi') }}">Lihat Transaksi</a>
                    </div>

                    <div class="desk-flow" role="list" aria-label="Alur layanan dan aksi cepat meja sirkulasi">
                        <a class="desk-flow__step {{ $anggota ? 'is-done' : 'is-active' }}" role="listitem"
                           href="{{ route('petugas.sirkulasi') }}#scan-title">
                            <span class="desk-flow__num" aria-hidden="true">1</span>
                            <span class="desk-flow__body">
                                <strong>Scan Anggota</strong>
                                <span>{{ $anggota ? 'Anggota sudah di meja' : 'Pindai NIM / kartu anggota' }}</span>
                            </span>
                            <span class="desk-flow__count">{{ $anggota ? 1 : 0 }}</span>
                        </a>

                        <a class="desk-flow__step {{ ($pengajuanPinjamCount ?? 0) > 0 ? 'is-active' : '' }}" role="listitem"
                           href="{{ route('petugas.sirkulasi') }}#approval-title">
                            <span class="desk-flow__num" aria-hidden="true">2</span>
                            <span class="desk-flow__body">
                                <strong>Pinjam &amp; ACC</strong>
                                <span>{{ $pengajuanPinjamCount ?? 0 }} pengajuan mobile menunggu</span>
                            </span>
                            <span class="desk-flow__count">{{ $pengajuanPinjamCount ?? 0 }}</span>
                        </a>

                        <a class="desk-flow__step {{ ($terlambatCount ?? 0) > 0 || ($jatuhTempoHariIniCount ?? 0) > 0 ? 'is-active' : '' }}" role="listitem"
                           href="{{ route('petugas.sirkulasi') }}#kembali-title">
                            <span class="desk-flow__num" aria-hidden="true">3</span>
                            <span class="desk-flow__body">
                                <strong>Kembalikan Buku</strong>
                                <span>{{ $terlambatCount ?? 0 }} terlambat &bull; {{ $jatuhTempoHariIniCount ?? 0 }} jatuh tempo hari ini</span>
                            </span>
                            <span class="desk-flow__count">{{ $peminjamanAktifCount ?? 0 }}</span>
                        </a>

                        <a class="desk-flow__step {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'is-alert' : '' }}" role="listitem"
                           href="{{ route('petugas.sirkulasi') }}#panel-denda-anggota">
                            <span class="desk-flow__num" aria-hidden="true">4</span>
                            <span class="desk-flow__body">
                                <strong>Lunasi Denda</strong>
                                <span>{{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota &bull; Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}</span>
                            </span>
                            <span class="desk-flow__count">{{ $dendaBelumLunasAnggotaCount ?? 0 }}</span>
                        </a>
                    </div>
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
                        <div class="kpi__meta">{{ $peminjamanAktifCount ?? 0 }} kembali ({{ $terlambatCount }} terlambat) &bull; {{ $dendaBelumLunasAnggotaCount ?? 0 }} denda &bull; {{ $reservasiSiapCount }} siap diambil</div>
                    </article>

                    <article class="kpi" id="menunggu-acc">
                        <div class="kpi__head">
                            <span class="kpi__label">Menunggu ACC</span>
                            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 11l3 3L22 4"/>
                                    <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value">{{ $pengajuanPinjamCount }} <small>pengajuan</small></div>
                        <div class="kpi__meta">Pinjam langsung dari aplikasi mobile</div>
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

                    <article class="kpi" id="denda-belum-lunas">
                        <div class="kpi__head">
                            <span class="kpi__label">Denda Belum Lunas</span>
                            <span class="kpi__icon kpi__icon--danger" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 2h12v20l-3-2-3 2-3-2-3 2V2z"/>
                                    <path d="M9 8h6"/><path d="M9 12h6"/><path d="M9 16h3"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value kpi__value--money">Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}</div>
                        <div class="kpi__meta kpi__meta--warn">
                            {{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota &bull; pinjam &amp; ACC terkunci sampai lunas
                        </div>
                    </article>

                    <article class="kpi" id="denda-hari-ini">
                        <div class="kpi__head">
                            <span class="kpi__label">Denda Diterima Hari Ini</span>
                            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="6" width="20" height="12" rx="2"/>
                                    <circle cx="12" cy="12" r="2.5"/>
                                    <path d="M6 12h.01"/><path d="M18 12h.01"/>
                                </svg>
                            </span>
                        </div>
                        <div class="kpi__value kpi__value--money">Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}</div>
                        <div class="kpi__meta">
                            {{ $dendaHariIniCount ?? 0 }} tagihan lunas &bull;
                            Tunai Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }} &bull;
                            QRIS Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}
                        </div>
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
                                    <p>Meja Sirkulasi &bull; {{ now()->format('H:i') }} WIB</p>
                                </div>
                                <span class="tag {{ $anggota ? 'tag--info' : 'tag--warn' }}">{{ $anggota ? 'Berjalan' : 'Kosong' }}</span>
                            </div>
                            <div class="serving-panel__body">
                                @if ($anggota)
                                    @php($pinjamanAktifList = $pinjamanAktifAnggota ?? collect())
                                    @php($pengajuanMejaList = $pengajuanAnggotaDiMeja ?? collect())
                                    @php($jumlahBukuPinjam = $bukuDipinjamAnggota ?? $pinjamanAnggota)
                                    <div class="serving-person">
                                        <span class="avatar avatar--lg" aria-hidden="true">{{ strtoupper(substr($anggota->nama_lengkap, 0, 2)) }}</span>
                                        <div>
                                            <strong>{{ $anggota->nama_lengkap }}</strong>
                                            <span>{{ $anggota->nim_nidn }} &bull; {{ $anggota->program_studi ?: '-' }} &bull; {{ $anggota->jenis_anggota }}</span>
                                        </div>
                                    </div>
                                    <div class="serving-detail">
                                        <span>Pinjaman Aktif</span>
                                        <strong>{{ $pinjamanAnggota }} transaksi ({{ $jumlahBukuPinjam }} buku)</strong>
                                    </div>
                                    <div class="serving-detail">
                                        <span>Status Anggota</span>
                                        <strong class="{{ $anggota->status_aktif && $dendaAnggota <= 0 ? 'is-ok' : ($dendaAnggota > 0 ? 'is-danger' : '') }}">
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
                                        <a class="btn btn--xs btn--primary" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}">Buka Meja</a>
                                    </div>
                                @else
                                    <div class="empty-state" style="grid-column:1/-1">
                                        <strong>Belum ada anggota di meja</strong>
                                        <span>Buka Meja Sirkulasi untuk memindai NIM dan melihat ringkasan pinjaman anggota.</span>
                                    </div>
                                @endif
                            </div>

                            @if ($anggota && ($dendaAnggotaList ?? collect())->isNotEmpty())
                                <div class="serving-denda" aria-label="Rincian denda belum lunas anggota">
                                    <div class="serving-denda__head">
                                        <div>
                                            <strong>Denda Belum Lunas: Rp{{ number_format($dendaAnggota, 0, ',', '.') }}</strong>
                                            <span>
                                                {{ $dendaAnggotaList->count() }} tagihan &bull;
                                                Pinjam, ACC, dan perpanjangan terkunci sampai denda dilunasi.
                                            </span>
                                        </div>
                                        <a class="btn btn--xs btn--primary" href="{{ route('petugas.sirkulasi', ['q' => $anggota->nim_nidn]) }}#panel-denda-anggota">
                                            Lunasi Denda
                                        </a>
                                    </div>
                                    <ul class="serving-denda__list">
                                        @foreach ($dendaAnggotaList->take(3) as $dendaAnggotaItem)
                                            @php($judulDendaMeja = $dendaAnggotaItem->pengembalian?->peminjaman?->details?->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', '))
                                            <li>
                                                <span>
                                                    {{ $dendaAnggotaItem->jenis_denda }}@if ($judulDendaMeja) &bull; {{ $judulDendaMeja }}@endif
                                                </span>
                                                <strong>Rp{{ number_format((float) $dendaAnggotaItem->total_denda, 0, ',', '.') }}</strong>
                                            </li>
                                        @endforeach
                                        @if ($dendaAnggotaList->count() > 3)
                                            <li>
                                                <span>+{{ $dendaAnggotaList->count() - 3 }} tagihan lainnya</span>
                                                <strong>&nbsp;</strong>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            @if ($anggota)
                                <div class="serving-summary" aria-label="Ringkasan pinjaman anggota di meja">
                                    <div class="serving-summary__head">
                                        <h3>Ringkasan Pinjaman Anggota di Meja</h3>
                                        <div class="serving-summary__badges">
                                            <span class="tag tag--info">Kuota: {{ $aktifCountAnggota ?? 0 }} / {{ $maxBuku ?? 3 }} buku aktif</span>
                                            @if (($pengajuanMejaList ?? collect())->count() > 0)
                                                <span class="tag tag--warn">{{ $pengajuanMejaList->count() }} pengajuan aplikasi</span>
                                            @endif
                                        </div>
                                    </div>

                                    @if ($pinjamanAktifList->isNotEmpty() || $pengajuanMejaList->isNotEmpty())
                                        <ul class="serving-loan-list">
                                            @foreach ($pinjamanAktifList as $pinjamanItem)
                                                @php($judulAktif = $pinjamanItem->details->filter(fn ($d) => $d->detailPengembalian === null)->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', '))
                                                @php($judulAktif = $judulAktif !== '' ? $judulAktif : ($pinjamanItem->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: '-'))
                                                <li class="serving-loan-item">
                                                    <div class="serving-loan-item__title">
                                                        <strong>{{ $judulAktif }}</strong>
                                                        <span>
                                                            {{ $pinjamanItem->id_peminjaman }}
                                                            &bull; Pinjam {{ optional($pinjamanItem->tanggal_pinjam)->format('d M Y') ?? '-' }}
                                                            @if ((int) ($pinjamanItem->jumlah_perpanjangan ?? 0) > 0)
                                                                &bull; Perpanjangan {{ $pinjamanItem->jumlah_perpanjangan }}x
                                                            @endif
                                                        </span>
                                                    </div>
                                                    <div class="serving-loan-item__due">
                                                        <span>Jatuh Tempo</span>
                                                        <strong>{{ optional($pinjamanItem->tanggal_jatuh_tempo)->format('d M Y') ?? '-' }}</strong>
                                                    </div>
                                                    <span class="status {{ $pinjamanItem->isOverdue() ? 'status--danger' : 'status--ok' }}">
                                                        <span class="dot"></span>{{ $pinjamanItem->isOverdue() ? 'Terlambat' : 'Dipinjam' }}
                                                    </span>
                                                </li>
                                            @endforeach

                                            @foreach ($pengajuanMejaList as $pengajuanItem)
                                                @php($judulMobile = $pengajuanItem->details->map(fn ($d) => $d->buku?->judul_buku)->filter()->join(', ') ?: '-')
                                                <li class="serving-loan-item">
                                                    <div class="serving-loan-item__title">
                                                        <strong>{{ $judulMobile }}</strong>
                                                        <span>
                                                            {{ $pengajuanItem->id_peminjaman }}
                                                            &bull; Diajukan dari Aplikasi Mobile
                                                        </span>
                                                    </div>
                                                    <div class="serving-loan-item__due">
                                                        <span>Durasi</span>
                                                        <strong>{{ (int) ($pengajuanItem->durasi_hari ?? 7) }} hari</strong>
                                                    </div>
                                                    <span class="status status--warn">
                                                        <span class="dot"></span>Menunggu ACC
                                                    </span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @else
                                        <div class="serving-summary__empty">
                                            Anggota ini tidak memiliki pinjaman aktif maupun pengajuan aplikasi mobile yang tertunda.
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </section>

                        {{-- Ringkasan pengajuan pinjam langsung dari aplikasi mobile --}}
                        <section class="panel" aria-labelledby="approval-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="approval-title">Pengajuan Menunggu Persetujuan</h2>
                                    <p>Data anggota meminjam buku dari aplikasi mobile &bull; Proses ACC/Tolak di Meja Sirkulasi</p>
                                </div>
                                <span class="tag {{ $pengajuanPinjamCount > 0 ? 'tag--warn' : 'tag--info' }}">{{ $pengajuanPinjamCount }} pengajuan</span>
                            </div>

                            <div class="table-wrap">
                                <table class="data-table data-table--compact" aria-label="Daftar pengajuan peminjaman dari mobile">
                                    <thead>
                                        <tr>
                                            <th scope="col">Pemustaka</th>
                                            <th scope="col">Buku dari Aplikasi</th>
                                            <th scope="col">Diajukan / Masa</th>
                                            <th scope="col">Status</th>
                                            <th scope="col" class="cell-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($pengajuanPinjam as $pengajuan)
                                            @php($daftarBukuMobile = $pengajuan->details->map(fn ($detail) => $detail->buku?->judul_buku)->filter())
                                            <tr>
                                                <td>
                                                    <div class="person">
                                                        <span class="avatar avatar--row" aria-hidden="true">{{ strtoupper(substr($pengajuan->anggota?->nama_lengkap ?? '?', 0, 2)) }}</span>
                                                        <div>
                                                            <strong>{{ $pengajuan->anggota?->nama_lengkap ?? '-' }}</strong>
                                                            <span>
                                                                {{ $pengajuan->anggota?->nim_nidn ?? '-' }}
                                                                &bull; {{ $pengajuan->anggota?->jenis_anggota ?? '-' }}
                                                                @if ($pengajuan->anggota?->program_studi)
                                                                    &bull; {{ $pengajuan->anggota->program_studi }}
                                                                @endif
                                                            </span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="person">
                                                        <div>
                                                            <strong>{{ $daftarBukuMobile->join(', ') ?: '-' }}</strong>
                                                            <span>{{ $pengajuan->id_peminjaman }} &bull; {{ max(1, $daftarBukuMobile->count()) }} judul &bull; Aplikasi Mobile</span>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="cell-time">{{ $pengajuan->tanggal_pinjam->format('d M Y') }} &bull; {{ (int) ($pengajuan->durasi_hari ?? 7) }} hari</td>
                                                <td>
                                                    <span class="status status--warn">
                                                        <span class="dot"></span>Menunggu ACC
                                                    </span>
                                                </td>
                                                <td class="cell-actions">
                                                    <a href="{{ route('petugas.sirkulasi', array_filter(['q' => $pengajuan->anggota?->nim_nidn])) }}" class="btn btn--xs btn--soft">Proses</a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5">
                                                    <div class="empty-state">
                                                        <strong>Tidak ada pengajuan pinjam langsung</strong>
                                                        <span>Data anggota yang meminjam buku dari aplikasi mobile akan muncul di sini.</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>

                        {{-- Panel tindakan sirkulasi --}}
                        <section class="panel queue-panel" aria-labelledby="queue-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="queue-title">Perlu Tindakan</h2>
                                    <p>Antrean pengembalian, denda, dan reservasi &bull; Meja Sirkulasi</p>
                                </div>
                                <span class="tag tag--info">
                                    {{ $tindakan->count() === $tindakanCount ? $tindakanCount.' item' : $tindakan->count().' dari '.$tindakanCount.' item' }}
                                </span>
                            </div>

                            <div class="queue-tools">
                                <div class="queue-tabs" role="tablist" aria-label="Filter tindakan">
                                    <button type="button" class="filter-btn is-active" data-queue-filter="all">Semua</button>
                                    <button type="button" class="filter-btn" data-queue-filter="kembali">Kembali</button>
                                    <button type="button" class="filter-btn" data-queue-filter="denda">Denda</button>
                                    <button type="button" class="filter-btn" data-queue-filter="reservasi">Reservasi</button>
                                </div>
                                <span class="queue-tools__hint">Pilih tab untuk memfilter layanan</span>
                            </div>

                            {{-- Tabel tindakan --}}
                            <div class="table-wrap">
                                <table class="data-table" aria-label="Daftar tindakan meja sirkulasi">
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
                                        @endforelse

                                        <tr data-queue-empty hidden>
                                            <td colspan="6">
                                                <div class="empty-state">
                                                    <strong>Tidak ada item pada filter ini</strong>
                                                    <span>Semua pengembalian, denda, dan reservasi pada filter ini sudah tertangani.</span>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="panel__foot">
                                <span class="status-inline">
                                    <span class="dot"></span>RFID Tray Meja Sirkulasi: Aktif Siap Pindai
                                </span>
                                <div class="panel__links">
                                    <a href="{{ route('petugas.sirkulasi') }}">Buka Meja Sirkulasi &rarr;</a>
                                </div>
                            </div>
                        </section>

                    </div>{{-- /kolom kiri --}}

                    {{-- ── Kolom kanan: Panel samping ── --}}
                    <div class="side-stack">

                        {{-- Kas denda hari ini --}}
                        <section class="panel" aria-labelledby="kas-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="kas-title">Kas Denda Hari Ini</h2>
                                    <p>{{ now()->format('d M Y') }} &bull; Meja Sirkulasi</p>
                                </div>
                                <span class="tag {{ ($dendaHariIniTotal ?? 0) > 0 ? 'tag--ok' : 'tag--info' }}">
                                    Rp{{ number_format($dendaHariIniTotal ?? 0, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="kas-bar" aria-label="Ringkasan kas denda hari ini">
                                <div class="kas-item">
                                    <span class="kas-item__label">
                                        <span class="kas-item__label-dot kas-item__label-dot--tunai"></span>Tunai
                                    </span>
                                    <span class="kas-item__value">Rp{{ number_format($dendaHariIniTunai ?? 0, 0, ',', '.') }}</span>
                                </div>
                                <div class="kas-item">
                                    <span class="kas-item__label">
                                        <span class="kas-item__label-dot kas-item__label-dot--qris"></span>QRIS
                                    </span>
                                    <span class="kas-item__value">Rp{{ number_format($dendaHariIniQris ?? 0, 0, ',', '.') }}</span>
                                </div>
                            </div>
                        </section>

                        {{-- Denda belum lunas --}}
                        <section class="panel" aria-labelledby="denda-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="denda-title">Denda Belum Lunas</h2>
                                    <p>
                                        {{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota &bull;
                                        Total Rp{{ number_format($dendaBelumLunasTotal ?? 0, 0, ',', '.') }}
                                    </p>
                                </div>
                                <span class="tag {{ ($dendaBelumLunasAnggotaCount ?? 0) > 0 ? 'tag--danger' : 'tag--ok' }}">
                                    {{ $dendaBelumLunasAnggotaCount ?? 0 }} anggota
                                </span>
                            </div>

                            <ul class="denda-list" aria-label="Daftar anggota dengan denda belum lunas">
                                @forelse (($dendaPerAnggota ?? collect())->take(5) as $tagihanDenda)
                                    <li>
                                        <span class="denda-mark" aria-hidden="true">{{ strtoupper(substr($tagihanDenda['anggota']->nama_lengkap, 0, 2)) }}</span>
                                        <div class="denda-list__body">
                                            <strong>{{ $tagihanDenda['anggota']->nama_lengkap }}</strong>
                                            <span>{{ $tagihanDenda['anggota']->nim_nidn }} &bull; {{ $tagihanDenda['jumlah'] }} tagihan</span>
                                        </div>
                                        <div class="denda-list__amount">
                                            <strong>Rp{{ number_format($tagihanDenda['total'], 0, ',', '.') }}</strong>
                                            <a href="{{ route('petugas.sirkulasi', ['q' => $tagihanDenda['anggota']->nim_nidn]) }}#panel-denda-anggota">Buka Tagihan</a>
                                        </div>
                                    </li>
                                @empty
                                    <li>
                                        <span class="denda-mark" aria-hidden="true">OK</span>
                                        <div class="denda-list__body">
                                            <strong>Tidak ada denda tertunggak</strong>
                                            <span>Semua tagihan anggota sudah lunas.</span>
                                        </div>
                                        <div class="denda-list__amount">
                                            <strong>Rp0</strong>
                                        </div>
                                    </li>
                                @endforelse
                            </ul>

                            <div class="panel__foot">
                                <span class="status-inline">
                                    <span class="dot"></span>Pembayaran dilakukan di Meja Sirkulasi
                                </span>
                                <div class="panel__links">
                                    <a href="{{ route('petugas.sirkulasi') }}">Buka Tagihan &rarr;</a>
                                </div>
                            </div>
                        </section>

                        {{-- Hold shelf --}}
                        <section class="panel hold-panel" aria-labelledby="hold-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="hold-title">Buku Siap Diambil di Meja</h2>
                                    <p>Hold Shelf &bull; Batas ambil 1x24 jam</p>
                                </div>
                                <a href="{{ route('petugas.sirkulasi') }}#panel-reservasi" class="tag tag--warn" style="text-decoration:none;">Hold Shelf ({{ $reservasiSiapCount }})</a>
                            </div>

                            <ul class="hold-list" aria-label="Daftar buku hold shelf">
                                @forelse ($holdShelf as $reservasi)
                                    <li>
                                        <span class="book-mark" aria-hidden="true">{{ strtoupper(substr($reservasi->buku->judul_buku, 0, 2)) }}</span>
                                        <div class="hold-list__body">
                                            <strong>{{ $reservasi->buku->judul_buku }}</strong>
                                            <span>{{ $reservasi->anggota->nama_lengkap }} &bull; Ambil sebelum {{ $reservasi->batas_ambil ? $reservasi->batas_ambil->format('d M, H:i') : '-' }}</span>
                                        </div>
                                        <a href="{{ route('petugas.sirkulasi', ['q' => $reservasi->anggota->nim_nidn, 'reservasi' => $reservasi->id_reservasi]) }}" class="btn btn--xs btn--soft">Serahkan</a>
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
                                    <p>Meja Sirkulasi</p>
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
                                        <span>Reader meja sirkulasi</span>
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
                <button type="button" class="shortcut-item" data-focus-search>
                    Cari Anggota / Buku <kbd>/</kbd>
                </button>
                <a href="{{ route('petugas.transaksi') }}" class="shortcut-item">
                    Transaksi Shift <kbd>F4</kbd>
                </a>
            </div>

        </div>{{-- /app__main --}}
    </div>{{-- /app --}}

    <script>
        (function () {
            var app          = document.getElementById('app');
            var toggle       = document.querySelector('[data-nav-toggle]');
            var overlay      = document.querySelector('[data-drawer-close]');
            var collapseBtn  = document.querySelector('[data-sidebar-collapse]');
            var quickSearch  = document.getElementById('topbar-quick-search');
            var storageKey   = 'sipustaka.sidebarCollapsed';

            function closeNav() {
                app.classList.remove('is-nav-open');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
            }

            function closeAllPopovers() {
                document.querySelectorAll('[data-popover-trigger]').forEach(function (btn) {
                    var menuId = btn.getAttribute('data-popover-trigger');
                    var menu = document.getElementById(menuId);
                    btn.setAttribute('aria-expanded', 'false');
                    if (menu) menu.hidden = true;
                });
            }

            if (collapseBtn) {
                try {
                    if (localStorage.getItem(storageKey) === '1') {
                        app.classList.add('is-sidebar-collapsed');
                        collapseBtn.setAttribute('aria-expanded', 'false');
                    }
                } catch (err) {}

                collapseBtn.addEventListener('click', function () {
                    var collapsed = app.classList.toggle('is-sidebar-collapsed');
                    collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                    try {
                        localStorage.setItem(storageKey, collapsed ? '1' : '0');
                    } catch (err) {}
                });
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    var open = app.classList.toggle('is-nav-open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }

            if (overlay) overlay.addEventListener('click', closeNav);

            document.querySelectorAll('[data-popover-trigger]').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    var menuId = btn.getAttribute('data-popover-trigger');
                    var menu = document.getElementById(menuId);
                    var willOpen = menu ? menu.hidden : false;
                    closeAllPopovers();
                    if (menu && willOpen) {
                        menu.hidden = false;
                        btn.setAttribute('aria-expanded', 'true');
                    }
                });
            });

            document.querySelectorAll('[data-popover-close]').forEach(function (el) {
                el.addEventListener('click', closeAllPopovers);
            });

            document.addEventListener('click', function (e) {
                if (!e.target.closest('[data-popover-root]')) {
                    closeAllPopovers();
                }
            });

            document.querySelectorAll('[data-focus-search]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (quickSearch) {
                        quickSearch.focus();
                        quickSearch.select();
                    }
                });
            });

            function updateShiftClock() {
                var labelEl = document.querySelector('[data-shift-label]');
                var clockEl = document.querySelector('[data-live-clock]');
                if (!labelEl || !clockEl) return;

                var now = new Date();
                var hh = String(now.getHours()).padStart(2, '0');
                var mm = String(now.getMinutes()).padStart(2, '0');
                var totalMinutes = now.getHours() * 60 + now.getMinutes();

                if (totalMinutes >= 450 && totalMinutes < 930) {
                    labelEl.textContent = 'Shift Pagi';
                } else if (totalMinutes >= 930 && totalMinutes < 1260) {
                    labelEl.textContent = 'Shift Siang';
                } else {
                    labelEl.textContent = 'Luar Jam Shift';
                }

                clockEl.textContent = hh + ':' + mm + ' WIB';
            }

            updateShiftClock();
            setInterval(updateShiftClock, 30000);

            var subnavLinks = document.querySelectorAll('[data-subnav-link]');
            subnavLinks.forEach(function (link) {
                link.addEventListener('click', function () {
                    subnavLinks.forEach(function (item) {
                        item.classList.toggle('is-active', item === link);
                    });
                });
            });

            var mejaUrl = @json(route('petugas.sirkulasi'));
            var riwayatUrl = @json(route('petugas.transaksi'));

            document.addEventListener('keydown', function (e) {
                var target = e.target;
                var isTyping = target && (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.isContentEditable);

                if (e.key === 'Escape') {
                    closeNav();
                    closeAllPopovers();
                    if (quickSearch && document.activeElement === quickSearch) {
                        quickSearch.blur();
                    }
                    return;
                }

                if ((e.key === '/' && !isTyping) || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
                    e.preventDefault();
                    if (quickSearch) {
                        quickSearch.focus();
                        quickSearch.select();
                    }
                    return;
                }

                if (e.key === 'F2') {
                    e.preventDefault();
                    window.location.href = mejaUrl;
                    return;
                }

                if (e.key === 'F3') {
                    e.preventDefault();
                    if (quickSearch) {
                        quickSearch.focus();
                        quickSearch.select();
                    } else {
                        window.location.href = mejaUrl;
                    }
                    return;
                }

                if (e.key === 'F4') {
                    e.preventDefault();
                    window.location.href = riwayatUrl;
                }
            });

            var filterButtons = document.querySelectorAll('[data-queue-filter]');
            var queueRows = document.querySelectorAll('[data-queue-row]');
            var queueEmptyRows = document.querySelectorAll('[data-queue-empty]');

            function refreshQueueEmptyState() {
                var visibleCount = 0;
                queueRows.forEach(function (row) {
                    if (!row.hidden) {
                        visibleCount++;
                    }
                });
                queueEmptyRows.forEach(function (row) {
                    row.hidden = visibleCount > 0;
                });
            }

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

                    refreshQueueEmptyState();
                });
            });

            refreshQueueEmptyState();
        })();
    </script>
</body>
</html>
