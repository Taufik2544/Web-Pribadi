<?php
// Impor header
require_once 'header.php';

// Memeriksa parameter ID mobil
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$mobil_id = intval($_GET['id']);

// Ambil data detail mobil dari database menggunakan Prepared Statement
$stmt = $koneksi->prepare("SELECT * FROM mobil WHERE id = ?");
$stmt->bind_param("i", $mobil_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<div class='alert alert-danger glass-card text-center my-5'>Mobil tidak ditemukan. <br><a href='index.php' class='btn btn-gold btn-sm mt-3'>Kembali ke Katalog</a></div>";
    require_once 'footer.php';
    exit;
}

$mobil = $result->fetch_assoc();
$stmt->close();

// Pastikan status mobil masih tersedia
if ($mobil['status'] !== 'tersedia') {
    echo "<div class='alert alert-warning glass-card text-center text-white my-5'>Maaf, mobil ini sedang tidak tersedia untuk disewa saat ini.<br><a href='index.php' class='btn btn-gold btn-sm mt-3'>Kembali ke Katalog</a></div>";
    require_once 'footer.php';
    exit;
}

// Cek status verifikasi KYC pelanggan
if (isset($status_verifikasi) && $status_verifikasi !== 'terverifikasi') {
    echo "<div class='alert alert-danger glass-card text-center text-white my-5'>
            <h4 class='alert-heading'><i class='fas fa-lock me-2'></i>Akses Ditolak</h4>
            <p>Akun Anda belum terverifikasi penuh. Sesuai kebijakan keamanan, silakan unggah dokumen KYC (KTP, SIM A, dll) untuk bisa melakukan pemesanan.</p>
            <a href='verifikasi.php' class='btn btn-gold mt-3'><i class='fas fa-id-card me-2'></i>Verifikasi Akun Sekarang</a>
          </div>";
    require_once 'footer.php';
    exit;
}

$error = '';
$success = '';

