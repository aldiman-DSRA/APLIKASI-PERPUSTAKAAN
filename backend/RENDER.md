# Deploy SiPustaka ke Render

Backend ini berjalan di Docker dan memakai MySQL/MariaDB. Migrasi proyek menyertakan SQL khusus MySQL, jadi jangan gunakan Render Postgres tanpa porting dan pengujian migrasi terlebih dahulu.

## Persiapan

1. Push repository ke GitHub.
2. Sediakan database MySQL/MariaDB yang dapat diakses dari Render. Buat database kosong dan simpan host, port, nama database, username, dan password.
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

   Masukkan rahasia melalui Environment di Render, bukan ke Git. Laravel di image mengatur session, cache, dan queue dengan driver database sesuai konfigurasi proyek.

5. Klik **Create Web Service**. Saat container mulai, entrypoint menjalankan migrasi `php artisan migrate --force` sebelum Apache menerima request. Pantau **Logs** hingga deploy berstatus live.
6. Buka URL `onrender.com` dan periksa halaman katalog serta `/api/catalog`.

## Data awal dan aplikasi Flutter

Migrasi hanya membuat struktur tabel. Untuk mengisi data demo, impor `database/seeders/sipustaka_seed.sql` satu kali ke database MySQL yang sudah dimigrasikan. Script ini tidak idempoten dan hanya cocok untuk database baru. Jangan impor `database/sipustaka.sql` karena itu dump lama.

Build aplikasi Flutter dengan URL API service:

```bash
flutter build apk --dart-define=API_BASE_URL=https://<nama-service>.onrender.com/api
```

## Penyimpanan unggahan

Filesystem container Render bersifat sementara. Jika aplikasi menyimpan file unggahan yang harus tetap ada setelah deploy/restart, gunakan object storage atau konfigurasi persistent disk Render untuk direktori unggahan.
