# ALUR KERJA PETUGAS — SiPustaka

**Sistem Informasi Perpustakaan Kampus (Web & Mobile)**
Dokumen ini disusun berdasarkan **implementasi kode yang ada di proyek** (`backend/`), bukan hanya rancangan. Semua nama halaman, route, aturan validasi, dan status mengacu pada kode aktual.

---

## 1. Ringkasan Peran Petugas

Petugas adalah staf operasional perpustakaan yang masuk melalui **guard `petugas`** dan bekerja di empat titik utama:

| No | Titik Kerja | Route | Fungsi Utama |
| :-- | :--- | :--- | :--- |
| 1 | **Dashboard Petugas** | `/petugas/dashboard` | Memantau KPI, antrean tindakan, pengajuan mobile, hold shelf, dan denda |
| 2 | **Meja Sirkulasi** | `/petugas/sirkulasi` | Melayani pinjam, kembali, ACC/tolak pengajuan, perpanjangan, denda, dan reservasi |
| 3 | **Riwayat Transaksi** | `/petugas/transaksi` | Mencari, memfilter, dan mengekspor histori sirkulasi (CSV) |
| 4 | **Ringkasan Operasional** | `/petugas/ringkasan` | Tampilan satu halaman untuk seluruh antrean dan KPI petugas |

> **Penting:** Persetujuan pendaftaran anggota baru (ACC akun) **bukan** di panel petugas, melainkan di panel Admin (`/admin/pengajuan`, middleware `admin.petugas`). Petugas hanya melayani anggota yang sudah aktif.

---

## 2. Peta Akses & Halaman

```mermaid
flowchart LR
    PUB["Publik / Anggota"] --> OPAC["OPAC /katalog<br/>(tanpa login)"]
    PUB --> LOGIN["/login<br/>PetugasLoginController"]

    LOGIN -->|"peran = Admin"| ADM["/admin/dashboard<br/>(middleware admin.petugas)"]
    LOGIN -->|"peran = Petugas"| PET["/petugas/dashboard"]
    LOGIN -->|"peran = Kepala"| KEP["/kepala/dashboard<br/>(middleware kepala.petugas)"]

    KEP --> KDASH["Dashboard Pimpinan"]
    KEP --> KLAP["Laporan & Rekap"]
    KEP --> KSPK["SPK Pengadaan"]

    PET --> DASH["Dashboard Petugas"]
    PET --> SIRK["Meja Sirkulasi"]
    PET --> TRX["Riwayat Transaksi"]
    PET --> RING["Ringkasan Operasional"]

    SIRK --> A1["Pinjam"]
    SIRK --> A2["Kembali + Denda"]
    SIRK --> A3["ACC / Tolak Pengajuan Mobile"]
    SIRK --> A4["Perpanjangan"]
    SIRK --> A5["Reservasi / Hold Shelf"]
    SIRK --> A6["Pelunasan Denda"]

    TRX --> E1["Export CSV"]
```

**Daftar route petugas (aktual):**

| Method | Route | Nama Route | Keterangan |
| :--- | :--- | :--- | :--- |
| GET | `/petugas/dashboard` | `petugas.dashboard` | Dashboard + KPI |
| GET | `/petugas/navbar-feed` | `petugas.navbar-feed` | JSON notifikasi navbar |
| GET | `/petugas/sirkulasi` | `petugas.sirkulasi` | Meja sirkulasi (`?q=` cari anggota, `?buku=` cari buku, `?reservasi=` pilih reservasi) |
| POST | `/petugas/sirkulasi/pinjam` | `petugas.sirkulasi.pinjam` | Peminjaman langsung |
| POST | `/petugas/sirkulasi/kembali` | `petugas.sirkulasi.kembali` | Pengembalian per item buku |
| POST | `/petugas/sirkulasi/denda/{denda}/lunas` | `petugas.sirkulasi.denda.lunas` | Pelunasan denda |
| POST | `/petugas/sirkulasi/peminjaman/{peminjaman}/approve` | `petugas.sirkulasi.peminjaman.approve` | ACC pengajuan mobile |
| POST | `/petugas/sirkulasi/peminjaman/{peminjaman}/reject` | `petugas.sirkulasi.peminjaman.reject` | Tolak pengajuan mobile |
| POST | `/petugas/sirkulasi/peminjaman/{peminjaman}/renew` | `petugas.sirkulasi.peminjaman.renew` | Perpanjangan |
| POST | `/petugas/sirkulasi/reservasi/{reservasi}/cancel` | `petugas.sirkulasi.reservasi.cancel` | Batalkan reservasi |
| POST | `/petugas/sirkulasi/selesai` | `petugas.sirkulasi.selesai` | Tutup layanan meja |
| GET | `/petugas/transaksi` | `petugas.transaksi` | Riwayat + filter + paginasi |
| GET | `/petugas/transaksi/export` | `petugas.transaksi.export` | Unduh CSV |
| GET | `/petugas/ringkasan` | `petugas.ringkasan` | Ringkasan operasional |
| POST | `/logout` | `logout` | Keluar (guard petugas) |

