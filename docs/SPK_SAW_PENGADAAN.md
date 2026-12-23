# RANCANGAN SPK PRIORITAS PENGADAAN BUKU — METODE SAW

**Sistem Pendukung Keputusan di Panel Admin SiPustaka**
Status: **diimplementasikan** di panel admin (`/admin/spk/pengadaan`) dan portal pimpinan (`/kepala/spk/pengadaan`)
Metode: **Simple Additive Weighting (SAW)**

Dokumen ini memperbarui usulan sebelumnya dengan menambahkan **kriteria cost**. Tujuannya agar ranking pengadaan tidak hanya mengejar buku yang paling sering dipinjam, tetapi juga mempertimbangkan **efisiensi anggaran**.

---

## 1. Tujuan

Membantu Admin dan Kepala Perpustakaan menentukan **prioritas judul buku yang perlu ditambah eksemplarnya** secara objektif, terukur, dan dapat diaudit.

Output yang diharapkan:

1. Ranking judul buku berdasarkan skor SAW.
2. Nilai setiap kriteria per buku, sehingga keputusan bisa dijelaskan.
3. Rekomendasi jumlah eksemplar (opsional, dihitung terpisah dari skor).
4. Export CSV/PDF untuk lampiran laporan pengadaan.
5. Histori perhitungan sebagai bukti pengambilan keputusan.

> SPK ini **tidak otomatis membuat pesanan pembelian**. Hasilnya adalah daftar prioritas yang masih diputuskan manusia.

---

## 2. Ruang Lingkup

| Aspek | Keterangan |
| :--- | :--- |
| Pengguna | Admin dan Kepala Perpustakaan |
| Lokasi | Panel admin, menu **SPK Pengadaan** |
| Data utama | `buku`, `peminjaman`, `detail_peminjaman`, `reservasi`, `detail_pengembalian`, `penerbit` |
| Sifat perhitungan | *On the fly* dari data periode, dengan opsi simpan snapshot |
| Satuan nilai | Rasio 0–1 setelah normalisasi |
| Mata uang | Rupiah, tanpa desimal |

---

## 3. Kriteria dan Bobot

### 3.1 Kriteria utama (5 kriteria)

| Kode | Kriteria | Jenis | Bobot | Rumus / Sumber Data |
| :--- | :--- | :--- | ---: | :--- |
| **C1** | Frekuensi peminjaman | Benefit | **35%** | `SUM(detail_peminjaman.jumlah)` pada peminjaman berstatus `Dipinjam`, `Sebagian`, `Selesai` dalam periode |
| **C2** | Antrean reservasi | Benefit | **20%** | `COUNT(reservasi)` berstatus `Menunggu` atau `Tersedia` saat perhitungan |
| **C3** | Tekanan stok | Benefit | **15%** | `(jumlah_total - stok_tersedia) / jumlah_total`, dibatasi 0–1 |
| **C4** | Kerusakan / kehilangan | Benefit | **10%** | `COUNT(detail_pengembalian)` dengan `kondisi_buku` = `Rusak` atau `Hilang` dalam periode |
| **C5** | Harga satuan buku | **Cost** | **20%** | `buku.harga_satuan`; semakin murah semakin baik |

**Total bobot = 100%.**

### 3.2 Alasan kriteria cost

| Kriteria | Alasan |
| :--- | :--- |
| **C5 Harga satuan** | Anggaran perpustakaan terbatas. Dua buku dengan permintaan sama sebaiknya diprioritaskan yang lebih murah agar jumlah judul yang bisa dibeli lebih banyak. |

Dengan adanya cost, SAW tidak lagi hanya menjawab **“buku mana yang paling dibutuhkan?”**, tetapi juga **“buku mana yang paling layak dibeli dengan anggaran yang tersedia?”**

### 3.3 Bobot sebelum dan sesudah penambahan cost

| Kriteria | Bobot lama | Bobot baru |
| :--- | ---: | ---: |
| C1 Frekuensi peminjaman | 35% | **35%** |
| C2 Antrean reservasi | 25% | **20%** |
| C3 Tekanan stok | 25% | **15%** |
| C4 Kerusakan / kehilangan | 15% | **10%** |
| C5 Harga satuan | — | **20%** |

Bobot ini adalah **default**. Admin tetap bisa mengubahnya selama totalnya 100%.

> **Yang tidak dijadikan kriteria:** jumlah denda. Denda menunjukkan keterlambatan anggota, bukan tingkat kebutuhan atau kelayakan pengadaan buku.

