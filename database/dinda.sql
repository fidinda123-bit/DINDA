from pathlib import Path

sql = r"""-- =========================================================
-- DINDA: Sistem Penentuan Prioritas Pencetakan Dokumen
-- Struktur database saja (tanpa data pengguna/pesanan)
-- MySQL 8.0+ / MySQL 9.1
-- =========================================================

CREATE DATABASE IF NOT EXISTS `dinda`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_0900_ai_ci;

USE `dinda`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `fuzzy_results`;
DROP TABLE IF EXISTS `order_services`;
DROP TABLE IF EXISTS `order_status_history`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `order_files`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `services`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- Tabel users
-- ---------------------------------------------------------
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text,
  `role` enum('pelanggan','admin') DEFAULT 'pelanggan',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `nim` varchar(30) DEFAULT NULL,
  `kode_admin` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel services
-- ---------------------------------------------------------
CREATE TABLE `services` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama_layanan` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL DEFAULT '0.00',
  `deskripsi` text,
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel orders
-- ---------------------------------------------------------
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int NOT NULL,
  `nomor_pesanan` varchar(30) NOT NULL,
  `nama_dokumen` varchar(255) NOT NULL,
  `jenis_dokumen` varchar(30) DEFAULT NULL,
  `tingkat_urgensi` enum('rendah','sedang','tinggi') NOT NULL,
  `skor_urgensi` decimal(3,1) DEFAULT NULL,
  `jenis_cetak` enum('hitam_putih','berwarna') NOT NULL,
  `jumlah_salin` int NOT NULL,
  `jumlah_halaman` int NOT NULL DEFAULT '0',
  `jenis_kertas` enum('A4','F4','A3') DEFAULT NULL,
  `status` enum('menunggu','diproses','siap_diambil','selesai','ditolak') DEFAULT 'menunggu',
  `catatan` text,
  `total_biaya` decimal(12,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nomor_pesanan` (`nomor_pesanan`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `orders_ibfk_1`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel fuzzy_results
-- ---------------------------------------------------------
CREATE TABLE `fuzzy_results` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `nilai_prioritas` decimal(10,4) NOT NULL,
  `kategori_prioritas` enum('rendah','sedang','tinggi') NOT NULL,
  `calculated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  CONSTRAINT `fuzzy_results_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel order_files
-- ---------------------------------------------------------
CREATE TABLE `order_files` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `nama_file_asli` varchar(255) NOT NULL,
  `nama_file_simpan` varchar(255) NOT NULL,
  `tipe_file` varchar(50) DEFAULT NULL,
  `ukuran_file` bigint DEFAULT NULL,
  `uploaded_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `order_files_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel order_services
-- ---------------------------------------------------------
CREATE TABLE `order_services` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `service_id` int NOT NULL,
  `jumlah` int DEFAULT '1',
  `harga_saat_pesan` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `service_id` (`service_id`),
  CONSTRAINT `order_services_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `order_services_ibfk_2`
    FOREIGN KEY (`service_id`) REFERENCES `services` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel order_status_history
-- ---------------------------------------------------------
CREATE TABLE `order_status_history` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `admin_id` int DEFAULT NULL,
  `status_sebelumnya` varchar(30) DEFAULT NULL,
  `status_baru` varchar(30) NOT NULL,
  `keterangan` text,
  `changed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `admin_id` (`admin_id`),
  CONSTRAINT `order_status_history_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `order_status_history_ibfk_2`
    FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- ---------------------------------------------------------
-- Tabel payments
-- ---------------------------------------------------------
CREATE TABLE `payments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `metode_pembayaran` varchar(30) DEFAULT 'tunai',
  `jumlah_bayar` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status_pembayaran` enum('belum_dibayar','lunas') DEFAULT 'belum_dibayar',
  `tanggal_pembayaran` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  CONSTRAINT `payments_ibfk_1`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- =========================================================
-- Catatan:
-- File ini hanya membuat struktur tabel dan relasi.
-- Tidak berisi INSERT, akun login, password hash, atau data pesanan.
-- Import ke database baru/kosong. Perintah DROP TABLE di atas
-- akan menghapus tabel bernama sama di database yang dipilih.
-- =========================================================
"""
path = Path("/mnt/data/dinda.sql")
path.write_text(sql, encoding="utf-8")
print(f"Berhasil membuat {path} ({path.stat().st_size} bytes)")
