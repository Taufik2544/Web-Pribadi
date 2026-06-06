<?php
// Mengimpor koneksi database
require_once 'config/koneksi.php';

// Jika user sudah login, arahkan ke dashboard
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/index.php");
        exit;
    } else {
        header("Location: user/index.php");
        exit;
    }
}

$error = '';
$success = '';

// Proses registrasi ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $telp = trim($_POST['telp']);
    $alamat = trim($_POST['alamat']);

    // Validasi data input tidak boleh kosong
    if (!empty($nama) && !empty($email) && !empty($password) && !empty($telp) && !empty($alamat)) {
        
        // Cek apakah email sudah terdaftar
        $stmt_check = $koneksi->prepare("SELECT id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $error = "Email sudah terdaftar, silakan gunakan email lain.";
        } else {
            // Hash password untuk keamanan
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'pelanggan'; // Default role pendaftaran adalah pelanggan

            // Memasukkan data ke database menggunakan Prepared Statement
            $stmt_insert = $koneksi->prepare("INSERT INTO users (nama, email, password, role, telp, alamat) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_insert->bind_param("ssssss", $nama, $email, $password_hash, $role, $telp, $alamat);

            if ($stmt_insert->execute()) {
                $success = "Pendaftaran akun berhasil! Silakan login.";
            } else {
                $error = "Terjadi kesalahan saat pendaftaran. Silakan coba lagi.";
            }
            $stmt_insert->close();
        }
        $stmt_check->close();
    } else {
        $error = "Silakan lengkapi semua kolom form pendaftaran.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pelanggan - Luxury Car Rental</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome untuk Icon -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center py-5">

    <div class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                
                <!-- Logo & Brand Header -->
                <div class="text-center mb-4">
                    <h1 class="luxury-font text-warning display-5 font-weight-bold">LUXURY RENTAL</h1>
                    <p class="text-muted">Daftar Akun Pelanggan Baru</p>
                </div>

                <!-- Card Form Register (Glassmorphism) -->
                <div class="card glass-card p-4">
                    <div class="card-body">
                        <h4 class="card-title text-center text-white mb-4 luxury-font">Buat Akun Anda</h4>
                        
                        <!-- Notifikasi Alert -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger border-danger bg-opacity-25 bg-danger text-danger text-center mb-4 rounded-3 py-2" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i><?= escape($error); ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                            <div class="alert alert-success border-success bg-opacity-25 bg-success text-success text-center mb-4 rounded-3 py-2" role="alert">
                                <i class="fas fa-check-circle me-2"></i><?= escape($success); ?>
                                <br><a href="login.php" class="alert-link fw-bold text-white text-decoration-none">Klik disini untuk Login</a>
                            </div>
                        <?php endif; ?>

                        <!-- Form Registrasi -->
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label for="nama" class="form-label text-light">Nama Lengkap</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-user text-warning"></i></span>
                                    <input type="text" name="nama" id="nama" class="form-control glass-input border-start-0" placeholder="Masukkan nama lengkap" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label text-light">Alamat Email</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-envelope text-warning"></i></span>
                                    <input type="email" name="email" id="email" class="form-control glass-input border-start-0" placeholder="contoh@gmail.com" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="password" class="form-label text-light">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-lock text-warning"></i></span>
                                    <input type="password" name="password" id="password" class="form-control glass-input border-start-0" placeholder="Minimal 6 karakter" minlength="6" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="telp" class="form-label text-light">Nomor Telepon/WA</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-phone text-warning"></i></span>
                                    <input type="tel" name="telp" id="telp" class="form-control glass-input border-start-0" placeholder="08xxxxxxxxxx" required>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="alamat" class="form-label text-light">Alamat Lengkap</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-map-marker-alt text-warning"></i></span>
                                    <textarea name="alamat" id="alamat" rows="2" class="form-control glass-input border-start-0" placeholder="Masukkan alamat lengkap" required></textarea>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-gold w-100 mb-3 py-2">
                                Daftar Akun <i class="fas fa-user-plus ms-2"></i>
                            </button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <p class="text-muted mb-0">Sudah memiliki akun? <a href="login.php" class="text-warning text-decoration-none fw-bold">Masuk disini</a></p>
                            <p class="text-muted mt-2 mb-0"><a href="index.php" class="text-light text-decoration-none small"><i class="fas fa-arrow-left me-1"></i> Kembali ke Beranda</a></p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
