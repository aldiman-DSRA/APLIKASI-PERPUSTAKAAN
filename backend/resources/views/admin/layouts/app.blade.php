@php
    $admin = auth('petugas')->user();
    $adminInisial = collect(preg_split('/\s+/', trim($admin?->nama_petugas ?? 'Admin')) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($w) => strtoupper(substr($w, 0, 1)))
        ->join('') ?: 'AD';
    $dbDriverName = match (\Illuminate\Support\Facades\DB::connection()->getDriverName()) {
        'mysql' => 'MySQL',
        'mariadb' => 'MariaDB',
        'sqlite' => 'SQLite',
        'pgsql' => 'PostgreSQL',
        default => strtoupper(\Illuminate\Support\Facades\DB::connection()->getDriverName()),
    };
    $nodeIdSetting = \App\Support\LibrarySettings::nodeId();
    $zonaWaktuSetting = \App\Support\LibrarySettings::zonaWaktu();
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard Admin') — SiPustaka</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ '/css/sipustaka-petugas.css' }}?v=1">
    <link rel="stylesheet" href="{{ '/css/sipustaka-admin.css' }}?v=2">
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app" id="app">
        <aside class="sidebar admin-sidebar" id="sidebar" aria-label="Navigasi admin">
            <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="SiPustaka — beranda admin">
                <span class="brand__mark" aria-hidden="true">S</span>
                <span class="brand__text">
                    <strong>SiPustaka</strong>
                    <small>Sistem Perpustakaan Terpadu</small>
                </span>
            </a>

            <span class="portal-label">Portal Sistem</span>

            <div class="staff-card admin-staff-card">
                <div class="staff-card__top">
                    <span class="avatar avatar--lg" aria-hidden="true">{{ $adminInisial }}</span>
                    <div class="staff-card__body">
                        <strong>{{ $admin?->nama_petugas ?? 'Administrator' }}</strong>
                        <span>{{ $admin?->peran ?? 'Admin' }}</span>
                    </div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
                <div class="admin-staff-meta">
                    <span>ID. {{ $admin?->id_petugas ?? '-' }}</span>
                    <span class="admin-staff-meta__sep">•</span>
                    <span>{{ $admin?->username ?? 'admin' }}</span>
                </div>
                <div class="admin-node">Node ID: {{ $nodeIdSetting }}</div>
            </div>

            <nav class="nav" aria-label="Menu admin">
                <span class="nav__label">Menu Admin</span>

                <a class="nav__item {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}"
                   href="{{ route('admin.dashboard') }}"
                   @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.pengajuan') ? 'is-active' : '' }}"
                   href="{{ route('admin.pengajuan') }}"
                   @if(request()->routeIs('admin.pengajuan')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="m16 11 2 2 4-4"/>
                    </svg>
                    <span>Pengajuan Anggota</span>
                    @if(($pendingAnggotaCount ?? 0) > 0)<span class="nav__badge nav__badge--warn">{{ $pendingAnggotaCount }}</span>@endif
                </a>

                <a class="nav__item {{ request()->routeIs('admin.buku.*') ? 'is-active' : '' }}"
                   href="{{ route('admin.buku.index') }}"
                   @if(request()->routeIs('admin.buku.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H11v18H5.5A1.5 1.5 0 0 1 4 19.5z"/>
                        <path d="M13 3h5.5A1.5 1.5 0 0 1 20 4.5v15a1.5 1.5 0 0 1-1.5 1.5H13z"/>
                    </svg>
                    <span>Data Buku</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.anggota.*') ? 'is-active' : '' }}"
                   href="{{ route('admin.anggota.index') }}"
                   @if(request()->routeIs('admin.anggota.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
                    </svg>
                    <span>Data Anggota</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.master.*') ? 'is-active' : '' }}"
                   href="{{ route('admin.master.kategori.index') }}"
                   @if(request()->routeIs('admin.master.*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/>
                        <path d="M4 11v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/>
                    </svg>
                    <span>Master Data</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.akun*') ? 'is-active' : '' }}"
                   href="{{ route('admin.akun') }}"
                   @if(request()->routeIs('admin.akun*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>
                    </svg>
                    <span>Akun &amp; Hak Akses</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.pengaturan') ? 'is-active' : '' }}"
                   href="{{ route('admin.pengaturan') }}"
                   @if(request()->routeIs('admin.pengaturan')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="3"/>
                        <path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.9.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.9.3 1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>
                    </svg>
                    <span>Pengaturan Sistem</span>
                </a>

                <a class="nav__item {{ request()->routeIs('admin.laporan') ? 'is-active' : '' }}"
                   href="{{ route('admin.laporan') }}"
                   @if(request()->routeIs('admin.laporan')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <path d="m7 10 5 5 5-5"/><path d="M12 15V3"/>
                    </svg>
                    <span>Laporan &amp; Backup</span>
                </a>
            </nav>

            <div class="sidebar__foot">
                <div class="secondary-staff">
                    <span class="avatar avatar--sm" aria-hidden="true">IT</span>
                    <div class="secondary-staff__body">
                        <strong>Divisi Teknologi Informasi</strong>
                        <span>{{ $zonaWaktuSetting }} • {{ $dbDriverName }}</span>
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
                <div class="sidebar__version">SiPustaka v2.4.0<br>Node: {{ $nodeIdSetting }}</div>
            </div>
        </aside>

        <div class="drawer-overlay" data-drawer-close></div>

        <div class="app__main">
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
                        <span>Admin</span>
                        <span class="breadcrumb__sep">/</span>
                        <strong>@yield('breadcrumb', 'Portal Sistem')</strong>
                    </nav>
                </div>
                <div class="topbar__right">
                    <span class="shift-chip admin-env-chip">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>
                        </svg>
                        {{ $zonaWaktuSetting }} • {{ $dbDriverName }}
                    </span>
                    <label class="topbar__search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <span class="visually-hidden">Cari menu atau data</span>
                        <input type="search" placeholder="Cari menu atau data..." autocomplete="off">
                    </label>
                    <button type="button" class="icon-btn" aria-label="Notifikasi">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                            <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                        </svg>
                        <span class="notif-dot" aria-hidden="true"></span>
                    </button>
                    <span class="avatar avatar--top" aria-label="{{ $admin?->nama_petugas ?? 'Administrator' }}">{{ $adminInisial }}</span>
                </div>
            </header>

            <main id="main-content" class="content">
                @yield('content')
            </main>

            <div class="shortcut-bar" role="toolbar" aria-label="Pintasan admin">
                <span class="shortcut-bar__label">Pintasan</span>
                <a href="{{ route('admin.laporan') }}" class="shortcut-item">Backup Database <kbd>F2</kbd></a>
                <a href="{{ route('admin.pengajuan') }}" class="shortcut-item">Tinjau Pengajuan <kbd>F3</kbd></a>
                <a href="{{ route('admin.pengaturan') }}" class="shortcut-item">Pengaturan <kbd>F4</kbd></a>
                <a href="{{ route('admin.laporan') }}" class="shortcut-item">Log Audit <kbd>F5</kbd></a>
                <a href="{{ route('petugas.dashboard') }}" class="shortcut-item">Portal Petugas <kbd>F9</kbd></a>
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
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeNav();
        });
    })();
    </script>
    @stack('scripts')
</body>
</html>
