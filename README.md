# SiPustaka - Sistem Informasi Perpustakaan Kampus

**SiPustaka** adalah sistem informasi perpustakaan kampus (Web & Mobile) yang terdiri dari backend & dashboard web berbasis **Laravel 12**, aplikasi mobile anggota berbasis **Flutter**, serta dokumentasi desain UI/UX dan arsitektur sistem.

---

## Struktur Direktori

```text
APLIKASI-PERPUSTAKAAN/
├── backend/                  # Backend REST API (Sanctum) & Web Dashboard Admin/Petugas/Kepala (Laravel 12)
├── aplikasi-perpustakaan/    # Aplikasi Mobile Anggota (Flutter)
├── docs/                     # Dokumentasi proyek (PRD, flowchart/ERD, alur, SPK, desain)
│   └── legacy/               # Arsip SQL legacy (tidak dipakai)
├── figcraft/                 # Aset desain UI/UX (.figcraft & preview HTML)
├── README.md
└── render.env.example        # Contoh variabel environment untuk deploy (tanpa secret)
```

---

## Tech Stack

### Backend & Web Dashboard (`backend/`)
- **PHP** `^8.2` & **Laravel Framework** `^12.0`
- **Laravel Sanctum** `^4.5` (autentikasi token API untuk aplikasi mobile)
- **Blade Templates**, **Tailwind CSS** `^4.0.0`, **Vite** `^7.0.7`, **Axios** `^1.11.0`
- **Database**: SQLite, MySQL/MariaDB, atau PostgreSQL; skema resmi dikelola oleh Laravel migrations (`backend/database/migrations/`).
- **Testing**: PHPUnit `^11.5.50`

### Aplikasi Mobile (`aplikasi-perpustakaan/`)
- **Flutter** (Dart SDK `^3.13.5`)
- **Dependencies**:
  - `http` (`^1.6.0`) - komunikasi REST API
  - `shared_preferences` (`^2.5.3`) - preferensi non-sensitif (mis. notifikasi dibaca)
  - `flutter_secure_storage` - token autentikasi di Android Keystore / Keychain
  - `qr_flutter` (`^4.1.0`) - render QR Code anggota
  - `mobile_scanner` (`^7.5.0`) - scan barcode/QR buku
  - `image_picker` - unggah foto KTM/KTP saat registrasi
  - `permission_handler` - izin kamera saat memotret KTM
  - `package_info_plus` - deteksi versi terpasang untuk Cek Update
  - `cupertino_icons` (`^1.0.8`)

### Distribusi APK (tanpa Play Store)
APK release ditandatangani keystore produksi dan dibagikan manual. Setiap rilis
dipublikasikan ke backend agar pengguna mendapat notifikasi update di aplikasi.
Panduan lengkap: `docs/RILIS_APK.md`.

---

## Fitur Utama

### 1. Katalog Daring Publik / OPAC (`backend/`) - tanpa login
- **Beranda & Katalog (`/`, `/katalog`)**: Pencarian berdasarkan judul, penulis, ISBN, penerbit, atau kategori; filter ketersediaan; pengurutan; serta paginasi.
- **Detail Buku (`/katalog/{id_buku}`)**: Informasi bibliografi, jumlah eksemplar, stok tersedia, status pinjam, dan lokasi rak.
- **Ramah akses & responsif**: Skip link, label formulir, focus ring, dan layout adaptif memakai design token SiPustaka (`public/css/sipustaka-opac.css`).

### 2. Web Dashboard Petugas, Admin & Kepala (`backend/`)
- **Autentikasi Petugas (`/login`, `/logout`, `/workspace`)**: Login berbasis session guard `auth:petugas` dengan rate limiter (`throttle:10,1`).
- **Panel Petugas (`/petugas/*`)**:
  - **Dashboard Petugas** (`/petugas/dashboard`): Ringkasan aktivitas dan penyelesaian transaksi.
  - **Meja Sirkulasi** (`/petugas/sirkulasi`): Proses peminjaman dan pengembalian buku.
  - **Riwayat Transaksi** (`/petugas/transaksi`): Daftar histori sirkulasi.
