@php($petugas = auth('petugas')->user())
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SiPustaka') — SiPustaka</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipustaka-petugas.css') }}?v=1">
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app" id="app">

        {{-- ══ SIDEBAR ══ --}}
        <aside class="sidebar" id="sidebar" aria-label="Navigasi petugas">

            <a class="brand" href="{{ route('petugas.dashboard') }}" aria-label="SiPustaka — beranda">
                <span class="brand__mark" aria-hidden="true">S</span>
                <span class="brand__text">
                    <strong>SiPustaka</strong>
                    <small>Sistem Perpustakaan Terpadu</small>
                </span>
            </a>

            <span class="portal-label">Portal Staf &amp; Sirkulasi</span>

            <div class="staff-card">
                <div class="staff-card__top">
                    <span class="avatar avatar--lg" aria-hidden="true">
                        {{ strtoupper(substr($petugas->nama_petugas ?? 'P', 0, 2)) }}
                    </span>
                    <div class="staff-card__body">
                        <strong>{{ $petugas->nama_petugas ?? 'Petugas' }}</strong>
                        <span>{{ $petugas->peran ?? 'Staf' }}</span>
                    </div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
                <div class="staff-card__meta">
                    <span class="dot"></span>Petugas Aktif Bertugas
                </div>
                <div class="staff-card__desk">Meja Sirkulasi A-02</div>
            </div>

            <nav class="nav" aria-label="Menu petugas">
                <span class="nav__label">Menu Petugas</span>

                <a class="nav__item {{ request()->routeIs('petugas.dashboard') ? 'is-active' : '' }}"
                   href="{{ route('petugas.dashboard') }}"
                   @if(request()->routeIs('petugas.dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard Meja Kerja</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.sirkulasi') ? 'is-active' : '' }}"
                   href="{{ route('petugas.sirkulasi') }}"
                   @if(request()->routeIs('petugas.sirkulasi')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>
                    </svg>
                    <span>Meja Sirkulasi</span>
                    <span class="nav__badge">6</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.validasi') ? 'is-active' : '' }}"
                   href="{{ route('petugas.validasi') }}"
                   @if(request()->routeIs('petugas.validasi')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="m16 11 2 2 4-4"/>
                    </svg>
                    <span>Validasi &amp; ACC Anggota</span>
                    <span class="nav__badge nav__badge--warn">12</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.transaksi') ? 'is-active' : '' }}"
                   href="{{ route('petugas.transaksi') }}"
                   @if(request()->routeIs('petugas.transaksi')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                        <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                    </svg>
                    <span>Transaksi Shift</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.kas') ? 'is-active' : '' }}"
                   href="{{ route('petugas.kas') }}"
                   @if(request()->routeIs('petugas.kas')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="6" width="18" height="13" rx="2"/>
                        <path d="M3 10h18"/><circle cx="16.5" cy="14.5" r="1"/>
                    </svg>
                    <span>Kas &amp; Denda</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.rak') ? 'is-active' : '' }}"
                   href="{{ route('petugas.rak') }}"
                   @if(request()->routeIs('petugas.rak')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H11v18H5.5A1.5 1.5 0 0 1 4 19.5z"/>
                        <path d="M13 3h5.5A1.5 1.5 0 0 1 20 4.5v15a1.5 1.5 0 0 1-1.5 1.5H13z"/>
                    </svg>
                    <span>Penataan Rak &amp; Stok</span>
                </a>
            </nav>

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
                <div class="sidebar__version">SiPustaka v2.4.0<br>ID: {{ $petugas->id_petugas ?? 'STF-000' }}</div>
            </div>
        </aside>

        <div class="drawer-overlay" data-drawer-close></div>

        <div class="app__main">
            {{-- ══ TOPBAR ══ --}}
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
                        <strong>@yield('breadcrumb', 'Dashboard')</strong>
                    </nav>
                </div>
                <div class="topbar__right">
                    <span class="shift-chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                        Shift Pagi: 07.30&ndash;15.30 WIB
                    </span>
                    <span class="queue-chip" id="topbar-queue">
                        <span class="dot"></span>Antrean <b>6</b>
                    </span>
                    <label class="topbar__search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <span class="visually-hidden">Cari anggota</span>
                        <input type="search" placeholder="Scan barcode / cari NIM…" autocomplete="off">
                    </label>
                    <button type="button" class="icon-btn" aria-label="Notifikasi">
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

            {{-- ══ KONTEN ══ --}}
            <main id="main-content" class="content">
                @yield('content')
            </main>

            {{-- ══ SHORTCUT BAR ══ --}}
            <div class="shortcut-bar" role="toolbar" aria-label="Pintasan keyboard">
                <span class="shortcut-bar__label">Pintasan</span>
                <a href="{{ route('petugas.sirkulasi') }}" class="shortcut-item">Mulai Transaksi <kbd>F2</kbd></a>
                <a href="{{ route('petugas.validasi') }}" class="shortcut-item">Cari Anggota <kbd>F3</kbd></a>
                <a href="{{ route('petugas.transaksi') }}" class="shortcut-item">Riwayat Shift <kbd>F5</kbd></a>
                <a href="{{ route('petugas.kas') }}" class="shortcut-item">Kas &amp; Denda <kbd>F7</kbd></a>
                <a href="{{ route('petugas.rak') }}" class="shortcut-item">Stok Rak <kbd>F9</kbd></a>
            </div>
        </div>
    </div>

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
            if (e.key === 'Escape') closeNav();
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
