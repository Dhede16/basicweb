-- ==========================================================
-- Skema Database: Sistem Inventory PT Adalah Pokoknya
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `dbs3alatih`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dbs3alatih`;

-- ----------------------------------------------------------
-- 1. Tabel User (Aktif / Terverifikasi)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `level` TINYINT NOT NULL DEFAULT 1 COMMENT '1=User, 2=Admin, 3=Super Admin',
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `nim` VARCHAR(20) NOT NULL UNIQUE,
    `no_hp` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `jenis_kelamin` ENUM('laki-laki', 'perempuan') NOT NULL,
    `alamat` TEXT NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `foto` VARCHAR(255) NOT NULL DEFAULT '../assets/images/default.jpg',
    `log` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `aktif` TINYINT(1) NOT NULL DEFAULT 1,
    `hapus` TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 2. Tabel Registrasi (Menunggu Verifikasi Admin)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `registrasi` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `nama_lengkap` VARCHAR(100) NOT NULL,
    `nim` VARCHAR(20) NOT NULL UNIQUE,
    `no_hp` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `jenis_kelamin` ENUM('laki-laki', 'perempuan') NOT NULL,
    `alamat` TEXT NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `foto` VARCHAR(255) DEFAULT NULL,
    `log` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 3. Tabel Kategori Barang
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_kategori` VARCHAR(20) NOT NULL UNIQUE,
    `nama_kategori` VARCHAR(100) NOT NULL,
    `deskripsi` TEXT DEFAULT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 4. Tabel Supplier
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `supplier` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_supplier` VARCHAR(20) NOT NULL UNIQUE,
    `nama_supplier` VARCHAR(120) NOT NULL,
    `kontak_person` VARCHAR(100) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `alamat` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 5. Tabel Customer
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customer` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_customer` VARCHAR(20) NOT NULL UNIQUE,
    `nama_customer` VARCHAR(120) NOT NULL,
    `no_hp` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `alamat` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 6. Tabel Data Barang
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `barang` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_barang` VARCHAR(30) NOT NULL UNIQUE,
    `nama_barang` VARCHAR(150) NOT NULL,
    `kategori_id` INT DEFAULT NULL,
    `supplier_id` INT DEFAULT NULL,
    `satuan` VARCHAR(30) NOT NULL DEFAULT 'Pcs',
    `stok` INT NOT NULL DEFAULT 0,
    `stok_minimum` INT NOT NULL DEFAULT 5,
    `harga_beli` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `harga_jual` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `lokasi_rak` VARCHAR(50) DEFAULT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori`(`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_barang_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------
-- 7. Tabel Transaksi Stok (Barang Masuk / Keluar)
-- ----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `transaksi_stok` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `kode_transaksi` VARCHAR(30) NOT NULL UNIQUE,
    `barang_id` INT NOT NULL,
    `tipe` ENUM('masuk', 'keluar') NOT NULL,
    `jumlah` INT NOT NULL,
    `keterangan` VARCHAR(255) DEFAULT NULL,
    `user_id` INT DEFAULT NULL,
    `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_transaksi_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`user_id`) REFERENCES `user`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- Data Awal (Seed Data)
-- Password default:
--   admin / superadmin -> admin123
--   budi               -> user123
-- ==========================================================

INSERT IGNORE INTO `user` (`id`, `level`, `username`, `nama_lengkap`, `nim`, `no_hp`, `email`, `jenis_kelamin`, `alamat`, `password`, `foto`, `aktif`, `hapus`) VALUES
(1, 3, 'superadmin', 'Super Administrator', '0000000001', '081234567899', 'superadmin@ptadalahpokoknya.co.id', 'laki-laki', 'Jl. Ciptomangun Kusumo No. 23', '$2y$10$LMTTn3tW696/P0G1avt90uRIgrylSMhbtwURGQhXSSQ58b8IwU55W', '../assets/images/default.jpg', 1, 0),
(2, 2, 'admin', 'Administrator Gudang', '0000000002', '081234567890', 'admin@ptadalahpokoknya.co.id', 'laki-laki', 'Jl. Ciptomangun Kusumo No. 23', '$2y$10$LMTTn3tW696/P0G1avt90uRIgrylSMhbtwURGQhXSSQ58b8IwU55W', '../assets/images/default.jpg', 1, 0),
(3, 1, 'budi', 'Budi Santoso', '2024010001', '085612345678', 'budi@ptadalahpokoknya.co.id', 'laki-laki', 'Jl. Merdeka No. 10', '$2y$10$fzfsIxhNwiVM1VHIeTo5..Z3ujp2x8RYG8fW.QxM/NdDV7sJ5r70.', '../assets/images/default.jpg', 1, 0);

INSERT IGNORE INTO `kategori` (`id`, `kode_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'KAT-001', 'Elektronik & IT', 'Perangkat komputer, jaringan, dan aksesoris kantor'),
(2, 'KAT-002', 'Alat Tulis Kantor', 'Kertas, tinta printer, pulpen, dan perlengkapan administrasi'),
(3, 'KAT-003', 'Peralatan Gudang', 'Perlengkapan logistik, palet, dan alat keselamatan kerja'),
(4, 'KAT-004', 'Suku Cadang', 'Komponen cadangan dan perlengkapan pemeliharaan mesin');