---

## 4. Definisi Operasional Kriteria

### C1 — Frekuensi peminjaman

- Dihitung per `id_buku` dari `detail_peminjaman`.
- Status peminjaman yang dihitung: `Dipinjam`, `Sebagian`, `Selesai`.
- Status `Menunggu`, `Ditolak`, dan `Dibatalkan` **tidak** dihitung karena bukan peminjaman yang benar-benar terjadi.
- Gunakan `SUM(detail_peminjaman.jumlah)`, bukan `COUNT(*)`, agar sesuai jumlah eksemplar.
- Periode default: **12 bulan terakhir**; dapat diubah menjadi 6, 24, atau rentang tanggal.

### C2 — Antrean reservasi

- Dihitung dari `reservasi` berstatus `Menunggu` dan `Tersedia`.
- Keduanya menunjukkan permintaan yang belum terlayani.
- Reservasi `Selesai` dan `Batal` tidak dihitung.
- Bersifat **snapshot saat tombol Hitung ditekan**, bukan rata-rata periode.

### C3 — Tekanan stok

```
C3 = (jumlah_total - stok_tersedia) / jumlah_total
```

- Nilai 0 berarti semua eksemplar tersedia.
- Nilai 1 berarti seluruh eksemplar sedang tidak tersedia.
- Jika `jumlah_total = 0`, nilai C3 = 0.
- Jika karena ketidaksesuaian data `stok_tersedia > jumlah_total`, nilai dibatasi maksimum 1.

### C4 — Kerusakan / kehilangan

- Dihitung dari `detail_pengembalian` yang terhubung ke `detail_peminjaman`.
- Kondisi yang dihitung: `Rusak` dan `Hilang`.
- Satu baris `detail_pengembalian` mewakili satu eksemplar, sehingga digunakan `COUNT(*)`, bukan `SUM(jumlah)`.
- Periode mengikuti filter tanggal pengembalian.

### C5 — Harga satuan buku (cost)

- Nilai diambil dari kolom baru `buku.harga_satuan`.
- Semakin **rendah** harga, semakin **baik** nilai normalisasinya.
- Harga dalam Rupiah, tanpa desimal.
- Jika harga kosong, gunakan **median harga pada kategori yang sama** dan tandai sebagai `estimasi`. Jika kategori juga tidak punya data harga, beri nilai normalisasi C5 = 0 (dianggap paling tidak efisien) agar buku tersebut tidak otomatis menang.

---

## 5. Data yang Perlu Ditambahkan

### 5.1 Migrasi utama

```php
Schema::table('buku', function (Blueprint $table) {
    $table->decimal('harga_satuan', 12, 2)->nullable()->after('tahun_terbit');
});
```

Perubahan pendukung:

1. Form **tambah/edit buku** di admin: input harga satuan.
2. Harga satuan sudah tercantum langsung di `database/seeders/sipustaka_catalog_seed.sql`
   (dan `sipustaka_seed.sql`), sehingga tidak perlu seeder terpisah agar halaman SPK bisa
   dicoba. Untuk database yang sudah berjalan, isi harga lewat form **tambah/edit buku** di admin.
3. Validasi: harga `>= 0`.

### 5.2 Opsi cepat tanpa migrasi

Jika ingin menghindari perubahan skema terlebih dahulu, kriteria C5 dapat diganti sementara dengan kriteria cost dari data yang sudah ada:

| Kode | Kriteria cost alternatif | Sumber Data | Catatan |
| :--- | :--- | :--- | :--- |
| C5 | Kepadatan koleksi | `buku.jumlah_total` | Semakin banyak eksemplar sudah dimiliki, semakin rendah prioritas tambahan |

Namun opsi ini **kurang direkomendasikan** karena tumpang tindih dengan C3 (tekanan stok). Kriteria harga satuan tetap yang paling relevan untuk pengadaan.

---

## 6. Langkah Perhitungan SAW

```mermaid
flowchart TD
    A["Admin membuka menu SPK Pengadaan"] --> B["Pilih periode dan bobot kriteria"]
    B --> C{"Total bobot = 100%?"}
    C -- "Tidak" --> D["Tampilkan pesan validasi"]
    C -- "Ya" --> E["Ambil data per buku dari database"]
    E --> F["Bangun matriks keputusan X"]
    F --> G["Normalisasi benefit: r = x / max(x)"]
    G --> H["Normalisasi cost: r = min(x) / x"]
    H --> I["Hitung skor: V = jumlah w x r"]
    I --> J["Urutkan skor dari terbesar"]
    J --> K["Tampilkan ranking dan rekomendasi"]
    K --> L["Export CSV atau PDF"]
    K --> M["Simpan snapshot perhitungan"]
```

