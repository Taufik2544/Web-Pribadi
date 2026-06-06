<?php
// Impor header
require_once 'header.php';

$error = '';
$success = '';

// 1. PROSES PEMBATALAN PESANAN (Jika status masih 'menunggu')
if (isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $penyewaan_id = intval($_POST['penyewaan_id']);
    $user_id = $_SESSION['user_id'];

    // Validasi status transaksi saat ini sebelum dibatalkan
    $stmt_cek = $koneksi->prepare("SELECT status FROM penyewaan WHERE id = ? AND user_id = ?");
    $stmt_cek->bind_param("ii", $penyewaan_id, $user_id);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();

    if ($result_cek->num_rows === 1) {
        $transaksi = $result_cek->fetch_assoc();
        
        if ($transaksi['status'] === 'menunggu') {
            // Update status menjadi dibatalkan
            $stmt_cancel = $koneksi->prepare("UPDATE penyewaan SET status = 'dibatalkan' WHERE id = ?");
            $stmt_cancel->bind_param("i", $penyewaan_id);
            if ($stmt_cancel->execute()) {
                $success = "Pesanan penyewaan berhasil dibatalkan.";
            } else {
                $error = "Gagal membatalkan pesanan. Silakan hubungi admin.";
            }
            $stmt_cancel->close();
        } else {
            $error = "Pesanan tidak dapat dibatalkan karena sudah diproses admin.";
        }
    } else {
        $error = "Transaksi tidak ditemukan.";
    }
    $stmt_cek->close();
}

