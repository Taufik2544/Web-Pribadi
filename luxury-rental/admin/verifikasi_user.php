<?php
require_once 'header.php';

$error = '';
$success = '';

// Proses Penyetujuan atau Penolakan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    
    if ($_POST['action'] === 'terima') {
        $stmt_acc = $koneksi->prepare("UPDATE users SET status_verifikasi = 'terverifikasi', pesan_penolakan = NULL WHERE id = ?");
        $stmt_acc->bind_param("i", $uid);
        if ($stmt_acc->execute()) {
            $success = "Akun pelanggan berhasil diverifikasi (KYC disetujui).";
        } else {
            $error = "Gagal memverifikasi akun.";
        }
        $stmt_acc->close();
    } elseif ($_POST['action'] === 'tolak') {
        $pesan = trim($_POST['pesan_penolakan']);
        if (empty($pesan)) {
            $pesan = "Dokumen tidak memenuhi syarat kami. Harap unggah ulang gambar yang lebih jelas.";
        }
        $stmt_rej = $koneksi->prepare("UPDATE users SET status_verifikasi = 'ditolak', pesan_penolakan = ? WHERE id = ?");
        $stmt_rej->bind_param("si", $pesan, $uid);
        if ($stmt_rej->execute()) {
            $success = "Akun pelanggan ditolak dan pesan telah dikirimkan ke pelanggan.";
        } else {
            $error = "Gagal memproses penolakan akun.";
        }
        $stmt_rej->close();
    }
}

// Ambil data pengguna yang sudah pernah mengunggah dokumen
$query = "SELECT id, nama, email, telp, status_verifikasi, foto_ktp, foto_sim, foto_diri_ktp 
          FROM users 
          WHERE role = 'pelanggan' AND status_verifikasi != 'belum' 
          ORDER BY FIELD(status_verifikasi, 'menunggu', 'ditolak', 'terverifikasi'), id DESC";
$result = $koneksi->query($query);
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-id-card-clip text-warning me-2"></i>Verifikasi Pelanggan (KYC)</h2>
        <p class="text-muted">Kelola data identitas pelanggan. Tinjau KTP, SIM A, dan swafoto pelanggan sebelum mereka dapat menyewa kendaraan.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<?php if (!empty($error)): ?>
    <div class="alert alert-danger border-danger bg-opacity-25 bg-danger text-danger rounded-3 py-2">
        <i class="fas fa-exclamation-circle me-2"></i><?= escape($error); ?>
    </div>
<?php endif; ?>

<?php if (!empty($success)): ?>
    <div class="alert alert-success border-success bg-opacity-25 bg-success text-success rounded-3 py-2">
        <i class="fas fa-check-circle me-2"></i><?= escape($success); ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-12">
        <div class="card glass-card p-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama & Kontak</th>
                            <th>Status KYC</th>
                            <th class="text-center">Dokumen KTP</th>
                            <th class="text-center">Dokumen SIM A</th>
                            <th class="text-center">Foto Diri (KYC)</th>
                            <th class="text-center">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result && $result->num_rows > 0):
                            $no = 1;
                            $users_list = [];
                            while ($row = $result->fetch_assoc()):
                                $users_list[] = $row;
                                // Tentukan warna badge
                                $badge_class = 'bg-secondary';
                                if ($row['status_verifikasi'] === 'menunggu') $badge_class = 'bg-warning text-dark';
                                elseif ($row['status_verifikasi'] === 'terverifikasi') $badge_class = 'bg-success';
                                elseif ($row['status_verifikasi'] === 'ditolak') $badge_class = 'bg-danger';
                        ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td>
                                    <strong class="text-light"><?= escape($row['nama']); ?></strong>
                                    <span class="text-muted d-block small"><?= escape($row['email']); ?> | <?= escape($row['telp']); ?></span>
                                </td>
                                <td>
                                    <span class="badge <?= $badge_class; ?> px-2 py-1 text-uppercase" style="font-size: 0.75rem;">
                                        <?= escape($row['status_verifikasi']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#imgModal<?= $row['id']; ?>ktp">
                                        <i class="fas fa-image me-1"></i>Lihat
                                    </button>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#imgModal<?= $row['id']; ?>sim">
                                        <i class="fas fa-image me-1"></i>Lihat
                                    </button>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#imgModal<?= $row['id']; ?>diri">
                                        <i class="fas fa-image me-1"></i>Lihat
                                    </button>
                                </td>
                                <td class="text-center">
                                    <?php if ($row['status_verifikasi'] === 'menunggu'): ?>
                                        <div class="d-flex justify-content-center gap-2">
                                            <form action="" method="POST" onsubmit="return confirm('Setujui dokumen ini? Pelanggan akan bisa menyewa mobil.')">
                                                <input type="hidden" name="action" value="terima">
                                                <input type="hidden" name="user_id" value="<?= $row['id']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-check me-1"></i>Setujui</button>
                                            </form>
                                            <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#tolakModal<?= $row['id']; ?>">
                                                <i class="fas fa-times me-1"></i>Tolak
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">Selesai Diproses</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="fas fa-folder-open display-6 mb-2"></i>
                                    <p class="mb-0">Belum ada pelanggan yang mengunggah dokumen KYC.</p>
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
// Render Modal Gambar & Form Tolak di luar tabel
if (!empty($users_list)):
    foreach ($users_list as $user): 
        // Array dokumen untuk dirender modalnya
        $docs = [
            ['id' => 'ktp', 'title' => 'Foto KTP Pelanggan', 'file' => $user['foto_ktp']],
            ['id' => 'sim', 'title' => 'Foto SIM A Pelanggan', 'file' => $user['foto_sim']],
            ['id' => 'diri', 'title' => 'Foto Swafoto KTP Pelanggan', 'file' => $user['foto_diri_ktp']]
        ];

        foreach ($docs as $doc):
?>
            <!-- Modal Gambar -->
            <div class="modal fade" id="imgModal<?= $user['id'].$doc['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content bg-secondary text-light border-secondary">
                        <div class="modal-header border-bottom border-dark">
                            <h5 class="modal-title luxury-font text-warning"><i class="fas fa-image me-2"></i><?= $doc['title']; ?></h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body text-center p-3">
                            <img src="../uploads/kyc/<?= $doc['file']; ?>" class="img-fluid rounded shadow-lg" style="max-height: 80vh; object-fit: contain;" alt="<?= $doc['title']; ?>">
                        </div>
                    </div>
                </div>
            </div>
<?php   endforeach; ?>

        <!-- Modal Tolak -->
        <?php if ($user['status_verifikasi'] === 'menunggu'): ?>
            <div class="modal fade" id="tolakModal<?= $user['id']; ?>" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content bg-secondary text-light border-secondary">
                        <div class="modal-header border-bottom border-dark">
                            <h5 class="modal-title luxury-font text-danger"><i class="fas fa-ban me-2"></i>Tolak Verifikasi Pelanggan</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="" method="POST">
                            <div class="modal-body">
                                <input type="hidden" name="action" value="tolak">
                                <input type="hidden" name="user_id" value="<?= $user['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label text-light">Alasan Penolakan</label>
                                    <textarea name="pesan_penolakan" class="form-control glass-input" rows="4" placeholder="Misal: Foto KTP terpotong dan tidak terbaca jelas. Mohon unggah ulang." required></textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-top border-dark">
                                <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-danger btn-sm">Tolak & Kirim Pesan <i class="fas fa-paper-plane ms-1"></i></button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>

<?php 
    endforeach;
endif; 
?>

<?php require_once 'footer.php'; ?>
