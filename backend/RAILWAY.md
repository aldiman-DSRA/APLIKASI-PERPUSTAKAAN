# Deploy SiPustaka ke Railway

Backend Laravel berjalan sebagai Docker service (`Dockerfile` di folder ini) dan menggunakan **PostgreSQL** dari Railway. MySQL/MariaDB juga tetap didukung bila diperlukan.

## Prasyarat

1. Akun Railway dengan plan aktif.
2. Repository GitHub sudah berisi kode terbaru.
3. `APP_KEY` lokal:

   ```powershell
   cd backend
   php artisan key:generate --show
   ```

## Langkah 1 — Service aplikasi

1. Railway Dashboard → **New Project → Deploy from GitHub repo** → pilih repository ini.
2. Buka service aplikasi → **Settings**:
   - **Root Directory**: `backend`
   - **Build**: Dockerfile (dibaca dari `railway.json`)
3. Jangan mengisi Start Command. Entrypoint Docker sudah menjalankan migrasi, seed opsional, lalu Apache.

## Langkah 2 — Database PostgreSQL

1. Di project yang sama: **New → Database → PostgreSQL**.
2. Biarkan public networking mati; aplikasi terhubung lewat jaringan internal Railway.
3. Catat nama service database (default biasanya `Postgres`). Nama itu dipakai pada variabel referensi di bawah.

Jika ingin memakai MySQL, pilih **New → Database → MySQL**, lalu sesuaikan variabel `DB_*` dan `DB_CONNECTION=mysql`.

## Langkah 3 — Variabel environment

Buka service aplikasi → **Variables → Raw Editor**, lalu isi:

```text
APP_NAME=SiPustaka
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil php artisan key:generate --show>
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

SIPUSTAKA_SEED_DATA=true
SIPUSTAKA_ADMIN_USERNAME=admin
SIPUSTAKA_ADMIN_PASSWORD=<password-admin-yang-kuat>
SIPUSTAKA_ADMIN_NAME=Administrator SiPustaka
```

Catatan:

- Ganti `Postgres` dengan nama service database Anda jika berbeda.
- `${{...}}` adalah referensi variabel Railway, bukan salah ketik.
- Jangan menyimpan secret di Git; semua nilai sensitif diisi lewat Variables.
- Setelah deploy pertama berhasil, `SIPUSTAKA_SEED_DATA` boleh diubah menjadi `false`. Seeder juga idempoten, jadi dibiarkan `true` pun tidak menggandakan data.

## Langkah 4 — Networking

1. Service aplikasi → **Settings → Networking → Generate Domain**.
2. Set **target port = `10000`** (Apache di Dockerfile listen di port 10000).
3. Pastikan `APP_URL` dan `ASSET_URL` memakai domain `*.up.railway.app` yang dihasilkan.

## Langkah 5 — Deploy dan verifikasi

1. Klik **Deploy** dan pantau **Deploy Logs**.
2. Tunggu sampai muncul pesan migrasi selesai dan Apache berjalan.
3. Buka:
   - `https://<domain>/` — katalog publik
   - `https://<domain>/login` — login petugas/admin
   - `https://<domain>/api/catalog` — cek API JSON
   - `https://<domain>/up` — health check

## Data awal

Saat container pertama kali start dengan `SIPUSTAKA_SEED_DATA=true`:

- `ProductionSeeder` mengimpor katalog contoh (kategori, penerbit, penulis, rak, buku) hanya jika tabel kategori masih kosong.
- Akun admin dibuat dari `SIPUSTAKA_ADMIN_USERNAME`, `SIPUSTAKA_ADMIN_PASSWORD`, dan `SIPUSTAKA_ADMIN_NAME`.
- Akun demo `admin/admin12345`, `petugas`, dan `kepala` tidak dibuat di production.

Untuk menambahkan petugas lain, login sebagai admin lalu buka **Akun & Hak Akses**.

Jika ingin mengisi katalog secara manual, impor `database/seeders/sipustaka_catalog_seed.sql` atau `sipustaka_seed.sql` ke database yang sudah dimigrasikan. Jangan impor `docs/legacy/sipustaka.sql`.

## Batasan yang perlu diketahui

- **Filesystem ephemeral**: unggahan di `storage/app` hilang setiap redeploy/restart. Gunakan Railway Volume pada `/var/www/html/storage/app` atau object storage bila unggahan harus persisten.
- **Database tidak publik secara default**. Jangan aktifkan TCP Proxy kecuali ada klien luar yang benar-benar perlu akses.
- Entrypoint menjalankan `php artisan migrate --force` pada setiap start. Hindari migration destruktif.
- Session, cache, dan queue memakai driver `database`; tabelnya dibuat oleh migration.

## Alternatif CLI

```bash
npm i -g @railway/cli
railway login
railway init
railway add --database postgres
railway variables --set "APP_KEY=base64:..."
railway up --service app --path backend
railway domain
```

## Troubleshooting

- **Build gagal di langkah `npm ci`**: pastikan `backend/package-lock.json` ikut ter-commit.
- **502 setelah deploy**: cek target port domain harus `10000`, bukan `80`.
- **`could not find driver`**: image harus memakai `pdo_pgsql`; Dockerfile sudah meng-install-nya.
- **Login redirect ke HTTP**: pastikan `APP_URL` memakai `https://` dan domain Railway sudah di-generate.
- **Tidak ada akun admin**: cek `SIPUSTAKA_ADMIN_PASSWORD` terisi dan lihat log `ProductionSeeder` saat deploy.
