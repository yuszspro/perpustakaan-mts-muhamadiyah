-- --------------------------------------------------------
-- File: perpustakaan.sql
-- Sistem Perpustakaan Digital
-- --------------------------------------------------------
-- Pastikan database sudah dibuat terlebih dahulu:
-- CREATE DATABASE perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
-- USE perpustakaan;

-- --------------------------------------------------------
-- Table structure for table `admin`
-- --------------------------------------------------------
CREATE TABLE `admin` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
  `password` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE INDEX `username` (`username`) USING BTREE
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
AUTO_INCREMENT=3;

-- --------------------------------------------------------
-- Table structure for table `kategori`
-- --------------------------------------------------------
CREATE TABLE `kategori` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
  PRIMARY KEY (`id`) USING BTREE
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
AUTO_INCREMENT=14;

-- --------------------------------------------------------
-- Table structure for table `buku`
-- --------------------------------------------------------
CREATE TABLE `buku` (
  `id` INT(10) NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(255) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
  `penulis` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
  `tahun` INT(10) NULL DEFAULT NULL,
  `status` ENUM('Tersedia','Dipinjam') NULL DEFAULT 'Tersedia' COLLATE 'utf8mb4_0900_ai_ci',
  `kategori_id` INT(10) NULL DEFAULT NULL,
  `rak` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
  `gambar` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
  `aktif` TINYINT(1) NOT NULL DEFAULT '1' COMMENT '1=aktif, 0=tidak aktif',
  PRIMARY KEY (`id`) USING BTREE,
  INDEX `kategori_id` (`kategori_id`) USING BTREE,
  CONSTRAINT `buku_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori` (`id`) ON UPDATE NO ACTION ON DELETE NO ACTION
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
AUTO_INCREMENT=85;

-- --------------------------------------------------------
-- Table structure for table `peminjaman`
-- --------------------------------------------------------
CREATE TABLE `peminjaman` (
	`id` INT(10) NOT NULL AUTO_INCREMENT,
	`buku_id` INT(10) NULL DEFAULT NULL,
	`user_name` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`tanggal_pinjam` DATE NULL DEFAULT NULL,
	`tanggal_kembali` DATE NULL DEFAULT NULL,
	`status_pengembalian` ENUM('Belum Dikembalikan','Tepat Waktu','Terlambat') NULL DEFAULT 'Belum Dikembalikan' COLLATE 'utf8mb4_0900_ai_ci',
	`total_denda` INT(10) NULL DEFAULT '0',
	`status_denda` VARCHAR(20) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`user_nis` VARCHAR(20) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`user_class` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`status` ENUM('Dipinjam','Kembali') NOT NULL DEFAULT 'Dipinjam' COLLATE 'utf8mb4_0900_ai_ci',
	`notif_seen` TINYINT(1) NOT NULL DEFAULT '0',
	PRIMARY KEY (`id`) USING BTREE,
	INDEX `buku_id` (`buku_id`) USING BTREE,
	CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`buku_id`) REFERENCES `buku` (`id`) ON UPDATE NO ACTION ON DELETE NO ACTION
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
AUTO_INCREMENT=60