### 6.1 Matriks keputusan

Baris = alternatif (buku), kolom = kriteria (C1–C5).

```
X = [ x11 x12 x13 x14 x15 ]
    [ x21 x22 x23 x24 x25 ]
    [ ...                 ]
```

### 6.2 Normalisasi

**Benefit:**

```
r_ij = x_ij / max(x_j)
```

**Cost:**

```
r_ij = min(x_j) / x_ij
```

Aturan khusus cost:

- Jika `x_ij = 0`, maka `r_ij = 1` karena biaya nol adalah nilai terbaik.
- Jika seluruh nilai kriteria cost = 0, maka semua `r_ij = 1`.
- Jangan membagi dengan nol.

### 6.3 Skor akhir

```
V_i = Σ (w_j × r_ij)
```

`V_i` adalah skor buku ke-i. Ranking ditentukan dari `V_i` terbesar ke terkecil.

### 6.4 Rekomendasi jumlah eksemplar (opsional)

Skor SAW menentukan **urutan prioritas**, bukan jumlah eksemplar. Jumlah bisa dihitung terpisah, misalnya:

```
usulan_tambahan = ceil(antrean_reservasi / rasio_peminjaman_per_eksemplar)
```

Batasi dengan pagu anggaran dan jumlah maksimum per judul agar tidak menumpuk pada satu buku.

---

## 7. Contoh Perhitungan

### 7.1 Data mentah

Bobot: C1 35%, C2 20%, C3 15%, C4 10%, C5 20%.

| Buku | C1 | C2 | C3 | C4 | C5 Harga (Rp) |
| :--- | ---: | ---: | ---: | ---: | ---: |
| Buku A | 40 | 12 | 0,90 | 3 | 85.000 |
| Buku B | 25 | 5 | 0,50 | 1 | 60.000 |
| Buku C | 10 | 1 | 0,20 | 0 | 120.000 |

Nilai maksimum benefit: C1 = 40, C2 = 12, C3 = 0,90, C4 = 3.
Nilai minimum cost: C5 = 60.000.

### 7.2 Matriks normalisasi

| Buku | C1 | C2 | C3 | C4 | C5 |
| :--- | ---: | ---: | ---: | ---: | ---: |
| Buku A | 1,000 | 1,000 | 1,000 | 1,000 | 0,706 |
| Buku B | 0,625 | 0,417 | 0,556 | 0,333 | 1,000 |
| Buku C | 0,250 | 0,083 | 0,222 | 0,000 | 0,500 |

Contoh C5 Buku A: `60.000 / 85.000 = 0,706`.

### 7.3 Skor akhir

| Buku | Perhitungan | Skor | Rank |
| :--- | :--- | ---: | ---: |
| Buku A | `0,35(1) + 0,20(1) + 0,15(1) + 0,10(1) + 0,20(0,706)` | **0,941** | 1 |
| Buku B | `0,35(0,625) + 0,20(0,417) + 0,15(0,556) + 0,10(0,333) + 0,20(1)` | **0,619** | 2 |
| Buku C | `0,35(0,250) + 0,20(0,083) + 0,15(0,222) + 0,10(0) + 0,20(0,500)` | **0,238** | 3 |

**Kesimpulan:** Buku A tetap prioritas utama karena unggul di seluruh kriteria benefit, meskipun harganya bukan yang termurah. Buku B lebih murah, tetapi permintaan dan tekanannya lebih rendah. Buku C tertinggal karena permintaan rendah dan harganya paling mahal.

---

## 8. Penempatan di Panel Admin

### 8.1 Menu

Tambahkan menu baru di sidebar admin, setelah **Laporan dan Backup**:

```
SPK Pengadaan  →  /admin/spk/pengadaan
```

### 8.2 Route

