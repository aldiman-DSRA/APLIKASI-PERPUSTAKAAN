# Deploy SiPustaka ke Railway

Laravel berjalan sebagai Docker service (`Dockerfile` di folder ini) dan memakai MySQL dari Railway. Migrasi proyek memakai SQL MySQL, jadi **jangan** ganti ke Postgres.

## Prasyarat

1. Akun Railway dengan plan aktif (Railway tidak lagi punya tier gratis permanen; trial terbatas).
2. Repository GitHub sudah di-push (Railway men-deploy dari GitHub atau via `railway up`).
3. `APP_KEY` lokal: jalankan dari folder `backend`

   ```bash
   php artisan key:generate --show
   ```

## Langkah 1 — Buat project dan service app

1. Railway Dashboard → **New Project → Deploy from GitHub repo** → pilih repository ini.
2. Buka service yang terbentuk → **Settings**:
   - **Root Directory**: `backend`
   - **Build**: Dockerfile (otomatis dibaca dari `railway.json`, `dockerfilePath: Dockerfile`)
3. Jangan set `Start Command`; entrypoint image sudah menjalankan migrasi lalu Apache.

## Langkah 2 — Tambah MySQL

1. Di project yang sama: **New → Database → MySQL**.
2. Beri nama service `MySQL` (nama ini dipakai di variabel referensi di bawah).
3. Biarkan **public networking mati**. App dan DB berada di project yang sama sehingga komunikasi lewat jaringan internal (`MYSQLHOST`).

## Langkah 3 — Variabel environment service app

Buka service app → **Variables → Raw Editor**, tempel:

```text
APP_NAME=SiPustaka
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil php artisan key:generate --show>
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
ASSET_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
LOG_LEVEL=info
DB_CONNECTION=mysql
DB_HOST=${{MySQL.MYSQLHOST}}
DB_PORT=${{MySQL.MYSQLPORT}}
DB_DATABASE=${{MySQL.MYSQLDATABASE}}
DB_USERNAME=${{MySQL.MYSQLUSER}}
DB_PASSWORD=${{MySQL.MYSQLPASSWORD}}
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Catatan:
- `${{...}}` adalah referensi variabel Railway, bukan salah ketik. Setelah **Generate Domain** (langkah 4), `RAILWAY_PUBLIC_DOMAIN` terisi otomatis.
- Jangan menaruh secret di Git; semua lewat Variables.
- Session, cache, dan queue memakai driver `database`; tabelnya dibuat oleh migrasi.

## Langkah 4 — Networking

1. Service app → **Settings → Networking → Generate Domain**.
2. Set **target port = `10000`** (Dockerfile mengekspos dan Apache listen di 10000).
3. Pastikan `APP_URL`/`ASSET_URL` memakai domain `*.up.railway.app` yang dihasilkan.

## Langkah 5 — Deploy dan verifikasi

1. **Deploy** ulang. Build pertama mengunduh image, `composer install`, dan `npm run build`.
2. Pantau **Deploy Logs** sampai container hidup.
3. Buka `https://<domain>/` (katalog publik) dan `https://<domain>/api/catalog` (JSON).

## Data awal

Migrasi hanya membuat struktur tabel. Seeder akun demo sengaja hanya aktif di `APP_ENV=local|testing`, jadi di production **tidak ada akun petugas**. Untuk data awal:

- Impor `database/seeders/sipustaka_seed.sql` sekali ke database Railway (Database → MySQL → **Data**/query, atau lewat proxy TCP + `mysql` CLI), **atau**
- Buat akun lewat `railway run php artisan tinker` di service app.

## Batasan yang perlu diketahui

- **Filesystem ephemeral**: unggahan di `storage/app` hilang setiap redeploy/restart. Gunakan object storage atau Railway Volume pada `/var/www/html/storage/app` bila unggahan harus persisten.
- **MySQL Railway tidak publik secara default**; jangan aktifkan TCP Proxy kecuali ada klien luar (mis. Render/lokal) yang perlu akses. Bila diaktifkan, koneksi wajib SSL dan perlu konfigurasi tambahan di Laravel.
- Entrypoint menjalankan `php artisan migrate --force` tiap start. Migrasi yang destruktif tetap harus dihindari.

## Alternatif CLI

```bash
npm i -g @railway/cli
railway login
railway init            # atau: railway link
railway add --database mysql
railway variables --set "APP_KEY=base64:..."   # ulangi untuk variabel lain
railway up --service app --path backend
railway domain
```
