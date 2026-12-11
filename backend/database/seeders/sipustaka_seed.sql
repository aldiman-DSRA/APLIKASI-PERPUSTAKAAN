-- Data contoh SiPustaka. Password demo: admin/admin12345, petugas/petugas12345, kepala/kepala12345
-- Jalankan setelah `php artisan migrate` pada database kosong.
--
-- MySQL/MariaDB:
--   mysql -u root -p sipustaka < database/seeders/sipustaka_seed.sql
--
-- PostgreSQL:
--   psql "postgresql://user:password@host:5432/sipustaka" -f database/seeders/sipustaka_seed.sql
--
-- File ini portable: tanpa backtick, tanpa `USE`, dan boolean memakai TRUE
-- sehingga bisa dijalankan di MySQL, MariaDB, PostgreSQL, maupun SQLite.

INSERT INTO kategori (id_kategori, nama_kategori, deskripsi) VALUES
('KAT-001', 'Ilmu Komputer', 'Buku pemrograman, basis data, jaringan, dan sistem informasi.'),
('KAT-002', 'Bisnis & Manajemen', 'Buku manajemen, akuntansi, kewirausahaan, dan ekonomi.'),
('KAT-003', 'Sains Data', 'Statistika, machine learning, dan analisis data.'),
('KAT-004', 'Sastra', 'Novel, puisi, dan karya sastra lainnya.'),
('KAT-005', 'Umum', 'Referensi umum dan pengetahuan populer.');

INSERT INTO penerbit (id_penerbit, nama_penerbit, kota, no_telepon) VALUES
('PUB-001', 'Andi Publisher', 'Yogyakarta', '0274-561881'),
('PUB-002', 'Erlangga', 'Jakarta', '021-8700123'),
('PUB-003', 'Informatika', 'Bandung', '022-5200102'),
('PUB-004', 'Gramedia Pustaka Utama', 'Jakarta', '021-53650110');

INSERT INTO penulis (id_penulis, nama_penulis, biografi) VALUES
('AUT-001', 'Rinaldi Munir', 'Dosen Informatika Institut Teknologi Bandung.'),
('AUT-002', 'Abdul Kadir', 'Penulis buku teknologi informasi dan sistem basis data.'),
('AUT-003', 'Sugiyono', 'Guru besar metodologi penelitian.'),
('AUT-004', 'Jogiyanto Hartono', 'Akademisi sistem informasi dan akuntansi.'),
('AUT-005', 'Bambang Sugiarto', 'Praktisi dan penulis bidang manajemen.');

INSERT INTO lokasi_rak (id_rak, kode_rak, nama_ruangan, lantai, baris) VALUES
('RAK-001', 'RAK-CS-01', 'Ruang Baca Utama', 'Lantai 2', 'Baris A'),
('RAK-002', 'RAK-BS-01', 'Ruang Baca Utama', 'Lantai 2', 'Baris B'),
('RAK-003', 'RAK-DS-01', 'Ruang Referensi', 'Lantai 3', 'Baris A'),
('RAK-004', 'RAK-SS-01', 'Ruang Baca Umum', 'Lantai 1', 'Baris C');

INSERT INTO buku (id_buku, isbn, judul_buku, tahun_terbit, harga_satuan, jumlah_total, stok_tersedia, id_kategori, id_penerbit, id_rak) VALUES
('BK-000001', '9786021516152', 'Algoritma dan Pemrograman dalam Bahasa C', 2019, 85000, 5, 4, 'KAT-001', 'PUB-003', 'RAK-001'),
('BK-000002', '9789792982737', 'Konsep dan Implementasi Basis Data', 2020, 120000, 4, 3, 'KAT-001', 'PUB-001', 'RAK-001'),
('BK-000003', '9786230051234', 'Metode Penelitian Kuantitatif dan Kualitatif', 2021, 95000, 6, 6, 'KAT-003', 'PUB-001', 'RAK-003'),
('BK-000004', '9786020324789', 'Sistem Informasi Manajemen', 2018, 110000, 3, 3, 'KAT-002', 'PUB-002', 'RAK-002'),
('BK-000005', '9786020631234', 'Pengantar Sains Data', 2023, 135000, 5, 5, 'KAT-003', 'PUB-004', 'RAK-003'),
('BK-000006', '9789792245678', 'Manajemen Sumber Daya Manusia', 2017, 90000, 2, 2, 'KAT-002', 'PUB-002', 'RAK-002');

INSERT INTO buku_penulis (id_buku, id_penulis) VALUES
('BK-000001', 'AUT-001'),
('BK-000002', 'AUT-002'),
('BK-000003', 'AUT-003'),
('BK-000004', 'AUT-004'),
('BK-000005', 'AUT-001'),
('BK-000006', 'AUT-005');

