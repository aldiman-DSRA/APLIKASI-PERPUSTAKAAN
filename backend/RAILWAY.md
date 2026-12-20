# Deploy SiPustaka ke Railway (mulai dari nol)

Panduan ini untuk deploy **backend Laravel** (`backend/`) ke Railway dengan **Dockerfile**.

## 1) Siapkan project Railway baru
1. Buat project baru di Railway.
2. Tambahkan service dari GitHub repo ini.
3. Pada service aplikasi, set **Root Directory** ke `backend`.
4. Pastikan builder memakai Dockerfile (file `backend/railway.json` sudah disediakan).

## 2) Tambahkan database PostgreSQL (disarankan)
1. Di project yang sama: **New -> Database -> PostgreSQL**.
2. Biarkan koneksi internal Railway (jangan perlu public DB).

> Bisa pakai MySQL juga, tapi contoh di bawah memakai PostgreSQL Railway.

## 3) Set Variables (service aplikasi)
Isi variabel berikut (Raw Editor). Ganti `Postgres` jika nama service DB kamu berbeda.

```text
APP_NAME=SiPustaka
APP_ENV=production
APP_DEBUG=false
APP_KEY=<isi hasil: php artisan key:generate --show>
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
ASSET_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
LOG_LEVEL=info

DB_CONNECTION=pgsql
DB_HOST=${{Postgres.PGHOST}}
DB_PORT=${{Postgres.PGPORT}}
DB_DATABASE=${{Postgres.PGDATABASE}}
DB_USERNAME=${{Postgres.PGUSER}}
DB_PASSWORD=${{Postgres.PGPASSWORD}}
DB_SSLMODE=require

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Hanya proxy Railway yang dipercaya membaca X-Forwarded-* (jangan pakai '*')
TRUSTED_PROXIES=127.0.0.1,::1,100.0.0.0/8
# Token API mobile kedaluwarsa setelah 30 hari
SANCTUM_TOKEN_EXPIRATION_MINUTES=43200
# Isi jika ada web frontend lintas origin yang memanggil /api/*
# CORS_ALLOWED_ORIGINS=https://domain-kampus.ac.id

# Opsional: seed katalog + buat 1 admin saat start pertama
SIPUSTAKA_SEED_DATA=true
SIPUSTAKA_ADMIN_USERNAME=admin
SIPUSTAKA_ADMIN_PASSWORD=<password-admin-kuat>
SIPUSTAKA_ADMIN_NAME=Administrator SiPustaka
```

Catatan:
- Jangan commit secret ke Git.
- Setelah deploy pertama sukses, `SIPUSTAKA_SEED_DATA` boleh di-set `false`.
- `TRUSTED_PROXIES` membatasi header `X-Forwarded-*`. Rentang `100.0.0.0/8` adalah alamat edge Railway; jangan menggantinya dengan `*` karena attacker bisa memalsukan `X-Forwarded-For` untuk menyiasati throttle login. Jika memakai proxy/CDN lain, sesuaikan daftar ini.
- Token mobile kedaluwarsa sesuai `SANCTUM_TOKEN_EXPIRATION_MINUTES`; aplikasi harus menangani respons 401 dengan mengarahkan pengguna ke login.

## 4) Networking / Port
1. Generate domain untuk service aplikasi.
2. Set **Target Port** sesuai port yang dipakai aplikasi. Default image ini `10000`, tetapi jika Deploy Logs menunjukkan `PORT=8080` (Railway sering meng-inject ini), entrypoint akan menyesuaikan Apache ke port tersebut — maka Target Port harus **`8080`** (samakan dengan `PORT`).
3. Pastikan domain publik cocok dengan `APP_URL` / `ASSET_URL`.

## 5) Deploy & cek
Pantau **Deploy Logs** (runtime, bukan hanya Build Logs) sampai container start. Endpoint yang bisa dicek:
- `/up` (healthcheck)
- `/` (katalog publik)
- `/login` (login admin/petugas)
- `/api/catalog` (API katalog)

## 6) Volume untuk file permanen (wajib)

Railway menghapus filesystem container setiap redeploy. Tanpa volume:

- foto anggota/KTM yang diunggah akan hilang;
- file APK untuk fitur Cek Update akan hilang.

Langkah:

1. Buka service aplikasi → **Variables/Data** → **New Volume**.
2. Mount volume ke path **`/var/www/html/storage/app`**.
3. Redeploy. `entrypoint.sh` otomatis membuat `storage/app/public` dan
   mengatur izin `www-data`, jadi tidak perlu langkah manual.
4. Unggah ulang foto/rilis yang terlanjur hilang.

Jangan mount ke `/var/www/html` atau `/var/www/html/storage` karena akan menutupi
file aplikasi/framework yang ada di image.

## 7) Publikasikan update aplikasi Android

Aplikasi mobile memeriksa `GET /api/app/version` untuk mengetahui rilis terbaru.

Unggah APK ke GitHub Releases, lalu catat rilisnya dari komputer Anda:

```bash
railway ssh "php artisan release:publish 'https://github.com/<user>/<repo>/releases/download/v1.1.0/sipustaka-v1.1.0+2.apk' --app-version=1.1.0 --build=2 --notes='Perbaikan bug dan tampilan'"
```

Perintah menerima path file di server atau URL https:// (server mengunduhnya
sendiri). Panduan lengkap build + distribusi APK: `docs/RILIS_APK.md`.

## Catatan penting
- `docker/entrypoint.sh` menjalankan `php artisan migrate --force` setiap container start sebelum Apache berjalan. Jika migrate/DB gagal, container exit dan healthcheck akan gagal.
- Jika `SIPUSTAKA_SEED_DATA=true`, entrypoint menjalankan `ProductionSeeder` (aman diulang; katalog hanya diimpor jika tabel kategori kosong, admin dibuat jika username belum ada).
- Upload file di `storage/app` bersifat ephemeral di Railway (hilang saat redeploy/restart) kecuali pakai Volume/Object Storage.
- Jangan impor `docs/legacy/sipustaka.sql` (dump lama).

## Troubleshooting cepat
- **Build gagal**: pastikan Root Directory = `backend` dan Dockerfile Path = `Dockerfile`.
- **Image build sukses tapi healthcheck gagal (`/up` service unavailable)**: buka **Deploy Logs** (runtime). Penyebab umum:
  - `APP_KEY` kosong/invalid (container sengaja exit dengan pesan error).
  - Koneksi DB gagal (`DB_*` / referensi `${{Postgres.*}}` salah, DB belum siap, atau `DB_SSLMODE` belum `require` untuk Postgres Railway).
  - Target Port service bukan `10000`.
  - `SIPUSTAKA_SEED_DATA=true` tapi `SIPUSTAKA_ADMIN_PASSWORD` kosong (seeding admin akan dilewati; cek log).
- **Deploy sehat tapi 502 / tidak bisa dibuka**: cek Target Port sama dengan `PORT` yang dipakai container (lihat Deploy Logs, sering `8080`) dan domain publik sudah di-generate.
- **Crash saat start**: cek `APP_KEY` dan koneksi DB.
- **Login admin tidak ada**: pastikan `SIPUSTAKA_SEED_DATA=true` dan `SIPUSTAKA_ADMIN_PASSWORD` terisi saat start pertama.
