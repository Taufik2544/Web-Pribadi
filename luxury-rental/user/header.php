<?php
// Hubungkan dengan file koneksi database
require_once '../config/koneksi.php';

// Memeriksa autentikasi session pelanggan
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'pelanggan') {
    // Jika tidak ada session login pelanggan, arahkan ke login.php di root
    header("Location: ../login.php");
    exit;
}

// Ambil status verifikasi user
$user_id_header = $_SESSION['user_id'];
$stmt_verif = $koneksi->prepare("SELECT status_verifikasi FROM users WHERE id = ?");
if ($stmt_verif) {
    $stmt_verif->bind_param("i", $user_id_header);
    $stmt_verif->execute();
    $res_verif = $stmt_verif->get_result();
    $user_verif = $res_verif->fetch_assoc();
    $status_verifikasi = $user_verif ? $user_verif['status_verifikasi'] : 'belum';
    $stmt_verif->close();
} else {
    $status_verifikasi = 'belum';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Portal - Luxury Rental</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Leaflet.js CSS (untuk Peta Pelacakan) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .user-body {
            background-color: var(--bg-primary);
        }
    </style>
</head>
<body class="user-body">

    <!-- Navbar User -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-luxury sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-gem me-2 text-warning"></i>LUXURY USER
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#userNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="userNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-car me-1"></i> Katalog Mobil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php"><i class="fas fa-history me-1"></i> Riwayat Sewa</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="verifikasi.php">
                            <i class="fas fa-id-card me-1"></i> Verifikasi Akun
                            <?php if ($status_verifikasi === 'belum' || $status_verifikasi === 'ditolak'): ?>
                                <span class="badge bg-danger ms-1 px-2 py-1 rounded-pill" style="font-size: 0.65rem;">!</span>
                            <?php elseif ($status_verifikasi === 'menunggu'): ?>
                                <span class="badge bg-warning text-dark ms-1 px-2 py-1 rounded-pill" style="font-size: 0.65rem;"><i class="fas fa-clock"></i></span>
                            <?php elseif ($status_verifikasi === 'terverifikasi'): ?>
                                <span class="badge bg-success ms-1 px-2 py-1 rounded-pill" style="font-size: 0.65rem;"><i class="fas fa-check"></i></span>
                            <?php endif; ?>
                        </a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <span class="navbar-text text-light">
                            Selamat Datang, <strong class="text-warning"><?= escape($_SESSION['nama']); ?></strong>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-outline-danger btn-sm text-white px-3" href="../logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i> Keluar
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Container -->
    <main class="py-5">
        <div class="container">
