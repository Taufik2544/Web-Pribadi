<?php
require 'config/koneksi.php';

$query = "ALTER TABLE users 
ADD COLUMN foto_ktp VARCHAR(255) DEFAULT NULL, 
ADD COLUMN foto_sim VARCHAR(255) DEFAULT NULL, 
ADD COLUMN foto_diri_ktp VARCHAR(255) DEFAULT NULL, 
ADD COLUMN status_verifikasi ENUM('belum', 'menunggu', 'terverifikasi', 'ditolak') DEFAULT 'belum', 
ADD COLUMN pesan_penolakan TEXT DEFAULT NULL;";

if ($koneksi->query($query)) {
    echo "Migrasi berhasil";
} else {
    echo "Migrasi gagal: " . $koneksi->error;
}
?>