---

## 3. Alur Utama Petugas (Satu Shift)

```mermaid
flowchart TD
    START(["Petugas mulai shift"]) --> LOGIN["Buka /login<br/>isi username dan password"]
    LOGIN --> CEK_LOGIN{"Login berhasil?"}
    CEK_LOGIN -- "Tidak" --> LOGIN
    CEK_LOGIN -- "Ya" --> ROLE{"Peran Admin?"}
    ROLE -- "Ya" --> ADMIN["Diarahkan ke /admin/dashboard"]
    ROLE -- "Tidak" --> DASH["/petugas/dashboard"]

    DASH --> PANTAU["Pantau KPI:<br/>Perlu Tindakan, Menunggu ACC,<br/>Transaksi Hari Ini, Denda Belum Lunas"]
    PANTAU --> BUKA["Buka Meja Sirkulasi"]
    BUKA --> CARI["Cari anggota:<br/>scan/ketik NIM-NIDN atau nama"]
    CARI --> TEMU{"Anggota ditemukan?"}
    TEMU -- "Tidak" --> CARI
    TEMU -- "Ya" --> PROFIL["Sistem menyimpan anggota di sesi meja<br/>dan menampilkan profil + riwayat"]

    PROFIL --> PILIH{"Pilih layanan"}
    PILIH -- "Pinjam" --> PINJAM["Proses peminjaman"]
    PILIH -- "Kembali" --> KEMBALI["Proses pengembalian<br/>+ hitung denda"]
    PILIH -- "ACC / Tolak" --> ACC["Proses pengajuan mobile"]
    PILIH -- "Perpanjang" --> RENEW["Perpanjang masa pinjam"]
    PILIH -- "Denda" --> BAYAR["Lunasi denda"]
    PILIH -- "Reservasi" --> RESERV["Serahkan / batalkan reservasi"]

    PINJAM --> HASIL["Sistem mencatat transaksi dan log aktivitas"]
    KEMBALI --> HASIL
    ACC --> HASIL
    RENEW --> HASIL
    BAYAR --> HASIL
    RESERV --> HASIL

    HASIL --> LAGI{"Masih ada anggota lain?"}
    LAGI -- "Ya" --> SELESAI["Klik 'Selesai'<br/>sesi anggota dibersihkan"]
    SELESAI --> CARI
    LAGI -- "Tidak" --> LOGOUT["Logout"]
```

---

## 4. Alur Login & Otorisasi

**File:** `app/Http/Controllers/Auth/PetugasLoginController.php`

```mermaid
flowchart TD
    A(["Akses /login"]) --> B{"Sudah login sebagai petugas?"}
    B -- "Ya" --> C{"Peran Admin?"}
    C -- "Ya" --> C1["Redirect /admin/dashboard"]
    C -- "Tidak" --> C2["Redirect /petugas/dashboard"]
    B -- "Tidak" --> D["Tampilkan form login"]
    D --> E["Validasi username, password, remember"]
    E --> F{"Rate limit terlampaui?<br/>(5 percobaan / 60 detik per username+IP)"}
    F -- "Ya" --> G["Tampilkan pesan tunggu N detik"]
    F -- "Tidak" --> H{"Auth guard petugas berhasil?"}
    H -- "Tidak" --> I["Catat percobaan gagal<br/>pesan kredensial salah"]
    I --> D
    H -- "Ya" --> J["Regenerasi session"]
    J --> C
```