INSERT INTO petugas (id_petugas, username, password_hash, nama_petugas, peran, no_telepon) VALUES
('STF-001', 'admin', '$2y$12$BvUUvFjvKpRmLvm5RMwCMuoBucCxEEpnUwMn0UZAkNguv6wsHMr4y', 'Admin SiPustaka', 'Admin', '081200000001'),
('STF-002', 'petugas', '$2y$12$80uYeasPzciAU7mwu.gMdO63UfrX/UiFuLNwk5aI49atXtCjgEhlC', 'Petugas Sirkulasi', 'Petugas', '081200000002'),
('STF-003', 'kepala', '$2y$12$J0TAuHWnTSpJFxLvC9CNcO99ELu5pKuZlDowtw.TpI03yWHJTJeIO', 'Kepala Perpustakaan', 'Kepala', '081200000003');

INSERT INTO anggota (id_anggota, nim_nidn, nama_lengkap, password_hash, jenis_anggota, program_studi, fakultas, email, no_telepon, status_aktif) VALUES
('AGT-2026-0001', '250320574', 'Aldiman', '$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi', 'Mahasiswa', 'Sains Data', 'Fakultas Sains dan Teknologi', 'aldiman@mhs.upb.ac.id', '081234567001', TRUE),
('AGT-2026-0002', '250320575', 'Alfan Nur Fadzilah', '$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi', 'Mahasiswa', 'Sains Data', 'Fakultas Sains dan Teknologi', 'alfan@mhs.upb.ac.id', '081234567002', TRUE),
('AGT-2026-0003', '250320580', 'Aulia Zahra Fatmawati', '$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi', 'Mahasiswa', 'Sains Data', 'Fakultas Sains dan Teknologi', 'aulia@mhs.upb.ac.id', '081234567003', TRUE),
('AGT-2026-0004', '250320588', 'Ayu Ida Nuraini', '$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi', 'Mahasiswa', 'Sains Data', 'Fakultas Sains dan Teknologi', 'ayu@mhs.upb.ac.id', '081234567004', TRUE),
('AGT-2026-0005', 'DSN-0001', 'Dr. Dosen Contoh', '$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi', 'Dosen', 'Sains Data', 'Fakultas Sains dan Teknologi', 'dosen@upb.ac.id', '081234567005', TRUE);

INSERT INTO reservasi (id_reservasi, id_anggota, id_buku, tanggal_reservasi, status_reservasi) VALUES
('RSV-20261120-001', 'AGT-2026-0003', 'BK-000005', '2026-11-20 09:15:00', 'Menunggu'),
('RSV-20261121-002', 'AGT-2026-0004', 'BK-000002', '2026-11-21 13:40:00', 'Tersedia');

INSERT INTO peminjaman (id_peminjaman, id_anggota, id_petugas, tanggal_pinjam, tanggal_jatuh_tempo, jumlah_perpanjangan, status_peminjaman) VALUES
('TRX-P-20261104-001', 'AGT-2026-0001', 'STF-002', '2026-11-04', '2026-11-11', 0, 'Sebagian'),
('TRX-P-20261101-002', 'AGT-2026-0002', 'STF-002', '2026-11-01', '2026-11-08', 0, 'Selesai');

INSERT INTO detail_peminjaman (id_detail_peminjaman, id_peminjaman, id_buku, jumlah) VALUES
('DP-20261104-0001', 'TRX-P-20261104-001', 'BK-000001', 1),
('DP-20261104-0002', 'TRX-P-20261104-001', 'BK-000003', 1),
('DP-20261101-0001', 'TRX-P-20261101-002', 'BK-000002', 1);

INSERT INTO pengembalian (id_pengembalian, id_peminjaman, id_petugas, tanggal_kembali) VALUES
('TRX-K-20261108-001', 'TRX-P-20261104-001', 'STF-002', '2026-11-08'),
('TRX-K-20261112-002', 'TRX-P-20261101-002', 'STF-002', '2026-11-12');

INSERT INTO detail_pengembalian (id_detail_pengembalian, id_pengembalian, id_detail_peminjaman, kondisi_buku) VALUES
('DK-20261108-0001', 'TRX-K-20261108-001', 'DP-20261104-0001', 'Baik'),
('DK-20261112-0001', 'TRX-K-20261112-002', 'DP-20261101-0001', 'Baik');

INSERT INTO denda (id_denda, id_pengembalian, jenis_denda, hari_terlambat, tarif_per_hari, total_denda, status_pembayaran, metode_pembayaran, tanggal_pembayaran) VALUES
('FNE-20261112-001', 'TRX-K-20261112-002', 'Keterlambatan', 4, 1000.00, 4000.00, 'Lunas', 'Tunai', '2026-11-12');
