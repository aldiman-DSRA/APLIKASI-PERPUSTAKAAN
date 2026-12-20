# Business Intelligence Dashboard Pimpinan — SiPustaka

Status: **dokumen rancangan — sebagian besar sudah terimplementasi** di `backend/`
Versi: 1.1 (status implementasi diperbarui 21 Desember 2026)
Tanggal rancangan awal: 9 Desember 2026
Ruang lingkup: `backend/` — portal Kepala/Pimpinan (`/kepala/*`)

---

## 1. Ringkasan Eksekutif

Saat ini portal Kepala sudah menampilkan KPI statis dan hasil SPK SAW
(top 5 prioritas pengadaan). Angka tersebut bersifat **deskriptif satu periode**
dan belum membantu pimpinan menjawab pertanyaan lanjutan: *mengapa angka berubah,
bagian mana yang bermasalah, dan apa yang akan terjadi berikutnya.*

> **Catatan status:** rancangan di bawah sudah diwujudkan di `backend/`
> (`DashboardAnalyticsService`, route `/kepala/analitik/*`, command
> `php artisan bi:snapshot`, dan test terkait). Dokumen ini tetap dipertahankan
> sebagai acuan definisi KPI dan desain; lihat bagian 17 untuk status tiap komponen.

Dokumen ini merancang pengembangan dashboard Kepala menjadi **Business
Intelligence (BI) Dashboard** dengan empat lapis analitik:

1. **Descriptive** — apa yang terjadi (KPI, tren, komposisi).
2. **Diagnostic** — mengapa terjadi (segmentasi, Pareto, drill-down).
3. **Predictive** — akan seperti apa (proyeksi peminjaman & kebutuhan koleksi).
4. **Prescriptive** — apa yang harus dilakukan (SPK SAW + analisis sensitivitas).

Pendekatan ini dipilih karena **tidak memerlukan machine learning baru**:
seluruh data sumber sudah tersedia di basis data operasional, dan metode
proyeksi memakai moving average / regresi linear yang mudah dijelaskan
secara akademik.

---

## 2. Latar Belakang

Pengelolaan perpustakaan menghasilkan data transaksi harian: peminjaman,
pengembalian, denda, reservasi, dan aktivitas petugas. Data tersebut tersimpan
rapi, tetapi pimpinan masih harus membaca laporan mentah atau meminta rekap
manual untuk mengambil keputusan.

Permasalahan yang ingin diselesaikan:

- KPI hanya berupa angka saat ini, tanpa pembanding periode sebelumnya.
- Tidak ada visualisasi tren sehingga perubahan sulit ditafsirkan.
- Belum ada analisis segmentasi (program studi, fakultas, kategori koleksi).
- Keputusan pengadaan sudah dibantu SAW, tetapi belum ada proyeksi kebutuhan
  dan analisis sensitivitas bobot.
- Laporan belum bisa ditelusuri sampai detail transaksi (drill-down).

---

## 3. Tujuan dan Manfaat

**Tujuan**

1. Menyediakan satu dashboard eksekutif yang ringkas, akurat, dan dapat ditelusuri.
2. Mengubah data operasional menjadi informasi dan rekomendasi keputusan.
3. Menghubungkan indikator kinerja dengan hasil SPK pengadaan.

**Manfaat**

- Pimpinan dapat memantau kinerja layanan tanpa meminta rekap manual.
- Keputusan pengadaan lebih objektif (data + SAW + proyeksi).
- Evaluasi layanan menjadi berbasis bukti (overdue, denda, reservasi).
- Menjadi bahan evaluasi program studi/fakultas dengan data agregat.

---

## 4. Ruang Lingkup dan Batasan

**Termasuk**

- Dashboard Kepala (`/kepala/dashboard`) dan halaman turunannya.
- Visualisasi, filter periode, drill-down, ekspor ringkasan PDF.
- Analitik dari tabel: `peminjaman`, `detail_peminjaman`, `pengembalian`,
  `denda`, `reservasi`, `buku`, `kategori`, `anggota`, `log_aktivitas`.