- **Panel Admin (`/admin/*`, khusus peran Admin)**:
  - **Dashboard Admin** (`/admin/dashboard`)
  - **Pengajuan Anggota** (`/admin/pengajuan`): Persetujuan (`approve`) dan penolakan (`reject`) pendaftaran anggota baru.
  - **Manajemen Buku & Anggota** (`/admin/buku`, `/admin/anggota`): CRUD koleksi buku dan data anggota.
  - **Master Data** (`/admin/master/*`): Pengelolaan **Kategori**, **Penerbit**, **Penulis**, dan **Lokasi Rak**.
  - **Akun & Hak Akses** (`/admin/akun`): Manajemen akun petugas.
  - **Pengaturan Sistem & Laporan** (`/admin/pengaturan`, `/admin/laporan`).
  - **SPK Pengadaan** (`/admin/spk/pengadaan`): Perhitungan prioritas pengadaan buku dengan metode SAW 5 kriteria.
- **Panel Kepala (`/kepala/*`, khusus peran Kepala)**:
  - **Dashboard Pimpinan** (`/kepala/dashboard`): Ringkasan kinerja layanan dan top 5 prioritas pengadaan.
  - **Laporan & Rekap** (`/kepala/laporan`): Melihat dan mengunduh laporan operasional (tanpa akses backup/pengaturan).
  - **SPK Pengadaan** (`/kepala/spk/pengadaan`): Menjalankan/melihat ranking prioritas pengadaan dan mengekspor CSV untuk pengambilan keputusan.

### 3. Aplikasi Mobile Anggota (`aplikasi-perpustakaan/` & `/api/*`)
- **Registrasi & Autentikasi**: Daftar anggota baru (`POST /api/register`), login (`POST /api/login`), dan logout (`POST /api/logout`).
- **Profil & Kartu QR**: Lihat/ubah profil (`GET/PUT /api/me`), ubah password (`PUT /api/me/password`), serta tampilan QR Code anggota.
- **Dashboard Anggota**: Ringkasan status pinjaman, denda, dan reservasi (`GET /api/dashboard`).
- **Katalog Buku**: Pencarian dan filter kategori buku (`GET /api/catalog`, `GET /api/catalog/{id}`).
- **Peminjaman & Perpanjangan**: Daftar pinjaman aktif/riwayat (`GET /api/loans`) dan perpanjangan masa pinjam (`POST /api/loans/{id}/renew`).
- **Denda**: Informasi tagihan dan status pembayaran denda (`GET /api/fines`).
- **Reservasi Buku**: Buat, lihat, dan batalkan reservasi buku (`GET/POST /api/reservations`, `POST /api/reservations/{id}/cancel`).

---

## Panduan Instalasi & Menjalankan Proyek

### 1. Backend & Web (`backend/`)

```powershell
cd backend
composer install
Copy-Item .env.example .env
php artisan key:generate
```

`backend/.env.example` memakai SQLite. Buat file database jika belum ada, lalu migrasikan skema dan buat akun demo petugas:

```powershell
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan db:seed
```

Seeder akun demo dapat dijalankan ulang tanpa menimpa akun yang sudah ada, dan hanya aktif pada `APP_ENV=local` atau `testing`. Seeder ini hanya membuat akun petugas; katalog demo tersedia melalui SQL di bawah.