// Proses penyimpanan pesanan sewa
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tgl_sewa = trim($_POST['tgl_sewa']);
    $tgl_kembali = trim($_POST['tgl_kembali']);
    $user_id = $_SESSION['user_id'];
    $harga_per_hari = floatval($mobil['harga_per_hari']);

    if (!empty($tgl_sewa) && !empty($tgl_kembali)) {
        
        // Konversi tanggal ke format objek DateTime untuk menghitung selisih hari
        $sewa_date = new DateTime($tgl_sewa);
        $kembali_date = new DateTime($tgl_kembali);
        $today = new DateTime(date('Y-m-d'));

        // Selisih hari sewa
        $interval = $sewa_date->diff($kembali_date);
        $jumlah_hari = intval($interval->format('%r%a'));

        // Cek validasi tanggal
        if ($sewa_date < $today) {
            $error = "Tanggal sewa tidak boleh kurang dari tanggal hari ini.";
        } elseif ($jumlah_hari <= 0) {
            $error = "Tanggal pengembalian harus minimal 1 hari setelah tanggal sewa.";
        } else {
            // Hitung total biaya sewa
            $total_biaya = $jumlah_hari * $harga_per_hari;

            // Mulai database transaction untuk menjamin integritas data di kedua tabel
            $koneksi->begin_transaction();

            try {
                // 1. Insert ke tabel penyewaan
                $stmt_sewa = $koneksi->prepare("INSERT INTO penyewaan (user_id, mobil_id, tgl_sewa, tgl_kembali, total_biaya, status) VALUES (?, ?, ?, ?, ?, 'menunggu')");
                $stmt_sewa->bind_param("iissd", $user_id, $mobil_id, $tgl_sewa, $tgl_kembali, $total_biaya);
                $stmt_sewa->execute();
                
                // Ambil ID penyewaan yang baru saja diinput
                $penyewaan_id = $koneksi->insert_id;
                $stmt_sewa->close();

                // 2. Insert record ke tabel pembayaran (inisialisasi tagihan awal)
                $status_bayar = 'belum lunas';
                $stmt_bayar = $koneksi->prepare("INSERT INTO pembayaran (penyewaan_id, jumlah, status_pembayaran) VALUES (?, ?, ?)");
                $stmt_bayar->bind_param("ids", $penyewaan_id, $total_biaya, $status_bayar);
                $stmt_bayar->execute();
                $stmt_bayar->close();

                // 3. Update status mobil menjadi 'disewa' agar tidak bisa di-booking orang lain
                $stmt_update_mobil = $koneksi->prepare("UPDATE mobil SET status = 'disewa' WHERE id = ?");
                $stmt_update_mobil->bind_param("i", $mobil_id);
                $stmt_update_mobil->execute();
                $stmt_update_mobil->close();

                // Commit transaksi database jika berhasil semua
                $koneksi->commit();
                
                $success = "Pemesanan berhasil dikirim! Silakan upload bukti transfer pembayaran di menu Riwayat Sewa.";
                
                // Redirect setelah 2 detik ke halaman riwayat
                echo "<script>
                    setTimeout(function() {
                        window.location.href = 'riwayat.php';
                    }, 2000);
                </script>";

            } catch (Exception $e) {
                // Batalkan seluruh proses jika salah satu gagal
                $koneksi->rollback();
                $error = "Terjadi kegagalan pemesanan: " . $e->getMessage();
            }
        }
    } else {
        $error = "Mohon pilih tanggal sewa dan pengembalian.";
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-8">
        
        <!-- Breadcrumb & Nav -->
        <div class="mb-4">
            <a href="detail.php?id=<?= $mobil['id']; ?>" class="btn btn-outline-light btn-sm"><i class="fas fa-chevron-left me-2"></i>Kembali ke Detail Mobil</a>
        </div>

        <!-- Form Sewa (Glassmorphic Card) -->
        <div class="card glass-card p-4 mb-5">
            <div class="card-body">
                <h3 class="luxury-font text-white mb-4"><i class="fas fa-key text-warning me-2"></i>Formulir Penyewaan Mobil Luxury</h3>
                <div class="bg-warning mb-4" style="width: 60px; height: 3px;"></div>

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

                <!-- Tinjauan Unit Sewa -->
                <div class="row bg-secondary bg-opacity-25 rounded p-3 mb-4 align-items-center">
                    <div class="col-md-3 text-center mb-3 mb-md-0">
                        <i class="fas fa-car text-warning display-5"></i>
                    </div>
                    <div class="col-md-9">
                        <h5 class="luxury-font text-white mb-1"><?= escape($mobil['nama']); ?></h5>
                        <p class="text-muted small mb-0">Brand: <?= escape($mobil['brand']); ?> | Tahun: <?= escape($mobil['tahun']); ?></p>
                        <p class="text-warning fw-bold mb-0">Harga Sewa: <?= formatRupiah($mobil['harga_per_hari']); ?> / Hari</p>
                    </div>
                </div>

                <!-- Form Input -->
                <form action="" method="POST" id="sewaForm">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="tgl_sewa" class="form-label text-light">Tanggal Sewa</label>
                            <input type="date" name="tgl_sewa" id="tgl_sewa" class="form-control glass-input" min="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="tgl_kembali" class="form-label text-light">Tanggal Pengembalian</label>
                            <input type="date" name="tgl_kembali" id="tgl_kembali" class="form-control glass-input" min="<?= date('Y-m-d', strtotime('+1 day')); ?>" required>
                        </div>
                    </div>

                    <!-- Panel Kalkulator Biaya Otomatis -->
                    <div class="card bg-dark bg-opacity-50 border-secondary p-3 mb-4">
                        <h6 class="text-white luxury-font mb-2"><i class="fas fa-calculator text-warning me-2"></i>Rincian Biaya Sewa</h6>
                        <hr class="border-secondary my-2">
                        <div class="d-flex justify-content-between text-muted small mb-2">
                            <span>Durasi Sewa:</span>
                            <strong class="text-light" id="durasiText">0 Hari</strong>
                        </div>
                        <div class="d-flex justify-content-between text-muted small mb-2">
                            <span>Tarif / Hari:</span>
                            <strong class="text-light"><?= formatRupiah($mobil['harga_per_hari']); ?></strong>
                        </div>
                        <hr class="border-secondary my-2">
                        <div class="d-flex justify-content-between text-light">
                            <span class="fw-bold">Estimasi Total Biaya:</span>
                            <span class="text-warning fw-bold h5 mb-0" id="totalText">Rp 0</span>
                        </div>
                    </div>

                    <!-- Tombol Konfirmasi -->
                    <button type="submit" class="btn btn-gold btn-lg w-100 py-2" id="submitBtn">
                        Kirim Pemesanan <i class="fas fa-paper-plane ms-2"></i>
                    </button>
                </form>

            </div>
        </div>

    </div>
</div>

<!-- Script Kalkulator Real-time JavaScript -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const tglSewaInput = document.getElementById("tgl_sewa");
    const tglKembaliInput = document.getElementById("tgl_kembali");
    const durasiText = document.getElementById("durasiText");
    const totalText = document.getElementById("totalText");
    const submitBtn = document.getElementById("submitBtn");
    
    // Ambil harga sewa per hari dari database php
    const hargaPerHari = <?= floatval($mobil['harga_per_hari']); ?>;

    function hitungTotal() {
        const tglSewaVal = tglSewaInput.value;
        const tglKembaliVal = tglKembaliInput.value;

        if (tglSewaVal && tglKembaliVal) {
            const sewaDate = new Date(tglSewaVal);
            const kembaliDate = new Date(tglKembaliVal);
            
            // Hitung selisih milidetik dan bagi ke hari
            const selisihWaktu = kembaliDate.getTime() - sewaDate.getTime();
            const jumlahHari = Math.ceil(selisihWaktu / (1000 * 3600 * 24));
            
            if (jumlahHari > 0) {
                // Tanggal valid
                durasiText.innerText = jumlahHari + " Hari";
                
                const totalBiaya = jumlahHari * hargaPerHari;
                totalText.innerText = "Rp " + new Intl.NumberFormat('id-ID').format(totalBiaya);
                
                // Aktifkan tombol submit
                submitBtn.disabled = false;
            } else {
                // Tanggal invalid
                durasiText.innerText = "Error (Tanggal salah)";
                totalText.innerText = "Rp 0";
                
                // Nonaktifkan tombol submit
                submitBtn.disabled = true;
            }
        } else {
            durasiText.innerText = "0 Hari";
            totalText.innerText = "Rp 0";
        }
    }

    // Pasang Event Listener saat input diubah
    tglSewaInput.addEventListener("change", hitungTotal);
    tglKembaliInput.addEventListener("change", hitungTotal);
});
</script>

<?php 
// Impor footer
require_once 'footer.php'; 
?>