**Tidak termasuk**

- CRUD master data dan operasional petugas (tetap di area masing-masing).
- Data pribadi anggota ditampilkan mentah; grafik hanya memakai agregat.
- Prediksi dengan deep learning; proyeksi memakai metode statistik sederhana
  yang dapat dipertanggungjawabkan.

**Asumsi**

- Data transaksi diisi konsisten oleh petugas.
- Satu eksemplar dipinjam paling lama 7 hari (mengikuti aturan aplikasi).
- Periode default 12 bulan terakhir; filter mengikuti kebutuhan pimpinan.

---

## 5. Kerangka BI

| Lapis | Pertanyaan | Fitur dashboard | Sumber data |
| :--- | :--- | :--- | :--- |
| Descriptive | Apa yang terjadi? | KPI + delta periode, tren bulanan, komposisi kategori | `peminjaman`, `pengembalian`, `denda`, `reservasi`, `buku` |
| Diagnostic | Mengapa terjadi? | Segmentasi prodi/fakultas, Pareto 80/20, heatmap jam sibuk, drill-down | `anggota`, `detail_peminjaman`, `peminjaman.tanggal_pinjam` |
| Predictive | Akan seperti apa? | Proyeksi peminjaman 3 bulan, proyeksi kebutuhan eksemplar | time series `peminjaman` |
| Prescriptive | Apa yang harus dilakukan? | Ranking SAW, analisis sensitivitas bobot, rekomendasi pengadaan | `SawService`, `PengadaanDataService` |

**Posisi SPK SAW.** SAW yang sudah ada adalah inti lapis *prescriptive*.
BI menambahkan konteks di sekitarnya: tren historis, segmen yang menekan stok,
dan proyeksi permintaan. Dengan begitu dashboard tidak berhenti pada
"buku A skornya 0,941", tetapi menjelaskan *mengapa* dan *seberapa yakin*.

---

## 6. Definisi KPI

Semua KPI dihitung dari agregasi SQL dan ditampilkan sebagai agregat.
`periode` = rentang tanggal yang dipilih pengguna.

| Kode | KPI | Rumus | Sumber | Interpretasi |
| :--- | :--- | :--- | :--- | :--- |
| K1 | Volume Peminjaman | `COUNT(peminjaman)` status `Dipinjam/Sebagian/Selesai`, `tanggal_pinjam` ∈ periode | `peminjaman` | Naik = minat baca/permintaan meningkat |
| K2 | Volume Pengembalian | `COUNT(pengembalian)`, `tanggal_kembali` ∈ periode | `pengembalian` | Dibandingkan K1 untuk melihat kelancaran sirkulasi |
| K3 | Peminjaman Aktif | `COUNT(peminjaman)` status `Dipinjam/Sebagian` | `peminjaman` | Beban sirkulasi saat ini |
| K4 | Overdue Rate | `transaksi aktif jatuh tempo < hari ini ÷ transaksi aktif × 100%` | `peminjaman` | Rendah lebih baik; indikasi kepatuhan anggota |
| K5 | Denda Timbul | `SUM(total_denda)` dari pengembalian pada periode | `denda` + `pengembalian` | Beban denda yang muncul |
| K6 | Fine Collection Rate | `SUM(denda lunas) ÷ SUM(denda timbul) × 100%` | `denda` | Efektivitas penagihan denda |
| K7 | Reservasi Baru | `COUNT(reservasi)` `tanggal_reservasi` ∈ periode | `reservasi` | Permintaan yang belum terpenuhi stok |
| K8 | Reservation Fulfillment | `reservasi Selesai ÷ (Selesai + Batal) × 100%` | `reservasi` | Kemampuan memenuhi antrean |
| K9 | Active Member Ratio | `anggota status_aktif ÷ total anggota × 100%` | `anggota` | Seberapa besar basis pemustaka aktif |
| K10 | Stock Turnover | `SUM(detail_peminjaman.jumlah) ÷ SUM(buku.jumlah_total)` | `detail_peminjaman`, `buku` | Perputaran koleksi per periode |
| K11 | Availability Rate | `SUM(stok_tersedia) ÷ SUM(jumlah_total) × 100%` | `buku` | Ketersediaan eksemplar di rak |
| K12 | Top-10 Concentration | `peminjaman 10 judul teratas ÷ total peminjaman × 100%` | `detail_peminjaman` | Mengukur ketergantungan pada sedikit judul (Pareto) |