**Aturan:**
- Route `POST /login` juga dilindungi `throttle:10,1` (10 request/menit) selain RateLimiter internal 5 percobaan/60 detik.
- Password disimpan di kolom `password_hash` (bcrypt dari seeder/DB), bukan `password`.
- Hanya `peran = Admin` yang boleh masuk `/admin/*`; peran lain mendapat 403.
- Logout: `auth:petugas` logout, invalidasi session, regenerasi token, kembali ke `/login`.

---

## 5. Alur Meja Sirkulasi

### 5.1 Memulai layanan anggota

1. Petugas membuka `/petugas/sirkulasi`.
2. Sistem menjalankan `ReservationService::expireDue()` — reservasi `Tersedia` yang melewati `batas_ambil` otomatis menjadi `Batal` dan stok dikembalikan.
3. Petugas memindai QR/barcode kartu anggota atau mengetik **NIM/NIDN atau nama** pada panel **Scan / Cari Anggota**. QR kartu anggota aplikasi berisi NIM/NIDN.
4. Jika ditemukan, sistem menyimpan `sirkulasi.anggota_id` di session. Session ini dipakai bersama oleh Dashboard, Navbar Feed, dan Meja Sirkulasi.
5. Panel yang tampil: profil anggota, **seluruh riwayat peminjaman** (10 transaksi per halaman) dengan daftar judul dan status pengembalian, pinjaman aktif, buku yang bisa dikembalikan, daftar denda, reservasi siap diambil, serta katalog buku yang stoknya tersedia.
6. Setelah selesai, petugas menekan **Selesai** (route `petugas.sirkulasi.selesai`) untuk menghapus session anggota dan siap melayani anggota berikutnya.

Scanner USB yang bertindak seperti keyboard dapat dipakai pada kolom scan; atur scanner agar mengirim Enter setelah kode. Tombol **Scan dengan Kamera** tersedia bila browser mendukung `BarcodeDetector` dan akses kamera. Kamera harus diizinkan dan halaman perlu berjalan pada HTTPS atau localhost. Jika tidak didukung, gunakan scanner USB. Membaca kode hanya menjalankan pencarian, tidak langsung menyimpan transaksi.

> Jika petugas membuka dashboard saat masih ada `sirkulasi.anggota_id`, dashboard menampilkan ringkasan anggota yang sedang dilayani.

---

### 5.2 Peminjaman Langsung (di meja)

Setelah anggota dipilih, pindai barcode/QR buku atau masukkan ID buku/ISBN pada kolom peminjaman. Sistem menampilkan kecocokan tepat di urutan pertama; petugas memeriksa judul dan stok lalu menekan **Pinjamkan** untuk mengonfirmasi. ISBN dan ID buku saat ini mengidentifikasi judul, bukan salinan fisik tertentu.

```mermaid
flowchart TD
    START(["Pilih buku lalu klik Pinjamkan"]) --> VAL["Validasi input:<br/>id_anggota, id_buku, durasi 1–30 hari"]
    VAL --> AKTIF{"Anggota aktif?"}
    AKTIF -- "Tidak" --> TOLAK1["Tolak: anggota tidak aktif"]
    AKTIF -- "Ya" --> DENDA{"Ada denda belum lunas?"}
    DENDA -- "Ya" --> TOLAK2["Tolak: lunasi denda dulu"]
    DENDA -- "Tidak" --> SYNC["expireDue + syncBook<br/>(promosikan antrean reservasi)"]

    SYNC --> TX["Mulai DB transaction<br/>lock baris buku"]
    TX --> RES{"Ada reservasi untuk<br/>anggota + buku ini?"}
    RES -- "Ya" --> RESVALID{"Status Tersedia dan<br/>belum lewat batas ambil?"}
    RESVALID -- "Tidak" --> TOLAK3["Tolak: reservasi belum siap / kedaluwarsa"]
    RESVALID -- "Ya" --> CEKRES["Lewati cek stok dan kuota<br/>(stok sudah dialokasikan)"]
    RES -- "Tidak" --> ANTRE{"Masih ada antrean<br/>Menunggu milik anggota ini?"}
    ANTRE -- "Ya" --> TOLAK4["Tolak: buku masih dalam antrean"]
    ANTRE -- "Tidak" --> STOK{"stok_tersedia > 0?"}
    STOK -- "Tidak" --> TOLAK5["Tolak: stok habis"]
    STOK -- "Ya" --> KUOTA{"Kuota aktif < maksimal?"}
    KUOTA -- "Tidak" --> TOLAK6["Tolak: batas buku aktif tercapai"]
    KUOTA -- "Ya" --> SAMA{"Buku sama sedang dipinjam/<br/>diproses anggota ini?"}
    SAMA -- "Ya" --> TOLAK7["Tolak: buku masih dipinjam"]
    SAMA -- "Tidak" --> CEKRES

    CEKRES --> BUAT["Buat Peminjaman:<br/>status Dipinjam, tanggal_pinjam = hari ini,<br/>jatuh tempo = hari ini + durasi"]
    BUAT --> DETAIL["Buat DetailPeminjaman jumlah 1"]
    DETAIL --> RES2{"Dari reservasi?"}
    RES2 -- "Ya" --> COMPLETE["Reservasi → Selesai<br/>(stok tidak dikurangi lagi)"]
    RES2 -- "Tidak" --> DEC["stok_tersedia − 1"]
    COMPLETE --> LOG["Catat LogAktivitas"]
    DEC --> LOG
    LOG --> SUKSES(["Peminjaman berhasil<br/>tampilkan ID dan jatuh tempo"])
```