INSERT IGNORE INTO `supplier` (`id`, `kode_supplier`, `nama_supplier`, `kontak_person`, `no_hp`, `email`, `alamat`) VALUES
(1, 'SUP-001', 'PT Teknologi Nusantara', 'Hendra Wijaya', '081122334455', 'sales@teknusantara.co.id', 'Jl. Sudirman Kav. 45, Jakarta'),
(2, 'SUP-002', 'CV Karya Mandiri ATK', 'Siti Aminah', '081299887766', 'order@karyamandiri.id', 'Jl. Ahmad Yani No. 18, Surabaya'),
(3, 'SUP-003', 'PT Logistik Prima', 'Agus Pratama', '081344556677', 'cs@logistikprima.co.id', 'Kawasan Industri Jababeka Blok C2');

INSERT IGNORE INTO `customer` (`id`, `kode_customer`, `nama_customer`, `no_hp`, `email`, `alamat`) VALUES
(1, 'CUS-001', 'Divisi Operasional Pusat', '085600112233', 'ops@ptadalahpokoknya.co.id', 'Gedung Utama Lt. 2, Jl. Ciptomangun Kusumo No. 23'),
(2, 'CUS-002', 'Cabang Balikpapan', '085711223344', 'cabang.bpn@ptadalahpokoknya.co.id', 'Jl. Jend. Sudirman No. 88, Balikpapan'),
(3, 'CUS-003', 'PT Mitra Sinergi', '082133445566', 'procurement@mitrasinergi.co.id', 'Jl. Gatot Subroto No. 12');

INSERT IGNORE INTO `barang` (`id`, `kode_barang`, `nama_barang`, `kategori_id`, `supplier_id`, `satuan`, `stok`, `stok_minimum`, `harga_beli`, `harga_jual`, `lokasi_rak`) VALUES
(1, 'BRG-001', 'Laptop ThinkPad E14 Gen 5', 1, 1, 'Unit', 14, 5, 11500000.00, 12800000.00, 'RAK-A1'),
(2, 'BRG-002', 'Kertas HVS A4 80gsm (Rim)', 2, 2, 'Rim', 85, 20, 48000.00, 56000.00, 'RAK-B1'),
(3, 'BRG-003', 'Tinta Printer Epson 003 Hitam', 2, 2, 'Botol', 4, 10, 82000.00, 98000.00, 'RAK-B2'),
(4, 'BRG-004', 'Helm Safety Proyek Kuning', 3, 3, 'Pcs', 32, 10, 65000.00, 80000.00, 'RAK-C1'),
(5, 'BRG-005', 'Router Mikrotik RB750Gr3', 1, 1, 'Unit', 3, 5, 890000.00, 1050000.00, 'RAK-A2'),
(6, 'BRG-006', 'Bearing SKF 6205-2RS', 4, 3, 'Pcs', 0, 8, 55000.00, 72000.00, 'RAK-D1');

INSERT IGNORE INTO `transaksi_stok` (`id`, `kode_transaksi`, `barang_id`, `tipe`, `jumlah`, `keterangan`, `user_id`) VALUES
(1, 'TRX-20261130-001', 1, 'masuk', 15, 'Pengadaan unit baru Q4', 2),
(2, 'TRX-20261130-002', 1, 'keluar', 1, 'Distribusi ke Divisi Operasional', 2),
(3, 'TRX-20261130-003', 2, 'masuk', 100, 'Restock bulanan ATK', 2),
(4, 'TRX-20261130-004', 2, 'keluar', 15, 'Permintaan Cabang Balikpapan', 2),
(5, 'TRX-20261130-005', 3, 'keluar', 6, 'Pemakaian printer administrasi', 2);