**Catatan akademik.** Ambang "sehat" bersifat indikatif, bukan standar mutlak.
Contoh: overdue rate < 10%, fine collection rate > 85%, availability 60–80%.
Nilai ambang wajib dicantumkan sebagai asumsi evaluasi, bukan kebenaran absolut.

**Delta periode.** Setiap KPI dibandingkan dengan periode sebelumnya yang
panjangnya sama (mis. 12 bulan terakhir vs 12 bulan sebelumnya), ditampilkan
sebagai `+x%` / `-x%` beserta arah membaik/memburuk sesuai jenis KPI.

---

## 7. Arsitektur Data

```mermaid
flowchart LR
    subgraph OLTP["Database Operasional (OLTP)"]
        P[peminjaman]
        DP[detail_peminjaman]
        PG[pengembalian]
        DN[denda]
        RV[reservasi]
        BK[buku + kategori]
        AG[anggota]
        LG[log_aktivitas]
    end

    subgraph ANALITIK["Lapisan Analitik"]
        SVC[DashboardAnalyticsService<br/>agregasi SQL]
        CACHE[(Cache 5-10 menit)]
        SNAP[(dashboard_snapshots<br/>snapshot KPI bulanan)]
    end

    subgraph SAJI["Penyajian"]
        KPI[KPI + delta]
        CHART[Chart.js<br/>tren / donut / bar]
        JSON[/kepala/analitik/data/]
        DRILL[Drill-down tabel]
        PDF[Export PDF eksekutif]
    end

    P --> SVC
    DP --> SVC
    PG --> SVC
    DN --> SVC
    RV --> SVC
    BK --> SVC
    AG --> SVC
    LG --> SVC
    SVC --> CACHE
    SVC --> SNAP
    CACHE --> KPI
    CACHE --> JSON
    JSON --> CHART
    JSON --> DRILL
    KPI --> PDF
```

**Prinsip desain**

1. **Single source of truth** — semua angka dihitung di satu service, bukan
   tersebar di view atau controller.
2. **Agregasi di database** — gunakan `GROUP BY`, `SUM`, `COUNT`; hindari
   memuat seluruh tabel ke PHP.
3. **Cache** — hasil agregat disimpan 5–10 menit; dashboard tetap ringan.
4. **Snapshot bulanan (opsional, disarankan)** — menyimpan KPI per bulan agar
   angka historis tidak berubah saat data lama diedit. Ini juga memudahkan
   audit dan pembahasan di laporan.
5. **Agregat, bukan data pribadi** — grafik tidak menampilkan NIM/nama anggota.

**Indeks database yang disarankan**

| Tabel | Indeks | Alasan |
| :--- | :--- | :--- |
| `peminjaman` | `(tanggal_pinjam, status_peminjaman)` | tren & volume per periode |
| `peminjaman` | `(status_peminjaman, tanggal_jatuh_tempo)` | overdue rate |
| `pengembalian` | `(tanggal_kembali)` | volume pengembalian |
| `reservasi` | `(tanggal_reservasi, status_reservasi)` | tren & fulfillment |
| `denda` | `(status_pembayaran, tanggal_pembayaran)` | collection rate |
| `detail_peminjaman` | `(id_buku, id_peminjaman)` | top buku & turnover |
| `anggota` | `(program_studi, status_aktif)` | segmentasi |
| `buku` | `(id_kategori)` | komposisi kategori |

