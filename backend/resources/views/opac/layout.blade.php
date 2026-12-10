@php($namaPerpustakaan = \App\Support\LibrarySettings::namaPerpustakaan())
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Katalog Buku') — SiPustaka</title>
    <meta name="description" content="@yield('description', 'Katalog daring koleksi perpustakaan kampus. Cari buku, cek ketersediaan, dan temukan lokasi rak tanpa perlu masuk.')">

    <link rel="stylesheet" href="{{ '/css/sipustaka-petugas.css' }}?v=4">
    <link rel="stylesheet" href="{{ '/css/sipustaka-crud.css' }}?v=4">
    <link rel="stylesheet" href="{{ '/css/sipustaka-opac.css' }}?v=4">
</head>
<body class="opac-body">
    <a class="skip-link" href="#opac-content">Lewati ke konten utama</a>

    <header class="opac-header">
        <div class="opac-header__inner">
            <a class="opac-brand" href="{{ route('opac.index') }}" aria-label="SiPustaka — beranda katalog">
                <span class="opac-brand__mark opac-brand__mark--logo" aria-hidden="true"><img src="{{ asset('images/sipustaka-mark.svg') }}" alt=""></span>
                <span class="opac-brand__text">
                    <strong>SiPustaka</strong>
                    <small>Katalog Perpustakaan</small>
                </span>
            </a>

            <nav class="opac-nav" aria-label="Navigasi utama">
                <a href="{{ route('opac.katalog') }}" @class(['is-active' => request()->routeIs('opac.index', 'opac.katalog', 'opac.show')])>Katalog</a>
                <a href="{{ route('opac.katalog', ['ketersediaan' => 'tersedia']) }}">Buku Tersedia</a>
                <a class="opac-nav__login" href="{{ route('login') }}">Masuk Petugas</a>
            </nav>
        </div>
    </header>

    <main id="opac-content" class="opac-main">
        @yield('content')
    </main>

    <footer class="opac-footer">
        <div class="opac-footer__inner">
            <div>
                <strong>{{ $namaPerpustakaan }}</strong>
                <p>Katalog daring koleksi perpustakaan kampus.</p>
            </div>
            <div class="opac-footer__meta">
                <span>Bantuan: {{ \App\Support\LibrarySettings::get('kontak_bantuan', 'Ext. 3120 — Divisi IT') }}</span>
                <span>Zona waktu: {{ \App\Support\LibrarySettings::zonaWaktu() }}</span>
            </div>
        </div>
    </footer>
</body>
</html>
