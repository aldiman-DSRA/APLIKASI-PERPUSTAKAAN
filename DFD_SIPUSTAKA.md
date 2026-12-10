# Data Flow Diagram (DFD) SiPustaka

Dokumen ini menggambarkan aliran data aplikasi perpustakaan kampus SiPustaka berdasarkan dokumentasi proyek, README, dan migrasi basis data Laravel. Diagram memakai notasi DFD dalam Mermaid: kotak untuk entitas eksternal, lingkaran untuk proses, dan silinder untuk data store.

## Batas dan catatan pemodelan

- Sistem mencakup katalog publik web, dashboard petugas/admin/kepala, dan aplikasi mobile anggota.
- Admin dan Kepala adalah peran petugas dengan kewenangan berbeda; dipisahkan sebagai entitas agar arus informasinya jelas.
- Basis data memakai tabel relasional yang diringkas menjadi beberapa data store pada diagram. Penyimpanan autentikasi petugas/role mengikuti implementasi aplikasi.
- Pendaftaran anggota melalui aplikasi menyimpan pengajuan/status persetujuan. Verifikasi ke sistem akademik eksternal tidak tampak sebagai integrasi terkonfirmasi, sehingga tidak dimodelkan sebagai entitas terhubung.
- Pembayaran denda mencatat metode Tunai atau QRIS. Integrasi payment gateway/QRIS eksternal belum terkonfirmasi.
- Prioritas pengadaan memakai metode SAW. Hasil perhitungan ditampilkan/diunduh; data kriteria dan hasil tidak diasumsikan memiliki tabel permanen tersendiri.
- Diagram konteks dan Level 1 menggunakan batas yang sama dan arus eksternal yang seimbang.

## DFD Level 0 — Diagram Konteks

```mermaid
flowchart LR
    A[Anggota]
    P[Petugas]
    AD[Admin]
    K[Kepala Perpustakaan]
    S((0. Sistem SiPustaka))

    A -->|Data registrasi, login, pencarian, permintaan reservasi/perpanjangan, dan pembayaran| S
    S -->|Status akun, katalog, status pinjaman/reservasi, tagihan, dan bukti transaksi| A
    P -->|Data pemindaian anggota/buku, transaksi sirkulasi, dan konfirmasi pembayaran| S
    S -->|Hasil validasi, daftar transaksi, status buku, dan ringkasan operasional| P
    AD -->|Data akun, buku, data master, pengaturan, dan permintaan laporan/SPK| S
    S -->|Status perubahan, laporan, KPI, dan hasil prioritas pengadaan| AD
    K -->|Permintaan laporan dan analisis pengadaan| S
    S -->|Laporan kinerja, ringkasan koleksi/transaksi, dan ranking pengadaan| K
```

## DFD Level 1 — Proses dan Data Store

