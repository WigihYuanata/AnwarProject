-- ANWAR schema-only baseline; derived from supplied SQL without sample/customer/account rows.
-- Import into a new, empty MySQL/MariaDB database only. Existing databases: use migration instead.
-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 18, 2026 at 04:45 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `database_umkm`
--

-- --------------------------------------------------------

--
-- Table structure for table `bahan_baku`
--

CREATE TABLE `bahan_baku` (
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `nama_bahan` varchar(120) NOT NULL,
  `satuan_dasar` varchar(30) NOT NULL,
  `stok_saat_ini` decimal(14,3) NOT NULL DEFAULT 0.000,
  `batas_stok_minimum` decimal(14,3) NOT NULL DEFAULT 0.000,
  `rata_pemakaian_harian` decimal(14,3) DEFAULT NULL,
  `waktu_tunggu_hari` decimal(10,2) DEFAULT NULL,
  `persentase_cadangan` decimal(5,2) NOT NULL DEFAULT 0.00,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `bahan_baku`
--

-- --------------------------------------------------------

--
-- Table structure for table `daftar_belanja`
--

CREATE TABLE `daftar_belanja` (
  `id_daftar_belanja` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `status_daftar` enum('DRAF','AKTIF','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'DRAF',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `daftar_belanja`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_daftar_belanja`
--

CREATE TABLE `detail_daftar_belanja` (
  `id_detail_daftar_belanja` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_daftar_belanja` bigint(20) UNSIGNED NOT NULL,
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `kebutuhan_kotor` decimal(14,3) NOT NULL DEFAULT 0.000,
  `persentase_cadangan` decimal(5,2) NOT NULL DEFAULT 0.00,
  `jumlah_cadangan` decimal(14,3) NOT NULL DEFAULT 0.000,
  `total_kebutuhan_rencana` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stok_tersedia` decimal(14,3) NOT NULL DEFAULT 0.000,
  `kebutuhan_bersih` decimal(14,3) NOT NULL DEFAULT 0.000,
  `stok_proyeksi` decimal(14,3) NOT NULL DEFAULT 0.000,
  `nilai_rop` decimal(14,3) DEFAULT NULL,
  `ambang_digunakan` decimal(14,3) NOT NULL DEFAULT 0.000,
  `dasar_ambang` enum('ROP','MINIMUM') NOT NULL,
  `jumlah_disarankan` decimal(14,3) NOT NULL DEFAULT 0.000,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `detail_daftar_belanja`
--

-- --------------------------------------------------------

--
-- Table structure for table `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id_detail_pesanan` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_pesanan` bigint(20) UNSIGNED NOT NULL,
  `id_produk` bigint(20) UNSIGNED NOT NULL,
  `nama_produk_saat_pesan` varchar(150) NOT NULL,
  `jumlah` decimal(12,3) NOT NULL,
  `catatan_item` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `detail_pesanan`
--

-- --------------------------------------------------------

--
-- Table structure for table `komposisi_bahan`
--

CREATE TABLE `komposisi_bahan` (
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_produk` bigint(20) UNSIGNED NOT NULL,
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `jumlah_bahan_per_produk` decimal(14,3) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `komposisi_bahan`
--

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `nama_pemilik` varchar(100) NOT NULL,
  `nama_usaha` varchar(150) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `alamat_usaha` text DEFAULT NULL,
  `jenis_usaha` varchar(80) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `pengguna`
--

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `sumber_pesanan` enum('WHATSAPP','TUKA_TUKU') NOT NULL,
  `kode_pesanan_sumber` varchar(100) DEFAULT NULL,
  `nama_pelanggan` varchar(120) DEFAULT NULL,
  `tanggal_pemesanan` datetime NOT NULL DEFAULT current_timestamp(),
  `tanggal_pengambilan` date NOT NULL,
  `status_pesanan` enum('MENUNGGU','DIPROSES','SELESAI','DIBATALKAN') NOT NULL DEFAULT 'MENUNGGU',
  `status_pesanan_sumber` varchar(60) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `pesanan`
--

-- --------------------------------------------------------

--
-- Table structure for table `pesanan_daftar_belanja`
--

CREATE TABLE `pesanan_daftar_belanja` (
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_daftar_belanja` bigint(20) UNSIGNED NOT NULL,
  `id_pesanan` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan_daftar_belanja`
--

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `satuan_jual` varchar(30) NOT NULL,
  `kode_produk_tuka_tuku` varchar(100) DEFAULT NULL,
  `gambar_produk` varchar(255) DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `produk`
--

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_stok`
--

CREATE TABLE `riwayat_stok` (
  `id_riwayat_stok` bigint(20) UNSIGNED NOT NULL,
  `id_pengguna` bigint(20) UNSIGNED NOT NULL,
  `id_bahan` bigint(20) UNSIGNED NOT NULL,
  `jenis_perubahan` enum('MASUK','KELUAR','PENYESUAIAN') NOT NULL,
  `jumlah_perubahan` decimal(14,3) NOT NULL,
  `stok_sebelum` decimal(14,3) NOT NULL,
  `stok_sesudah` decimal(14,3) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `waktu_perubahan` timestamp NOT NULL DEFAULT current_timestamp()
) ;

--
-- Dumping data for table `riwayat_stok`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_pengingat_stok`
-- (See below for the actual view)
--
CREATE TABLE `v_pengingat_stok` (
`id_pengguna` bigint(20) unsigned
,`id_daftar_belanja` bigint(20) unsigned
,`tanggal_mulai` date
,`tanggal_selesai` date
,`id_bahan` bigint(20) unsigned
,`nama_bahan` varchar(120)
,`satuan_dasar` varchar(30)
,`kebutuhan_bersih` decimal(14,3)
,`stok_tersedia` decimal(14,3)
,`stok_proyeksi` decimal(14,3)
,`nilai_rop` decimal(14,3)
,`ambang_digunakan` decimal(14,3)
,`dasar_ambang` enum('ROP','MINIMUM')
,`jumlah_disarankan` decimal(14,3)
,`alasan_pengingat` varchar(15)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_rekap_pesanan`
-- (See below for the actual view)
--
CREATE TABLE `v_rekap_pesanan` (
`id_pengguna` bigint(20) unsigned
,`id_pesanan` bigint(20) unsigned
,`kode_pesanan_sumber` varchar(100)
,`sumber_pesanan` enum('WHATSAPP','TUKA_TUKU')
,`nama_pelanggan` varchar(120)
,`tanggal_pemesanan` datetime
,`tanggal_pengambilan` date
,`status_pesanan` enum('MENUNGGU','DIPROSES','SELESAI','DIBATALKAN')
,`id_detail_pesanan` bigint(20) unsigned
,`id_produk` bigint(20) unsigned
,`nama_produk` varchar(150)
,`jumlah` decimal(12,3)
,`satuan_jual` varchar(30)
,`kode_produk_tuka_tuku` varchar(100)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `v_status_stok`
-- (See below for the actual view)
--
CREATE TABLE `v_status_stok` (
`id_pengguna` bigint(20) unsigned
,`id_bahan` bigint(20) unsigned
,`nama_bahan` varchar(120)
,`satuan_dasar` varchar(30)
,`stok_saat_ini` decimal(14,3)
,`batas_stok_minimum` decimal(14,3)
,`rata_pemakaian_harian` decimal(14,3)
,`waktu_tunggu_hari` decimal(10,2)
,`nilai_rop` decimal(24,5)
,`ambang_pengingat` decimal(24,5)
,`status_stok` varchar(12)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD PRIMARY KEY (`id_bahan`),
  ADD UNIQUE KEY `uq_bahan_pengguna_id` (`id_pengguna`,`id_bahan`),
  ADD UNIQUE KEY `uq_bahan_nama_per_pengguna` (`id_pengguna`,`nama_bahan`),
  ADD KEY `idx_bahan_status` (`id_pengguna`,`status_aktif`);

--
-- Indexes for table `daftar_belanja`
--
ALTER TABLE `daftar_belanja`
  ADD PRIMARY KEY (`id_daftar_belanja`),
  ADD UNIQUE KEY `uq_daftar_belanja_pengguna_id` (`id_pengguna`,`id_daftar_belanja`),
  ADD KEY `idx_daftar_belanja_status_periode` (`id_pengguna`,`status_daftar`,`tanggal_mulai`,`tanggal_selesai`);

--
-- Indexes for table `detail_daftar_belanja`
--
ALTER TABLE `detail_daftar_belanja`
  ADD PRIMARY KEY (`id_detail_daftar_belanja`),
  ADD UNIQUE KEY `uq_detail_daftar_bahan` (`id_daftar_belanja`,`id_bahan`),
  ADD KEY `idx_detail_daftar_pengguna_daftar` (`id_pengguna`,`id_daftar_belanja`),
  ADD KEY `idx_detail_daftar_pengguna_bahan` (`id_pengguna`,`id_bahan`);

--
-- Indexes for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id_detail_pesanan`),
  ADD KEY `idx_detail_pesanan_produk` (`id_pengguna`,`id_produk`),
  ADD KEY `idx_detail_pesanan_header` (`id_pengguna`,`id_pesanan`);

--
-- Indexes for table `komposisi_bahan`
--
ALTER TABLE `komposisi_bahan`
  ADD PRIMARY KEY (`id_produk`,`id_bahan`),
  ADD KEY `idx_komposisi_pengguna_produk` (`id_pengguna`,`id_produk`),
  ADD KEY `idx_komposisi_pengguna_bahan` (`id_pengguna`,`id_bahan`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `uq_pengguna_email` (`email`);

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `uq_pesanan_pengguna_id` (`id_pengguna`,`id_pesanan`),
  ADD UNIQUE KEY `uq_pesanan_sumber_eksternal` (`id_pengguna`,`sumber_pesanan`,`kode_pesanan_sumber`),
  ADD KEY `idx_pesanan_periode_status` (`id_pengguna`,`tanggal_pengambilan`,`status_pesanan`),
  ADD KEY `idx_pesanan_sumber_tanggal` (`id_pengguna`,`sumber_pesanan`,`tanggal_pemesanan`);

--
-- Indexes for table `pesanan_daftar_belanja`
--
ALTER TABLE `pesanan_daftar_belanja`
  ADD PRIMARY KEY (`id_daftar_belanja`,`id_pesanan`),
  ADD KEY `idx_pdb_pengguna_daftar` (`id_pengguna`,`id_daftar_belanja`),
  ADD KEY `idx_pdb_pengguna_pesanan` (`id_pengguna`,`id_pesanan`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`),
  ADD UNIQUE KEY `uq_produk_pengguna_id` (`id_pengguna`,`id_produk`),
  ADD UNIQUE KEY `uq_produk_kode_tuka_tuku` (`id_pengguna`,`kode_produk_tuka_tuku`),
  ADD KEY `idx_produk_nama` (`id_pengguna`,`nama_produk`);

--
-- Indexes for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD PRIMARY KEY (`id_riwayat_stok`),
  ADD KEY `idx_riwayat_stok_bahan_waktu` (`id_pengguna`,`id_bahan`,`waktu_perubahan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  MODIFY `id_bahan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daftar_belanja`
--
ALTER TABLE `daftar_belanja`
  MODIFY `id_daftar_belanja` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_daftar_belanja`
--
ALTER TABLE `detail_daftar_belanja`
  MODIFY `id_detail_daftar_belanja` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id_detail_pesanan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  MODIFY `id_riwayat_stok` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Structure for view `v_pengingat_stok`
--
DROP TABLE IF EXISTS `v_pengingat_stok`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_pengingat_stok`  AS SELECT `d`.`id_pengguna` AS `id_pengguna`, `d`.`id_daftar_belanja` AS `id_daftar_belanja`, `db`.`tanggal_mulai` AS `tanggal_mulai`, `db`.`tanggal_selesai` AS `tanggal_selesai`, `d`.`id_bahan` AS `id_bahan`, `b`.`nama_bahan` AS `nama_bahan`, `b`.`satuan_dasar` AS `satuan_dasar`, `d`.`kebutuhan_bersih` AS `kebutuhan_bersih`, `d`.`stok_tersedia` AS `stok_tersedia`, `d`.`stok_proyeksi` AS `stok_proyeksi`, `d`.`nilai_rop` AS `nilai_rop`, `d`.`ambang_digunakan` AS `ambang_digunakan`, `d`.`dasar_ambang` AS `dasar_ambang`, `d`.`jumlah_disarankan` AS `jumlah_disarankan`, CASE WHEN `d`.`kebutuhan_bersih` > 0 THEN 'ADA_KEKURANGAN' WHEN `d`.`stok_proyeksi` <= `d`.`ambang_digunakan` THEN 'DI_BAWAH_AMBANG' ELSE 'AMAN' END AS `alasan_pengingat` FROM ((`detail_daftar_belanja` `d` join `daftar_belanja` `db` on(`db`.`id_pengguna` = `d`.`id_pengguna` and `db`.`id_daftar_belanja` = `d`.`id_daftar_belanja`)) join `bahan_baku` `b` on(`b`.`id_pengguna` = `d`.`id_pengguna` and `b`.`id_bahan` = `d`.`id_bahan`)) WHERE `db`.`status_daftar` = 'AKTIF' AND (`d`.`kebutuhan_bersih` > 0 OR `d`.`stok_proyeksi` <= `d`.`ambang_digunakan`) ;

-- --------------------------------------------------------

--
-- Structure for view `v_rekap_pesanan`
--
DROP TABLE IF EXISTS `v_rekap_pesanan`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_rekap_pesanan`  AS SELECT `p`.`id_pengguna` AS `id_pengguna`, `p`.`id_pesanan` AS `id_pesanan`, `p`.`kode_pesanan_sumber` AS `kode_pesanan_sumber`, `p`.`sumber_pesanan` AS `sumber_pesanan`, `p`.`nama_pelanggan` AS `nama_pelanggan`, `p`.`tanggal_pemesanan` AS `tanggal_pemesanan`, `p`.`tanggal_pengambilan` AS `tanggal_pengambilan`, `p`.`status_pesanan` AS `status_pesanan`, `dp`.`id_detail_pesanan` AS `id_detail_pesanan`, `dp`.`id_produk` AS `id_produk`, coalesce(`dp`.`nama_produk_saat_pesan`,`pr`.`nama_produk`) AS `nama_produk`, `dp`.`jumlah` AS `jumlah`, `pr`.`satuan_jual` AS `satuan_jual`, `pr`.`kode_produk_tuka_tuku` AS `kode_produk_tuka_tuku` FROM ((`pesanan` `p` join `detail_pesanan` `dp` on(`dp`.`id_pengguna` = `p`.`id_pengguna` and `dp`.`id_pesanan` = `p`.`id_pesanan`)) join `produk` `pr` on(`pr`.`id_pengguna` = `dp`.`id_pengguna` and `pr`.`id_produk` = `dp`.`id_produk`)) ;

-- --------------------------------------------------------

--
-- Structure for view `v_status_stok`
--
DROP TABLE IF EXISTS `v_status_stok`;

CREATE VIEW v_status_stok AS
SELECT b.id_pengguna, b.id_bahan, b.nama_bahan, b.satuan_dasar,
       b.stok_saat_ini, b.batas_stok_minimum,
       b.rata_pemakaian_harian, b.waktu_tunggu_hari,
       CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
            THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari ELSE NULL END AS nilai_rop,
       CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
            THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
            ELSE b.batas_stok_minimum END AS ambang_pengingat,
       CASE WHEN b.stok_saat_ini <=
                 CASE WHEN b.rata_pemakaian_harian > 0 AND b.waktu_tunggu_hari > 0
                      THEN b.rata_pemakaian_harian * b.waktu_tunggu_hari
                      ELSE b.batas_stok_minimum END
            THEN 'PERLU_DIBELI' ELSE 'AMAN' END AS status_stok
FROM bahan_baku b WHERE b.status_aktif = 1;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bahan_baku`
--
ALTER TABLE `bahan_baku`
  ADD CONSTRAINT `fk_bahan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `daftar_belanja`
--
ALTER TABLE `daftar_belanja`
  ADD CONSTRAINT `fk_daftar_belanja_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `detail_daftar_belanja`
--
ALTER TABLE `detail_daftar_belanja`
  ADD CONSTRAINT `fk_detail_daftar_bahan` FOREIGN KEY (`id_pengguna`,`id_bahan`) REFERENCES `bahan_baku` (`id_pengguna`, `id_bahan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_daftar_header` FOREIGN KEY (`id_pengguna`,`id_daftar_belanja`) REFERENCES `daftar_belanja` (`id_pengguna`, `id_daftar_belanja`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `fk_detail_pesanan_header` FOREIGN KEY (`id_pengguna`,`id_pesanan`) REFERENCES `pesanan` (`id_pengguna`, `id_pesanan`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pesanan_produk` FOREIGN KEY (`id_pengguna`,`id_produk`) REFERENCES `produk` (`id_pengguna`, `id_produk`) ON UPDATE CASCADE;

--
-- Constraints for table `komposisi_bahan`
--
ALTER TABLE `komposisi_bahan`
  ADD CONSTRAINT `fk_komposisi_bahan` FOREIGN KEY (`id_pengguna`,`id_bahan`) REFERENCES `bahan_baku` (`id_pengguna`, `id_bahan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_komposisi_produk` FOREIGN KEY (`id_pengguna`,`id_produk`) REFERENCES `produk` (`id_pengguna`, `id_produk`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `pesanan_daftar_belanja`
--
ALTER TABLE `pesanan_daftar_belanja`
  ADD CONSTRAINT `fk_pdb_daftar_belanja` FOREIGN KEY (`id_pengguna`,`id_daftar_belanja`) REFERENCES `daftar_belanja` (`id_pengguna`, `id_daftar_belanja`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pdb_pesanan` FOREIGN KEY (`id_pengguna`,`id_pesanan`) REFERENCES `pesanan` (`id_pengguna`, `id_pesanan`) ON UPDATE CASCADE;

--
-- Constraints for table `produk`
--
ALTER TABLE `produk`
  ADD CONSTRAINT `fk_produk_pengguna` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON UPDATE CASCADE;

--
-- Constraints for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD CONSTRAINT `fk_riwayat_stok_bahan` FOREIGN KEY (`id_pengguna`,`id_bahan`) REFERENCES `bahan_baku` (`id_pengguna`, `id_bahan`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
