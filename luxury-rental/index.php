<?php
// Mengimpor koneksi database
require_once 'config/koneksi.php';

// Query data 5 mobil luxury teratas untuk ditampilkan di landing page
$query = "SELECT * FROM mobil ORDER BY id ASC LIMIT 5";
$result = $koneksi->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Luxury Rental - Sewa Mobil Premium & Sport</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        .hero-section {
            background: linear-gradient(rgba(11, 15, 25, 0.8), rgba(11, 15, 25, 0.95)), 
                        url('https://images.unsplash.com/photo-1503376780353-7e6692767b70?auto=format&fit=crop&q=80&w=1200') no-repeat center center;
            background-size: cover;
            padding: 120px 0;
            border-bottom: 1px solid var(--border-glass);
        }
        .feature-icon {
            font-size: 2.5rem;
            color: var(--gold);
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    <!-- Header Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-luxury sticky-top">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-gem me-2"></i>LUXURY RENTAL
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item">
                        <a class="nav-link active" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#katalog">Katalog Mobil</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#layanan">Layanan</a>
                    </li>
                    <?php if (isset($_SESSION['role'])): ?>
                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-gold px-4 btn-sm" href="<?= $_SESSION['role'] === 'admin' ? 'admin/index.php' : 'user/index.php'; ?>">
                                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item ms-2">
                            <a class="btn btn-outline-danger btn-sm text-white border-0" href="logout.php">
                                <i class="fas fa-sign-out-alt"></i> Keluar
                            </a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item ms-lg-3">
                            <a class="btn btn-outline-gold px-3 btn-sm" href="login.php">Masuk</a>
                        </li>
                        <li class="nav-item ms-2">
                            <a class="btn btn-gold px-3 btn-sm" href="register.php">Daftar</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="hero-section text-center text-white">
        <div class="container py-5">
            <div class="row justify-content-center">
                <div class="col-md-9">
                    <h5 class="text-warning text-uppercase letter-spacing mb-3">Sewa Mobil Premium Terbaik</h5>
                    <h1 class="display-3 luxury-font mb-4 text-white">Rasakan Sensasi Mengemudi Mobil Impian Anda</h1>
                    <p class="lead text-muted mb-5 px-lg-5">Nikmati kenyamanan dan prestise mengendarai armada mobil luxury terbaik dunia dengan pelayanan bintang lima.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="#katalog" class="btn btn-gold btn-lg px-4 py-3">Lihat Armada <i class="fas fa-arrow-down ms-2"></i></a>
                        <?php if(!isset($_SESSION['role'])): ?>
                            <a href="register.php" class="btn btn-outline-gold btn-lg px-4 py-3">Daftar Pelanggan</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Katalog Mobil Section -->
    <section id="katalog" class="container py-5">
        <div class="text-center my-5">
            <h2 class="luxury-font text-white display-5">Armada Mobil Luxury Kami</h2>
            <p class="text-muted">Pilih kendaraan luxury performa tinggi yang sesuai dengan prestise Anda</p>
            <div class="mx-auto bg-warning" style="width: 80px; height: 3px; border-radius: 2px;"></div>
        </div>

        <div class="row g-4">
            <?php 
            if ($result && $result->num_rows > 0):
                while ($row = $result->fetch_assoc()):
                    // Fallback URL Unsplash jika gambar di folder uploads belum tersedia
                    $fallback_images = [
                        'BMW M4 Competition' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&q=80&w=600',
                        'Rolls-Royce Phantom' => 'https://images.unsplash.com/photo-1632245889027-e406faaa19cc?auto=format&fit=crop&q=80&w=600',
                        'Ferrari 458 Italia' => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&q=80&w=600',
                        'Aston Martin Vantage' => 'https://images.unsplash.com/photo-1606016159991-dfe4f974be5c?auto=format&fit=crop&q=80&w=600',
                        'Lamborghini Urus' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&q=80&w=600'
                    ];

                    $car_name = $row['nama'];
                    $img_src = '';
                    if (!empty($row['gambar']) && file_exists('uploads/' . $row['gambar'])) {
                        $img_src = 'uploads/' . $row['gambar'];
                    } else {
                        // Gunakan Unsplash fallback jika tidak ada upload lokal
                        $img_src = isset($fallback_images[$car_name]) ? $fallback_images[$car_name] : 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&q=80&w=600';
                    }
            ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card glass-card h-100 overflow-hidden">
                            <!-- Image Container -->
                            <div class="position-relative" style="height: 220px; overflow: hidden;">
                                <img src="<?= $img_src; ?>" class="w-100 h-100 object-fit-cover" alt="<?= escape($row['nama']); ?>">
                                <!-- Status Badge -->
                                <span class="position-absolute top-0 end-0 m-3 badge <?= $row['status'] === 'tersedia' ? 'badge-available' : 'badge-rented'; ?> px-3 py-2 fs-6">
                                    <i class="fas <?= $row['status'] === 'tersedia' ? 'fa-check-circle' : 'fa-times-circle'; ?> me-1"></i>
                                    <?= ucfirst($row['status']); ?>
                                </span>
                            </div>

                            <div class="card-body p-4 d-flex flex-column">
                                <span class="text-warning text-uppercase small font-weight-bold"><?= escape($row['brand']); ?></span>
                                <h4 class="card-title text-white luxury-font my-2"><?= escape($row['nama']); ?></h4>
                                
                                <div class="row text-muted small my-3">
                                    <div class="col-6">
                                        <i class="fas fa-calendar-alt me-2 text-warning"></i> Tahun: <?= escape($row['tahun']); ?>
                                    </div>
                                    <div class="col-6">
                                        <i class="fas fa-map-marker-alt me-2 text-warning"></i> GPS Aktif
                                    </div>
                                </div>

                                <div class="mt-auto border-top border-secondary pt-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <p class="text-muted mb-0 small">Harga Sewa / Hari</p>
                                        <h5 class="text-warning mb-0 font-weight-bold"><?= formatRupiah($row['harga_per_hari']); ?></h5>
                                    </div>
                                    <a href="user/detail.php?id=<?= $row['id']; ?>" class="btn btn-outline-gold btn-sm px-3">
                                        Detail <i class="fas fa-chevron-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
            <?php 
                endwhile;
            else: 
            ?>
                <div class="col-12 text-center my-5">
                    <p class="text-muted">Database kosong atau belum diimport. Silakan import file `database.sql` terlebih dahulu.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Layanan Premium Section -->
    <section id="layanan" class="bg-secondary bg-opacity-50 py-5 my-5 border-top border-bottom border-dark">
        <div class="container py-4">
            <div class="text-center mb-5">
                <h2 class="luxury-font text-white display-5">Mengapa Memilih Kami?</h2>
                <p class="text-muted">Kami menjamin pengalaman berkendara mewah terbaik untuk Anda</p>
            </div>
            
            <div class="row g-4 text-center">
                <div class="col-md-4">
                    <div class="p-4 glass-card h-100">
                        <i class="fas fa-shield-alt feature-icon"></i>
                        <h4 class="text-white luxury-font mb-3">Armada Terawat</h4>
                        <p class="text-muted small">Semua unit mobil luxury kami selalu dalam kondisi prima, bersih, dan melalui pengecekan mekanik ketat secara rutin.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 glass-card h-100">
                        <i class="fas fa-map-marked-alt feature-icon"></i>
                        <h4 class="text-white luxury-font mb-3">Pelacakan GPS Real-Time</h4>
                        <p class="text-muted small">Kemudahan memantau lokasi kendaraan Anda dengan integrasi GPS pelacakan presisi tinggi menggunakan Leaflet.js.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-4 glass-card h-100">
                        <i class="fas fa-headset feature-icon"></i>
                        <h4 class="text-white luxury-font mb-3">Layanan Dukungan 24/7</h4>
                        <p class="text-muted small">Tim support kami siap melayani dan mendampingi perjalanan sewa Anda kapan pun dibutuhkan sepanjang waktu.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="text-center text-md-start">
        <div class="container">
            <div class="row py-4">
                <div class="col-md-6 mb-4 mb-md-0">
                    <h5 class="text-warning luxury-font mb-3"><i class="fas fa-gem me-2"></i>LUXURY CAR RENTAL</h5>
                    <p class="text-muted small pr-md-5">Sistem Informasi Rental Mobil Mewah berbasis web dengan integrasi maps pelacakan lokasi dan dashboard visual analitis.</p>
                </div>
                <div class="col-md-3 mb-4 mb-md-0">
                    <h6 class="text-white mb-3">Tautan Cepat</h6>
                    <ul class="list-unstyled text-muted small">
                        <li><a href="#" class="text-decoration-none text-muted">Beranda</a></li>
                        <li><a href="#katalog" class="text-decoration-none text-muted">Katalog Mobil</a></li>
                        <li><a href="login.php" class="text-decoration-none text-muted">Masuk Akun</a></li>
                        <li><a href="register.php" class="text-decoration-none text-muted">Daftar Akun</a></li>
                    </ul>
                </div>
                <div class="col-md-3">
                    <h6 class="text-white mb-3">Hubungi Kami</h6>
                    <ul class="list-unstyled text-muted small">
                        <li><i class="fas fa-envelope text-warning me-2"></i> info@luxuryrental.com</li>
                        <li><i class="fas fa-phone text-warning me-2"></i> +62 812-3456-7890</li>
                        <li><i class="fas fa-map-marker-alt text-warning me-2"></i> Sudirman, Jakarta, Indonesia</li>
                    </ul>
                </div>
            </div>
            <div class="border-top border-dark pt-3 text-center">
                <p class="text-muted small mb-0">&copy; 2026 Luxury Car Rental. All rights reserved. Tugas Semester 2.</p>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
