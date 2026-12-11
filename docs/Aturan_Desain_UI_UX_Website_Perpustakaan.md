# Aturan Desain UI/UX Website Perpustakaan Kampus

Acuan: `Aturan_Desain_UI_UX_Perpustakaan.md`, disesuaikan untuk website Admin Sistem dan Petugas pada layar desktop, tablet, dan mobile. Nilai di bawah adalah token resmi yang wajib dipakai oleh HTML/CSS dan file FigCraft.

> Catatan: warna teks pendukung, bahaya, info, ungu, dan oranye teks digelapkan dari acuan mobile agar memenuhi kontras 4,5 : 1 di atas latar krem. Warna oranye terang `#E07B39` tetap dipakai untuk ikon, garis, dan batang, bukan untuk teks kecil.

---

## 1. Karakter Visual

- Bersih, hangat, dan tenang; cocok untuk suasana kerja perpustakaan.
- Latar krem, kartu putih bersudut membulat, bayangan tipis, tanpa garis tebal.
- Layout web: sidebar kiri tetap, topbar atas, area konten bergrid, satu fokus utama per layar.
- Banyak ruang kosong; hindari lebih dari satu tombol primer di dalam satu pandangan layar.
- Ilustrasi atau foto ruang baca hanya sebagai penyegar, bukan latar teks.

---

## 2. Palet Warna

| Peran | Warna | Pemakaian |
|---|---|---|
| Primer | Hijau hutan tua `#2F5D46` | Tombol utama, ikon aktif, navigasi terpilih, judul, status aman |
| Sekunder | Hijau sage `#7FA05F` | Ilustrasi, progress bar, aksen pendukung |
| Aksen | Oranye `#E07B39` | Aksen logo, ikon, garis, batang progress yang perlu perhatian |
| Aksen teks | Oranye gelap `#9C4E1E` | Teks peringatan, teks denda belum lunas, label Menunggu |
| Latar | Krem `#FAF4EC` | Background halaman dan area konten |
| Kartu | Putih `#FFFFFF` | Kartu, input, topbar, sidebar, modal |
| Teks utama | Hijau gelap `#1F3A2E` | Judul, angka KPI, isi penting |
| Teks pendukung | Abu kehijauan gelap `#55665D` | Keterangan, placeholder, metadata, label tabel |
| Garis | Abu kehijauan muda `#DDE5DF` | Border input, divider, garis tabel |
| Info | Biru `#3E6EC4` | Status dipinjam aman, kategori tambahan, tautan info |
| Info 2 | Ungu `#6E4FC7` | Reservasi, antrean, peran Kepala |
| Bahaya | Merah gelap `#C13232` | Terlambat, error, validasi gagal |
| Sukses | Hijau hutan tua `#2F5D46` | Lunas, tersedia, berhasil |

### Warna status

| Status | Warna | Teks / Ikon |
|---|---|---|
| Tersedia, sedang dipinjam aman, lunas | `#2F5D46` | Centang atau label "Tersedia" / "Lunas" |
| Mendekati jatuh tempo, denda belum lunas | `#9C4E1E` | Tanda seru atau label "Menunggu" |
| Terlambat, validasi gagal, error | `#C13232` | Segitiga peringatan atau label "Terlambat" |
| Direservasi, dalam antrean | `#6E4FC7` | Ikon jam atau label "Antrean" |
| Informasi netral | `#3E6EC4` | Ikon info atau label "Informasi" |

> Status tidak boleh hanya memakai warna. Selalu sertakan ikon dan/atau teks.

---

## 3. Tipografi

- Font utama: `Poppins`. Cadangan: `Nunito`, `Inter`, lalu `sans-serif`.
- Berat: Regular untuk isi, Medium untuk label aktif, Semibold untuk judul kartu, Bold untuk judul halaman dan angka KPI.
- Tingkat baris: `150%` untuk isi, `120%` untuk judul.
- Ukuran web:

| Elemen | Ukuran | Berat |
|---|---|---|
| Judul halaman (H1) | 30 px | Bold |
| Judul bagian (H2) | 20–24 px | Semibold |
| Judul kartu | 16 px | Semibold |
| Isi teks / tombol / input | 14 px | Regular / Medium |
| Keterangan, badge, metadata | 12 px | Regular / Semibold |

- Ukuran teks minimal 12 px. Hindari seluruh teks dalam huruf kapital kecuali label pendek seperti `MENU ADMIN`.

---

## 4. Bentuk, Jarak, dan Grid

