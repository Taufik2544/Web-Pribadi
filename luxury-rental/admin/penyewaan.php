<?php
// Impor header admin
require_once 'header.php';

$error = '';
$success = '';

// 1. PROSES UPDATE STATUS TRANSAKSI & MOBIL
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $penyewaan_id = intval($_POST['penyewaan_id']);
    $status_baru = $_POST['status_baru'];
    $status_bayar = $_POST['status_bayar'];

    if ($penyewaan_id > 0 && !empty($status_baru)) {
        // Ambil info mobil_id dari penyewaan saat ini
        $stmt_info = $koneksi->prepare("SELECT mobil_id, status FROM penyewaan WHERE id = ?");
        $stmt_info->bind_param("i", $penyewaan_id);
        $stmt_info->execute();
        $res_info = $stmt_info->get_result()->fetch_assoc();
        $mobil_id = $res_info['mobil_id'];
        $status_lama = $res_info['status'];
        $stmt_info->close();

        // Mulai database transaction
        $koneksi->begin_transaction();
        try {
            // A. Update status penyewaan
            $stmt_update = $koneksi->prepare("UPDATE penyewaan SET status = ? WHERE id = ?");
            $stmt_update->bind_param("si", $status_baru, $penyewaan_id);
            $stmt_update->execute();
            $stmt_update->close();

            // B. Update status pembayaran (lunas / belum lunas)
            $stmt_bayar = $koneksi->prepare("UPDATE pembayaran SET status_pembayaran = ? WHERE penyewaan_id = ?");
            $stmt_bayar->bind_param("si", $status_bayar, $penyewaan_id);
            $stmt_bayar->execute();
            $stmt_bayar->close();

            // C. Atur status mobil berdasarkan status penyewaan baru
            // Jika status sewa 'sedang disewa', 'disetujui', atau 'menunggu', maka status mobil diubah menjadi 'disewa'
            // Jika status sewa 'selesai' atau 'dibatalkan', maka status mobil diubah menjadi 'tersedia'
            $status_mobil = 'tersedia';
            if ($status_baru === 'sedang disewa' || $status_baru === 'disetujui' || $status_baru === 'menunggu') {
                $status_mobil = 'disewa';
            }
            
            $stmt_mobil = $koneksi->prepare("UPDATE mobil SET status = ? WHERE id = ?");
            $stmt_mobil->bind_param("si", $status_mobil, $mobil_id);
            $stmt_mobil->execute();
            $stmt_mobil->close();

            $koneksi->commit();
            $success = "Status transaksi dan ketersediaan armada berhasil diperbarui.";
        } catch (Exception $e) {
            $koneksi->rollback();
            $error = "Terjadi kegagalan pembaruan status: " . $e->getMessage();
        }
    }
}

// 2. QUERY AMBIL SELURUH DATA TRANSAKSI PENYEWAAN
$query = "SELECT p.*, m.nama AS mobil_nama, m.brand AS mobil_brand, u.nama AS user_nama, u.email AS user_email, 
                 pay.status_pembayaran, pay.bukti_transfer, pay.jumlah AS bayar_jumlah
          FROM penyewaan p
          JOIN mobil m ON p.mobil_id = m.id
          JOIN users u ON p.user_id = u.id
          LEFT JOIN pembayaran pay ON pay.penyewaan_id = p.id
          ORDER BY p.id DESC";

$result_transaksi = $koneksi->query($query);
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-tasks text-warning me-2"></i>Kelola Transaksi Penyewaan</h2>
        <p class="text-muted">Tinjau seluruh riwayat transaksi sewa, verifikasi berkas transfer bukti pembayaran dari pelanggan, serta ubah status perjalanan mobil luxury.</p>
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