**Aturan kuota aktif** (`ReservationService::activeItemCount`):
```
(total item pinjaman berstatus Menunggu/Dipinjam/Sebagian yang belum dikembalikan)
+ (total reservasi berstatus Menunggu/Tersedia)
≤ maksimal_buku_per_anggota (default 3)
```

**Catatan penting:** untuk peminjaman yang berasal dari reservasi `Tersedia`, stok **sudah** dikurangi saat reservasi dipromosikan. Karena itu stok tidak dikurangi dua kali.

---

### 5.3 ACC / Tolak Pengajuan Peminjaman dari Mobile

Alur masuknya: anggota mengajukan pinjam lewat aplikasi mobile → `Peminjaman` dibuat dengan status **`Menunggu`** → muncul di panel **Persetujuan Pinjam Langsung**.

```mermaid
flowchart TD
    START(["Pengajuan status Menunggu"]) --> A{"Petugas memilih aksi"}
    A -- "ACC" --> B["Lock data peminjaman"]
    B --> C{"Masih status Menunggu?"}
    C -- "Tidak" --> X1["Gagal: sudah diproses"]
    C -- "Ya" --> D{"Anggota ada dan aktif?"}
    D -- "Tidak" --> X2["Gagal: anggota tidak aktif"]
    D -- "Ya" --> E{"Ada denda belum lunas?"}
    E -- "Ya" --> X3["Gagal: lunasi denda dulu"]
    E -- "Tidak" --> F{"Kuota lain + jumlah pengajuan<br/>≤ batas maksimal?"}
    F -- "Tidak" --> X4["Gagal: kuota terlampaui"]
    F -- "Ya" --> G["Cek stok tiap buku<br/>di pengajuan"]
    G --> H{"Semua stok cukup?"}
    H -- "Tidak" --> X5["Gagal: stok tidak mencukupi"]
    H -- "Ya" --> I["Kurangi stok tiap buku"]
    I --> J["Set petugas, tanggal_pinjam,<br/>jatuh tempo, status Dipinjam"]
    J --> OK(["ACC berhasil + log aktivitas"])

    A -- "Tolak" --> R1["Set status Ditolak"]
    R1 --> R2["syncBook tiap buku<br/>(promosikan antrean reservasi)"]
    R2 --> RO(["Penolakan tercatat"])
```

- ACC tidak membuat baris `DetailPeminjaman` baru; detail sudah dibuat saat pengajuan mobile.
- Durasi mengikuti `durasi_hari` pengajuan (fallback ke default 7), dengan minimal 1 hari.

---

### 5.4 Perpanjangan Masa Pinjam