---

## 8. Rancangan Antarmuka

### 8.1 Wireframe dashboard

```text
┌──────────────────────────────────────────────────────────────────────┐
│ Portal Pimpinan   Dashboard Pimpinan                  [Profil/Keluar]│
├──────────────────────────────────────────────────────────────────────┤
│ Periode: [12 bulan ▼]  Dari [____] Sampai [____]   [Terapkan]        │
│                                        [Export Ringkasan PDF]        │
├──────────────┬──────────────┬──────────────┬────────────────────────┤
│ Peminjaman   │ Overdue Rate │ Denda Timbul │ Reservasi              │
│ 1.284  +8,3% │ 7,1%  -1,2%  │ Rp4,2 jt +5% │ 96  +12%               │
│ ▁▂▄▅▆▇       │ ▇▆▅▄▃▂       │ ▂▃▄▅▆▇       │ ▃▄▅▆▇█                 │
├──────────────────────────────┬───────────────────────────────────────┤
│ Tren 12 Bulan (line/area)    │ Komposisi Kategori (donut)            │
│ peminjaman / pengembalian    │ + legenda & persentase                │
│ / reservasi / denda          │                                       │
├──────────────────────────────┼───────────────────────────────────────┤
│ Top 10 Buku (bar horizontal) │ Segmentasi Program Studi (bar)        │
│ + Pareto 80/20               │ + tabel ringkas                       │
├──────────────────────────────┼───────────────────────────────────────┤
│ Heatmap Hari × Jam Sibuk     │ Prioritas Pengadaan SAW (top 5)       │
│                              │ + tombol "Analisis Sensitivitas"      │
├──────────────────────────────┴───────────────────────────────────────┤
│ Proyeksi 3 Bulan (garis putus-putus) + catatan metode & batasan     │
├──────────────────────────────────────────────────────────────────────┤
│ Drill-down: klik elemen grafik → tabel transaksi terfilter          │
└──────────────────────────────────────────────────────────────────────┘
```

### 8.2 Komponen dan interaksi

| Komponen | Isi | Interaksi |
| :--- | :--- | :--- |
| Filter periode | 6/12/24 bulan, bulan ini, tahun ini, kustom | Memuat ulang seluruh dashboard |
| KPI cards | Nilai + delta + sparkline | Klik → drill-down ke daftar transaksi |
| Tren bulanan | Multi-series line/area | Hover tooltip, toggle seri, klik titik → detail bulan |
| Komposisi kategori | Donut + persentase | Klik irisan → daftar judul kategori |
| Top 10 buku | Bar horizontal | Klik batang → detail buku & riwayat pinjam |
| Segmentasi prodi | Bar/donut | Klik → daftar anggota agregat per prodi |
| Heatmap | Hari × jam peminjaman | Hover nilai, klik → transaksi pada slot |
| Panel SAW | Top 5 + skor | Tautan ke `/kepala/spk/pengadaan`, tombol sensitivitas |
| Proyeksi | Garis aktual + proyeksi | Pilih horizon 3/6 bulan, tampilkan catatan metode |

**Prinsip visual**

- Satu halaman, maksimal 6–7 visual utama agar fokus eksekutif.
- Setiap grafik disertai satu kalimat **implikasi keputusan**.
- Warna konsisten dengan design token SiPustaka (hijau utama, aksen amber).
- Angka mengikuti format Indonesia (`1.284`, `Rp4.200.000`, `7,1%`).
- Aksesibilitas: kontras cukup, label sumbu jelas, tidak hanya mengandalkan warna.

---

## 9. Rencana Visualisasi

