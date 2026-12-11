# SiPustaka Backend

Backend Laravel 12 untuk **SiPustaka**: REST API (Sanctum) untuk aplikasi mobile anggota serta dashboard web untuk Petugas, Admin, dan Kepala Perpustakaan.

Panduan proyek lengkap ada di [README utama](../README.md).

## Persyaratan

- PHP `^8.2` dengan ekstensi `pdo_sqlite`/`pdo_mysql`/`pdo_pgsql`
- Composer
- Node.js dan npm (untuk build aset Vite)
- SQLite, MySQL/MariaDB, atau PostgreSQL

## Setup Lokal

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Buat database SQLite jika memakai konfigurasi default:

```powershell
if (!(Test-Path database/database.sqlite)) { New-Item -ItemType File database/database.sqlite | Out-Null }
php artisan migrate
php artisan db:seed
php artisan serve
```

Build aset frontend:

```powershell
npm install
npm run build
```

## Database

- Skema resmi dikelola oleh migration di `database/migrations/`. Jalankan `php artisan migrate`.
- Data contoh akun petugas dibuat oleh `php artisan db:seed`.
- Katalog demo diimpor satu kali ke database baru yang sudah dimigrasikan:

  ```bash
  mysql -u root -p sipustaka < database/seeders/sipustaka_seed.sql
  psql "postgresql://postgres:password@127.0.0.1:5432/sipustaka" -f database/seeders/sipustaka_seed.sql
  ```

- `database/seeders/sipustaka_seed.sql` bersifat portable untuk MySQL, MariaDB, PostgreSQL, dan SQLite.
- Jangan mengimpor `docs/legacy/sipustaka.sql`; file itu adalah dump lama yang destruktif dan tidak dipakai.

## Test

```powershell
composer test
```

Test default memakai SQLite in-memory sesuai `phpunit.xml`. Untuk menjalankan test terhadap MySQL/PostgreSQL, set variabel `DB_*` sebelum menjalankan `vendor/bin/phpunit`.

## Deploy

- Docker: `Dockerfile` dan `docker/entrypoint.sh`
- Render: [`RENDER.md`](RENDER.md)
- Railway: [`RAILWAY.md`](RAILWAY.md)
