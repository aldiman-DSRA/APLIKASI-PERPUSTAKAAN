<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Portal login petugas dan admin SiPustaka — Sistem Perpustakaan Terpadu.">
    <title>Masuk SiPustaka — Portal Petugas &amp; Admin</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=poppins:400,500,600,700" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipustaka-auth.css') }}?v=5">
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    <header class="topbar">
        <div class="container topbar__main">
            <a class="brand" href="{{ url('/') }}" aria-label="SiPustaka — beranda">
                <span class="brand__mark" aria-hidden="true">S</span>
                <span class="brand__text">
                    <strong>SiPustaka</strong>
                    <small>Sistem Perpustakaan Terpadu</small>
                </span>
            </a>

            <div class="topbar__server">
                <span class="server-title">Server Utama S1 &amp; Pascasarjana</span>
                <span class="server-sub">Portal operasional &amp; manajemen sistem perpustakaan terpadu</span>
            </div>

            <div class="badges" aria-label="Status sistem">
                <span class="badge">V4.8 LTS</span>
                <span class="badge"><span class="dot"></span>PostgreSQL / MySQL <b>Active</b></span>
                <span class="badge">BCrypt 256-bit</span>
                <span class="badge"><span class="dot"></span>SIAKAD Sync Real-Time</span>
            </div>
        </div>

        <div class="topbar__strip">
            <div class="container topbar__strip-inner">
                <span class="chip">Akses Internal Pegawai</span>
                <span class="strip-label">Integrasi Arsitektur ERD SiPustaka</span>
                <div class="strip-right">
                    <span>Protokol Keamanan: ISO 27001</span>
                    <span class="online"><span class="dot"></span>ONLINE</span>
                    <span>Latensi: 14ms</span>
                    <span>Enkripsi TLS 1.3 Aktif</span>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" class="wrap">
        <section class="hero" aria-label="Portal login petugas dan admin">
            <div class="hero__intro">
                <span class="eyebrow">Portal Khusus Petugas &amp; Admin</span>
                <h1>Satu sistem terpadu untuk pelayanan &amp; tata kelola perpustakaan</h1>
                <p class="lead">
                    Otentikasi kredensial pegawai internal perpustakaan kampus
                    <span class="muted">(bukan untuk mahasiswa/dosen umum)</span>
                </p>

                <div class="notice" role="note">
                    <span class="notice__icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 9v4"></path>
                            <path d="M12 17h.01"></path>
                            <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
                        </svg>
                    </span>
                    <div>
                        <strong>Akses terbatas</strong>
                        <p>Hanya staf resmi perpustakaan dan administrator sistem yang memiliki hak otentikasi di portal ini.</p>
                    </div>
                </div>

                <p class="desc">
                    Lingkungan kerja khusus staf operasional dan administrator IT. Akses kontrol terisolasi
                    untuk penanganan transaksi <b>SIRKULASI</b> harian, kurasi katalog, serta audit integritas
                    basis data perpustakaan.
                </p>

                <span class="roles__label">Peran penugasan (entitas petugas)</span>
                <div class="role-grid">
                    <div class="role">
                        <span class="role__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 9a8 8 0 0 1 13.5-3.5L20 8"></path>
                                <path d="M20 4v4h-4"></path>
                                <path d="M20 15a8 8 0 0 1-13.5 3.5L4 16"></path>
                                <path d="M4 20v-4h4"></path>
                            </svg>
                        </span>
                        <b>Petugas Sirkulasi</b>
                        <small>Otoritas transaksi sirkulasi harian, validasi KTM, cek denda, dan inventaris rak buku.</small>
                    </div>
                    <div class="role">
                        <span class="role__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="13" rx="2"></rect>
                                <path d="M8 21h8"></path>
                                <path d="M12 17v4"></path>
                            </svg>
                        </span>
                        <b>Admin Sistem (IT)</b>
                        <small>Pemantauan stasiun kerja, jadwal shift harian, dan informasi koordinasi staf.</small>
                    </div>
                    <div class="role">
                        <span class="role__icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 13a8 8 0 0 1 16 0"></path>
                                <path d="M4 13v4a2 2 0 0 0 2 2h2v-6H6a2 2 0 0 0-2 2z"></path>
                                <path d="M20 13v4a2 2 0 0 1-2 2h-2v-6h2a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </span>
                        <b>Petugas Meja</b>
                        <small>Sirkulasi aktif dan layanan meja bantuan anggota perpustakaan.</small>
                    </div>
                </div>
            </div>

            <div class="hero__login">
                <div class="login-card">
                    <span class="login-card__eyebrow">Otentikasi Kredensial Pegawai</span>
                    <h2>Masuk ke Workspace Sirkulasi</h2>
                    <p class="login-card__sub">Gunakan NIP dan kata sandi dinas yang terdaftar pada sistem.</p>

                    @if (session('status'))
                        <div class="alert alert--ok" role="status">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 6 9 17l-5-5"></path>
                            </svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert--error" role="alert">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 9v4"></path>
                                <path d="M12 17h.01"></path>
                                <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
                            </svg>
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}">
                        @csrf

                        <div class="form-field @error('username') has-error @enderror">
                            <label for="username">Nomor Induk Pegawai (NIP) / Username</label>
                            <div class="input">
                                <span class="input__icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="5" width="18" height="14" rx="2"></rect>
                                        <path d="M7 9h4"></path>
                                        <path d="M7 13h8"></path>
                                    </svg>
                                </span>
                                <input
                                    id="username"
                                    name="username"
                                    type="text"
                                    value="{{ old('username') }}"
                                    placeholder="19880412201201"
                                    autocomplete="username"
                                    maxlength="30"
                                    required
                                    autofocus
                                    @if ($errors->has('username')) aria-invalid="true" aria-describedby="username-error" @else aria-invalid="false" @endif
                                >
                            </div>
                            @error('username')
                                <p class="field-error" id="username-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="form-field @error('password') has-error @enderror">
                            <label for="password">Kata Sandi Terdaftar</label>
                            <div class="input">
                                <span class="input__icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="4" y="10" width="16" height="10" rx="2"></rect>
                                        <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                                    </svg>
                                </span>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    placeholder="Masukkan kata sandi dinas"
                                    autocomplete="current-password"
                                    required
                                    @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @else aria-invalid="false" @endif
                                >
                                <button type="button" class="input__toggle" data-password-toggle aria-label="Tampilkan kata sandi" aria-pressed="false">Lihat</button>
                            </div>
                            @error('password')
                                <p class="field-error" id="password-error">{{ $message }}</p>
                            @enderror
                        </div>

                        <p class="help">Lupa NIP / kredensial dinas? Hubungi Divisi IT &amp; Kepegawaian Perpustakaan <b>Ext. 3120</b>.</p>

                        <label class="remember" for="remember">
                            <input type="checkbox" id="remember" name="remember" value="1" @checked(old('remember'))>
                            <span>Ingat sesi terautentikasi di stasiun kerja ini (8 jam kerja shift)</span>
                        </label>

                        <button type="submit" class="btn-primary">
                            <span>Masuk ke Workspace Sirkulasi</span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 12h14"></path>
                                <path d="m12 5 7 7-7 7"></path>
                            </svg>
                        </button>

                        <p class="login-card__meta">Dilindungi BCrypt 256-bit &bull; TLS 1.3 &bull; ISO 27001</p>
                    </form>

                    @if (app()->environment(['local', 'development']))
                        <div class="demo-hint">Demo lokal: <b>admin/admin12345</b>, <b>petugas/petugas12345</b>, <b>kepala/kepala12345</b>.</div>
                    @endif
                </div>

                <div class="login-foot">
                    <span>Petugas PIC: <b>Sdr. Dimas</b> (NIP 1992&hellip;)</span>
                    <span class="ok"><span class="dot"></span>Terverifikasi</span>
                    <span>Koordinator: <b>Ibu Rahmawati, S.Sos.</b></span>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container footer__inner">
            <div class="footer__brand">
                <b>SiPustaka</b> &mdash; Server Utama S1 &amp; Pascasarjana
                <small>Portal Operasional &amp; Manajemen Sistem Perpustakaan Terpadu</small>
            </div>
            <div class="footer__meta">
                Protokol Keamanan: ISO 27001<br>
                Latensi: 14ms &bull; Enkripsi TLS 1.3 Aktif &bull; Host: 10.20.1.15
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var toggle = document.querySelector('[data-password-toggle]');
            var input = document.getElementById('password');

            if (toggle && input) {
                toggle.addEventListener('click', function () {
                    var shown = input.type === 'text';
                    input.type = shown ? 'password' : 'text';
                    toggle.textContent = shown ? 'Lihat' : 'Sembunyikan';
                    toggle.setAttribute('aria-label', shown ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
                    toggle.setAttribute('aria-pressed', shown ? 'false' : 'true');
                });
            }

            var invalid = document.querySelector('[aria-invalid="true"]');
            if (invalid) {
                invalid.focus();
            }
        })();
    </script>
</body>
</html>