| Section | Jenis grafik | Dimensi | Metrik | Keputusan yang didukung |
| :--- | :--- | :--- | :--- | :--- |
| Ringkasan | KPI card + sparkline | Bulan | K1–K4, K6 | Menilai kondisi umum layanan |
| Tren | Line/area multi-series | Bulan (12) | K1, K2, K7, K5 | Deteksi musim dan tren jangka panjang |
| Komposisi | Donut | Kategori | K1 per kategori | Fokus pengembangan koleksi |
| Top buku | Bar horizontal | Judul (10) | K1 per judul | Prioritas pengadaan & promosi |
| Pareto | Bar + garis kumulatif | Judul | Kontribusi kumulatif | Melihat 80/20 koleksi |
| Segmentasi | Bar | Prodi/fakultas | K1, K4 | Evaluasi layanan per segmen |
| Heatmap | Matriks | Hari × jam | Jumlah peminjaman | Penjadwalan petugas |
| Operasional | Gauge/bar | — | K4, K6, K10, K11, K8 | Perbaikan proses sirkulasi |
| Proyeksi | Line putus-putus | Bulan (+3) | K1 | Perencanaan anggaran & stok |
| SAW | Tabel + bar skor | Judul | Skor SAW | Keputusan pengadaan |

---

## 10. Rancangan Teknis

### 10.1 Service analitik

`App\Services\Analytics\DashboardAnalyticsService`

```text
periodBounds(string $periode, ?string $dari, ?string $sampai): array
summary(Carbon $start, Carbon $end): array            // KPI + delta periode sebelumnya
monthlyTrend(int $months): array                      // labels + 4 series
categoryComposition(Carbon $start, Carbon $end): array
topBooks(Carbon $start, Carbon $end, int $limit = 10): array
segmentBy(string $dimensi, Carbon $start, Carbon $end): array  // prodi/fakultas
busyHeatmap(Carbon $start, Carbon $end): array
operationalRatios(Carbon $start, Carbon $end): array
forecast(int $horizon = 3, string $metode = 'moving_average'): array
sawSensitivity(array $baseWeights): array            // fase 3 (what-if)
```

### 10.2 Route dan penyajian

| Method | Route | Nama | Fungsi |
| :--- | :--- | :--- | :--- |
| GET | `/kepala/dashboard` | `kepala.dashboard` | Halaman dashboard BI |
| GET | `/kepala/analitik/data` | `kepala.analitik.data` | JSON agregat untuk chart |
| GET | `/kepala/analitik/drilldown/{metrik}` | `kepala.analitik.drilldown` | Tabel detail terfilter |
| GET | `/kepala/analitik/export` | `kepala.analitik.export` | Ringkasan PDF |

Semua route memakai middleware `auth:petugas` + `kepala.petugas` sehingga
peran lain tetap mendapat 403.

### 10.3 Chart.js

- Simpan `chart.umd.min.js` di `public/js/` (proyek belum memakai build Vite).
- Data dikirim dari controller via `@json($chartData)` atau endpoint JSON.
- Inisialisasi chart di `@push('scripts')` layout agar tidak mengganggu halaman lain.
- Fallback: jika data kosong, tampilkan empty state, bukan grafik kosong.

### 10.4 Snapshot KPI (opsional)

```text
dashboard_snapshots
- id
- periode          (YYYY-MM)
- kode_kpi         (K1..K12)
- nilai            (decimal/json)
- dihitung_pada    (timestamp)
- unique(periode, kode_kpi)
```

Diisi oleh command terjadwal (`php artisan bi:snapshot`) atau saat dashboard
pertama kali dibuka pada bulan berjalan.

### 10.5 Contoh query agregat

