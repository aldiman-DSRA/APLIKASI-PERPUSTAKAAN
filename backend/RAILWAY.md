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

# Opsional: seed katalog + buat 1 admin saat start pertama
SIPUSTAKA_SEED_DATA=true
SIPUSTAKA_ADMIN_USERNAME=admin
SIPUSTAKA_ADMIN_PASSWORD=<password-admin-kuat>
SIPUSTAKA_ADMIN_NAME=Administrator SiPustaka
```

Catatan:
- Jangan commit secret ke Git.
- Setelah deploy pertama sukses, `SIPUSTAKA_SEED_DATA` boleh di-set `false`.

## 4) Networking / Port
1. Generate domain untuk service aplikasi.
2. Set **Target Port = 10000** (Apache di Dockerfile listen di port 10000).
3. Pastikan domain publik cocok dengan `APP_URL` / `ASSET_URL`.

## 5) Deploy & cek
Pantau deploy logs sampai container start. Endpoint yang bisa dicek:
- `/up` (healthcheck)
- `/` (katalog publik)
- `/login` (login admin/petugas)
- `/api/catalog` (API katalog)

## Catatan penting
- `docker/entrypoint.sh` menjalankan `php artisan migrate --force` setiap container start.
- Jika `SIPUSTAKA_SEED_DATA=true`, entrypoint menjalankan `ProductionSeeder` (aman diulang; katalog hanya diimpor jika tabel kategori kosong, admin dibuat jika username belum ada).
- Upload file di `storage/app` bersifat ephemeral di Railway (hilang saat redeploy/restart) kecuali pakai Volume/Object Storage.
- Jangan impor `docs/legacy/sipustaka.sql` (dump lama).

## Troubleshooting cepat
- **Build gagal**: pastikan Root Directory = `backend`.
- **Deploy sehat tapi 502 / tidak bisa dibuka**: cek target port = `10000`.
- **Crash saat start**: cek `APP_KEY` dan koneksi DB (`DB_*` / referensi `${{Postgres.*}}`).
- **Login admin tidak ada**: pastikan `SIPUSTAKA_SEED_DATA=true` dan `SIPUSTAKA_ADMIN_PASSWORD` terisi saat start pertama.