```mermaid
flowchart TD
    A(["Klik Perpanjang"]) --> B{"Peminjaman aktif?<br/>Dipinjam / Sebagian"}
    B -- "Tidak" --> X1["Tolak: transaksi tidak aktif"]
    B -- "Ya" --> C{"Sudah terlambat?"}
    C -- "Ya" --> X2["Tolak: pinjaman terlambat"]
    C -- "Tidak" --> D{"Ada denda belum lunas?"}
    D -- "Ya" --> X3["Tolak: lunasi denda dulu"]
    D -- "Tidak" --> E{"Jumlah perpanjangan < batas?"}
    E -- "Tidak" --> X4["Tolak: batas perpanjangan tercapai"]
    E -- "Ya" --> F{"Ada buku yang sedang<br/>direservasi anggota lain?"}
    F -- "Ya" --> X5["Tolak: buku direservasi orang lain"]
    F -- "Tidak" --> G["tanggal_jatuh_tempo += hari<br/>jumlah_perpanjangan += 1"]
    G --> OK(["Perpanjangan berhasil + log"])
```

- Input hari: `1–7` hari (default 7).
- Batas perpanjangan default: **1 kali** (`LibrarySettings::batasPerpanjangan`).
- Pengecekan reservasi dilakukan untuk setiap item yang **belum dikembalikan**.

---

### 5.5 Pengembalian Buku + Perhitungan Denda

Pilih anggota terlebih dahulu, lalu pindai barcode/QR atau masukkan ID buku/ISBN pada kolom pengembalian. Daftar pinjaman aktif anggota difilter dengan kode tersebut. Petugas memeriksa judul dan kondisi buku lalu menekan **Kembalikan**. Kode yang tidak cocok tidak akan memproses pengembalian.

```mermaid
flowchart TD
    START(["Petugas pilih buku dan kondisi"]) --> VAL["Validasi id_detail_peminjaman<br/>kondisi: Baik / Rusak / Hilang"]
    VAL --> EXP["expireDue()"]
    EXP --> D1{"Buku sudah pernah dikembalikan?"}
    D1 -- "Ya" --> X1["Tolak: sudah dikembalikan"]
    D1 -- "Tidak" --> D2{"Peminjaman masih aktif?"}
    D2 -- "Tidak" --> X2["Tolak: transaksi selesai"]
    D2 -- "Ya" --> TX["DB transaction + lock detail"]

    TX --> LATE["Hitung hari terlambat:<br/>hari ini − tanggal jatuh tempo"]
    LATE --> LATE2{"Terlambat > 0?"}
    LATE2 -- "Ya" --> F1["Denda keterlambatan =<br/>hari × tarif harian (plafon)"]
    LATE2 -- "Tidak" --> F2["Denda keterlambatan = 0"]
    F1 --> COND
    F2 --> COND{"Kondisi buku?"}

    COND -- "Baik" --> R1["stok_tersedia + 1<br/>syncBook (promosikan antrean)"]
    COND -- "Rusak" --> R2["stok_tersedia + 1<br/>syncBook + denda kerusakan"]
    COND -- "Hilang" --> R3["stok tidak bertambah<br/>jumlah_total − 1 (jika stok < total)<br/>+ denda kehilangan"]

    R1 --> SAVE["Simpan Pengembalian + DetailPengembalian"]
    R2 --> SAVE
    R3 --> SAVE
    SAVE --> SISA{"Masih ada item<br/>belum dikembalikan?"}
    SISA -- "Ya" --> STATUS1["Peminjaman → Sebagian"]
    SISA -- "Tidak" --> STATUS2["Peminjaman → Selesai"]
    STATUS1 --> LOG["Catat LogAktivitas"]
    STATUS2 --> LOG
    LOG --> OK(["Pengembalian berhasil<br/>+ info denda bila ada"])
```

**Rumus denda keterlambatan (aktual):**
```
hari_terlambat = max(0, hari_ini − tanggal_jatuh_tempo)
total = hari_terlambat × tarif_denda_per_hari
jika plafon_denda_maksimum > 0:
    total = min(total, plafon)
```

- Denda keterlambatan dan denda kondisi dicatat sebagai **baris `denda` terpisah** (jenis `Keterlambatan`, `Kerusakan`, atau `Kehilangan`), keduanya berstatus `Belum Lunas`.
- `denda_kondisi` boleh diisi manual; jika kosong memakai default pengaturan.
- Pengembalian bersifat **per item buku**, sehingga satu transaksi bisa selesai bertahap (`Sebagian`).

---

### 5.6 Pelunasan Denda

