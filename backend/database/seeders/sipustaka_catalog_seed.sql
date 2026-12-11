-- Katalog contoh SiPustaka untuk production.
-- Hanya master data dan buku; tidak membuat akun demo atau transaksi.
-- File ini portable: MySQL, MariaDB, PostgreSQL, dan SQLite.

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