```mermaid
flowchart LR
    A[Anggota]
    P[Petugas]
    AD[Admin]
    K[Kepala Perpustakaan]

    PR1((1.0 Autentikasi dan akun))
    PR2((2.0 Katalog dan data master))
    PR3((3.0 Pendaftaran dan anggota))
    PR4((4.0 Sirkulasi peminjaman/pengembalian))
    PR5((5.0 Reservasi dan perpanjangan))
    PR6((6.0 Denda dan pembayaran))
    PR7((7.0 Laporan dan dashboard))
    PR8((8.0 Analisis prioritas pengadaan SAW))

    D1[(D1 Akun: anggota, petugas, role/token)]
    D2[(D2 Koleksi: buku, kategori, penerbit, penulis, lokasi rak)]
    D3[(D3 Sirkulasi: peminjaman, detail, pengembalian, detail)]
    D4[(D4 Reservasi)]
    D5[(D5 Denda)]
    D6[(D6 Pengaturan dan log aktivitas)]
    D7[(D7 Snapshot dashboard)]

    A -->|Kredensial dan permintaan akses| PR1
    PR1 -->|Status login dan identitas akun| A
    PR1 <-->|Data akun dan kredensial| D1
    AD -->|Kelola akun dan hak akses| PR1
    PR1 -->|Status akun/hak akses| AD

    A -->|Kata kunci dan filter katalog| PR2
    PR2 -->|Daftar buku, detail, stok, lokasi| A
    AD -->|Data buku dan data master| PR2
    PR2 -->|Status perubahan katalog| AD
    PR2 <-->|Data koleksi dan master| D2

    A -->|Formulir pendaftaran dan perubahan profil| PR3
    PR3 -->|Status pengajuan dan profil| A
    AD -->|Keputusan persetujuan dan pengelolaan anggota| PR3
    PR3 -->|Daftar pengajuan dan status anggota| AD
    PR3 <-->|Data anggota| D1

    A -->|Permintaan pinjam/perpanjangan dan identitas QR| PR4
    P -->|Hasil scan anggota/buku dan input pengembalian| PR4
    PR4 -->|Hasil validasi, jatuh tempo, dan bukti transaksi| A
    PR4 -->|Status transaksi dan hasil pemrosesan| P
    PR4 <-->|Status anggota dan petugas| D1
    PR4 <-->|Stok dan identitas buku| D2
    PR4 <-->|Header/detail pinjam dan pengembalian| D3
    PR4 -->|Data keterlambatan untuk pembentukan tagihan| PR6

    A -->|Permintaan reservasi/batal| PR5
    PR5 -->|Status dan antrean reservasi| A
    PR5 <-->|Data anggota| D1
    PR5 <-->|Ketersediaan buku| D2
    PR5 <-->|Data pinjaman untuk kelayakan perpanjangan| D3
    PR5 <-->|Data reservasi dan status lifecycle| D4

    A -->|Data pembayaran denda| PR6
    P -->|Konfirmasi pembayaran dan metode| PR6
    PR6 -->|Tagihan dan status pelunasan| A
    PR6 -->|Status pembayaran| P
    PR6 <-->|Data pengembalian dan keterlambatan| D3
    PR6 <-->|Tagihan, tarif, dan status pembayaran| D5
    PR6 <-->|Konfigurasi tarif denda| D6

    AD -->|Permintaan laporan/dashboard| PR7
    K -->|Permintaan laporan| PR7
    PR7 -->|Laporan, KPI, ringkasan operasional| AD
    PR7 -->|Laporan kinerja dan koleksi| K
    PR7 <-->|Data transaksi| D3
    PR7 <-->|Data koleksi| D2
    PR7 <-->|Data reservasi| D4
    PR7 <-->|Data denda| D5
    PR7 <-->|Snapshot KPI| D7

    AD -->|Permintaan ranking pengadaan| PR8
    K -->|Permintaan analisis pengadaan| PR8
    PR8 -->|Ranking prioritas dan rincian skor SAW| AD
    PR8 -->|Ranking prioritas pengadaan| K
    PR8 <-->|Koleksi dan harga satuan| D2
    PR8 <-->|Riwayat sirkulasi untuk indikator kebutuhan| D3
    PR8 <-->|Pengaturan parameter terkait| D6

    PR1 -->|Catatan aktivitas| D6
    PR2 -->|Catatan aktivitas| D6
    PR3 -->|Catatan aktivitas| D6
    PR4 -->|Catatan aktivitas| D6
    PR5 -->|Catatan aktivitas| D6
    PR6 -->|Catatan aktivitas| D6
```

## DFD Level 2 — Rincian Sirkulasi

Diagram ini memecah proses 4.0, serta menunjukkan pertukaran dengan proses 5.0 (reservasi/perpanjangan) dan 6.0 (denda) yang diperlukan untuk menuntaskan sirkulasi.

