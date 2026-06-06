<?php
// Memulai session untuk mengakses data session saat ini
session_start();

// Menghapus semua variabel session
$_SESSION = array();

// Menghentikan session cookie jika ada
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Menghancurkan session secara permanen
session_destroy();

// Redirect ke halaman login setelah logout
header("Location: login.php");
exit;
?>