```sql
-- Tren peminjaman per bulan (12 bulan terakhir)
SELECT DATE_FORMAT(tanggal_pinjam, '%Y-%m') AS bulan,
       COUNT(*) AS total
FROM peminjaman
WHERE tanggal_pinjam >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
  AND status_peminjaman IN ('Dipinjam', 'Sebagian', 'Selesai')
GROUP BY bulan
ORDER BY bulan;

-- Top 10 buku
SELECT b.id_buku, b.judul_buku, SUM(dp.jumlah) AS total
FROM detail_peminjaman dp
JOIN peminjaman p ON p.id_peminjaman = dp.id_peminjaman
JOIN buku b ON b.id_buku = dp.id_buku
WHERE p.tanggal_pinjam BETWEEN ? AND ?
  AND p.status_peminjaman IN ('Dipinjam', 'Sebagian', 'Selesai')
GROUP BY b.id_buku, b.judul_buku
ORDER BY total DESC
LIMIT 10;
```

---

## 11. Roadmap Implementasi

| Fase | Fokus | Deliverable | Estimasi | Kriteria selesai |
| :--- | :--- | :--- | :--- | :--- |
| 1 | Descriptive | Filter periode, KPI + delta, tren 12 bulan, komposisi kategori, top 10 buku | 1–2 hari | Angka cocok dengan SQL manual; dashboard < 2 detik |
| 2 | Diagnostic | Segmentasi prodi/fakultas, Pareto, heatmap, drill-down | 2–3 hari | Drill-down konsisten dengan chart; 403 untuk non-Kepala |
| 3 | Predictive | Proyeksi 3 bulan, indikator kebutuhan eksemplar | 1–2 hari | Metode & batasan tertulis; hasil dapat dijelaskan |
| 4 | Prescriptive | Sensitivitas bobot SAW, rekomendasi eksemplar | 1–2 hari | Perubahan bobot mengubah ranking secara wajar |
| 5 | Report & demo | Export PDF eksekutif, dokumentasi, skenario demo | 1 hari | PDF rapi; demo 5 menit berjalan lancar |

**Rekomendasi urutan untuk sidang:** Fase 1 + 2 + satu fitur Fase 3
(proyeksi peminjaman). Empat lapis analitik sudah terpenuhi tanpa risiko
proyek melebar.

---

## 12. Rencana Pengujian dan Validasi

| Jenis | Skenario | Ekspektasi |
| :--- | :--- | :--- |
| Unit | Rumus K4, K6, K10 dengan data fixture | Nilai sesuai perhitungan manual |
| Unit | Delta periode sebelumnya | Persentase dan arah benar |
| Unit | Proyeksi dengan data kosong/sedikit | Tidak error; tampilkan catatan |
| Feature | Kepala membuka dashboard & endpoint JSON | 200, struktur data valid |
| Feature | Filter periode mengubah data | Jumlah baris/series berubah |
| Feature | Admin/Petugas membuka `/kepala/analitik/*` | 403 |
| Integrasi | Bandingkan KPI dashboard dengan query SQL manual | Selisih 0 |
| Usability | 5 tugas: cari tren, top buku, segmen, overdue, export | Semua tugas selesai tanpa bantuan |
| Regresi | `php artisan test` | Seluruh test lama tetap lulus |

**Bukti untuk laporan:** tabel perbandingan "nilai dashboard vs SQL manual"
untuk minimal 5 KPI, plus tangkapan layar setiap visual.

---

## 13. Skenario Demo Sidang (5 Menit)

1. **Pembuka (30 dtk)** — "Dashboard ini mendukung empat lapis analitik:
   descriptive, diagnostic, predictive, dan prescriptive."
2. **Ringkasan (45 dtk)** — tunjukkan KPI + delta: peminjaman naik 8,3%,
   overdue turun 1,2%.
3. **Tren (45 dtk)** — tunjukkan lonjakan bulan tertentu dan kaitkan dengan
   kalender akademik.
4. **Diagnostik (60 dtk)** — klik kategori/prodi; jelaskan segmen penyumbang
   permintaan dan overdue.
