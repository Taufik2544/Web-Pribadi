<?php
// Hubungkan koneksi database
require_once '../config/koneksi.php';

// Memeriksa autentikasi session admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // Jika bukan admin, arahkan paksa ke login.php di root
    header("Location: ../login.php");
    exit;
}

// Hitung jumlah verifikasi yang menunggu
$stmt_verif_admin = $koneksi->prepare("SELECT COUNT(id) AS jumlah FROM users WHERE status_verifikasi = 'menunggu'");
if ($stmt_verif_admin) {
    $stmt_verif_admin->execute();
    $res_verif_admin = $stmt_verif_admin->get_result();
    $row_verif_admin = $res_verif_admin->fetch_assoc();
    $jumlah_verif_menunggu = $row_verif_admin['jumlah'];
    $stmt_verif_admin->close();
} else {
    $jumlah_verif_menunggu = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Luxury Rental</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Leaflet.js CSS (untuk Peta GPS) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <!-- Chart.js (untuk Grafik Analitis) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <style>
        .admin-body {
            background-color: var(--bg-primary);
        }
    </style>
</head>
<body class="admin-body">

    <!-- Navbar Admin -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-luxury sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-crown text-warning me-2"></i>LUXURY ADMIN
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNavbar">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php"><i class="fas fa-chart-line me-1"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="mobil.php"><i class="fas fa-car me-1"></i> Kelola Mobil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="penyewaan.php"><i class="fas fa-tasks me-1"></i> Kelola Transaksi</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="verifikasi_user.php">
                            <i class="fas fa-id-card-clip me-1"></i> Verifikasi KYC
                            <?php if ($jumlah_verif_menunggu > 0): ?>
                                <span class="badge bg-danger ms-1 px-2 py-1 rounded-pill" style="font-size: 0.65rem;"><?= $jumlah_verif_menunggu; ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="laporan.php"><i class="fas fa-file-invoice-dollar me-1"></i> Laporan</a>
                    </li>
                </ul>
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item me-3">
                        <span class="navbar-text text-light">
                            Admin: <strong class="text-warning"><?= escape($_SESSION['nama']); ?></strong>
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
