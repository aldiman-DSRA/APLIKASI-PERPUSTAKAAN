<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BukuIndukSeeder extends Seeder
{
    /**
     * Import data dari docs/buku_induk.xlsx (yang sudah dinormalisasi).
     *
     * Aman dijalankan berulang kali (idempotent) dengan updateOrInsert/insertOrIgnore.
     * Tidak menghapus data lain. Jalankan setelah migrasi:
     *   php artisan db:seed --class=Database\\Seeders\\BukuIndukSeeder
     */
    public function run(): void
    {
        $required = ['kategori', 'penerbit', 'penulis', 'lokasi_rak', 'buku', 'buku_penulis'];
        foreach ($required as $table) {
            if (! Schema::hasTable($table)) {
                $this->command?->error("Tabel {$table} belum ada. Jalankan migrasi dulu.");

                return;
            }
        }

        DB::transaction(function () {
            $this->seedKategori();
            $this->seedPenerbit();
            $this->seedPenulis();
            $this->seedRak();
            $this->seedBuku();
            $this->seedBukuPenulis();
        });

        $this->command?->info('BukuIndukSeeder selesai: 10 judul buku induk diproses.');
    }

    private function seedKategori(): void
    {
        $rows = [
            // Kategori dasar (dipakai juga oleh katalog bawaan / data buku induk).
            ['id_kategori' => 'KAT-001', 'nama_kategori' => 'Ilmu Komputer', 'deskripsi' => 'Buku pemrograman, basis data, jaringan, dan sistem informasi.'],
            ['id_kategori' => 'KAT-002', 'nama_kategori' => 'Bisnis & Manajemen', 'deskripsi' => 'Buku manajemen, akuntansi, kewirausahaan, dan ekonomi.'],
            ['id_kategori' => 'KAT-003', 'nama_kategori' => 'Sains Data', 'deskripsi' => 'Statistika, machine learning, dan analisis data.'],
            ['id_kategori' => 'KAT-004', 'nama_kategori' => 'Sastra', 'deskripsi' => 'Novel, puisi, dan karya sastra lainnya.'],
            ['id_kategori' => 'KAT-005', 'nama_kategori' => 'Umum', 'deskripsi' => 'Referensi umum dan pengetahuan populer.'],
            // Kategori tambahan dari data buku induk.
            ['id_kategori' => 'KAT-006', 'nama_kategori' => 'Agribisnis', 'deskripsi' => 'Buku agribisnis, pertanian, dan agroindustri.'],
            ['id_kategori' => 'KAT-007', 'nama_kategori' => 'Pendidikan & Agama', 'deskripsi' => 'Buku pendidikan, agama, dan pengembangan karakter.'],
            ['id_kategori' => 'KAT-008', 'nama_kategori' => 'Matematika', 'deskripsi' => 'Buku matematika, kalkulus, dan metode kuantitatif.'],
        ];

        foreach ($rows as $row) {
            DB::table('kategori')->updateOrInsert(['id_kategori' => $row['id_kategori']], $row);
        }
    }

    private function seedPenerbit(): void
    {
        $rows = [
            // Penerbit dasar yang direferensikan data buku induk / katalog.
            ['id_penerbit' => 'PUB-001', 'nama_penerbit' => 'Andi Publisher', 'kota' => 'Yogyakarta', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-002', 'nama_penerbit' => 'Erlangga', 'kota' => 'Jakarta', 'no_telepon' => null],
            // Penerbit dari data buku induk.
            ['id_penerbit' => 'PUB-011', 'nama_penerbit' => 'Deepublish', 'kota' => 'Yogyakarta', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-012', 'nama_penerbit' => 'PT Sabak Grip Nusantara', 'kota' => 'Depok', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-013', 'nama_penerbit' => 'Alfabeta', 'kota' => 'Bandung', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-014', 'nama_penerbit' => 'PT Kompas Media Nusantara', 'kota' => 'Jakarta', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-015', 'nama_penerbit' => 'Narasi', 'kota' => 'Sleman', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-016', 'nama_penerbit' => 'Universitas Putra Bangsa', 'kota' => 'Kebumen', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-017', 'nama_penerbit' => 'UPP STIM YKPN', 'kota' => 'Yogyakarta', 'no_telepon' => null],
            ['id_penerbit' => 'PUB-018', 'nama_penerbit' => 'Elex Media Komputindo', 'kota' => 'Jakarta', 'no_telepon' => null],
        ];

        foreach ($rows as $row) {
            DB::table('penerbit')->updateOrInsert(['id_penerbit' => $row['id_penerbit']], $row);
        }
    }

    private function seedPenulis(): void
    {
        $rows = [
            ['id_penulis' => 'AUT-003', 'nama_penulis' => 'Sugiyono', 'biografi' => 'Guru besar metodologi penelitian.'], // reuse existing
            ['id_penulis' => 'AUT-004', 'nama_penulis' => 'Jogiyanto Hartono', 'biografi' => 'Akademisi sistem informasi dan akuntansi.'], // reuse existing
            ['id_penulis' => 'AUT-011', 'nama_penulis' => 'I Made Yoga Prasada', 'biografi' => null],
            ['id_penulis' => 'AUT-012', 'nama_penulis' => 'Larasati Puspita Saridewi', 'biografi' => null],
            ['id_penulis' => 'AUT-013', 'nama_penulis' => 'Irawan Wibisono', 'biografi' => null],
            ['id_penulis' => 'AUT-014', 'nama_penulis' => 'Ayu Putri Merry Anisya', 'biografi' => null],
            ['id_penulis' => 'AUT-015', 'nama_penulis' => 'Ernes Septina Azizi', 'biografi' => null],
            ['id_penulis' => 'AUT-016', 'nama_penulis' => 'Tere Liye', 'biografi' => null],
            ['id_penulis' => 'AUT-017', 'nama_penulis' => 'Muhammad Adriansyah', 'biografi' => null],
            ['id_penulis' => 'AUT-018', 'nama_penulis' => 'Setiyawami', 'biografi' => null],
            ['id_penulis' => 'AUT-019', 'nama_penulis' => 'Henry Manampiring', 'biografi' => null],
            ['id_penulis' => 'AUT-020', 'nama_penulis' => 'Tan Malaka', 'biografi' => null],
            ['id_penulis' => 'AUT-021', 'nama_penulis' => 'Hidayat Aji Pambudi', 'biografi' => null],
            ['id_penulis' => 'AUT-022', 'nama_penulis' => 'Muhammad Ridho Muttaqin', 'biografi' => null],
            ['id_penulis' => 'AUT-023', 'nama_penulis' => 'Dalail', 'biografi' => null],
            ['id_penulis' => 'AUT-024', 'nama_penulis' => 'Gendro Wiyono', 'biografi' => null],
            ['id_penulis' => 'AUT-025', 'nama_penulis' => 'Jim Sterne', 'biografi' => null],
            ['id_penulis' => 'AUT-026', 'nama_penulis' => 'Kezia Alaia', 'biografi' => null],
            ['id_penulis' => 'AUT-027', 'nama_penulis' => 'George B. Thomas Jr.', 'biografi' => null],
            ['id_penulis' => 'AUT-028', 'nama_penulis' => 'Maurice D. Weir', 'biografi' => null],
            ['id_penulis' => 'AUT-029', 'nama_penulis' => 'Joel Hass', 'biografi' => null],
            ['id_penulis' => 'AUT-030', 'nama_penulis' => 'Christopher Heil', 'biografi' => null],
            ['id_penulis' => 'AUT-031', 'nama_penulis' => 'Idha Sihwaningrum', 'biografi' => null],
            ['id_penulis' => 'AUT-032', 'nama_penulis' => 'Bambang H. Guswanto', 'biografi' => null],
            ['id_penulis' => 'AUT-033', 'nama_penulis' => 'Ade M. Drajat', 'biografi' => null],
        ];

        foreach ($rows as $row) {
            DB::table('penulis')->updateOrInsert(['id_penulis' => $row['id_penulis']], $row);
        }
    }

    private function seedRak(): void
    {
        $rows = [
            ['id_rak' => 'RAK-001', 'kode_rak' => 'RAK-CS-01', 'nama_ruangan' => 'Ruang Baca Utama', 'lantai' => 'Lantai 2', 'baris' => 'Baris A'],
            ['id_rak' => 'RAK-002', 'kode_rak' => 'RAK-BS-01', 'nama_ruangan' => 'Ruang Baca Utama', 'lantai' => 'Lantai 2', 'baris' => 'Baris B'],
            ['id_rak' => 'RAK-003', 'kode_rak' => 'RAK-DS-01', 'nama_ruangan' => 'Ruang Referensi', 'lantai' => 'Lantai 3', 'baris' => 'Baris A'],
            ['id_rak' => 'RAK-004', 'kode_rak' => 'RAK-SS-01', 'nama_ruangan' => 'Ruang Baca Umum', 'lantai' => 'Lantai 1', 'baris' => 'Baris C'],
            ['id_rak' => 'RAK-005', 'kode_rak' => 'RAK-IND-01', 'nama_ruangan' => 'Ruang Koleksi Umum', 'lantai' => 'Lantai 1', 'baris' => 'Baris D'],
        ];

        foreach ($rows as $row) {
            DB::table('lokasi_rak')->updateOrInsert(['id_rak' => $row['id_rak']], $row);
        }
    }

    private function seedBuku(): void
    {
        // Mapping dari docs/buku_induk.xlsx (dinormalisasi).
        // Catatan: harga_satuan NULL pada Madilog karena nilai asli di Excel (11529) terindikasi salah input.
        // Harga 0 dipertahankan sesuai sumber (hadiah/hibah/tidak tercantum harga beli).
        $rows = [
            ['id_buku' => 'BK-IND001', 'isbn' => '9786230268854', 'judul_buku' => 'Matematika Agribisnis: Buku ajar', 'tahun_terbit' => 2023, 'harga_satuan' => 0, 'jumlah_total' => 10, 'stok_tersedia' => 10, 'id_kategori' => 'KAT-006', 'id_penerbit' => 'PUB-011', 'id_rak' => 'RAK-005'],
            ['id_buku' => 'BK-IND002', 'isbn' => '9786238882267', 'judul_buku' => 'Bandit-bandit Berkelas', 'tahun_terbit' => 2024, 'harga_satuan' => 109000, 'jumlah_total' => 1, 'stok_tersedia' => 1, 'id_kategori' => 'KAT-004', 'id_penerbit' => 'PUB-012', 'id_rak' => 'RAK-005'],
            ['id_buku' => 'BK-IND003', 'isbn' => '9786027825666', 'judul_buku' => 'Metode Penelitian Manajemen', 'tahun_terbit' => 2018, 'harga_satuan' => 150000, 'jumlah_total' => 2, 'stok_tersedia' => 2, 'id_kategori' => 'KAT-002', 'id_penerbit' => 'PUB-013', 'id_rak' => 'RAK-002'],
            ['id_buku' => 'BK-IND004', 'isbn' => '9786024125189', 'judul_buku' => 'Filosofi Teras', 'tahun_terbit' => 2019, 'harga_satuan' => 98000, 'jumlah_total' => 4, 'stok_tersedia' => 4, 'id_kategori' => 'KAT-005', 'id_penerbit' => 'PUB-014', 'id_rak' => 'RAK-004'],
            ['id_buku' => 'BK-IND005', 'isbn' => '9786025792403', 'judul_buku' => 'Madilog', 'tahun_terbit' => 2025, 'harga_satuan' => null, 'jumlah_total' => 1, 'stok_tersedia' => 1, 'id_kategori' => 'KAT-005', 'id_penerbit' => 'PUB-015', 'id_rak' => 'RAK-004'],
            ['id_buku' => 'BK-IND006', 'isbn' => '9786230133244', 'judul_buku' => 'Teori & Praktik Investasi Obligasi', 'tahun_terbit' => 2023, 'harga_satuan' => 92000, 'jumlah_total' => 1, 'stok_tersedia' => 1, 'id_kategori' => 'KAT-002', 'id_penerbit' => 'PUB-001', 'id_rak' => 'RAK-002'],
            ['id_buku' => 'BK-IND007', 'isbn' => '9786027235571', 'judul_buku' => 'Buku Ajar Pendidikan Agama Islam', 'tahun_terbit' => 2021, 'harga_satuan' => 0, 'jumlah_total' => 21, 'stok_tersedia' => 21, 'id_kategori' => 'KAT-007', 'id_penerbit' => 'PUB-016', 'id_rak' => 'RAK-005'],
            ['id_buku' => 'BK-IND008', 'isbn' => '9786237845065', 'judul_buku' => 'Merancang Penelitian Bisnis dengan alat analisis SPSS 25 & SmartPLS 3.2.8', 'tahun_terbit' => 2020, 'harga_satuan' => 195000, 'jumlah_total' => 5, 'stok_tersedia' => 5, 'id_kategori' => 'KAT-003', 'id_penerbit' => 'PUB-017', 'id_rak' => 'RAK-003'],
            ['id_buku' => 'BK-IND009', 'isbn' => '9786230049095', 'judul_buku' => 'Artificial Intelligence for Marketing: Kecerdasan buatan untuk pemasaran', 'tahun_terbit' => 2023, 'harga_satuan' => 188000, 'jumlah_total' => 3, 'stok_tersedia' => 3, 'id_kategori' => 'KAT-001', 'id_penerbit' => 'PUB-018', 'id_rak' => 'RAK-001'],
            ['id_buku' => 'BK-IND010', 'isbn' => '9786024343903', 'judul_buku' => 'Kalkulus Thomas (Edisi 13 Jilid 2)', 'tahun_terbit' => 2019, 'harga_satuan' => 345000, 'jumlah_total' => 4, 'stok_tersedia' => 4, 'id_kategori' => 'KAT-008', 'id_penerbit' => 'PUB-002', 'id_rak' => 'RAK-001'],
        ];

        foreach ($rows as $row) {
            $existing = DB::table('buku')->where('id_buku', $row['id_buku'])->first();
            if ($existing) {
                // Jangan timpa stok/total jika data sudah ada (bisa sudah dipakai transaksi).
                DB::table('buku')->where('id_buku', $row['id_buku'])->update([
                    'isbn' => $row['isbn'],
                    'judul_buku' => $row['judul_buku'],
                    'tahun_terbit' => $row['tahun_terbit'],
                    'harga_satuan' => $row['harga_satuan'],
                    'id_kategori' => $row['id_kategori'],
                    'id_penerbit' => $row['id_penerbit'],
                    'id_rak' => $row['id_rak'],
                ]);
            } else {
                DB::table('buku')->insert($row);
            }
        }
    }

    private function seedBukuPenulis(): void
    {
        $map = [
            'BK-IND001' => ['AUT-011', 'AUT-012', 'AUT-013', 'AUT-014', 'AUT-015'],
            'BK-IND002' => ['AUT-016', 'AUT-017'],
            'BK-IND003' => ['AUT-003', 'AUT-018'],
            'BK-IND004' => ['AUT-019'],
            'BK-IND005' => ['AUT-020'],
            'BK-IND006' => ['AUT-004'],
            'BK-IND007' => ['AUT-021', 'AUT-022', 'AUT-023'],
            'BK-IND008' => ['AUT-024'],
            'BK-IND009' => ['AUT-025', 'AUT-026'],
            'BK-IND010' => ['AUT-027', 'AUT-028', 'AUT-029', 'AUT-030', 'AUT-031', 'AUT-032', 'AUT-033'],
        ];

        foreach ($map as $idBuku => $penulisIds) {
            foreach ($penulisIds as $idPenulis) {
                $exists = DB::table('buku_penulis')
                    ->where('id_buku', $idBuku)
                    ->where('id_penulis', $idPenulis)
                    ->exists();

                if (! $exists) {
                    DB::table('buku_penulis')->insert([
                        'id_buku' => $idBuku,
                        'id_penulis' => $idPenulis,
                    ]);
                }
            }
        }
    }
}