- Radius kartu: `16–20 px` (token FigCraft: `18 px`).
- Radius tombol dan input: `14–16 px` (token FigCraft: `14 px`).
- Badge dan pill: radius penuh (`999 px` atau setinggi elemen).
- Bayangan: sangat tipis, misalnya `0 4px 16px rgba(31, 58, 46, 0.06)`.
- Jarak antar-elemen kelipatan `8 px`.
- Margin area konten desktop: `28–32 px` (token FigCraft: `32 px`).
- Sidebar tetap: `248 px`.
- Topbar desktop: `72 px`; topbar tablet/mobile: `64 px`.
- Lebar konten maksimum: `1440 px` untuk frame desain.
- Grid desktop: 12 kolom dengan `gap: 24 px`.
- KPI ringkas memakai 4 kolom; kartu informasi memakai 2 kolom; tabel memakai lebar penuh.
- Target klik minimal `44 × 44 px`.

---

## 5. Layout dan Responsif

| Breakpoint | Perlakuan |
|---|---|
| `≥ 1280 px` | Sidebar 248 px selalu terlihat; topbar 72 px; grid 4 KPI dan 2 kartu |
| `768–1279 px` | Sidebar dapat diciutkan menjadi ikon; topbar 72 px; grid KPI 2 kolom |
| `< 768 px` | Sidebar menjadi drawer; topbar 64 px; satu kolom; tombol utama penuh lebar |

- Breadcrumb di topbar memakai format `SiPustaka / Peran / Halaman`.
- Judul halaman, subtitle, dan aksi utama berada dalam satu blok page head.
- Tabel lebar memakai area scroll horizontal, bukan memecah kolom menjadi kartu pada desktop.

---

## 6. Komponen Utama Website

1. **Sidebar navigasi:** logo di atas, label peran, menu dengan ikon + teks, item aktif hijau primer, tombol pindah portal di bawah.
2. **Topbar:** breadcrumb, judul halaman ringkas, pencarian, notifikasi, dan avatar berinisial.
3. **Page head:** eyebrow, H1, subtitle, dan satu tombol aksi utama di kanan.
4. **Kartu KPI:** label kecil di atas, angka besar di bawah, aksen ikon, latar putih, radius 18 px.
5. **Kartu informasi:** judul, subjudul, isi, dan kaki kartu opsional.
6. **Toolbar filter:** kolom cari, chip kategori, dan aksi ekspor/segarkan.
7. **Tabel data:** header abu kehijauan muda, baris putih, badge status, aksi kanan, ribuan dipisahkan titik.
8. **Form field:** label di atas input, input putih berborder `#DDE5DF`, hint 12 px, pesan error `#C13232`.
9. **Segmented control:** pilihan aktif hijau penuh, pilihan nonaktif putih berborder.
10. **Stepper:** angka lingkaran, garis penghubung, langkah aktif hijau primer.
11. **Modal:** overlay gelap transparan, kartu putih radius 18–20 px, footer berisi Batal + aksi utama.
12. **Toast:** sudut kanan bawah, latar putih, ikon status, `role="status"`, `aria-live="polite"`.
13. **Empty state:** ilustrasi sederhana, judul ramah, kalimat penjelas, dan satu aksi lanjutan.
14. **Error panel:** ikon merah, judul singkat, kalimat ramah, tombol "Muat ulang".
15. **Badge status:** teks + warna + ikon; jangan hanya warna.
16. **Tombol:** primer hijau penuh, sekunder hijau lembut, outline, dan danger merah gelap.

---

## 7. Penerapan ke Website Admin dan Petugas

### Menu Admin Sistem

| Menu | Fokus layar |
|---|---|
| Dashboard | Ringkasan anggota, koleksi, transaksi, denda, status konfigurasi |
| Pengajuan Anggota | ACC pengajuan, kelengkapan data, alasan penolakan |
| Akun & Hak Akses | Akun staf, reset sandi, nonaktif alumni, matriks RBAC, isolasi antar-divisi |
| Pengaturan Sistem | Kuota, durasi, tarif denda, notifikasi, backup, monitoring performa, pembersihan log |
| Laporan & Backup | Rekap transaksi, denda, koleksi, ekspor PDF/Excel, disposisi kepala |

### Menu Petugas

| Menu | Fokus layar |
|---|---|
| Dashboard Meja Kerja | Ringkasan antrean, buku jatuh tempo, pengajuan menunggu ACC, transaksi hari ini (tanpa aksi CRUD) |
| Meja Sirkulasi | Pusat CRUD sirkulasi: cari anggota, pinjam, kembali, ACC/tolak pengajuan, selesaikan layanan |
| Peminjaman | Scan QR anggota, scan barcode buku, validasi kuota/status denda, e-receipt/struk |
| Pengembalian | Scan barcode, inspeksi fisik, denda keterlambatan/kerusakan, pengembalian parsial |
| Koleksi Buku | Katalog, nomor panggil, label barcode, stok, lokasi rak, penataan rak |
| Denda | Tagihan, konfirmasi pembayaran tunai/QRIS, bukti lunas |

