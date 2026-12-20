# Deploy SiPustaka ke Render

Backend ini berjalan di Docker dan mendukung **MySQL/MariaDB maupun PostgreSQL**. Untuk PostgreSQL, gunakan `DB_CONNECTION=pgsql`, `DB_PORT=5432`, dan `DB_SSLMODE=require`.

## Persiapan

1. Push repository ke GitHub.
2. Sediakan database MySQL/MariaDB atau PostgreSQL yang dapat diakses dari Render. Buat database kosong dan simpan host, port, nama database, username, dan password.
3. Buat `APP_KEY` lokal dari direktori `backend` dengan `php artisan key:generate --show`. Salin nilainya untuk konfigurasi Render; jangan commit `.env`.

## Buat Web Service

1. Di Render pilih **New → Web Service**, lalu hubungkan repository GitHub.
2. Pilih runtime **Docker** dan atur **Root Directory** ke `backend`.
3. Pilih region yang dekat dengan database. Dockerfile memakai port `10000`.
4. Tambahkan environment variables berikut di pengaturan service:

   ```text
   APP_NAME=SiPustaka
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=<hasil php artisan key:generate --show>
   APP_URL=https://<nama-service>.onrender.com
   ASSET_URL=https://<nama-service>.onrender.com
   LOG_LEVEL=info
   DB_CONNECTION=mysql
   DB_HOST=<host database>
   DB_PORT=<port database>
   DB_DATABASE=<nama database>
   DB_USERNAME=<username database>
   DB_PASSWORD=<password database>
   ```

   Tambahkan juga pengaturan keamanan API:

   ```text
   TRUSTED_PROXIES=127.0.0.1,::1
   SANCTUM_TOKEN_EXPIRATION_MINUTES=43200
   CORS_ALLOWED_ORIGINS=
   ```

   `TRUSTED_PROXIES` harus berisi IP/CIDR proxy Render yang sebenarnya (lihat log atau dokumentasi Render) agar `X-Forwarded-For` tidak bisa dipalsukan. Nilai `*` hanya boleh dipakai sebagai jalan terakhir. Isi `CORS_ALLOWED_ORIGINS` hanya jika ada web frontend lintas origin; aplikasi Flutter native tidak terpengaruh. Token mobile akan kedaluwarsa setelah 30 hari, jadi aplikasi perlu menangani 401 dengan logout otomatis.

   Untuk PostgreSQL, ganti blok DB menjadi:

   ```text
   DB_CONNECTION=pgsql
   DB_HOST=<host database>
   DB_PORT=5432
   DB_DATABASE=<nama database>
   DB_USERNAME=<username database>
   DB_PASSWORD=<password database>
   DB_SSLMODE=require
   ```

   Masukkan rahasia melalui Environment di Render, bukan ke Git. Laravel di image mengatur session, cache, dan queue dengan driver database sesuai konfigurasi proyek.

   Untuk mengisi katalog dan membuat akun admin otomatis saat deploy, tambahkan:

   ```text
   SIPUSTAKA_SEED_DATA=true
   SIPUSTAKA_ADMIN_USERNAME=admin
   SIPUSTAKA_ADMIN_PASSWORD=<password-admin-yang-kuat>
   SIPUSTAKA_ADMIN_NAME=Administrator SiPustaka
   ```

5. Klik **Create Web Service**. Saat container mulai, entrypoint menjalankan migrasi `php artisan migrate --force` sebelum Apache menerima request. Pantau **Logs** hingga deploy berstatus live.
6. Buka URL `onrender.com` dan periksa halaman katalog serta `/api/catalog`.

## Data awal dan aplikasi Flutter

Migrasi hanya membuat struktur tabel. Ada dua cara mengisi data awal:

- **Otomatis saat container start** (disarankan): set `SIPUSTAKA_SEED_DATA=true`, `SIPUSTAKA_ADMIN_USERNAME`, `SIPUSTAKA_ADMIN_PASSWORD`, dan `SIPUSTAKA_ADMIN_NAME`. Entrypoint akan menjalankan `ProductionSeeder`, yang mengimpor katalog contoh hanya jika tabel kategori masih kosong dan membuat satu akun admin dari environment.
- **Manual**: impor `database/seeders/sipustaka_seed.sql` (akun demo + katalog) atau `database/seeders/sipustaka_catalog_seed.sql` (katalog saja) satu kali ke database yang sudah dimigrasikan. Script ini portable dan tidak idempoten. Jangan impor `docs/legacy/sipustaka.sql` karena itu dump lama.

Build aplikasi Flutter dengan URL API service:

```bash
flutter build apk --dart-define=API_BASE_URL=https://<nama-service>.onrender.com/api
```

## Penyimpanan unggahan

Filesystem container Render bersifat sementara. Folder unggahan aplikasi adalah `storage/app/public` (symlink `public/storage` dibuat otomatis oleh entrypoint). Jika unggahan harus tetap ada setelah deploy/restart, mount persistent disk Render ke `/var/www/html/storage/app` atau gunakan object storage.
