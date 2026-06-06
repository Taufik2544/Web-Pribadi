<?php
// Cek jika session belum dimulai, aktifkan session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Konfigurasi Database
$db_host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "luxury_rental";

// Membuat koneksi ke database menggunakan MySQLi
$koneksi = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Memeriksa apakah koneksi berhasil
if ($koneksi->connect_error) {
    // Jika koneksi gagal, tampilkan pesan error yang ramah dan hentikan proses
    die("Koneksi database gagal: " . $koneksi->connect_error);
}

// Mengatur encoding charset ke UTF-8 untuk menghindari masalah karakter khusus
$koneksi->set_charset("utf8mb4");

// Auto-seed akun default jika tabel users kosong (membantu kecocokan enkripsi password)
$cek_user = $koneksi->query("SHOW TABLES LIKE 'users'");
if ($cek_user && $cek_user->num_rows > 0) {
    $result = $koneksi->query("SELECT COUNT(*) as total FROM users");
    $row = $result->fetch_assoc();
    if ($row['total'] == 0) {
        $admin_hash = password_hash('admin123', PASSWORD_DEFAULT);
        $user_hash = password_hash('user123', PASSWORD_DEFAULT);
        
        $stmt = $koneksi->prepare("INSERT INTO users (nama, email, password, role, telp, alamat) VALUES (?, ?, ?, ?, ?, ?)");
        
        // Input Admin
        $nama_a = "Administrator"; $email_a = "admin@luxuryrental.com"; $role_a = "admin"; $telp_a = "081234567890"; $alamat_a = "Gedung Admin Lt. 1, Jakarta";
        $stmt->bind_param("ssssss", $nama_a, $email_a, $admin_hash, $role_a, $telp_a, $alamat_a);
        $stmt->execute();
        
        // Input Pelanggan
        $nama_u = "Faisal Rahman"; $email_u = "faisal@gmail.com"; $role_u = "pelanggan"; $telp_u = "089876543210"; $alamat_u = "Jl. Sudirman No. 45, Jakarta";
        $stmt->bind_param("ssssss", $nama_u, $email_u, $user_hash, $role_u, $telp_u, $alamat_u);
        $stmt->execute();
        
        $stmt->close();
    }
}

// Fungsi pembantu untuk mencegah serangan XSS (Cross Site Scripting)
function escape($data) {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

// Fungsi pembantu untuk memformat mata uang Rupiah
function formatRupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>