---

## 8. Perilaku Antarmuka (UX)

- Satu tindakan utama per layar, ditandai tombol hijau primer.
- Status selalu memakai warna **dan** ikon atau teks.
- Form wajib menampilkan error inline, `aria-invalid`, dan fokus ke field pertama yang invalid.
- Aksi yang memakan waktu menampilkan spinner dan label seperti "Menyimpan..." selama 200–300 ms atau lebih.
- Kegagalan memuat data menampilkan error panel dengan tombol "Muat ulang", bukan halaman kosong.
- Kondisi kosong memakai ilustrasi + kalimat ramah + satu aksi.
- Pencarian dapat dijangkau maksimal dua klik dari dashboard.
- Animasi halus `200–300 ms`; hormati `prefers-reduced-motion`.
- Navigasi keyboard harus mencapai sidebar, topbar, tabel, dan modal tanpa jebakan fokus.

---

## 9. Aksesibilitas

- Kontras teks terhadap latar minimal `4,5 : 1`.
- `#E07B39` hanya untuk ikon/garis/batang; teks peringatan memakai `#9C4E1E`.
- `#6B7B72`, `#D64545`, `#5B8DEF`, dan `#8E6CEF` dari acuan mobile tidak dipakai sebagai teks pada website.
- Sediakan skip link "Lewati ke konten utama" menuju `#main-content`.
- Fokus keyboard memakai outline hijau primer yang jelas.
- Dukung ukuran font sistem yang membesar;hindari tinggi elemen tetap pada teks.
- Mode gelap: primer menjadi sage terang, latar krem menjadi hijau sangat gelap, kartu menjadi hijau gelap.
- Setiap ikon yang berdiri sendiri wajib memiliki `aria-label`.

---

## 10. Ringkasan Cepat (Design Tokens Website)

```
color.primary        = #2F5D46
color.secondary      = #7FA05F
color.accent         = #E07B39
color.accent-text    = #9C4E1E
color.background     = #FAF4EC
color.surface        = #FFFFFF
color.text           = #1F3A2E
color.text-muted     = #55665D
color.border         = #DDE5DF
color.info           = #3E6EC4
color.purple         = #6E4FC7
color.danger         = #C13232
color.success        = #2F5D46

radius.card          = 18px
radius.button        = 14px
spacing.unit         = 8px
layout.sidebar       = 248px
layout.topbar        = 72px
layout.page-padding  = 32px
layout.content-max   = 1440px
grid.gap             = 24px
motion.duration      = 250ms
font.family          = Poppins
font.h1              = 30px
font.body            = 14px
touch.min            = 44px
```

---

## 11. Pemetaan Wajib ke FigCraft

File `figcraft/Website Admin - SiPustaka.figcraft` dan `figcraft/Website Petugas - SiPustaka.figcraft` wajib memakai nama variable dan style berikut:

| Variable FigCraft | Style FigCraft | Nilai |
|---|---|---|
| `color/brand-primary` | `Brand/Primary` | `#2F5D46` |
| `color/brand-secondary` | `Color/Secondary` | `#7FA05F` |
| `color/brand-accent` | `Color/Accent` | `#E07B39` |
| `color/accent-text` | `Color/Accent Text` | `#9C4E1E` |
| `color/surface-base` | `Color/Surface Base` | `#FAF4EC` |
| `color/surface-card` | `Color/Surface Card` | `#FFFFFF` |
| `color/text-ink` | `Color/Text Ink` | `#1F3A2E` |
| `color/text-muted` | `Color/Text Muted` | `#55665D` |
| `color/border` | `Color/Border` | `#DDE5DF` |
| `color/status-danger` | `Color/Status Danger` | `#C13232` |
| `color/status-warning` | `Color/Status Warning` | `#9C4E1E` |
| `color/status-info` | `Color/Status Info` | `#3E6EC4` |
| `color/status-purple` | `Color/Status Purple` | `#6E4FC7` |
| `color/success` | `Color/Status Success` | `#2F5D46` |
| `radius/card` | — | `18` |
| `radius/button` | — | `14` |
| `space/unit` | — | `8` |
| `layout/sidebar-width` | — | `248` |
| `layout/topbar-height` | — | `72` |
| `layout/page-padding` | — | `32` |
| `layout/content-max` | — | `1440` |
| `grid/gap` | — | `24` |
| `motion/duration` | — | `250` |
| `font/h1` | — | `30` |
| `font/body` | — | `14` |

> Perubahan warna, radius, atau ukuran harus diperbarui lebih dulu di file MD ini, lalu disinkronkan ke variable/style FigCraft dan ke `web-style.css`.
