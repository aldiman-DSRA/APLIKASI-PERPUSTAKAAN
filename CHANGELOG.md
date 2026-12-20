# Changelog

Semua perubahan penting dicatat di sini. Format mengikuti prinsip
[Keep a Changelog](https://keepachangelog.com/id/1.1.0/).

## [Unreleased]

### Added
- CI GitHub Actions untuk backend (`artisan test`, Pint) dan mobile (`flutter analyze`, `flutter test`).
- `TRUSTED_PROXIES` untuk membatasi header `X-Forwarded-*` dari proxy tepercaya.
- `CORS_ALLOWED_ORIGINS` untuk membatasi origin API.
- `SANCTUM_TOKEN_EXPIRATION_MINUTES` (default 30 hari) untuk masa berlaku token mobile.
- `flutter_secure_storage` sebagai penyimpanan token autentikasi.
- Test regresi keamanan: proxy/CORS, expiry token, dan `X-Forwarded-For` palsu.

### Changed
- `trustProxies('*')` di produksi diganti daftar IP/CIDR yang dapat dikonfigurasi.
- CORS tidak lagi mengizinkan semua origin/method/header.
- Dokumentasi BI dashboard diperbarui status implementasinya.
- Petunjuk development mobile diperbarui: default HTTPS produksi + `--dart-define` untuk lokal.

## [1.0.1] - 2026-12-17

### Added
- Cover buku asli ditampilkan di aplikasi mobile.
- Seeder demo 90 akun dan 90 peminjaman.

## [1.0.0] - 2026-12-13

### Added
- OPAC publik, dashboard Petugas/Admin/Kepala, API mobile (Sanctum).
- SPK pengadaan metode SAW dan BI dashboard pimpinan.
- Alur rilis APK produksi dengan update in-app.