Backend mendukung **SQLite, MySQL/MariaDB, dan PostgreSQL**. Buat database kosong `sipustaka`, sesuaikan blok koneksi di `.env` (`DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), lalu jalankan migrasi yang sama. Jangan masukkan kredensial database ke Git. Contoh blok koneksi PostgreSQL tersedia sebagai komentar di `backend/.env.example` dan `render.env.example`.

Data demo mencakup akun petugas dan katalog. Akun petugas dibuat oleh `php artisan db:seed`. Katalog dapat diimpor satu kali ke database kosong yang sudah dimigrasikan:

```bash
# MySQL/MariaDB
mysql -u root -p sipustaka < database/seeders/sipustaka_seed.sql

# PostgreSQL
psql "postgresql://postgres:password@127.0.0.1:5432/sipustaka" -f database/seeders/sipustaka_seed.sql

# SQLite
sqlite3 database/database.sqlite < database/seeders/sipustaka_seed.sql
```

`sipustaka_seed.sql` berisi akun demo sekaligus katalog dan tidak idempoten; jalankan satu kali. Untuk production, atur `SIPUSTAKA_SEED_DATA=true` dan `SIPUSTAKA_ADMIN_PASSWORD`; seeder production hanya mengimpor katalog dan membuat satu akun admin dari environment.

`docs/legacy/sipustaka.sql` adalah dump legacy/arsip yang sudah tidak dipakai. File itu berisi perintah hapus/buat ulang database dan skemanya tertinggal dari migrasi; **jangan diimpor**. Migrasi Laravel adalah satu-satunya sumber skema.

Install dependency frontend dan build aset:

```bash
npm install
npm run build
```

Jalankan server pengembangan:

```bash
php artisan serve
```

> Alternatifnya, jalankan `composer run dev` untuk menjalankan `php artisan serve`, queue listener, log (`pail`), dan Vite dev server secara bersamaan.

Menjalankan unit/feature test backend:

```bash
composer test
```

### 2. Aplikasi Mobile Flutter (`aplikasi-perpustakaan/`)

```bash
cd aplikasi-perpustakaan
flutter pub get
flutter run
```

Secara default (`lib/services/api_service.dart`), aplikasi mengarah ke **backend produksi Railway (HTTPS)**. Untuk development lokal, jalankan backend lalu tentukan URL lewat `--dart-define`:

- **Android Emulator**: `http://10.0.2.2:8000/api`
- **Web / Desktop**: `http://127.0.0.1:8000/api`
- **Perangkat fisik**: `http://192.168.1.10:8000/api` (sesuaikan IP)

```bash
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

Build **debug** mengizinkan HTTP agar emulator/perangkat fisik bisa terhubung; build **release** tetap HTTPS-only (`usesCleartextTraffic=false` di `AndroidManifest.xml`). Bila memakai tunnel HTTPS (mis. ngrok), gunakan URL `https://.../api` tanpa perlu override manifest.

---

## Akun Demo

Setelah menjalankan `php artisan db:seed` pada lingkungan SQLite lokal atau mengimpor `backend/database/seeders/sipustaka_seed.sql` pada MySQL/PostgreSQL lokal, tersedia akun petugas demo berikut:

| Peran | Username | Password |
| :--- | :--- | :--- |
| Admin | `admin` | `admin12345` |
| Petugas | `petugas` | `petugas12345` |
| Kepala | `kepala` | `kepala12345` |

---

## Dokumentasi Tambahan

- Alur kerja petugas (implementasi aktual): [`docs/ALUR_PETUGAS.md`](docs/ALUR_PETUGAS.md)
- Rancangan SPK prioritas pengadaan buku dengan SAW: [`docs/SPK_SAW_PENGADAAN.md`](docs/SPK_SAW_PENGADAAN.md)
- Desain UI/UX & Preview HTML: [`figcraft/FRAME_INDEX.md`](figcraft/FRAME_INDEX.md)
- Aturan Desain UI/UX Web: [`docs/Aturan_Desain_UI_UX_Website_Perpustakaan.md`](docs/Aturan_Desain_UI_UX_Website_Perpustakaan.md)
- Flowchart & ERD: [`docs/DOKUMENTASI_FLOWCHART_DAN_ERD.md`](docs/DOKUMENTASI_FLOWCHART_DAN_ERD.md)
- DFD sistem: [`docs/DFD_LENGKAP_SIPUSTAKA.md`](docs/DFD_LENGKAP_SIPUSTAKA.md)
- Business intelligence dashboard pimpinan: [`docs/BI_DASHBOARD_PIMPINAN.md`](docs/BI_DASHBOARD_PIMPINAN.md)
- Dokumen PRD: [`docs/PRD_-_Sistem_Informasi_Perpustakaan_Kampus__Web___Mobile_.docx`](docs/PRD_-_Sistem_Informasi_Perpustakaan_Kampus__Web___Mobile_.docx)

---

## Catatan Deploy

- **Railway**: panduan deploy dari nol ada di [`backend/RAILWAY.md`](backend/RAILWAY.md) (Root Directory `backend`, Dockerfile, port `10000`).
- **Render**: gunakan `render.env.example` sebagai referensi variabel environment (jangan isi secret nyata di file yang di-commit); panduan ada di [`backend/RENDER.md`](backend/RENDER.md).
- Database bisa MySQL/MariaDB atau PostgreSQL; contoh variabelnya ada di `render.env.example`.
- Keamanan API: set `TRUSTED_PROXIES` (IP/CIDR proxy, **jangan `*`**), `CORS_ALLOWED_ORIGINS` (bila ada web frontend lintas origin), dan `SANCTUM_TOKEN_EXPIRATION_MINUTES` (default 43200 = 30 hari). Rincian ada di panduan Railway/Render.
- Build image lokal: `docker build -t sipustaka ./backend` lalu jalankan dengan variabel `DB_*` yang sesuai.
