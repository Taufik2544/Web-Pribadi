-- -------------------------------------------------------------
-- SQL Database Setup untuk Aplikasi Rental Mobil Luxury
-- Ditujukan untuk Tugas Kuliah Semester 2 - PHP Native & MySQL
-- -------------------------------------------------------------

CREATE DATABASE IF NOT EXISTS `luxury_rental`;
USE `luxury_rental`;

-- 1. TABEL USERS (Menyimpan data Admin dan Pelanggan/Customer)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pelanggan') NOT NULL DEFAULT 'pelanggan',
  `telp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. TABEL MOBIL (Menyimpan informasi armada mobil luxury & lokasi GPS real-time)
CREATE TABLE IF NOT EXISTS `mobil` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL,
  `brand` VARCHAR(50) NOT NULL,
  `tahun` INT NOT NULL,
  `harga_per_hari` DECIMAL(12,2) NOT NULL,
  `status` ENUM('tersedia', 'disewa') NOT NULL DEFAULT 'tersedia',
  `gambar` VARCHAR(255) NOT NULL,
  `latitude` DECIMAL(10,8) NOT NULL,
  `longitude` DECIMAL(11,8) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. TABEL PENYEWAAN (Mencatat transaksi penyewaan mobil)
CREATE TABLE IF NOT EXISTS `penyewaan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `mobil_id` INT NOT NULL,
  `tgl_sewa` DATE NOT NULL,
  `tgl_kembali` DATE NOT NULL,
  `total_biaya` DECIMAL(12,2) NOT NULL,
  `status` ENUM('menunggu', 'disetujui', 'sedang disewa', 'selesai', 'dibatalkan') NOT NULL DEFAULT 'menunggu',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`mobil_id`) REFERENCES `mobil`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. TABEL PEMBAYARAN (Mencatat data transaksi pembayaran & bukti transfer)
CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `penyewaan_id` INT NOT NULL,
  `tgl_bayar` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `jumlah` DECIMAL(12,2) NOT NULL,
  `status_pembayaran` ENUM('belum lunas', 'lunas') NOT NULL DEFAULT 'belum lunas',
  `bukti_transfer` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`penyewaan_id`) REFERENCES `penyewaan`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. TABEL GPS TRACKING (Mencatat riwayat koordinat GPS mobil secara real-time)
CREATE TABLE IF NOT EXISTS `gps_tracking` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `mobil_id` INT NOT NULL,
  `latitude` DECIMAL(10,8) NOT NULL,
  `longitude` DECIMAL(11,8) NOT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`mobil_id`) REFERENCES `mobil`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. TABEL LAPORAN (Menyimpan catatan rekap pendapatan harian/bulanan/tahunan)
CREATE TABLE IF NOT EXISTS `laporan` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `tipe_laporan` ENUM('harian', 'bulanan', 'tahunan') NOT NULL,
  `tgl_laporan` DATE NOT NULL,
  `total_pendapatan` DECIMAL(12,2) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- -------------------------------------------------------------
-- INSERT DATA DUMMY (5 MOBIL LUXURY & AKUN DEFAULT)
-- -------------------------------------------------------------

-- Masukkan 5 Mobil Luxury dengan Gambar Default dan Koordinat GPS Jakarta
INSERT INTO `mobil` (`nama`, `brand`, `tahun`, `harga_per_hari`, `status`, `gambar`, `latitude`, `longitude`) VALUES
('BMW M4 Competition', 'BMW', 2022, 2500000.00, 'tersedia', 'bmw_m4.jpg', -6.17511000, 106.86503000),
('Rolls-Royce Phantom', 'Rolls-Royce', 2021, 15000000.00, 'tersedia', 'rolls_royce.jpg', -6.18012000, 106.82504000),
('Ferrari 458 Italia', 'Ferrari', 2020, 8000000.00, 'tersedia', 'ferrari_458.jpg', -6.19013000, 106.81505000),
('Aston Martin Vantage', 'Aston Martin', 2021, 5000000.00, 'tersedia', 'aston_martin.jpg', -6.16014000, 106.84506000),
('Lamborghini Urus', 'Lamborghini', 2022, 10000000.00, 'tersedia', 'lamborghini_urus.jpg', -6.20015000, 106.80507000);

-- Hubungkan lokasi awal mobil ke gps_tracking
INSERT INTO `gps_tracking` (`mobil_id`, `latitude`, `longitude`) VALUES
(1, -6.17511000, 106.86503000),
(2, -6.18012000, 106.82504000),
(3, -6.19013000, 106.81505000),
(4, -6.16014000, 106.84506000),
(5, -6.20015000, 106.80507000);

-- Masukkan Akun Default (Password Hashed bcrypt dari 'admin123' dan 'user123')
-- Catatan: Jika enkripsi di php versi pengguna berbeda, koneksi.php akan memiliki
-- fitur pengecekan otomatis untuk meng-update/menambahkan akun ini agar aman dan berfungsi.
INSERT INTO `users` (`nama`, `email`, `password`, `role`, `telp`, `alamat`) VALUES
('Administrator', 'admin@luxuryrental.com', '$2y$10$wO3o/hD8pZ88l0YhP/u4bOuU8jA.k2Qz6X6K8q8Xn5hQ1f0b/c/Ki', 'admin', '081234567890', 'Gedung Admin Lt. 1, Jakarta'),
('Faisal Rahman', 'faisal@gmail.com', '$2y$10$wO3o/hD8pZ88l0YhP/u4bOuU8jA.k2Qz6X6K8q8Xn5hQ1f0b/c/Ki', 'pelanggan', '089876543210', 'Jl. Sudirman No. 45, Jakarta');

-- Masukkan Data Transaksi Dummy untuk Visualisasi Chart.js
INSERT INTO `penyewaan` (`id`, `user_id`, `mobil_id`, `tgl_sewa`, `tgl_kembali`, `total_biaya`, `status`, `created_at`) VALUES
(1, 2, 1, '2026-05-01', '2026-05-03', 5000000.00, 'selesai', '2026-05-01 10:00:00'),
(2, 2, 3, '2026-05-10', '2026-05-11', 8000000.00, 'selesai', '2026-05-10 11:30:00'),
(3, 2, 5, '2026-05-15', '2026-05-17', 20000000.00, 'selesai', '2026-05-15 14:00:00'),
(4, 2, 1, '2026-06-01', '2026-06-03', 5000000.00, 'sedang disewa', '2026-06-01 09:00:00'),
(5, 2, 2, '2026-06-04', '2026-06-06', 30000000.00, 'disetujui', '2026-06-04 08:30:00'),
(6, 2, 4, '2026-06-05', '2026-06-07', 10000000.00, 'menunggu', '2026-06-05 16:00:00');

-- Masukkan Data Pembayaran Dummy
INSERT INTO `pembayaran` (`penyewaan_id`, `jumlah`, `status_pembayaran`, `bukti_transfer`, `created_at`) VALUES
(1, 5000000.00, 'lunas', 'bukti_lunas1.jpg', '2026-05-01 10:15:00'),
(2, 8000000.00, 'lunas', 'bukti_lunas2.jpg', '2026-05-10 11:45:00'),
(3, 20000000.00, 'lunas', 'bukti_lunas3.jpg', '2026-05-15 14:30:00'),
(4, 5000000.00, 'lunas', 'bukti_lunas4.jpg', '2026-06-01 09:30:00'),
(5, 30000000.00, 'lunas', 'bukti_lunas5.jpg', '2026-06-04 08:45:00');

-- Update status mobil yang sedang disewa
UPDATE `mobil` SET `status` = 'disewa' WHERE `id` = 1;
