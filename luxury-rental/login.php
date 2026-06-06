<?php
// Mengimpor koneksi database
require_once 'config/koneksi.php';

// Jika user sudah login, arahkan ke dashboard masing-masing role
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

// Proses login ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (!empty($email) && !empty($password)) {
        // Menggunakan Prepared Statement untuk mencegah SQL Injection
        $stmt = $koneksi->prepare("SELECT id, nama, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Memverifikasi hash password
            if (password_verify($password, $user['password'])) {
                // Menyimpan data ke dalam Session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                // Redirect berdasarkan role user
                if ($user['role'] === 'admin') {
                    header("Location: admin/index.php");
                    exit;
                } else {
                    header("Location: user/index.php");
                    exit;
                }
            } else {
                $error = "Password yang Anda masukkan salah.";
            }
        } else {
            $error = "Email tidak terdaftar.";
        }
        $stmt->close();
    } else {
        $error = "Silakan isi semua bidang.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Luxury Car Rental</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome untuk Icon -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="d-flex align-items-center justify-content-center py-5">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                
                <!-- Logo & Brand Header -->
                <div class="text-center mb-4">
                    <h1 class="luxury-font text-warning display-5 font-weight-bold">LUXURY RENTAL</h1>
                    <p class="text-muted">Premium Car Rent Experience</p>
                </div>

                <!-- Card Form Login (Glassmorphism) -->
                <div class="card glass-card p-4">
                    <div class="card-body">
                        <h4 class="card-title text-center text-white mb-4 luxury-font">Masuk ke Akun Anda</h4>
                        
                        <!-- Notifikasi Error -->
                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger border-danger bg-opacity-25 bg-danger text-danger text-center mb-4 rounded-3 py-2" role="alert">
                                <i class="fas fa-exclamation-circle me-2"></i><?= escape($error); ?>
                            </div>
                        <?php endif; ?>

                        <!-- Form Login -->
                        <form action="" method="POST">
                            <div class="mb-3">
                                <label for="email" class="form-label text-light">Alamat Email</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-envelope text-warning"></i></span>
                                    <input type="email" name="email" id="email" class="form-control glass-input border-start-0" placeholder="contoh@gmail.com" required>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <label for="password" class="form-label text-light">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text glass-input border-end-0"><i class="fas fa-lock text-warning"></i></span>
                                    <input type="password" name="password" id="password" class="form-control glass-input border-start-0" placeholder="Masukkan password" required>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-gold w-100 mb-3 py-2">
                                Masuk <i class="fas fa-sign-in-alt ms-2"></i>
                            </button>
                        </form>
                        
                        <div class="text-center mt-3">
                            <p class="text-muted mb-0">Belum punya akun? <a href="register.php" class="text-warning text-decoration-none fw-bold">Daftar Sekarang</a></p>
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