1. Petugas membuka panel **Tagihan Denda Anggota** (atau dari dashboard → "Tangani").
2. Petugas memilih metode pembayaran yang diizinkan pengaturan (`Tunai`, `QRIS`, atau keduanya).
3. Sistem mengubah denda menjadi `Lunas`, menyimpan `metode_pembayaran` dan `tanggal_pembayaran`.
4. Log aktivitas dicatat; anggota kembali bebas melakukan peminjaman/perpanjangan.
5. Denda yang sudah `Lunas` tidak dapat dilunasi ulang.

---

### 5.7 Reservasi: Hold Shelf, Antrean, dan Pembatalan

```mermaid
stateDiagram-v2
    [*] --> Menunggu: Anggota reservasi via mobile
    Menunggu --> Tersedia: Stok tersedia dan giliran tiba
    Menunggu --> Batal: Dibatalkan, anggota nonaktif, atau sudah punya pinjaman aktif
    Tersedia --> Selesai: Diserahkan dan dicatat sebagai peminjaman
    Tersedia --> Batal: Kedaluwarsa / dibatalkan
    Batal --> [*]
    Selesai --> [*]
```

**Perilaku aktual:**
- Saat reservasi dipromosikan menjadi `Tersedia`, **stok langsung dikurangi** dan `batas_ambil` dihitung **24 jam** ke depan.
- Jika `batas_ambil` jatuh pada hari **Minggu**, batas digeser ke **Senin** (perpustakaan tutup).
- `expireDue()` dipanggil setiap kali dashboard/meja sirkulasi dibuka → reservasi lewat batas otomatis `Batal`, stok dikembalikan, antrean berikutnya dipromosikan.
- Petugas dapat menekan **Layani** pada reservasi `Tersedia`; halaman sirkulasi otomatis terisi anggota dan reservasi tersebut, lalu tinggal klik **Pinjamkan**.
- Jika reservasi `Tersedia` dibatalkan, stok bertambah kembali dan antrean berikutnya dipromosikan.
- Reservasi milik anggota nonaktif atau anggota yang sudah punya pinjaman aktif otomatis dibatalkan saat sinkronisasi.

---

### 5.8 Menutup Layanan Meja

- Tombol **Selesai** menghapus `sirkulasi.anggota_id` dari session.
- Pesan: "Layanan meja selesai. Siap menerima anggota berikutnya."
- Dashboard kembali netral (tanpa anggota di meja), siap untuk anggota berikutnya.

---

## 6. Dashboard, Navbar Feed, dan Riwayat Transaksi

### 6.1 Dashboard Petugas (`/petugas/dashboard`)

KPI yang dihitung dari data nyata:

| KPI | Sumber Data |
| :--- | :--- |
| **Perlu Tindakan** | Denda per anggota + pinjaman aktif + reservasi siap |
| **Menunggu ACC** | `peminjaman.status_peminjaman = Menunggu` |
| **Transaksi Hari Ini** | Jumlah peminjaman hari ini + pengembalian hari ini |
| **Denda Belum Lunas** | Jumlah anggota dengan denda `Belum Lunas` + total nominal |
| **Kas Denda Hari Ini** | Total denda `Lunas` hari ini, dipecah Tunai & QRIS |
| **Terlambat / Aktif / Hold Shelf** | Ringkasan tambahan di panel kas |

Panel dashboard:
1. **Perlu Tindakan** (maks. 10 item, dengan tautan "Proses").
2. **Pengajuan Menunggu Persetujuan** (maks. 5 tampil).
3. **Hold Shelf** (maks. 6 reservasi siap ambil).
4. **Denda Belum Lunas** per anggota.
5. **Kas Denda Hari Ini**.

### 6.2 Navbar Feed (`/petugas/navbar-feed`)

Mengembalikan JSON untuk notifikasi navbar:
- `terlambat_count` — peminjaman aktif yang melewati jatuh tempo.
- `reservasi_siap_count` — reservasi `Tersedia` yang belum kedaluwarsa.
- `mobile_loan_count` — pengajuan `Menunggu`.
- `latest_mobile_loans`, `latest_reservasi_siap` — 5 dan 4 item terbaru.
- `anggota_di_meja` — anggota yang sedang dilayani (dari session).

