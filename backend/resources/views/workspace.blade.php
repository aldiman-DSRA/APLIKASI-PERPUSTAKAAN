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
    <link rel="stylesheet" href="{{ asset('css/sipustaka-petugas.css') }}?v=1">
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <div class="app">
        <aside class="sidebar" id="sidebar" aria-label="Navigasi petugas">
            <a class="brand" href="{{ url('/') }}" aria-label="SiPustaka — beranda">
                <span class="brand__mark" aria-hidden="true">S</span>
                <span class="brand__text">
                    <strong>SiPustaka</strong>
                    <small>Sistem Perpustakaan Terpadu</small>
                </span>
            </a>

            <span class="portal-label">Portal Staf &amp; Sirkulasi</span>

            <div class="staff-card">
                <div class="staff-card__top">
                    <span class="avatar avatar--lg" aria-hidden="true">TW</span>
                    <div class="staff-card__body">
                        <strong>Tri Wardani, S.Hum.</strong>
                        <span>Staf Sirkulasi Utama</span>
                    </div>
                    <span class="status status--ok"><span class="dot"></span>Aktif</span>
                </div>
                <div class="staff-card__meta">
                    <span class="dot"></span>
                    Petugas Aktif Bertugas
                </div>
                <div class="staff-card__desk">Meja Sirkulasi A-02</div>
            </div>

            <nav class="nav" aria-label="Menu petugas">
                <span class="nav__label">Menu Petugas</span>
                <a class="nav__item is-active" href="#main-content" aria-current="page">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"></rect><rect x="14" y="3" width="7" height="7" rx="1.5"></rect><rect x="3" y="14" width="7" height="7" rx="1.5"></rect><rect x="14" y="14" width="7" height="7" rx="1.5"></rect></svg>
                    <span>Dashboard Meja Kerja</span>
                </a>
                <a class="nav__item" href="#antrean">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"></rect><path d="M8 20h8"></path><path d="M12 16v4"></path></svg>
                    <span>Meja Sirkulasi</span>
                    <span class="nav__badge">6</span>
                </a>
                <a class="nav__item" href="#validasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="m16 11 2 2 4-4"></path></svg>
                    <span>Validasi &amp; ACC Anggota</span>
                    <span class="nav__badge nav__badge--warn">12</span>
                </a>
                <a class="nav__item" href="#antrean">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h13"></path><path d="m13 3 4 4-4 4"></path><path d="M20 17H7"></path><path d="m11 13-4 4 4 4"></path></svg>
                    <span>Transaksi Shift</span>
                </a>
                <a class="nav__item" href="#kas">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="6" width="18" height="13" rx="2"></rect><path d="M3 10h18"></path><circle cx="16.5" cy="14.5" r="1"></circle></svg>
                    <span>Kas &amp; Denda</span>
                </a>
                <a class="nav__item" href="#rak">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4.5A1.5 1.5 0 0 1 5.5 3H11v18H5.5A1.5 1.5 0 0 1 4 19.5z"></path><path d="M13 3h5.5A1.5 1.5 0 0 1 20 4.5v15a1.5 1.5 0 0 1-1.5 1.5H13z"></path></svg>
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5"></path><path d="M21 12H9"></path></svg>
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

        <div class="app__main">
            <header class="topbar">
                <div class="topbar__left">
                    <button type="button" class="icon-btn menu-toggle" data-nav-toggle aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="sidebar">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"></path><path d="M4 12h16"></path><path d="M4 17h16"></path></svg>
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
                        Shift Pagi: 07.30&ndash;15.30 WIB
                    </span>
                    <span class="queue-chip"><span class="dot"></span>Antrean Sirkulasi <b>4</b></span>

                    <label class="topbar__search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                        <span class="visually-hidden">Cari anggota atau pindai barcode</span>
                        <input type="search" placeholder="Scan barcode / cari NIM..." autocomplete="off">
                    </label>

                    <button type="button" class="icon-btn" aria-label="Notifikasi, 3 belum dibaca">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.7 21a2 2 0 0 1-3.4 0"></path></svg>
                        <span class="notif-dot" aria-hidden="true"></span>
                    </button>

                    <span class="avatar avatar--top" aria-label="Tri Wardani">TW</span>
                </div>
            </header>

            <main id="main-content" class="content">
                <section class="page-head" aria-labelledby="page-title">
                    <div>
                        <span class="eyebrow">Dashboard Meja Kerja</span>
                        <h1 id="page-title">Meja Sirkulasi A-02</h1>
                        <p class="page-sub">
                            08.00 &ndash; 16.00 WIB
                            <span class="page-sub__sep">&bull;</span>
                            <span class="status-inline"><span class="dot"></span>RFID &amp; Barcode Siap</span>
                        </p>
                    </div>

                    <div class="page-actions">
                        <button type="button" class="btn btn--secondary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                            Cari Anggota
                            <kbd>F3</kbd>
                        </button>
                        <button type="button" class="btn btn--primary">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h5v14H4z"></path><path d="M15 5h5v14h-5z"></path><path d="M4 12h16"></path></svg>
                            Mulai Transaksi
                            <kbd>F2</kbd>
                        </button>
                    </div>
                </section>

                <section class="kpi-grid" aria-label="Ringkasan meja kerja">
                    <article class="kpi" id="antrean">
                        <div class="kpi__head">
                            <span class="kpi__label">Antrean Meja</span>
                            <span class="kpi__icon kpi__icon--primary" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            </span>
                        </div>
                        <div class="kpi__value">6 <small>pemustaka</small></div>
                        <div class="kpi__meta">Rata-rata 1.8 mnt</div>
                    </article>

                    <article class="kpi">
                        <div class="kpi__head">
                            <span class="kpi__label">Transaksi Shift</span>
                            <span class="kpi__icon kpi__icon--info" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h13"></path><path d="m13 3 4 4-4 4"></path><path d="M20 17H7"></path><path d="m11 13-4 4 4 4"></path></svg>
                            </span>
                        </div>
                        <div class="kpi__value">84 <small>buku</small></div>
                        <div class="kpi__meta">52 Pinjam &bull; 32 Kembali</div>
                    </article>

                    <article class="kpi" id="validasi">
                        <div class="kpi__head">
                            <span class="kpi__label">Menunggu ACC</span>
                            <span class="kpi__icon kpi__icon--purple" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="m16 11 2 2 4-4"></path></svg>
                            </span>
                        </div>
                        <div class="kpi__value">12 <small>pemohon</small></div>
                        <div class="kpi__meta kpi__meta--warn">Perlu verifikasi</div>
                    </article>

                    <article class="kpi" id="kas">
                        <div class="kpi__head">
                            <span class="kpi__label">Kas &amp; Denda</span>
                            <span class="kpi__icon kpi__icon--accent" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="6" width="18" height="13" rx="2"></rect><path d="M3 10h18"></path><circle cx="16.5" cy="14.5" r="1"></circle></svg>
                            </span>
                        </div>
                        <div class="kpi__value">Rp 245rb</div>
                        <div class="kpi__meta">QRIS 180k &bull; Tunai 65k</div>
                    </article>
                </section>

                <div class="dashboard-grid">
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
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="4" width="4" height="16"></rect><rect x="10" y="4" width="2" height="16"></rect><rect x="14" y="4" width="4" height="16"></rect><rect x="20" y="4" width="1.5" height="16"></rect></svg>
                                <span class="visually-hidden">Pindai barcode atau cari NIM</span>
                                <input type="search" placeholder="Scan barcode / cari NIM..." autocomplete="off">
                            </label>
                            <span class="queue-tools__hint">Antrean diperbarui otomatis</span>
                        </div>

                        <div class="validation-strip">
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

                        <div class="table-wrap">
                            <table class="data-table">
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
                                    <tr>
                                        <td class="cell-no">01</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">AL</span>
                                                <div>
                                                    <strong>Anindya Larasati</strong>
                                                    <span>220810201048 &bull; FISIP</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Pinjam 2 Buku</span></td>
                                        <td class="cell-time">09.42 WIB</td>
                                        <td><span class="status status--info"><span class="dot"></span>Dipanggil</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                            <button type="button" class="btn btn--xs btn--soft">Layani</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="cell-no">02</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">KW</span>
                                                <div>
                                                    <strong>Kadek Wisnu Aditya</strong>
                                                    <span>242010204011 &bull; S2 Manajemen</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Ambil Reservasi</span></td>
                                        <td class="cell-time">09.44 WIB</td>
                                        <td><span class="status status--info"><span class="dot"></span>Dipanggil</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--ghost">Tolak</button>
                                            <button type="button" class="btn btn--xs btn--soft">Layani</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="cell-no">03</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">FM</span>
                                                <div>
                                                    <strong>Farhan Maulana, M.Kom.</strong>
                                                    <span>0014088201 &bull; P. Biologi</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Kembali 1 Buku</span></td>
                                        <td class="cell-time">09.44 WIB</td>
                                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="cell-no">04</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">RI</span>
                                                <div>
                                                    <strong>Dr. Ratna Indrayani</strong>
                                                    <span>198804152019 &bull; Dosen Fasilkom</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Pinjam 3 Buku</span></td>
                                        <td class="cell-time">Tunggu 2.0 mnt</td>
                                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="cell-no">05</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">BW</span>
                                                <div>
                                                    <strong>Bagas Wicaksono</strong>
                                                    <span>210510103012 &bull; T. Elektro</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Ambil Reservasi</span></td>
                                        <td class="cell-time">09.47 WIB</td>
                                        <td><span class="status status--purple"><span class="dot"></span>Baru Hadir</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="cell-no">06</td>
                                        <td>
                                            <div class="person">
                                                <span class="avatar avatar--row" aria-hidden="true">RA</span>
                                                <div>
                                                    <strong>Rizka Amanda</strong>
                                                    <span>230910102077 &bull; FIB</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td><span class="service">Kembali 1 Buku</span></td>
                                        <td class="cell-time">09.49 WIB</td>
                                        <td><span class="status status--warn"><span class="dot"></span>Menunggu</span></td>
                                        <td class="cell-actions">
                                            <button type="button" class="btn btn--xs btn--soft">Panggil</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="panel__foot">
                            <span class="status-inline"><span class="dot"></span>RFID Tray Meja A-02: Aktif Siap Pindai</span>
                            <div class="panel__links">
                                <a href="#validasi">Semua Pengajuan ACC (12) &rarr;</a>
                                <a href="#antrean">Lihat Antrean Penuh (6) &rarr;</a>
                            </div>
                        </div>
                    </section>

                    <div class="side-stack">
                        <section class="panel hold-panel" aria-labelledby="hold-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="hold-title">Buku Siap Diambil di Meja</h2>
                                    <p>Hold Shelf &bull; Batas 15.30 WIB</p>
                                </div>
                                <span class="tag tag--warn">Hold Shelf</span>
                            </div>

                            <ul class="hold-list">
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

                        <section class="panel damage-panel" aria-labelledby="damage-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="damage-title">Buku Rusak / Restorasi</h2>
                                    <p>Pemeriksaan fisik selesai</p>
                                </div>
                                <span class="tag tag--danger">2 Item</span>
                            </div>

                            <ul class="damage-list">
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

                        <section class="panel device-panel" aria-labelledby="device-title">
                            <div class="panel__head">
                                <div>
                                    <h2 id="device-title">Status Perangkat</h2>
                                    <p>Meja Sirkulasi A-02</p>
                                </div>
                            </div>

                            <ul class="device-list">
                                <li>
                                    <span class="device-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M5 8a14 14 0 0 1 14 0"></path><path d="M8 12a9 9 0 0 1 8 0"></path><path d="M11 16a4 4 0 0 1 2 0"></path><circle cx="12" cy="19" r="1"></circle></svg>
                                    </span>
                                    <div>
                                        <strong>Koneksi RFID</strong>
                                        <span>Reader meja A-02</span>
                                    </div>
                                    <span class="status status--ok"><span class="dot"></span>Terhubung</span>
                                </li>
                                <li>
                                    <span class="device-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M7 8V4h10v4"></path><rect x="4" y="8" width="16" height="8" rx="2"></rect><path d="M7 16h10v4H7z"></path></svg>
                                    </span>
                                    <div>
                                        <strong>Printer Resi Thermal</strong>
                                        <span>Resi transaksi</span>
                                    </div>
                                    <span class="status status--ok"><span class="dot"></span>Siap</span>
                                </li>
                            </ul>
                        </section>
                    </div>
                </div>

                <footer class="page-foot">
                    <span>SiPustaka v2.4.0 &bull; ID: STF-0482</span>
                    <span>Shift Pagi: 07.30 &ndash; 15.30 WIB</span>
                </footer>
            </main>
        </div>
    </div>

    <script>
        (function () {
            var app = document.querySelector('.app');
            var toggle = document.querySelector('[data-nav-toggle]');
            var overlay = document.querySelector('[data-drawer-close]');

            function closeNav() {
                app.classList.remove('is-nav-open');
                if (toggle) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            }

            if (toggle) {
                toggle.addEventListener('click', function () {
                    var open = app.classList.toggle('is-nav-open');
                    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
                });
            }

            if (overlay) {
                overlay.addEventListener('click', closeNav);
            }

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape') {
                    closeNav();
                }
            });
        })();
    </script>
</body>
</html>
