<?php
require_once 'header.php';

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Ambil data verifikasi terbaru
$stmt_cek = $koneksi->prepare("SELECT foto_ktp, foto_sim, foto_diri_ktp, status_verifikasi, pesan_penolakan FROM users WHERE id = ?");
$stmt_cek->bind_param("i", $user_id);
$stmt_cek->execute();
$result_cek = $stmt_cek->get_result();
$user_data = $result_cek->fetch_assoc();
$status = $user_data['status_verifikasi'];
$stmt_cek->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_dokumen'])) {
    if ($status === 'belum' || $status === 'ditolak') {
        $target_dir = "../uploads/kyc/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $allowed_ext = ['jpg', 'jpeg', 'png'];
        $upload_success = true;
        $files_to_update = [];

        $dokumen = [
            'ktp' => 'foto_ktp',
            'sim' => 'foto_sim',
            'diri' => 'foto_diri_ktp'
        ];

        foreach ($dokumen as $input_name => $db_field) {
            if (isset($_FILES[$input_name]) && $_FILES[$input_name]['error'] === UPLOAD_ERR_OK) {
                $file_name = $_FILES[$input_name]['name'];
                $file_size = $_FILES[$input_name]['size'];
                $file_tmp = $_FILES[$input_name]['tmp_name'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if (strpos($file_name, '.php') !== false || in_array($file_ext, ['php', 'php5', 'phtml'])) {
                    $error = "Unggahan ditolak! Format file PHP tidak diizinkan.";
                    $upload_success = false;
                    break;
                } elseif (in_array($file_ext, $allowed_ext)) {
                    $check_image = getimagesize($file_tmp);
                    if ($check_image === false) {
                        $error = "File " . strtoupper($input_name) . " bukan gambar asli.";
                        $upload_success = false;
                        break;
                    } elseif ($file_size > 5242880) { // 5MB
                        $error = "Ukuran file " . strtoupper($input_name) . " maksimal 5MB.";
                        $upload_success = false;
                        break;
                    } else {
                        $new_name = "kyc_" . $user_id . "_" . $input_name . "_" . time() . "." . $file_ext;
                        $target_file = $target_dir . $new_name;
                        
                        if (move_uploaded_file($file_tmp, $target_file)) {
                            $files_to_update[$db_field] = $new_name;
                        } else {
                            $error = "Gagal mengunggah " . strtoupper($input_name) . ".";
                            $upload_success = false;
                            break;
                        }
                    }
                } else {
                    $error = "Format file " . strtoupper($input_name) . " tidak didukung.";
                    $upload_success = false;
                    break;
                }
            } else {
                $error = "Semua dokumen wajib diunggah.";
                $upload_success = false;
                break;
            }
        }

        if ($upload_success && count($files_to_update) === 3) {
            $stmt_update = $koneksi->prepare("UPDATE users SET foto_ktp = ?, foto_sim = ?, foto_diri_ktp = ?, status_verifikasi = 'menunggu' WHERE id = ?");
            $stmt_update->bind_param("sssi", $files_to_update['foto_ktp'], $files_to_update['foto_sim'], $files_to_update['foto_diri_ktp'], $user_id);
            
            if ($stmt_update->execute()) {
                $success = "Dokumen berhasil diunggah dan sedang menunggu verifikasi admin.";
                $status = 'menunggu';
            } else {
                $error = "Terjadi kesalahan sistem saat menyimpan data.";
            }
            $stmt_update->close();
        }
    } else {
        $error = "Anda tidak dapat mengunggah dokumen pada status saat ini.";
    }
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-id-card text-warning me-2"></i>Verifikasi Identitas</h2>
        <p class="text-muted">Sesuai kebijakan keamanan, Anda diwajibkan untuk mengunggah identitas resmi sebelum menyewa kendaraan.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger border-danger bg-opacity-25 bg-danger text-danger text-center rounded-3 py-2">
        <i class="fas fa-exclamation-circle me-2"></i><?= escape($error); ?>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success border-success bg-opacity-25 bg-success text-success text-center rounded-3 py-2">
        <i class="fas fa-check-circle me-2"></i><?= escape($success); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-lg-8 mx-auto">
        <div class="card glass-card p-4">
            
            <?php if ($status === 'terverifikasi'): ?>
                <div class="text-center py-5">
                    <div class="display-1 text-success mb-3"><i class="fas fa-check-circle"></i></div>
                    <h3 class="text-white">Akun Terverifikasi!</h3>
                    <p class="text-muted">Identitas Anda telah disetujui oleh admin. Anda sekarang memiliki akses penuh untuk memesan kendaraan luxury kami.</p>
                    <a href="index.php" class="btn btn-gold mt-3"><i class="fas fa-car me-2"></i>Sewa Mobil Sekarang</a>
                </div>
            <?php elseif ($status === 'menunggu'): ?>
                <div class="text-center py-5">
                    <div class="display-1 text-warning mb-3"><i class="fas fa-clock"></i></div>
                    <h3 class="text-white">Menunggu Persetujuan</h3>
                    <p class="text-muted">Dokumen identitas Anda sedang ditinjau oleh tim admin. Proses ini biasanya memakan waktu maksimal 1x24 jam.</p>
                    <a href="index.php" class="btn btn-outline-light mt-3">Kembali ke Beranda</a>
                </div>
            <?php else: ?>
                <?php if ($status === 'ditolak'): ?>
                    <div class="alert alert-danger mb-4">
                        <h5 class="alert-heading"><i class="fas fa-times-circle me-2"></i>Verifikasi Ditolak</h5>
                        <p class="mb-0">Mohon maaf, dokumen Anda ditolak dengan alasan:</p>
                        <hr>
                        <p class="mb-0 fw-bold"><?= nl2br(escape($user_data['pesan_penolakan'])); ?></p>
                        <hr>
                        <p class="mb-0 small">Silakan unggah kembali dokumen Anda sesuai dengan panduan.</p>
                    </div>
                <?php endif; ?>

                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="mb-4">
                        <label for="ktp" class="form-label text-light fw-bold"><i class="fas fa-id-card text-warning me-2"></i>1. Foto KTP (Asli)</label>
                        <input class="form-control glass-input" type="file" id="ktp" name="ktp" accept="image/jpeg, image/png, image/jpg" required>
                        <div class="form-text text-muted small">Pastikan foto KTP terlihat jelas, tidak terpotong, dan tulisan terbaca.</div>
                    </div>
                    
                    <div class="mb-4">
                        <label for="sim" class="form-label text-light fw-bold"><i class="fas fa-address-card text-warning me-2"></i>2. Foto SIM A (Asli)</label>
                        <input class="form-control glass-input" type="file" id="sim" name="sim" accept="image/jpeg, image/png, image/jpg" required>
                        <div class="form-text text-muted small">SIM A wajib masih berlaku (tidak expired).</div>
                    </div>

                    <div class="mb-4">
                        <label for="diri" class="form-label text-light fw-bold"><i class="fas fa-camera text-warning me-2"></i>3. Foto Swafoto memegang KTP</label>
                        <input class="form-control glass-input" type="file" id="diri" name="diri" accept="image/jpeg, image/png, image/jpg" required>
                        <div class="form-text text-muted small">Pegang KTP di dekat wajah, pastikan wajah dan KTP terlihat terang dan tidak blur.</div>
                    </div>

                    <div class="d-grid mt-5">
                        <button type="submit" name="upload_dokumen" class="btn btn-gold btn-lg">
                            <i class="fas fa-upload me-2"></i>Kirim Dokumen Verifikasi
                        </button>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