### 6.3 Riwayat Transaksi (`/petugas/transaksi`)

- Filter: kata kunci `q` (ID, nama, NIM/NIDN, judul), `jenis` (`all`, `pinjam`, `kembali`, `denda`), rentang tanggal `dari`–`sampai`.
- Paginasi 15 baris per halaman.
- Timeline 8 transaksi terakhir.
- **Export CSV** dengan kolom: ID Transaksi, Nama Pemustaka, NIM/NIDN, Jenis, Buku, Jumlah, Tanggal, Status, Denda.

---

## 7. Aturan Bisnis Aktual

Sumber: `app/Support/LibrarySettings.php`, `app/Services/ReservationService.php`, `app/Http/Controllers/Petugas/SirkulasiController.php`.

| Parameter | Default | Dampak ke Petugas |
| :--- | :--- | :--- |
| Durasi pinjam reguler | **7 hari** | Jatuh tempo = tanggal pinjam + durasi |
| Input durasi manual | **1–30 hari** | Validasi form peminjaman |
| Maksimal buku aktif per anggota | **3** | Pinjaman (Menunggu/Dipinjam/Sebagian) + reservasi aktif |
| Batas perpanjangan | **1 kali** | Perpanjangan berikutnya ditolak |
| Hari perpanjangan | **1–7 hari** | Penambahan jatuh tempo |
| Tarif denda per hari | **Rp1.000** | Denda keterlambatan |
| Plafon denda keterlambatan | **Rp31.000** | Batas maksimum denda telat |
| Denda kerusakan | **Rp25.000** | Dapat diubah saat input |
| Denda kehilangan | **Rp50.000** | Dapat diubah saat input |
| Hold reservasi | **24 jam** | Batas ambil; Minggu digeser ke Senin |
| Metode pembayaran | **QRIS & Tunai** | Pilihan pelunasan denda |
| Status anggota | `status_aktif` | Nonaktif tidak boleh pinjam/reservasi |

---

## 8. Lifecycle Status

### 8.1 Status Peminjaman

```mermaid
stateDiagram-v2
    [*] --> Menunggu: Pengajuan dari mobile
    Menunggu --> Dipinjam: ACC petugas
    Menunggu --> Ditolak: Tolak petugas
    Menunggu --> Dibatalkan: Batal dari mobile
    Dipinjam --> Sebagian: Sebagian buku dikembalikan
    Dipinjam --> Selesai: Semua buku dikembalikan
    Sebagian --> Selesai: Sisa buku dikembalikan
    Ditolak --> [*]
    Dibatalkan --> [*]
    Selesai --> [*]
```

| Status | Arti | Aksi Petugas |
| :--- | :--- | :--- |
| `Menunggu` | Pengajuan mobile belum diproses | ACC / Tolak |
| `Dipinjam` | Semua buku masih di tangan anggota | Kembalikan / Perpanjang |
| `Sebagian` | Sebagian buku sudah kembali | Kembalikan sisanya / Perpanjang |
| `Selesai` | Semua buku sudah kembali | — |
| `Ditolak` | Pengajuan ditolak petugas | — |
| `Dibatalkan` | Pengajuan dibatalkan anggota | — |

### 8.2 Status Reservasi

| Status | Arti |
| :--- | :--- |
| `Menunggu` | Dalam antrean, stok belum dialokasikan |
| `Tersedia` | Stok dialokasikan, menunggu diambil (hold 24 jam) |
| `Selesai` | Sudah diambil dan menjadi peminjaman |
| `Batal` | Dibatalkan / kedaluwarsa / anggota tidak aktif / sudah punya pinjaman |

---

## 9. Traceability Kode

