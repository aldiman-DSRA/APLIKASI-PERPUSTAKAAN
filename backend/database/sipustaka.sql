-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
-- DEPRECATED LEGACY DUMP: DO NOT IMPORT. This file drops/recreates a database,
-- its schema is older than the Laravel migrations, and it is not a setup source.
-- Use `php artisan migrate` as the canonical schema and sipustaka_seed.sql for
-- optional MySQL demo data in a fresh migrated database.
--
-- Host: localhost    Database: sipustaka
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `sipustaka`
--

/*!40000 DROP DATABASE IF EXISTS `sipustaka`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sipustaka` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `sipustaka`;

--
-- Table structure for table `anggota`
--

DROP TABLE IF EXISTS `anggota`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anggota` (
  `id_anggota` varchar(15) NOT NULL,
  `nim_nidn` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `jenis_anggota` enum('Mahasiswa','Dosen','Tendik') NOT NULL,
  `program_studi` varchar(50) DEFAULT NULL,
  `fakultas` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `foto` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_anggota`),
  UNIQUE KEY `anggota_nim_nidn_unique` (`nim_nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anggota`
--

LOCK TABLES `anggota` WRITE;
/*!40000 ALTER TABLE `anggota` DISABLE KEYS */;
INSERT INTO `anggota` VALUES ('AGT-2026-0001','250320574','Aldiman','$2y$12$vr33PF3uRyd5/D3cOxD8zeU2KXYU1zxpLOcmTWQ1GTGg40QVrPWyC','Mahasiswa','Sains Data','Fakultas Sains dan Teknologi','aldiman@mhs.upb.ac.id','081234567001',1,NULL),('AGT-2026-0002','250320575','Alfan Nur Fadzilah','$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi','Mahasiswa','Sains Data','Fakultas Sains dan Teknologi','alfan@mhs.upb.ac.id','081234567002',1,NULL),('AGT-2026-0003','250320580','Aulia Zahra Fatmawati','$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi','Mahasiswa','Sains Data','Fakultas Sains dan Teknologi','aulia@mhs.upb.ac.id','081234567003',1,NULL),('AGT-2026-0004','250320588','Ayu Ida Nuraini','$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi','Mahasiswa','Sains Data','Fakultas Sains dan Teknologi','ayu@mhs.upb.ac.id','081234567004',1,NULL),('AGT-2026-0005','DSN-0001','Dr. Dosen Contoh','$2y$12$/GkJJQf2MvbKFE4Jcm0PtOuCYMa3FrDIdfmfGEPNQkGfJZnzYT4gi','Dosen','Sains Data','Fakultas Sains dan Teknologi','dosen@upb.ac.id','081234567005',1,NULL);
/*!40000 ALTER TABLE `anggota` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buku`
--

DROP TABLE IF EXISTS `buku`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `buku` (
  `id_buku` varchar(15) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `judul_buku` varchar(200) NOT NULL,
  `tahun_terbit` year(4) DEFAULT NULL,
  `jumlah_total` int(11) NOT NULL DEFAULT 0,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `id_kategori` varchar(10) NOT NULL,
  `id_penerbit` varchar(10) NOT NULL,
  `id_rak` varchar(10) NOT NULL,
  PRIMARY KEY (`id_buku`),
  KEY `buku_id_kategori_foreign` (`id_kategori`),
  KEY `buku_id_penerbit_foreign` (`id_penerbit`),
  KEY `buku_id_rak_foreign` (`id_rak`),
  CONSTRAINT `buku_id_kategori_foreign` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`),
  CONSTRAINT `buku_id_penerbit_foreign` FOREIGN KEY (`id_penerbit`) REFERENCES `penerbit` (`id_penerbit`),
  CONSTRAINT `buku_id_rak_foreign` FOREIGN KEY (`id_rak`) REFERENCES `lokasi_rak` (`id_rak`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buku`
--

LOCK TABLES `buku` WRITE;
/*!40000 ALTER TABLE `buku` DISABLE KEYS */;
INSERT INTO `buku` VALUES ('BK-000001','9786021516152','Algoritma dan Pemrograman dalam Bahasa C',2019,5,4,'KAT-001','PUB-003','RAK-001'),('BK-000002','9789792982737','Konsep dan Implementasi Basis Data',2020,4,3,'KAT-001','PUB-001','RAK-001'),('BK-000003','9786230051234','Metode Penelitian Kuantitatif dan Kualitatif',2021,6,6,'KAT-003','PUB-001','RAK-003'),('BK-000004','9786020324789','Sistem Informasi Manajemen',2018,3,3,'KAT-002','PUB-002','RAK-002'),('BK-000005','9786020631234','Pengantar Sains Data',2023,5,5,'KAT-003','PUB-004','RAK-003'),('BK-000006','9789792245678','Manajemen Sumber Daya Manusia',2017,2,2,'KAT-002','PUB-002','RAK-002');
/*!40000 ALTER TABLE `buku` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buku_penulis`
--

DROP TABLE IF EXISTS `buku_penulis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `buku_penulis` (
  `id_buku` varchar(15) NOT NULL,
  `id_penulis` varchar(10) NOT NULL,
  PRIMARY KEY (`id_buku`,`id_penulis`),
  KEY `buku_penulis_id_penulis_foreign` (`id_penulis`),
  CONSTRAINT `buku_penulis_id_buku_foreign` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON DELETE CASCADE,
  CONSTRAINT `buku_penulis_id_penulis_foreign` FOREIGN KEY (`id_penulis`) REFERENCES `penulis` (`id_penulis`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buku_penulis`
--

LOCK TABLES `buku_penulis` WRITE;
/*!40000 ALTER TABLE `buku_penulis` DISABLE KEYS */;
INSERT INTO `buku_penulis` VALUES ('BK-000001','AUT-001'),('BK-000002','AUT-002'),('BK-000003','AUT-003'),('BK-000004','AUT-004'),('BK-000005','AUT-001'),('BK-000006','AUT-005');
/*!40000 ALTER TABLE `buku_penulis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `denda`
--

DROP TABLE IF EXISTS `denda`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `denda` (
  `id_denda` varchar(20) NOT NULL,
  `id_pengembalian` varchar(20) NOT NULL,
  `jenis_denda` enum('Keterlambatan','Kerusakan','Kehilangan') NOT NULL,
  `hari_terlambat` int(11) NOT NULL DEFAULT 0,
  `tarif_per_hari` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status_pembayaran` enum('Belum Lunas','Lunas') NOT NULL DEFAULT 'Belum Lunas',
  `metode_pembayaran` enum('Tunai','QRIS') DEFAULT NULL,
  `tanggal_pembayaran` date DEFAULT NULL,
  PRIMARY KEY (`id_denda`),
  KEY `denda_id_pengembalian_foreign` (`id_pengembalian`),
  CONSTRAINT `denda_id_pengembalian_foreign` FOREIGN KEY (`id_pengembalian`) REFERENCES `pengembalian` (`id_pengembalian`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `denda`
--

LOCK TABLES `denda` WRITE;
/*!40000 ALTER TABLE `denda` DISABLE KEYS */;
INSERT INTO `denda` VALUES ('FNE-20261112-001','TRX-K-20261112-002','Keterlambatan',4,1000.00,4000.00,'Lunas','Tunai','2026-11-12');
/*!40000 ALTER TABLE `denda` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_peminjaman`
--

DROP TABLE IF EXISTS `detail_peminjaman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_peminjaman` (
  `id_detail_peminjaman` varchar(20) NOT NULL,
  `id_peminjaman` varchar(20) NOT NULL,
  `id_buku` varchar(15) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_detail_peminjaman`),
  UNIQUE KEY `detail_peminjaman_id_peminjaman_id_buku_unique` (`id_peminjaman`,`id_buku`),
  KEY `detail_peminjaman_id_buku_foreign` (`id_buku`),
  CONSTRAINT `detail_peminjaman_id_buku_foreign` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`),
  CONSTRAINT `detail_peminjaman_id_peminjaman_foreign` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_peminjaman`
--

LOCK TABLES `detail_peminjaman` WRITE;
/*!40000 ALTER TABLE `detail_peminjaman` DISABLE KEYS */;
INSERT INTO `detail_peminjaman` VALUES ('DP-20261101-0001','TRX-P-20261101-002','BK-000002',1),('DP-20261104-0001','TRX-P-20261104-001','BK-000001',1),('DP-20261104-0002','TRX-P-20261104-001','BK-000003',1);
/*!40000 ALTER TABLE `detail_peminjaman` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pengembalian`
--

DROP TABLE IF EXISTS `detail_pengembalian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pengembalian` (
  `id_detail_pengembalian` varchar(20) NOT NULL,
  `id_pengembalian` varchar(20) NOT NULL,
  `id_detail_peminjaman` varchar(20) NOT NULL,
  `kondisi_buku` enum('Baik','Rusak','Hilang') NOT NULL DEFAULT 'Baik',
  PRIMARY KEY (`id_detail_pengembalian`),
  UNIQUE KEY `detail_pengembalian_id_detail_peminjaman_unique` (`id_detail_peminjaman`),
  KEY `detail_pengembalian_id_pengembalian_foreign` (`id_pengembalian`),
  CONSTRAINT `detail_pengembalian_id_detail_peminjaman_foreign` FOREIGN KEY (`id_detail_peminjaman`) REFERENCES `detail_peminjaman` (`id_detail_peminjaman`),
  CONSTRAINT `detail_pengembalian_id_pengembalian_foreign` FOREIGN KEY (`id_pengembalian`) REFERENCES `pengembalian` (`id_pengembalian`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pengembalian`
--

LOCK TABLES `detail_pengembalian` WRITE;
/*!40000 ALTER TABLE `detail_pengembalian` DISABLE KEYS */;
INSERT INTO `detail_pengembalian` VALUES ('DK-20261108-0001','TRX-K-20261108-001','DP-20261104-0001','Baik'),('DK-20261112-0001','TRX-K-20261112-002','DP-20261101-0001','Baik');
/*!40000 ALTER TABLE `detail_pengembalian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kategori`
--

DROP TABLE IF EXISTS `kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `kategori` (
  `id_kategori` varchar(10) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kategori`
--

LOCK TABLES `kategori` WRITE;
/*!40000 ALTER TABLE `kategori` DISABLE KEYS */;
INSERT INTO `kategori` VALUES ('KAT-001','Ilmu Komputer','Buku pemrograman, basis data, jaringan, dan sistem informasi.'),('KAT-002','Bisnis & Manajemen','Buku manajemen, akuntansi, kewirausahaan, dan ekonomi.'),('KAT-003','Sains Data','Statistika, machine learning, dan analisis data.'),('KAT-004','Sastra','Novel, puisi, dan karya sastra lainnya.'),('KAT-005','Umum','Referensi umum dan pengetahuan populer.');
/*!40000 ALTER TABLE `kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lokasi_rak`
--

DROP TABLE IF EXISTS `lokasi_rak`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lokasi_rak` (
  `id_rak` varchar(10) NOT NULL,
  `kode_rak` varchar(20) NOT NULL,
  `nama_ruangan` varchar(50) DEFAULT NULL,
  `lantai` varchar(20) DEFAULT NULL,
  `baris` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_rak`),
  UNIQUE KEY `lokasi_rak_kode_rak_unique` (`kode_rak`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lokasi_rak`
--

LOCK TABLES `lokasi_rak` WRITE;
/*!40000 ALTER TABLE `lokasi_rak` DISABLE KEYS */;
INSERT INTO `lokasi_rak` VALUES ('RAK-001','RAK-CS-01','Ruang Baca Utama','Lantai 2','Baris A'),('RAK-002','RAK-BS-01','Ruang Baca Utama','Lantai 2','Baris B'),('RAK-003','RAK-DS-01','Ruang Referensi','Lantai 3','Baris A'),('RAK-004','RAK-SS-01','Ruang Baca Umum','Lantai 1','Baris C');
/*!40000 ALTER TABLE `lokasi_rak` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_anggota_table',1),(5,'2026_01_01_000002_create_petugas_table',1),(6,'2026_01_01_000003_create_kategori_table',1),(7,'2026_01_01_000004_create_penerbit_table',1),(8,'2026_01_01_000005_create_penulis_table',1),(9,'2026_01_01_000006_create_lokasi_rak_table',1),(10,'2026_01_01_000007_create_buku_table',1),(11,'2026_01_01_000008_create_buku_penulis_table',1),(12,'2026_01_01_000009_create_reservasi_table',1),(13,'2026_01_01_000010_create_peminjaman_table',1),(14,'2026_01_01_000011_create_detail_peminjaman_table',1),(15,'2026_01_01_000012_create_pengembalian_table',1),(16,'2026_01_01_000013_create_detail_pengembalian_table',1),(17,'2026_01_01_000014_create_denda_table',1),(18,'2026_01_01_000015_add_foto_to_anggota_table',2),(19,'2026_01_01_000016_add_remember_token_to_petugas_table',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `peminjaman`
--

DROP TABLE IF EXISTS `peminjaman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `peminjaman` (
  `id_peminjaman` varchar(20) NOT NULL,
  `id_anggota` varchar(15) NOT NULL,
  `id_petugas` varchar(15) DEFAULT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `jumlah_perpanjangan` int(11) NOT NULL DEFAULT 0,
  `durasi_hari` smallint(5) unsigned NOT NULL DEFAULT 7,
  `status_peminjaman` enum('Menunggu','Dipinjam','Sebagian','Selesai','Ditolak') NOT NULL DEFAULT 'Dipinjam',
  PRIMARY KEY (`id_peminjaman`),
  KEY `peminjaman_id_anggota_foreign` (`id_anggota`),
  KEY `peminjaman_id_petugas_foreign` (`id_petugas`),
  CONSTRAINT `peminjaman_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`),
  CONSTRAINT `peminjaman_id_petugas_foreign` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `peminjaman`
--

LOCK TABLES `peminjaman` WRITE;
/*!40000 ALTER TABLE `peminjaman` DISABLE KEYS */;
INSERT INTO `peminjaman` VALUES ('TRX-P-20261101-002','AGT-2026-0002','STF-002','2026-11-01','2026-11-08',0,'Selesai'),('TRX-P-20261104-001','AGT-2026-0001','STF-002','2026-11-04','2026-11-11',0,'Sebagian');
/*!40000 ALTER TABLE `peminjaman` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penerbit`
--

DROP TABLE IF EXISTS `penerbit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penerbit` (
  `id_penerbit` varchar(10) NOT NULL,
  `nama_penerbit` varchar(100) NOT NULL,
  `kota` varchar(50) DEFAULT NULL,
  `no_telepon` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_penerbit`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penerbit`
--

LOCK TABLES `penerbit` WRITE;
/*!40000 ALTER TABLE `penerbit` DISABLE KEYS */;
INSERT INTO `penerbit` VALUES ('PUB-001','Andi Publisher','Yogyakarta','0274-561881'),('PUB-002','Erlangga','Jakarta','021-8700123'),('PUB-003','Informatika','Bandung','022-5200102'),('PUB-004','Gramedia Pustaka Utama','Jakarta','021-53650110');
/*!40000 ALTER TABLE `penerbit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengembalian`
--

DROP TABLE IF EXISTS `pengembalian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengembalian` (
  `id_pengembalian` varchar(20) NOT NULL,
  `id_peminjaman` varchar(20) NOT NULL,
  `id_petugas` varchar(15) NOT NULL,
  `tanggal_kembali` date NOT NULL,
  PRIMARY KEY (`id_pengembalian`),
  KEY `pengembalian_id_peminjaman_foreign` (`id_peminjaman`),
  KEY `pengembalian_id_petugas_foreign` (`id_petugas`),
  CONSTRAINT `pengembalian_id_peminjaman_foreign` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE,
  CONSTRAINT `pengembalian_id_petugas_foreign` FOREIGN KEY (`id_petugas`) REFERENCES `petugas` (`id_petugas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengembalian`
--

LOCK TABLES `pengembalian` WRITE;
/*!40000 ALTER TABLE `pengembalian` DISABLE KEYS */;
INSERT INTO `pengembalian` VALUES ('TRX-K-20261108-001','TRX-P-20261104-001','STF-002','2026-11-08'),('TRX-K-20261112-002','TRX-P-20261101-002','STF-002','2026-11-12');
/*!40000 ALTER TABLE `pengembalian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penulis`
--

DROP TABLE IF EXISTS `penulis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penulis` (
  `id_penulis` varchar(10) NOT NULL,
  `nama_penulis` varchar(100) NOT NULL,
  `biografi` text DEFAULT NULL,
  PRIMARY KEY (`id_penulis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penulis`
--

LOCK TABLES `penulis` WRITE;
/*!40000 ALTER TABLE `penulis` DISABLE KEYS */;
INSERT INTO `penulis` VALUES ('AUT-001','Rinaldi Munir','Dosen Informatika Institut Teknologi Bandung.'),('AUT-002','Abdul Kadir','Penulis buku teknologi informasi dan sistem basis data.'),('AUT-003','Sugiyono','Guru besar metodologi penelitian.'),('AUT-004','Jogiyanto Hartono','Akademisi sistem informasi dan akuntansi.'),('AUT-005','Bambang Sugiarto','Praktisi dan penulis bidang manajemen.');
/*!40000 ALTER TABLE `penulis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `petugas`
--

DROP TABLE IF EXISTS `petugas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `petugas` (
  `id_petugas` varchar(15) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `nama_petugas` varchar(100) NOT NULL,
  `peran` enum('Petugas','Admin','Kepala') NOT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_petugas`),
  UNIQUE KEY `petugas_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `petugas`
--

LOCK TABLES `petugas` WRITE;
/*!40000 ALTER TABLE `petugas` DISABLE KEYS */;
INSERT INTO `petugas` VALUES ('STF-001','admin','$2y$12$BvUUvFjvKpRmLvm5RMwCMuoBucCxEEpnUwMn0UZAkNguv6wsHMr4y','Admin SiPustaka','Admin','081200000001',NULL),('STF-002','petugas','$2y$12$80uYeasPzciAU7mwu.gMdO63UfrX/UiFuLNwk5aI49atXtCjgEhlC','Petugas Sirkulasi','Petugas','081200000002',NULL),('STF-003','kepala','$2y$12$J0TAuHWnTSpJFxLvC9CNcO99ELu5pKuZlDowtw.TpI03yWHJTJeIO','Kepala Perpustakaan','Kepala','081200000003',NULL);
/*!40000 ALTER TABLE `petugas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservasi`
--

DROP TABLE IF EXISTS `reservasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservasi` (
  `id_reservasi` varchar(20) NOT NULL,
  `id_anggota` varchar(15) NOT NULL,
  `id_buku` varchar(15) NOT NULL,
  `tanggal_reservasi` datetime NOT NULL,
  `status_reservasi` enum('Menunggu','Tersedia','Batal','Selesai') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (`id_reservasi`),
  KEY `reservasi_id_anggota_foreign` (`id_anggota`),
  KEY `reservasi_id_buku_foreign` (`id_buku`),
  CONSTRAINT `reservasi_id_anggota_foreign` FOREIGN KEY (`id_anggota`) REFERENCES `anggota` (`id_anggota`) ON DELETE CASCADE,
  CONSTRAINT `reservasi_id_buku_foreign` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservasi`
--

LOCK TABLES `reservasi` WRITE;
/*!40000 ALTER TABLE `reservasi` DISABLE KEYS */;
INSERT INTO `reservasi` VALUES ('RSV-20261120-001','AGT-2026-0003','BK-000005','2026-11-20 09:15:00','Menunggu'),('RSV-20261121-002','AGT-2026-0004','BK-000002','2026-11-21 13:40:00','Tersedia');
/*!40000 ALTER TABLE `reservasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 15:26:19