5. **Pareto & top buku (45 dtk)** — "10 judul menyumbang 42% peminjaman."
6. **Proyeksi (45 dtk)** — "3 bulan ke depan diperkirakan X peminjaman;
   metode moving average, batasannya adalah data historis terbatas."
7. **SAW (60 dtk)** — tunjukkan top 5, ubah bobot C5, jelaskan perubahan
   ranking (sensitivitas).
8. **Penutup (30 dtk)** — tekankan keputusan yang didukung: pengadaan,
   penjadwalan petugas, dan evaluasi layanan.

---

## 14. Pemetaan ke Laporan/Skripsi

| Bab | Isi dari dokumen ini |
| :--- | :--- |
| Bab 1 Pendahuluan | Latar belakang, masalah, tujuan, manfaat, ruang lingkup |
| Bab 2 Landasan Teori | Konsep BI, empat lapis analitik, KPI, SAW, moving average/regresi |
| Bab 3 Analisis & Perancangan | Arsitektur data, definisi KPI, wireframe, rancangan visualisasi |
| Bab 4 Implementasi & Pengujian | Service, route, chart, snapshot, tabel pengujian & validasi |
| Bab 5 Kesimpulan & Saran | Capaian KPI, dampak keputusan, pengembangan lanjutan |

---

## 15. Risiko dan Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Data historis sedikit / tidak lengkap | Tren & proyeksi menyesatkan | Tampilkan jumlah sampel; beri catatan batasan |
| Definisi KPI berbeda antarpihak | Angka dipersepsikan salah | Kunci definisi & rumus di dokumen ini |
| Query agregat berat | Dashboard lambat | Indeks, cache, snapshot bulanan |
| Data pribadi anggota | Masalah privasi | Hanya tampilkan agregat, tanpa NIM/nama |
| Musim akademik tidak seimbang | Delta bulanan ekstrem | Gunakan pembanding periode sama panjang; jelaskan musim |
| Proyeksi dianggap pasti | Salah pengambilan keputusan | Label "estimasi" + metode + batasan |
| Perubahan data lama | Angka historis berubah | Snapshot KPI bulanan |

---

## 16. Referensi Konsep

- Business Intelligence maturity: descriptive → diagnostic → predictive → prescriptive analytics.
- KPI dan dashboard design: satu halaman, fokus keputusan, sedikit grafik namun bermakna.
- Simple Moving Average (SMA) dan regresi linear untuk proyeksi time series.
- Simple Additive Weighting (SAW) untuk rekomendasi pengadaan (lihat `SPK_SAW_PENGADAAN.md`).
- Prinsip agregasi data dan perlindungan data pribadi pada dashboard eksekutif.

---

## 17. Hubungan dengan Implementasi Saat Ini

| Komponen | Status implementasi | Catatan |
| :--- | :--- | :--- |
| Dashboard Kepala | **Sudah ada** | Filter periode, delta, chart, KPI K1–K12 |
| Endpoint analitik | **Sudah ada** | `/kepala/analitik/data`, `/drilldown/{metrik}`, `/export` |
| Drill-down | **Sudah ada** | `DashboardAnalyticsService::drilldown()` + test |
| Proyeksi | **Sudah ada** | `forecast()` (moving average / regresi linear) |
| SPK & sensitivitas | **Sudah ada** | `sawSensitivity()` + halaman SPK Kepala |
| Snapshot KPI | **Sudah ada** | Tabel `dashboard_snapshots` + `php artisan bi:snapshot` |
| Hak akses | **Sudah ada** | `auth:petugas` + `kepala.petugas`; peran lain 403 |
| Pengujian | **Sudah ada** | `KepalaPortalTest` dan `DashboardAnalyticsServiceTest`; jalankan `php artisan test` untuk jumlah terbaru |

Dokumen ini awalnya disusun sebagai proposal bertahap. Implementasi sudah
dilakukan; bagian yang masih berupa rencana lanjutan ditandai sebagai
pengembangan berikutnya, bukan kekurangan fitur utama.