| Method | Route | Nama Route | Fungsi |
| :--- | :--- | :--- | :--- |
| GET | `/admin/spk/pengadaan` | `admin.spk.pengadaan.index` | Form periode, bobot, dan ringkasan data |
| POST | `/admin/spk/pengadaan/hitung` | `admin.spk.pengadaan.hitung` | Proses SAW dan tampilkan hasil |
| GET | `/admin/spk/pengadaan/hasil` | `admin.spk.pengadaan.hasil` | Tampilkan hasil perhitungan terakhir |
| GET | `/admin/spk/pengadaan/export` | `admin.spk.pengadaan.export` | Export CSV hasil terakhir |
| GET | `/kepala/spk/pengadaan` | `kepala.spk.pengadaan.index` | Form periode, bobot, dan ringkasan data (portal pimpinan) |
| POST | `/kepala/spk/pengadaan/hitung` | `kepala.spk.pengadaan.hitung` | Proses SAW dan tampilkan hasil (portal pimpinan) |
| GET | `/kepala/spk/pengadaan/hasil` | `kepala.spk.pengadaan.hasil` | Tampilkan hasil perhitungan terakhir (portal pimpinan) |
| GET | `/kepala/spk/pengadaan/export` | `kepala.spk.pengadaan.export` | Export CSV hasil terakhir (portal pimpinan) |

Route admin memakai middleware `auth:petugas` dan `admin.petugas`.
Route kepala memakai middleware `auth:petugas` dan `kepala.petugas`.
Snapshot/riwayat permanen belum diimplementasikan; hasil terakhir disimpan di session.

### 8.3 Komponen

| Komponen | Nama yang disarankan | Tanggung Jawab |
| :--- | :--- | :--- |
| Controller | `App\Http\Controllers\Admin\SpkPengadaanController` | Validasi input, ambil data, panggil service, kirim ke view |
| Service | `App\Services\Spk\SawService` | Normalisasi, skor, ranking, penanganan nilai nol |
| Service data | `App\Services\Spk\PengadaanDataService` | Query agregasi C1–C5 per buku |
| Request | `App\Http\Requests\Admin\HitungSpkRequest` | Validasi periode dan bobot |
| View | `admin/spk/pengadaan/index.blade.php` | Form dan ringkasan |
| View | `admin/spk/pengadaan/hasil.blade.php` | Tabel ranking dan detail nilai |
| Export | `admin/spk/pengadaan/export.blade.php` atau streamed CSV | Unduhan hasil |
| Log | `LogAktivitas` kategori `spk` | Catat siapa menghitung, kapan, dan bobot yang dipakai |

### 8.4 Isi halaman

1. **Filter periode**: 6, 12, 24 bulan, atau rentang tanggal.
2. **Input bobot** C1–C5 dengan label `Benefit` / `Cost`.
3. **Validasi total bobot** harus 100%.
4. **Tombol Hitung SAW**.
5. **Tabel hasil**:
   - Rank
   - Judul, kategori, penerbit
   - Nilai mentah C1–C5
   - Skor SAW
   - Rekomendasi tindakan
6. **Tombol Export CSV/PDF**.
7. **Tombol Simpan Snapshot** (opsional).
8. **Top 5 ringkas** di dashboard admin (opsional).

---

## 9. Struktur Database

### 9.1 Opsi A — MVP tanpa tabel hasil

Simpan bobot default di tabel `pengaturan`:

```
spk_c1_bobot = 0.35
spk_c2_bobot = 0.20
spk_c3_bobot = 0.15
spk_c4_bobot = 0.10
spk_c5_bobot = 0.20
spk_periode_bulan = 12
```

Hasil dihitung ulang setiap kali tombol ditekan. Paling cepat dibuat, tetapi tidak ada histori.

### 9.2 Opsi B — dengan histori (disarankan untuk laporan)

```
spk_perhitungan
- id_perhitungan        string, PK
- periode_mulai         date
- periode_selesai       date
- bobot_snapshot        json
- jumlah_alternatif     integer
- id_petugas            string, FK ke petugas
- created_at            timestamp

spk_hasil
- id_hasil              string, PK
- id_perhitungan        string, FK
- id_buku               string, FK
- nilai_c1 .. nilai_c5  decimal
- skor                  decimal
- peringkat             integer
- rekomendasi           text, nullable

spk_kriteria (opsional)
- id_kriteria           string, PK
- kode                  string, unik
- nama                  string
- jenis                 enum('benefit', 'cost')
- bobot_default         decimal
- aktif                 boolean
```

Dengan opsi B, bobot dan hasil saat sidang bisa ditunjukkan persis seperti ketika dihitung, meskipun data transaksi sudah berubah.

---

## 10. Aturan Validasi dan Edge Case