<!-- Tabel Transaksi Rental -->
<div class="row">
    <div class="col-12">
        <div class="card glass-card p-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No Transaksi</th>
                            <th>Pelanggan</th>
                            <th>Unit Mobil</th>
                            <th>Periode Sewa</th>
                            <th>Total Tagihan</th>
                            <th>Status Transaksi</th>
                            <th>Pembayaran</th>
                            <th class="text-center">Aksi / Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result_transaksi && $result_transaksi->num_rows > 0):
                            $transaksi_list = [];
                            while ($row = $result_transaksi->fetch_assoc()):
                                $transaksi_list[] = $row;
                                // Setup class badge status sewa
                                $sewa_badge = '';
                                if ($row['status'] === 'menunggu') $sewa_badge = 'badge-warning-custom';
                                elseif ($row['status'] === 'disetujui') $sewa_badge = 'badge-info-custom';
                                elseif ($row['status'] === 'sedang disewa') $sewa_badge = 'bg-primary bg-opacity-25 text-primary border border-primary';
                                elseif ($row['status'] === 'selesai') $sewa_badge = 'badge-available';
                                elseif ($row['status'] === 'dibatalkan') $sewa_badge = 'badge-rented';
                        ?>
                                <tr>
                                    <td><strong>#TR-<?= $row['id']; ?></strong></td>
                                    <td>
                                        <strong class="text-light"><?= escape($row['user_nama']); ?></strong>
                                        <span class="text-muted d-block small"><?= escape($row['user_email']); ?></span>
                                    </td>
                                    <td>
                                        <strong class="text-light"><?= escape($row['mobil_nama']); ?></strong>
                                        <span class="text-muted d-block small"><?= escape($row['mobil_brand']); ?></span>
                                    </td>
                                    <td>
                                        <span class="small text-light d-block"><i class="far fa-calendar-alt text-warning me-1"></i> Mulai: <?= date('d-m-Y', strtotime($row['tgl_sewa'])); ?></span>
                                        <span class="small text-light d-block"><i class="far fa-calendar-check text-warning me-1"></i> Selesai: <?= date('d-m-Y', strtotime($row['tgl_kembali'])); ?></span>
                                    </td>
                                    <td class="text-warning fw-bold"><?= formatRupiah($row['total_biaya']); ?></td>
                                    <td>
                                        <span class="badge <?= $sewa_badge; ?> px-2 py-1">
                                            <?= ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="badge <?= $row['status_pembayaran'] === 'lunas' ? 'badge-available' : 'badge-rented'; ?> px-2 py-1">
                                                <?= ucfirst($row['status_pembayaran']); ?>
                                            </span>
                                            
                                            <!-- Lihat bukti transfer jika ada -->
                                            <?php if (!empty($row['bukti_transfer'])): ?>
                                                <button type="button" class="btn btn-outline-light btn-sm px-2 py-0" data-bs-toggle="modal" data-bs-target="#buktiModal<?= $row['id']; ?>" title="Lihat Bukti Transfer">
                                                    <i class="fas fa-receipt text-warning"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <!-- Tombol Kelola Aksi (Membuka Modal Perubahan Status) -->
                                        <button type="button" class="btn btn-gold btn-sm px-3" data-bs-toggle="modal" data-bs-target="#actionModal<?= $row['id']; ?>">
                                            <i class="fas fa-sliders-h me-1"></i>Kelola
                                        </button>
                                    </td>
                                </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-folder-open display-6 mb-2"></i>
                                    <p class="mb-0">Tidak ada riwayat transaksi penyewaan saat ini.</p>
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
// Render Modal KELOLA TRANSAKSI dan BUKTI TRANSFER di luar tabel dan wrapper overflow-hidden
if (!empty($transaksi_list)):
    foreach ($transaksi_list as $row):
?>
    <!-- MODAL KELOLA TRANSAKSI -->
    <div class="modal fade" id="actionModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true" style="z-index: 1055;">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-secondary text-light border-secondary">
                <div class="modal-header border-bottom border-dark">
                    <h5 class="modal-title luxury-font text-warning"><i class="fas fa-edit me-2"></i>Kelola Transaksi #TR-<?= $row['id']; ?></h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="penyewaan_id" value="<?= $row['id']; ?>">

                        <div class="mb-3">
                            <label class="form-label text-light">Pelanggan</label>
                            <input type="text" class="form-control glass-input" value="<?= escape($row['user_nama']); ?>" disabled>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-light">Unit Mobil Luxury</label>
                            <input type="text" class="form-control glass-input" value="<?= escape($row['mobil_nama']); ?>" disabled>
                        </div>

                        <div class="mb-3">
                            <label for="status_baru" class="form-label text-light">Status Transaksi Penyewaan</label>
                            <select name="status_baru" class="form-select glass-input" required>
                                <option value="menunggu" <?= $row['status'] === 'menunggu' ? 'selected' : ''; ?>>Menunggu Konfirmasi</option>
                                <option value="disetujui" <?= $row['status'] === 'disetujui' ? 'selected' : ''; ?>>Disetujui</option>
                                <option value="sedang disewa" <?= $row['status'] === 'sedang disewa' ? 'selected' : ''; ?>>Sedang Disewa (Mobil Terkunci)</option>
                                <option value="selesai" <?= $row['status'] === 'selesai' ? 'selected' : ''; ?>>Selesai (Mobil Tersedia)</option>
                                <option value="dibatalkan" <?= $row['status'] === 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan (Mobil Tersedia)</option>
                            </select>
                            <div class="form-text text-muted small mt-1">Mengubah status ke 'sedang disewa' otomatis mengubah status mobil menjadi disewa di katalog.</div>
                        </div>

                        <div class="mb-3">
                            <label for="status_bayar" class="form-label text-light">Status Pembayaran Tagihan</label>
                            <select name="status_bayar" class="form-select glass-input" required>
                                <option value="belum lunas" <?= $row['status_pembayaran'] === 'belum lunas' ? 'selected' : ''; ?>>Belum Lunas</option>
                                <option value="lunas" <?= $row['status_pembayaran'] === 'lunas' ? 'selected' : ''; ?>>Lunas</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-dark">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-gold btn-sm">Simpan Pembaruan <i class="fas fa-check-circle ms-1"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL LIHAT BUKTI TRANSFER -->
    <?php if (!empty($row['bukti_transfer'])): ?>
        <div class="modal fade" id="buktiModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true" style="z-index: 1055;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content bg-secondary text-light border-secondary">
                    <div class="modal-header border-bottom border-dark">
                        <h5 class="modal-title luxury-font text-warning"><i class="fas fa-receipt me-2"></i>Verifikasi Bukti Transfer</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center p-3">
                        <img src="../uploads/<?= $row['bukti_transfer']; ?>" class="img-fluid rounded shadow" style="max-height: 420px; object-fit: contain;" alt="Bukti Transfer">
                        <div class="mt-3 text-muted small">
                            Jumlah ditransfer: <strong class="text-warning"><?= formatRupiah($row['bayar_jumlah']); ?></strong>
                        </div>
                    </div>
                    <div class="modal-footer border-top border-dark">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

<?php 
    endforeach;
endif; 
?>

<?php 
// Impor footer admin
require_once 'footer.php'; 
?>