// 2. PROSES UPLOAD BUKTI PEMBAYARAN
if (isset($_POST['action']) && $_POST['action'] === 'upload_bukti') {
    $penyewaan_id = intval($_POST['penyewaan_id']);
    $user_id = $_SESSION['user_id'];
    
    // Pastikan folder uploads sudah ada
    $target_dir = "../uploads/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Periksa file yang diunggah
    if (isset($_FILES['bukti_transfer']) && $_FILES['bukti_transfer']['error'] === UPLOAD_ERR_OK) {
        $file_name = $_FILES['bukti_transfer']['name'];
        $file_size = $_FILES['bukti_transfer']['size'];
        $file_tmp = $_FILES['bukti_transfer']['tmp_name'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        $allowed_ext = ['jpg', 'jpeg', 'png'];
        
        // Proteksi Tambahan: Blokir file php, php5, phtml, dsb. secara absolut
        if (strpos($file_name, '.php') !== false || in_array($file_ext, ['php', 'php5', 'phtml', 'php4', 'php3', 'phps', 'htaccess'])) {
            $error = "Unggahan ditolak! Format file PHP atau script eksekusi tidak diizinkan untuk keamanan.";
        } 
        // Validasi ekstensi yang diperbolehkan
        elseif (in_array($file_ext, $allowed_ext)) {
            // Proteksi Tambahan: Cek apakah file benar-benar file gambar asli (bukan php yang diganti ekstensi)
            $check_image = getimagesize($file_tmp);
            if ($check_image === false) {
                $error = "Unggahan ditolak! File yang diunggah terdeteksi bukan file gambar asli.";
            } 
            // Batas maksimal file 2 MB
            elseif ($file_size > 2097152) {
                $error = "Ukuran file terlalu besar. Maksimal adalah 2 MB.";
            } else {
                // Buat nama file unik untuk menghindari tabrakan nama file
                $new_file_name = "bukti_" . $penyewaan_id . "_" . time() . "." . $file_ext;
                $target_file = $target_dir . $new_file_name;
                
                if (move_uploaded_file($file_tmp, $target_file)) {
                    // Update nama file bukti transfer di tabel pembayaran
                    $stmt_update_bayar = $koneksi->prepare("UPDATE pembayaran SET bukti_transfer = ? WHERE penyewaan_id = ?");
                    $stmt_update_bayar->bind_param("si", $new_file_name, $penyewaan_id);
                    
                    if ($stmt_update_bayar->execute()) {
                        $success = "Bukti pembayaran berhasil diunggah! Menunggu konfirmasi admin.";
                    } else {
                        $error = "Gagal menyimpan data ke database.";
                    }
                    $stmt_update_bayar->close();
                } else {
                    $error = "Gagal memindahkan file ke folder penyimpanan.";
                }
            }
        } else {
            $error = "Format file tidak didukung. Harap upload gambar JPG, JPEG, atau PNG.";
        }
    } else {
        $error = "Silakan pilih file bukti pembayaran terlebih dahulu.";
    }
}

// 3. AMBIL DATA RIWAYAT SEWA USER
$user_id = $_SESSION['user_id'];
$query = "SELECT p.*, m.nama AS mobil_nama, m.brand AS mobil_brand, pay.status_pembayaran, pay.bukti_transfer 
          FROM penyewaan p 
          JOIN mobil m ON p.mobil_id = m.id 
          LEFT JOIN pembayaran pay ON pay.penyewaan_id = p.id 
          WHERE p.user_id = ? 
          ORDER BY p.id DESC";

$stmt_list = $koneksi->prepare($query);
$stmt_list->bind_param("i", $user_id);
$stmt_list->execute();
$result = $stmt_list->get_result();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-history text-warning me-2"></i>Riwayat Transaksi Penyewaan</h2>
        <p class="text-muted">Kelola transaksi penyewaan Anda, pantau status persetujuan, dan lakukan upload pembayaran di bawah.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<!-- Notifikasi Alert -->
<?php if (!empty($error)): ?>
    <div class="alert alert-danger border-danger bg-opacity-25 bg-danger text-danger text-center mb-4 rounded-3 py-2">
        <i class="fas fa-exclamation-circle me-2"></i><?= escape($error); ?>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success border-success bg-opacity-25 bg-success text-success text-center mb-4 rounded-3 py-2">
        <i class="fas fa-check-circle me-2"></i><?= escape($success); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <!-- Card Wrapper Table -->
        <div class="card glass-card p-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Unit Mobil</th>
                            <th>Tanggal Sewa</th>
                            <th>Tanggal Kembali</th>
                            <th>Total Biaya</th>
                            <th>Status Transaksi</th>
                            <th>Status Pembayaran</th>
                            <th class="text-center">Aksi & Upload</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result && $result->num_rows > 0):
                            $no = 1;
                            $transactions = [];
                            while ($row = $result->fetch_assoc()):
                                $transactions[] = $row;
                                // Menentukan kelas badge status sewa
                                $status_sewa_badge = '';
                                if ($row['status'] === 'menunggu') $status_sewa_badge = 'badge-warning-custom';
                                elseif ($row['status'] === 'disetujui') $status_sewa_badge = 'badge-info-custom';
                                elseif ($row['status'] === 'sedang disewa') $status_sewa_badge = 'bg-primary bg-opacity-25 text-primary border border-primary';
                                elseif ($row['status'] === 'selesai') $status_sewa_badge = 'badge-available';
                                elseif ($row['status'] === 'dibatalkan') $status_sewa_badge = 'badge-rented';
                        ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>
                                        <strong class="text-light"><?= escape($row['mobil_nama']); ?></strong>
                                        <span class="text-muted d-block small"><?= escape($row['mobil_brand']); ?></span>
                                    </td>
                                    <td><?= date('d-m-Y', strtotime($row['tgl_sewa'])); ?></td>
                                    <td><?= date('d-m-Y', strtotime($row['tgl_kembali'])); ?></td>
                                    <td class="text-warning fw-bold"><?= formatRupiah($row['total_biaya']); ?></td>
                                    <td>
                                        <span class="badge <?= $status_sewa_badge; ?> px-2 py-1">
                                            <?= ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $row['status_pembayaran'] === 'lunas' ? 'badge-available' : 'badge-rented'; ?> px-2 py-1">
                                            <?= ucfirst($row['status_pembayaran']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <!-- Tombol Batal (Hanya untuk status menunggu) -->
                                            <?php if ($row['status'] === 'menunggu'): ?>
                                                <form action="" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin membatalkan penyewaan mobil ini?')">
                                                    <input type="hidden" name="action" value="cancel">
                                                    <input type="hidden" name="penyewaan_id" value="<?= $row['id']; ?>">
                                                    <button type="submit" class="btn btn-danger btn-sm px-3">
                                                        <i class="fas fa-ban me-1"></i>Batal
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <!-- Form/Upload Bukti Transfer -->
                                            <?php if ($row['status'] !== 'dibatalkan'): ?>
                                                <?php if (empty($row['bukti_transfer'])): ?>
                                                    <!-- Tombol Buka Modal Upload -->
                                                    <button type="button" class="btn btn-gold btn-sm px-3" data-bs-toggle="modal" data-bs-target="#uploadModal<?= $row['id']; ?>">
                                                        <i class="fas fa-upload me-1"></i>Bayar
                                                    </button>
                                                <?php else: ?>
                                                    <!-- Bukti sudah diupload -->
                                                    <span class="text-success small"><i class="fas fa-check-double me-1"></i>Bukti Dikirim</span>
                                                    <button type="button" class="btn btn-outline-light btn-sm px-2 py-0" data-bs-toggle="modal" data-bs-target="#viewModal<?= $row['id']; ?>" title="Lihat Bukti">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-folder-open display-6 mb-2"></i>
                                    <p class="mb-0">Anda belum memiliki riwayat transaksi penyewaan mobil.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php 
// Cetak Modal di luar struktur tabel dan div overflow
if (!empty($transactions)):
    foreach ($transactions as $row): 
?>
    <!-- Modal Upload Bukti Transfer -->
    <div class="modal fade" id="uploadModal<?= $row['id']; ?>" tabindex="-1" aria-labelledby="uploadModalLabel<?= $row['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-secondary text-light border-secondary">
                <div class="modal-header border-bottom border-dark">
                    <h5 class="modal-title luxury-font text-warning" id="uploadModalLabel<?= $row['id']; ?>"><i class="fas fa-upload me-2"></i>Upload Bukti Transfer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="upload_bukti">
                        <input type="hidden" name="penyewaan_id" value="<?= $row['id']; ?>">
                        
                        <div class="alert alert-secondary bg-dark border-secondary text-muted small py-2 mb-3">
                            <i class="fas fa-info-circle text-warning me-2"></i><strong>PANDUAN PEMBAYARAN TRANSFER:</strong><br>
                            Silakan transfer sesuai total tagihan ke salah satu rekening resmi berikut:<br>
                            <ul class="mb-2 mt-1 ps-3 text-light">
                                <li><strong>Bank Seabank:</strong> 9017-9390-0988 (a/n Luxury Rental Indonesia)</li>
                                <li><strong>Bank BNI:</strong> 1946-3423-7708-4448 (a/n Luxury Rental Indonesia)</li>
                                <li><strong>Bank BRI:</strong> 0397-0105-5336 (a/n Luxury Rental Indonesia)</li>
                            </ul>
                            Total Tagihan: <strong class="text-warning"><?= formatRupiah($row['total_biaya']); ?></strong>
                        </div>

                        <div class="mb-3">
                            <label for="bukti_transfer_<?= $row['id']; ?>" class="form-label text-light">Pilih Gambar Bukti Transfer</label>
                            <input type="file" name="bukti_transfer" id="bukti_transfer_<?= $row['id']; ?>" class="form-control glass-input" accept="image/*" required>
                            <div class="form-text text-muted small mt-1">Hanya mendukung format JPG, JPEG, PNG dengan ukuran maksimal 2 MB.</div>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-dark">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-gold btn-sm">Unggah <i class="fas fa-paper-plane ms-1"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Lihat Bukti Transfer -->
    <div class="modal fade" id="viewModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-secondary text-light border-secondary">
                <div class="modal-header border-bottom border-dark">
                    <h5 class="modal-title luxury-font text-warning"><i class="fas fa-receipt me-2"></i>Bukti Transfer Anda</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-3">
                    <img src="../uploads/<?= $row['bukti_transfer']; ?>" class="img-fluid rounded" style="max-height: 400px; object-fit: contain;" alt="Bukti Transfer">
                </div>
                <div class="modal-footer border-top border-dark">
                    <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
<?php 
    endforeach;
endif; 
?>

<?php 
$stmt_list->close();
require_once 'footer.php'; 
?>