```mermaid
flowchart LR
    A[Anggota]
    P[Petugas]
    D1[(D1 Akun anggota/petugas)]
    D2[(D2 Buku dan stok)]
    D3[(D3 Peminjaman dan pengembalian)]
    D4[(D4 Reservasi)]
    D5[(D5 Denda)]
    D6[(D6 Pengaturan)]

    S1((4.1 Terima identitas dan permintaan pinjam))
    S2((4.2 Validasi anggota, kelayakan, dan stok))
    S3((4.3 Catat peminjaman dan perbarui stok))
    S4((4.4 Terima dan validasi pengembalian))
    S5((4.5 Catat pengembalian dan perbarui status buku))
    S6((6.1 Hitung/catat denda dan pembayaran))
    S7((5.1 Proses reservasi/perpanjangan))

    A -->|QR anggota, buku yang diminta| S1
    P -->|Hasil scan dan permintaan transaksi| S1
    S1 -->|Identitas dan detail permintaan| S2
    S2 <-->|Status aktif, kelayakan akun| D1
    S2 <-->|Stok dan data buku| D2
    S2 <-->|Pinjaman aktif/riwayat| D3
    S2 <-->|Antrean reservasi| D4
    S2 <-->|Status tunggakan| D5
    S2 -->|Hasil validasi atau alasan penolakan| P
    S2 -->|Hasil validasi| S3
    S3 <-->|Durasi dan aturan pinjam| D6
    S3 -->|Transaksi dan detail pinjaman| D3
    S3 -->|Pengurangan stok tersedia| D2
    S3 -->|Bukti dan tanggal jatuh tempo| A
    S3 -->|Status transaksi| P

    A -->|Buku yang dikembalikan| S4
    P -->|Scan buku dan kondisi pengembalian| S4
    S4 <-->|Pinjaman dan detail yang belum kembali| D3
    S4 -->|Data pengembalian valid| S5
    S5 -->|Tanggal kembali dan detail pengembalian| D3
    S5 -->|Penambahan stok/status ketersediaan| D2
    S5 -->|Data keterlambatan atau kerusakan| S6
    S6 <-->|Tarif dan aturan denda| D6
    S6 -->|Tagihan baru/status pembayaran| D5
    A -->|Pembayaran dan metode Tunai/QRIS| S6
    P -->|Konfirmasi pembayaran| S6
    S6 -->|Status tagihan| A
    S6 -->|Status pembayaran| P

    A -->|Permintaan perpanjangan atau reservasi| S7
    S7 <-->|Batas perpanjangan/status pinjaman| D3
    S7 <-->|Ketersediaan buku dan pembaruan stok bila relevan| D2
    S7 <-->|Status antrean reservasi| D4
    S7 -->|Persetujuan/penolakan dan status reservasi| A
    S7 -->|Perubahan jatuh tempo bila disetujui| D3
```

## Ringkasan elemen DFD

### Entitas eksternal

| Entitas | Data yang dikirim | Data yang diterima |
| --- | --- | --- |
| Anggota | Registrasi, login, pencarian, permintaan pinjam/perpanjang/reservasi, pembayaran | Katalog, status akun/transaksi, tagihan, bukti transaksi |
| Petugas | Hasil scan, input pengembalian, konfirmasi pembayaran | Hasil validasi, daftar/status transaksi |
| Admin | Pengelolaan akun/katalog/data master, permintaan laporan dan analisis | Status perubahan, laporan, KPI, ranking SAW |
| Kepala Perpustakaan | Permintaan laporan dan analisis | Laporan dan ranking prioritas pengadaan |

### Data store

| Kode | Isi ringkas | Contoh tabel terkonfirmasi |
| --- | --- | --- |
| D1 | Akun dan identitas | `anggota`, `petugas`, `users`, `personal_access_tokens` |
| D2 | Katalog dan data master | `buku`, `kategori`, `penerbit`, `penulis`, `buku_penulis`, `lokasi_rak` |
| D3 | Sirkulasi | `peminjaman`, `detail_peminjaman`, `pengembalian`, `detail_pengembalian` |
| D4 | Reservasi | `reservasi` |
| D5 | Denda | `denda` |
| D6 | Konfigurasi dan audit | `pengaturan`, `log_aktivitas` |
| D7 | Ringkasan dashboard tersimpan | `dashboard_snapshots` |

### Proses

1. **Autentikasi dan akun:** memvalidasi kredensial serta akses menurut peran.
2. **Katalog dan data master:** mencari dan menampilkan buku serta mengelola metadata koleksi.
3. **Pendaftaran dan anggota:** menyimpan pengajuan dan mengelola status/profil anggota.
4. **Sirkulasi:** memvalidasi dan mencatat peminjaman/pengembalian serta mengubah stok.
5. **Reservasi dan perpanjangan:** mengelola status reservasi dan kelayakan perpanjangan.
6. **Denda dan pembayaran:** membentuk tagihan serta mencatat status dan metode pembayaran.
7. **Laporan dan dashboard:** membaca data operasional untuk laporan, KPI, dan ringkasan.
8. **Analisis pengadaan SAW:** mengolah kriteria dan indikator koleksi/transaksi menjadi ranking prioritas.

## Asumsi yang perlu dikonfirmasi

- Sumber verifikasi NIM/NIDN: proses internal/manual atau integrasi sistem akademik.
- Apakah pembayaran QRIS hanya dicatat petugas atau terhubung ke penyedia pembayaran.
- Kriteria, bobot, dan sumber nilai yang tepat pada perhitungan SAW; hasil DFD ini hanya menunjukkan arus tingkat sistem.
- Struktur tabel `users` dan relasi peran spesifik dapat berbeda menurut konfigurasi autentikasi saat ini.

