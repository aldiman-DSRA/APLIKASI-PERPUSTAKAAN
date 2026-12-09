@php
    $petugas = auth('petugas')->user();
    $navFeed = \App\Support\PetugasNavbarFeed::snapshot();
    $tindakanBadge = $tindakanCount ?? $navFeed['tindakan_count'] ?? 0;
    $notifTotal = $navFeed['notif_total'] ?? 0;
    $anggotaMeja = $navFeed['anggota_di_meja'] ?? null;
    $petugasNama = $petugas->nama_petugas ?? 'Petugas';
    $petugasInisial = collect(preg_split('/\s+/', trim($petugasNama)) ?: [])
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'PT';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SiPustaka') — SiPustaka</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ '/css/sipustaka-petugas.css' }}?v=3">
    <link rel="stylesheet" href="{{ '/css/sipustaka-pages.css' }}?v=2">
    @stack('styles')
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app" id="app">

        {{-- ══ SIDEBAR ══ --}}
        <aside class="sidebar" id="sidebar" aria-label="Navigasi petugas">
            <div class="sidebar__head">
                <a class="brand" href="{{ route('petugas.dashboard') }}" aria-label="SiPustaka — beranda petugas">
                    <span class="brand__mark" aria-hidden="true">S</span>
                    <span class="brand__text">
                        <strong>SiPustaka</strong>
                        <small>Portal Petugas</small>
                    </span>
                </a>
                <button type="button" class="sidebar-collapse-btn" data-sidebar-collapse aria-label="Ciutkan atau lebarkan navigasi" aria-expanded="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
            </div>

            <span class="portal-label">Petugas Bertugas</span>

            <div class="staff-card">
                <div class="staff-card__top">
                    <span class="avatar avatar--lg" aria-hidden="true">{{ $petugasInisial }}</span>
                    <div class="staff-card__body">
                        <strong>{{ $petugasNama }}</strong>
                        <span>{{ $petugas->peran ?? 'Petugas' }}</span>
                    </div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
            </div>

            <nav class="nav" aria-label="Menu petugas">
                <span class="nav__label">Menu Utama</span>

                <a class="nav__item {{ request()->routeIs('petugas.dashboard') ? 'is-active' : '' }}"
                   href="{{ route('petugas.dashboard') }}"
                   @if(request()->routeIs('petugas.dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Dashboard</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.sirkulasi') ? 'is-active' : '' }}"
                   href="{{ route('petugas.sirkulasi') }}"
                   @if(request()->routeIs('petugas.sirkulasi')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8"/><path d="M12 16v4"/>
                    </svg>
                    <span>Meja Sirkulasi</span>
                    <span class="nav__badge nav__badge--warn" data-sidebar-notif-badge @if($notifTotal < 1) hidden @endif>{{ $notifTotal }}</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.transaksi') ? 'is-active' : '' }}"
                   href="{{ route('petugas.transaksi') }}"
                   @if(request()->routeIs('petugas.transaksi')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7h13"/><path d="m13 3 4 4-4 4"/>
                        <path d="M20 17H7"/><path d="m11 13-4 4 4 4"/>
                    </svg>
                    <span>Riwayat Transaksi</span>
                </a>

                <a class="nav__item {{ request()->routeIs('petugas.ringkasan') ? 'is-active' : '' }}"
                   href="{{ route('petugas.ringkasan') }}"
                   @if(request()->routeIs('petugas.ringkasan')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 5-6"/>
                    </svg>
                    <span>Ringkasan Lengkap</span>
                </a>
            </nav>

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
                <div class="sidebar__version">ID: {{ $petugas->id_petugas ?? 'STF-000' }}</div>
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
                    <form method="GET" action="{{ route('petugas.sirkulasi') }}" class="topbar__search" role="search" aria-label="Cari anggota cepat">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <input type="search" id="topbar-quick-search" name="q" placeholder="Cari NIM / nama..." autocomplete="off" aria-label="Cari anggota berdasarkan NIM atau nama">
                        <span class="topbar__search-kbd" aria-hidden="true">F3</span>
                    </form>

                    @if($anggotaMeja)
                        <div class="desk-pill" title="Anggota sedang dilayani di Meja Sirkulasi">
                            <a href="{{ $anggotaMeja['url'] }}" class="desk-pill__link">
                                <span class="desk-pill__avatar" aria-hidden="true">{{ $anggotaMeja['inisial'] }}</span>
                                <span class="desk-pill__meta">
                                    <strong>{{ $anggotaMeja['nama_lengkap'] }}</strong>
                                    <small>Di meja &bull; {{ $anggotaMeja['pinjaman_aktif_count'] }} pinjaman</small>
                                </span>
                            </a>
                            <form method="POST" action="{{ route('petugas.sirkulasi.selesai') }}" style="display:inline;">
                                @csrf
                                <button type="submit" class="desk-pill__close" title="Akhiri layanan anggota ini" aria-label="Akhiri layanan {{ $anggotaMeja['nama_lengkap'] }}">&times;</button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('petugas.sirkulasi') }}" class="queue-chip {{ $tindakanBadge > 0 ? 'queue-chip--live' : 'queue-chip--ok' }}" id="topbar-queue">
                            <span class="dot"></span>
                            @if($tindakanBadge > 0)
                                Perlu Tindakan <b>{{ $tindakanBadge }}</b>
                            @else
                                Meja Siap
                            @endif
                        </a>
                    @endif

                    <div class="topbar-pop">
                        <button type="button" class="icon-btn" id="notif-toggle" aria-label="Notifikasi petugas" aria-expanded="false" aria-controls="notif-menu">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/>
                                <path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                            </svg>
                            <span class="notif-dot" id="notif-dot" @if($notifTotal < 1) hidden @endif aria-hidden="true"></span>
                        </button>

                        <div class="popover-menu" id="notif-menu" role="region" aria-label="Ringkasan notifikasi" hidden>
                            <div class="popover-menu__head">
                                <strong>Antrean Hari Ini</strong>
                                <span data-notif-total-label>{{ $notifTotal }} item</span>
                            </div>
                            <ul class="notif-list">
                                <li>
                                    <a class="notif-item" href="{{ route('petugas.sirkulasi') }}#panel-persetujuan">
                                        <div>
                                            <strong>Pengajuan Mobile</strong>
                                            <small>Menunggu ACC petugas</small>
                                        </div>
                                        <span class="notif-item__count {{ ($navFeed['mobile_loan_count'] ?? 0) > 0 ? 'notif-item__count--warn' : '' }}" data-notif-mobile-count>{{ $navFeed['mobile_loan_count'] ?? 0 }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="notif-item" href="{{ route('petugas.sirkulasi') }}#panel-reservasi">
                                        <div>
                                            <strong>Reservasi Siap Diambil</strong>
                                            <small>Menunggu di hold shelf</small>
                                        </div>
                                        <span class="notif-item__count" data-notif-reservasi-count>{{ $navFeed['reservasi_siap_count'] ?? 0 }}</span>
                                    </a>
                                </li>
                                <li>
                                    <a class="notif-item" href="{{ route('petugas.dashboard') }}">
                                        <div>
                                            <strong>Pinjaman Terlambat</strong>
                                            <small>Melewati tanggal jatuh tempo</small>
                                        </div>
                                        <span class="notif-item__count {{ ($navFeed['terlambat_count'] ?? 0) > 0 ? 'notif-item__count--warn' : '' }}" data-notif-terlambat-count>{{ $navFeed['terlambat_count'] ?? 0 }}</span>
                                    </a>
                                </li>
                            </ul>

                            <div class="notif-mobile-preview" data-notif-mobile-wrap @if(empty($navFeed['latest_mobile_loans'])) hidden @endif>
                                <span class="notif-mobile-preview__label">Pengajuan Terbaru</span>
                                <div data-notif-mobile-list>
                                    @foreach (array_slice($navFeed['latest_mobile_loans'] ?? [], 0, 3) as $loanItem)
                                        <a class="notif-mobile-item" href="{{ $loanItem['url'] }}">
                                            <div>
                                                <strong>{{ $loanItem['nama'] }}</strong>
                                                <span>{{ $loanItem['buku'] }}</span>
                                            </div>
                                            <small>{{ $loanItem['durasi_hari'] }}h</small>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <span class="avatar avatar--top" title="{{ $petugasNama }}" aria-label="{{ $petugasNama }}">
                        {{ $petugasInisial }}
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
                <a href="{{ route('petugas.sirkulasi') }}" class="shortcut-item">Meja Sirkulasi <kbd>F2</kbd></a>
                <button type="button" class="shortcut-item" data-focus-search>Cari Anggota <kbd>F3</kbd></button>
                <a href="{{ route('petugas.transaksi') }}" class="shortcut-item">Riwayat Transaksi</a>
            </div>
        </div>
    </div>

    <div class="navbar-toast" id="navbar-toast" role="status" aria-live="polite">
        <span class="navbar-toast__dot" aria-hidden="true"></span>
        <span id="navbar-toast-text">Pengajuan pinjam baru masuk dari aplikasi mobile.</span>
        <a href="{{ route('petugas.sirkulasi') }}#panel-persetujuan" class="navbar-toast__link">Proses</a>
    </div>

    <script>
    (function () {
        var app         = document.getElementById('app');
        var toggle      = document.querySelector('[data-nav-toggle]');
        var collapseBtn = document.querySelector('[data-sidebar-collapse]');
        var overlay     = document.querySelector('[data-drawer-close]');
        var notifToggle = document.getElementById('notif-toggle');
        var notifMenu   = document.getElementById('notif-menu');
        var focusBtns   = document.querySelectorAll('[data-focus-search]');

        function closeNav() {
            app.classList.remove('is-nav-open');
            if (toggle) toggle.setAttribute('aria-expanded', 'false');
        }

        function closeNotif() {
            if (!notifMenu || !notifToggle) return;
            notifMenu.hidden = true;
            notifToggle.setAttribute('aria-expanded', 'false');
        }

        function focusSearch() {
            var deskInput = document.getElementById('sirkulasi-scan-q') || document.getElementById('topbar-quick-search');
            if (deskInput) {
                deskInput.focus();
                deskInput.select();
            }
        }

        try {
            if (localStorage.getItem('sipustaka.sidebar.collapsed') === '1') {
                app.classList.add('is-sidebar-collapsed');
                if (collapseBtn) collapseBtn.setAttribute('aria-expanded', 'false');
            }
        } catch (e) {}

        if (collapseBtn) {
            collapseBtn.addEventListener('click', function () {
                var collapsed = app.classList.toggle('is-sidebar-collapsed');
                collapseBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
                try {
                    localStorage.setItem('sipustaka.sidebar.collapsed', collapsed ? '1' : '0');
                } catch (e) {}
            });
        }

        if (toggle) {
            toggle.addEventListener('click', function () {
                var open = app.classList.toggle('is-nav-open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        }

        if (overlay) overlay.addEventListener('click', closeNav);

        if (notifToggle && notifMenu) {
            notifToggle.addEventListener('click', function (e) {
                e.stopPropagation();
                var willOpen = notifMenu.hidden;
                notifMenu.hidden = !willOpen;
                notifToggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });

            document.addEventListener('click', function (e) {
                if (!notifMenu.hidden && !notifMenu.contains(e.target) && !notifToggle.contains(e.target)) {
                    closeNotif();
                }
            });
        }

        focusBtns.forEach(function (btn) {
            btn.addEventListener('click', focusSearch);
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeNav();
                closeNotif();
            } else if (e.key === 'F2') {
                e.preventDefault();
                window.location.href = @json(route('petugas.sirkulasi'));
            } else if (e.key === 'F3') {
                e.preventDefault();
                focusSearch();
            }
        });

        // Sinkronisasi notifikasi navbar petugas secara berkala
        var feedUrl = @json(route('petugas.navbar-feed'));
        var lastMobileCount = {{ (int) ($navFeed['mobile_loan_count'] ?? 0) }};
        var toastTimer = null;

        function showToast(text) {
            var toast = document.getElementById('navbar-toast');
            var toastText = document.getElementById('navbar-toast-text');
            if (!toast || !toastText) return;
            toastText.textContent = text;
            toast.classList.add('is-visible');
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(function () {
                toast.classList.remove('is-visible');
            }, 6000);
        }

        function applyFeed(data) {
            if (!data || typeof data !== 'object') return;
            var total = Number(data.notif_total || 0);
            var tindakan = Number(data.tindakan_count || 0);
            var mobile = Number(data.mobile_loan_count || 0);
            var reservasi = Number(data.reservasi_siap_count || 0);
            var terlambat = Number(data.terlambat_count || 0);

            var badge = document.querySelector('[data-sidebar-notif-badge]');
            if (badge) {
                badge.textContent = String(total);
                badge.hidden = total < 1;
            }

            var dot = document.getElementById('notif-dot');
            if (dot) dot.hidden = total < 1;

            var totalLabel = document.querySelector('[data-notif-total-label]');
            if (totalLabel) totalLabel.textContent = total + ' item';

            var mobileEl = document.querySelector('[data-notif-mobile-count]');
            if (mobileEl) {
                mobileEl.textContent = String(mobile);
                mobileEl.classList.toggle('notif-item__count--warn', mobile > 0);
            }

            var resEl = document.querySelector('[data-notif-reservasi-count]');
            if (resEl) resEl.textContent = String(reservasi);

            var lateEl = document.querySelector('[data-notif-terlambat-count]');
            if (lateEl) {
                lateEl.textContent = String(terlambat);
                lateEl.classList.toggle('notif-item__count--warn', terlambat > 0);
            }

            var queueChip = document.getElementById('topbar-queue');
            if (queueChip) {
                queueChip.className = 'queue-chip ' + (tindakan > 0 ? 'queue-chip--live' : 'queue-chip--ok');
                queueChip.textContent = '';
                var d = document.createElement('span');
                d.className = 'dot';
                queueChip.appendChild(d);
                if (tindakan > 0) {
                    queueChip.appendChild(document.createTextNode('Perlu Tindakan '));
                    var b = document.createElement('b');
                    b.textContent = String(tindakan);
                    queueChip.appendChild(b);
                } else {
                    queueChip.appendChild(document.createTextNode('Meja Siap'));
                }
            }

            var wrap = document.querySelector('[data-notif-mobile-wrap]');
            var list = document.querySelector('[data-notif-mobile-list]');
            var loans = Array.isArray(data.latest_mobile_loans) ? data.latest_mobile_loans.slice(0, 3) : [];
            if (wrap && list) {
                list.textContent = '';
                loans.forEach(function (item) {
                    var link = document.createElement('a');
                    link.className = 'notif-mobile-item';
                    link.href = item.url || '#';
                    var left = document.createElement('div');
                    var strong = document.createElement('strong');
                    strong.textContent = item.nama || 'Pemustaka';
                    var span = document.createElement('span');
                    span.textContent = item.buku || '-';
                    left.appendChild(strong);
                    left.appendChild(span);
                    var small = document.createElement('small');
                    small.textContent = String(item.durasi_hari || 7) + 'h';
                    link.appendChild(left);
                    link.appendChild(small);
                    list.appendChild(link);
                });
                wrap.hidden = loans.length === 0;
            }

            if (mobile > lastMobileCount) {
                showToast('Ada ' + mobile + ' pengajuan pinjam dari aplikasi mobile.');
            }
            lastMobileCount = mobile;
        }

        function pollFeed() {
            if (document.hidden) return;
            fetch(feedUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(applyFeed)
                .catch(function () {});
        }

        setInterval(pollFeed, 15000);
        window.addEventListener('focus', pollFeed);
    })();
    </script>
    @stack('scripts')
</body>
</html>
