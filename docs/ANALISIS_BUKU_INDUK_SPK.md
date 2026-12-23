# Analisis Kesesuaian `buku_induk.xlsx` dengan Proyek SiPustaka

## Ringkasan
File `docs/buku_induk.xlsx` **sesuai sebagai data sumber/master buku (katalog + harga)**, tetapi **belum cukup untuk dijadikan data perhitungan SPK SAW secara utuh**. SPK di proyek ini menghitung ranking dari data transaksi/stok di database, bukan dari file Excel ini saja.

- Sheet: `10 Koleksi Perpustakaan`
- Jumlah data: **10 judul**
- Sumber format: ekspor bergaya SLiMS (terlihat dari kolom `biblio_id`, `GMD`, `No. Panggil`, `Eks.`)

## Kesesuaian per kebutuhan proyek

| Kebutuhan proyek | Kolom Excel | Status | Catatan |
|---|---|---|---|
| Master buku (judul) | `Judul` | Sesuai | Bisa dipetakan ke `buku.judul_buku`. |
| Master buku (ISBN) | `ISBN/ISSN` | Sesuai (perlu normalisasi) | Sebagian memakai tanda strip; sebaiknya disimpan angka saja. |
| Master buku (tahun) | `Tahun Terbit` | Sesuai | Bisa dipetakan ke `buku.tahun_terbit`. |
| Stok awal | `Eks.` | Sesuai sebagian | Bisa dipetakan ke `buku.jumlah_total`; `stok_tersedia` perlu ditetapkan (awal = jumlah total jika belum ada pinjaman). |
| Harga untuk SPK C5 (cost) | `Harga` | Sesuai sebagian | Ada nilai valid, tapi ada `0` dan 1 nilai anomali. |
| Penerbit | `Penerbit` | Sesuai (perlu masterisasi) | Perlu dipetakan ke tabel `penerbit` (buat ID jika belum ada). |
| Penulis | `Pengarang` | Sesuai (perlu normalisasi) | Satu sel bisa berisi banyak penulis dipisah ` - `; perlu pecah ke tabel `penulis` + `buku_penulis`. |
| Kategori buku | `Tipe Koleksi` / `GMD` | Perlu mapping | Tidak sama persis dengan `kategori` SiPustaka. Butuh aturan mapping manual. |
| Lokasi rak | `No. Panggil` | Perlu mapping | SiPustaka pakai `lokasi_rak` (kode/rak/ruang), bukan nomor panggil langsung. |
| SPK C1 (frekuensi pinjam) | - | Tidak ada | Harus dari `peminjaman` + `detail_peminjaman`. |
| SPK C2 (antrean reservasi) | - | Tidak ada | Harus dari tabel `reservasi`. |
| SPK C3 (tekanan stok) | `Eks.` saja | Tidak cukup | Butuh `stok_tersedia` aktual di sistem. |
| SPK C4 (rusak/hilang) | - | Tidak ada | Harus dari `detail_pengembalian`. |

## Temuan kualitas data
1. **Harga 0 (2 baris)**: "Matematika Agribisnis" (hadiah/hibah) dan "Buku Ajar Pendidikan Agama Islam" (sumber beli tapi harga 0). Ini memengaruhi C5.
2. **Harga anomali (1 baris)**: "Madilog" bernilai `11529` (persis sama dengan `Kode Eksemplar`) -> indikasi salah input.
3. **Format ISBN tidak konsisten**: ada yang pakai strip (`978-...`) dan ada yang tanpa strip.
4. **Penulis multi-orang dalam satu kolom**: pemisah ` - `.
5. **Kolom tidak 1:1 dengan skema SiPustaka**: butuh mapping untuk kategori/rak.
6. **Sampel kecil (10 baris)**: cocok untuk demo, kurang kuat sebagai bukti analisis SPK.

## Mapping yang disarankan ke database SiPustaka

| Excel | Target SiPustaka | Aturan |
|---|---|---|
| `Judul` | `buku.judul_buku` | Trim spasi. |
| `ISBN/ISSN` | `buku.isbn` | Hapus karakter non-angka/X. |
| `Tahun Terbit` | `buku.tahun_terbit` | Konversi ke integer tahun. |
| `Harga` | `buku.harga_satuan` | Kosongkan jika anomali/tidak valid; konfirmasi harga 0. |
| `Eks.` | `buku.jumlah_total` | Integer >= 0. |
| (diturunkan) | `buku.stok_tersedia` | Awal = `jumlah_total` jika belum ada transaksi. |
| `Penerbit` | `penerbit.nama_penerbit` (+ `id_penerbit`) | Buat master penerbit jika belum ada. |
| `Pengarang` | `penulis.nama_penulis` + `buku_penulis` | Split `;`/` - `, trim, deduplikasi. |
| `Tipe Koleksi`/`GMD` | `kategori` | Mapping manual ke kategori SiPustaka. |
| `No. Panggil`/ruang | `lokasi_rak` | Mapping manual ke rak yang ada/default. |
| `Kode Eksemplar` | (opsional metadata) | Skema saat ini tidak punya kolom eksemplar; simpan di catatan impor jika perlu. |

## Keputusan yang perlu dikonfirmasi (sebelum impor final)
- Harga `0` untuk buku hadiah/hibah: dipakai apa adanya, atau diisi estimasi harga pasar?
- Harga "Madilog" yang benar berapa?
- Mapping kategori: `Textbook/Fiksi` + `GMD` dipetakan ke kategori mana (`Ilmu Komputer/Bisnis/Sains Data/Sastra/Umum` atau kategori baru)?
- Mapping rak default untuk data impor ini.

## Rekomendasi penggunaan
- Gunakan `buku_induk.xlsx` sebagai **lampiran data sumber buku**.
- Gunakan `docs/buku_induk_clean.csv` (hasil normalisasi awal) sebagai **bahan review/impor**.
- Untuk presentasi SPK, tampilkan ranking dari sistem (menu SPK Admin/Kepala) yang memakai data transaksi; jelaskan bahwa Excel ini memasok data buku/harga (C5), sedangkan C1-C4 berasal dari transaksi sistem.

## File turunan
- `docs/buku_induk_clean.csv` : versi bersih awal (ISBN dinormalisasi, penulis dipisah `;`, anomali harga Madilog dikosongkan + catatan review).
- `backend/database/seeders/BukuIndukSeeder.php` : seeder impor data buku induk ke tabel master/buku SiPustaka (idempotent, tidak menimpa stok data yang sudah ada).

## Cara pakai di proyek
Jalankan setelah migrasi (dan setelah master dasar ada/atau di DB kosong):
```bash
cd backend
php artisan db:seed --class=Database\Seeders\BukuIndukSeeder
```
Seeder ini mengisi 10 buku (`BK-IND001` s.d. `BK-IND010`) beserta kategori/penerbit/penulis/rak yang dibutuhkan, memakai harga dari Excel sebagai `buku.harga_satuan` (C5 SPK). Stok awal diisi dari `Eks.` (`jumlah_total = stok_tersedia`) untuk data baru.