| Kasus | Penanganan |
| :--- | :--- |
| Total bobot bukan 100% | Tolak dengan pesan validasi; jangan diam-diam menormalkan |
| Bobot negatif | Tolak |
| Data peminjaman kosong | Semua skor 0; tampilkan pesan "belum ada data pada periode ini" |
| `jumlah_total = 0` pada C3 | Nilai C3 = 0 |
| Harga kosong | Pakai median kategori, tandai `estimasi`; jika tetap kosong, beri nilai normalisasi C5 = 0 |
| Semua harga = 0 | Semua nilai cost C5 = 1 |
| Buku baru tanpa riwayat | Akan ranking bawah; beri opsi "sertakan buku baru" atau daftar terpisah |
| Judul sama, edisi berbeda | Hitung per `id_buku`; jangan digabung otomatis |
| Data stok tidak konsisten | Batasi C3 maksimum 1 dan catat peringatan |
| Perhitungan diulang | Hasil berubah mengikuti data terbaru; gunakan snapshot untuk audit |

---

## 11. Rencana Implementasi

| Tahap | Pekerjaan | Output |
| :--- | :--- | :--- |
| 1 | Finalisasi kriteria dan bobot | Dokumen ini disetujui |
| 2 | Migrasi `harga_satuan` | Skema database siap |
| 3 | Update form master buku | Admin bisa mengisi data cost |
| 4 | Buat `SawService` dan unit test | Perhitungan terbukti benar |
| 5 | Buat `PengadaanDataService` | Query agregasi C1–C5 |
| 6 | Buat controller, request, route, view | Halaman SPK berjalan |
| 7 | Tambah export CSV/PDF | Hasil bisa dilampirkan |
| 8 | Tambah snapshot dan log aktivitas | Perhitungan dapat diaudit |
| 9 | Uji sensitivitas bobot dan black-box testing | Laporan pengujian lengkap |

### 11.1 Pengujian yang disarankan

1. **Unit test SawService** memakai matriks contoh pada bagian 7; pastikan skor `0,941`, `0,619`, `0,238`.
2. **Cost dengan nilai nol** tidak menghasilkan pembagian dengan nol.
3. **Total bobot tidak 100%** menghasilkan error validasi.
4. **Akses non-admin** ke route SPK admin menghasilkan 403; role Kepala memakai route `/kepala/spk/*` dan tidak dapat membuka route admin.
5. **Data kosong** menampilkan pesan yang tepat, bukan error.
6. **Harga kosong** memakai median kategori.
7. **Export CSV** berisi kolom rank, judul, C1–C5, skor, dan rekomendasi.
8. **Snapshot** menyimpan bobot dan hasil yang sama dengan saat perhitungan.

---

## 12. Catatan untuk Laporan / Sidang

Sertakan:

1. Definisi SPK dan alasan memilih SAW: sederhana, deterministik, mudah dijelaskan, dan mudah diaudit.
2. Tabel kriteria, jenis, bobot, dan sumber data.
3. Matriks keputusan awal.
4. Matriks normalisasi benefit dan cost.
5. Perhitungan skor dan ranking.
6. *Screenshot* halaman admin.
7. Uji sensitivitas bobot ±10% untuk melihat stabilitas 5 besar.
8. *Black-box testing* akses, validasi bobot, data kosong, dan export.
9. Keterbatasan:
   - Bobot bersifat subjektif.
   - SAW bersifat kompensasi: nilai tinggi di satu kriteria bisa menutupi nilai rendah di kriteria lain.
   - Harga satuan belum ada di database awal, sehingga perlu ditambahkan.
   - Buku baru tanpa riwayat akan selalu ranking bawah.
   - Belum memperhitungkan pagu anggaran secara otomatis.

---

## 13. Ringkasan Perubahan dari Rancangan Awal

| Hal | Sebelum | Sesudah |
| :--- | :--- | :--- |
| Jumlah kriteria | 4 (semua benefit) | **5 (4 benefit + 1 cost)** |
| Bobot | 35 / 25 / 25 / 15 | **35 / 20 / 15 / 10 / 20** |
| Kriteria cost | Belum ada | **Harga satuan** |
| Data tambahan | Tidak ada | `buku.harga_satuan` |
| Fokus keputusan | Kebutuhan saja | **Kebutuhan dan efisiensi anggaran** |
| Output | Ranking kebutuhan | **Ranking prioritas pembelian yang lebih layak dijalankan** |