| Proses | Controller | Method | View |
| :--- | :--- | :--- | :--- |
| Login petugas | `PetugasLoginController` | `showLoginForm`, `login`, `logout` | `auth.login` |
| Dashboard | `Petugas\DashboardController` | `index` | `petugas.dashboard` |
| Meja sirkulasi | `Petugas\SirkulasiController` | `index` | `petugas.sirkulasi` |
| Pinjam | `Petugas\SirkulasiController` | `pinjam` | redirect ke sirkulasi |
| Kembali | `Petugas\SirkulasiController` | `kembali` | redirect ke sirkulasi |
| Lunasi denda | `Petugas\SirkulasiController` | `lunasiDenda` | redirect ke sirkulasi |
| ACC pengajuan | `Petugas\SirkulasiController` | `approveLoan` | redirect back |
| Tolak pengajuan | `Petugas\SirkulasiController` | `rejectLoan` | redirect back |
| Perpanjangan | `Petugas\SirkulasiController` | `renewLoan` | redirect ke sirkulasi |
| Batalkan reservasi | `Petugas\SirkulasiController` | `cancelReservation` | redirect back |
| Selesai meja | `Petugas\SirkulasiController` | `selesai` | redirect ke sirkulasi |
| Riwayat transaksi | `Petugas\TransaksiController` | `index`, `export` | `petugas.transaksi` |
| Ringkasan | `Petugas\RingkasanController` | `index` | `petugas.ringkasan` |
| Notifikasi navbar | `Support\PetugasNavbarFeed` | `snapshot` | JSON |
| Aturan reservasi & kuota | `Services\ReservationService` | `expireDue`, `syncBook`, `activeItemCount`, `dendaBelumLunas` | — |
| Pengaturan operasional | `Support\LibrarySettings` | getter parameter | — |
| Log aktivitas | `Models\LogAktivitas` | `catat` | — |

---

## 10. Catatan Teknis Implementasi

1. **Atomisitas transaksi:** peminjaman, pengembalian, ACC, dan pembatalan reservasi dibungkus `DB::transaction` dengan `lockForUpdate()` pada baris buku/reservasi/detail untuk mencegah race condition antar-meja.
2. **ID transaksi** dibuat oleh `IdGenerator` dengan pola:
   - Peminjaman: `TRX-P-YYYYMMDD-###`
   - Pengembalian: `TRX-K-YYYYMMDD-###`
   - Detail pinjam: `DP-YYYYMMDD-####`
   - Detail kembali: `DK-YYYYMMDD-####`
   - Denda: `FNE-YYYYMMDD-###`
   - Reservasi: `RSV-YYYYMMDD-###`
3. **Stok buku** adalah *materialized counter* (`buku.stok_tersedia`) yang dijaga oleh service reservasi; bukan hasil `COUNT(*)` histori.
4. **Sinkronisasi reservasi** (`syncBook`) dijalankan saat:
   - peminjaman diproses (untuk menyiapkan antrean berikutnya),
   - buku dikembalikan,
   - reservasi dibatalkan,
   - pengajuan peminjaman ditolak.
5. **Pembersihan otomatis** reservasi kedaluwarsa berjalan setiap dashboard/meja dibuka (`expireDue`), bukan lewat scheduler.
6. **Log aktivitas** mencatat aksi petugas: peminjaman, pengembalian + kondisi, pelunasan denda, ACC, perpanjangan.
7. **Perbedaan dengan dokumen rancangan:** pada implementasi, ACC pendaftaran anggota ada di panel **Admin**, bukan petugas. Petugas tidak memiliki menu pengelolaan anggota/katalog; itu ada di panel admin.

---

## 11. Checklist Operasional Petugas (Ringkas)

**Awal shift**
- [ ] Login sebagai petugas.
- [ ] Buka Dashboard, cek **Menunggu ACC** dan **Perlu Tindakan**.
- [ ] Buka **Hold Shelf**, siapkan buku reservasi yang siap diambil.

**Selama melayani**
- [ ] Scan/cari anggota berdasarkan NIM/NIDN atau nama.
- [ ] Cek status aktif, denda belum lunas, kuota, dan pinjaman aktif.
- [ ] Proses pinjam / kembali / perpanjang / ACC sesuai aturan.
- [ ] Input kondisi buku saat pengembalian (`Baik`/`Rusak`/`Hilang`).
- [ ] Konfirmasi pelunasan denda dengan metode yang valid.
- [ ] Klik **Selesai** sebelum melayani anggota berikutnya.

**Akhir shift**
- [ ] Pastikan tidak ada pengajuan `Menunggu` yang terlewat.
- [ ] Cek kas denda hari ini (Tunai vs QRIS).
- [ ] Cek reservasi `Tersedia` yang mendekati batas ambil.
- [ ] Buka Riwayat Transaksi, ekspor CSV bila diperlukan.
- [ ] Logout.
