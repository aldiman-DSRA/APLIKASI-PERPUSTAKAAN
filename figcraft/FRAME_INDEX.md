# Indeks Frame Desain SiPustaka

Semua frame desain UI/UX aplikasi perpustakaan kampus SiPustaka.
Design tokens mengacu pada `Aturan_Desain_UI_UX_Website_Perpustakaan.md`.

---

## WEB — Panel Petugas & Admin (Desktop 1440px)

| No | File | Frame | Keterangan |
|----|------|-------|------------|
| 01 | `01_Login.figcraft` | Login | Halaman masuk petugas & admin |
| 02 | `02_Dashboard_Petugas.figcraft` | Dashboard Petugas | Statistik harian, action items terlambat & reservasi siap, hold shelf |
| 03 | `03_Meja_Sirkulasi.figcraft` | Meja Sirkulasi | Cari anggota, pinjaman aktif, panel pinjam/kembalikan buku |
| 04 | `04_Riwayat_Transaksi.figcraft` | Riwayat Transaksi | Log gabungan pinjam & kembali, status denda |
| 05 | `05_Dashboard_Admin.figcraft` | Dashboard Admin | Ringkasan sistem: anggota, buku, transaksi, denda |
| 06 | `06_Pengajuan_Anggota.figcraft` | Pengajuan Anggota | Daftar pengajuan pending, approve/reject |
| 07 | `07_Akun_Hak_Akses.figcraft` | Akun & Hak Akses | CRUD akun petugas (Admin/Petugas/Kepala) |
| 08 | `08_Pengaturan_Sistem.figcraft` | Pengaturan Sistem | Kuota, durasi, tarif denda, konfigurasi sistem |
| 09 | `09_Manajemen_Buku.figcraft` | Manajemen Buku — Index | Tabel buku: search, filter kategori, stok, aksi edit/hapus |
| 09 | `09_Manajemen_Buku.figcraft` | Manajemen Buku — Form | Form tambah/edit: ISBN, judul, penulis multi-select, kategori, penerbit, rak, stok |
| 10 | `10_Manajemen_Anggota.figcraft` | Manajemen Anggota — Index | Tabel anggota: filter jenis (Mahasiswa/Dosen/Tendik), status, pinjaman aktif |
| 10 | `10_Manajemen_Anggota.figcraft` | Manajemen Anggota — Form | Form tambah/edit: NIM/NIDN, jenis, nama, prodi, email, password, upload foto |
| 11 | `11_Master_Data.figcraft` | Master Data — Tabs | 4 tab (Kategori, Penerbit, Penulis, Lokasi Rak) dalam 1 halaman |
| 11 | `11_Master_Data.figcraft` | Master Data — Form Modal | Modal tambah/edit tiap entitas master |
| 12 | `12_Laporan.figcraft` | Laporan & Ekspor | Filter periode, 4 KPI ringkasan, tabel transaksi, ekspor PDF/Excel |
| 17 | `17_SPK_Pengadaan.figcraft` | SPK Pengadaan Buku (SAW) | 6 frame (2 halaman): Form SPK, State Validasi Error & Periode Kustom, Hasil & Grafik Top 10, Detail Ranking & Matriks Normalisasi, User Flow, dan Design Tokens |

---

## MOBILE — Aplikasi Anggota (390 × 844 px)

| No | File | Frame | Keterangan |
|----|------|-------|------------|
| 13 | `13_Mobile_Auth.figcraft` | Splash Screen | Layar pembuka dengan logo dan loading bar |
| 13 | `13_Mobile_Auth.figcraft` | Login | Form NIM/NIDN + password, link ke register |
| 13 | `13_Mobile_Auth.figcraft` | Register | Form lengkap: NIM/NIDN, nama, jenis, prodi, email, password + info verifikasi petugas |
| 14 | `14_Mobile_Dashboard_Anggota.figcraft` | Dashboard Anggota | 2 KPI (pinjaman aktif, denda), kartu pinjaman aktif, aksi cepat, bottom nav |
| 15 | `15_Mobile_Katalog_Detail.figcraft` | Katalog Buku | Search bar, chip filter kategori, list buku dengan stok |
| 15 | `15_Mobile_Katalog_Detail.figcraft` | Detail Buku | Cover, info lengkap (penulis/penerbit/kategori/lokasi rak/stok), tombol Reservasi |
| 16 | `16_Mobile_Pinjaman_Denda_Profil.figcraft` | Riwayat Pinjaman | Tab Aktif/Selesai/Semua, kartu pinjaman + tombol Perpanjang, status terlambat |
| 16 | `16_Mobile_Pinjaman_Denda_Profil.figcraft` | Profil Anggota | Avatar, info diri, tombol edit profil, ganti password, keluar |

---

## Halaman Belum Dibuatkan Frame

Frame di bawah ini terdaftar di codebase/PRD namun belum memiliki file figcraft tersendiri.
Tambahkan sebagai file baru atau tambahkan frame ke file yang sudah ada.

| Halaman | Keterangan |
|---------|------------|
| Mobile — Daftar Denda | Riwayat denda, status bayar/belum, metode pembayaran |
| Mobile — Reservasi Saya | Daftar reservasi aktif, status (Menunggu/Tersedia/Batal), tombol Batalkan |
| Mobile — Edit Profil | Form update email & nomor telepon |
| Mobile — Ganti Password | Form current password + new password + confirm |

---

## Design Tokens Acuan

```
color.primary      = #2F5D46   (tombol utama, nav aktif, sukses)
color.secondary    = #7FA05F   (ilustrasi, progress bar)
color.accent       = #E07B39   (ikon, garis, batang — JANGAN untuk teks kecil)
color.accent-text  = #9C4E1E   (teks peringatan, denda belum lunas)
color.background   = #FAF4EC   (latar halaman)
color.surface      = #FFFFFF   (kartu, input, sidebar)
color.text         = #1F3A2E   (judul, angka KPI)
color.muted        = #55665D   (keterangan, placeholder)
color.border       = #DDE5DF   (border input, divider)
color.info         = #3E6EC4   (status dipinjam aman, link)
color.purple       = #6E4FC7   (reservasi, antrean)
color.danger       = #C13232   (terlambat, error)

radius.card        = 18px
radius.button      = 14px
font               = Poppins
layout.sidebar     = 248px
layout.topbar      = 72px
layout.padding     = 32px
grid.gap           = 24px
```
