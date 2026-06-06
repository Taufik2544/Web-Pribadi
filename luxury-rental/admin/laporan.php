<?php
// Impor header admin
require_once 'header.php';

// Inisialisasi variabel filter
$filter_tipe = isset($_GET['filter_tipe']) ? $_GET['filter_tipe'] : 'semua';
$val_hari = isset($_GET['val_hari']) ? $_GET['val_hari'] : date('Y-m-d');
$val_bulan = isset($_GET['val_bulan']) ? intval($_GET['val_bulan']) : intval(date('m'));
$val_tahun = isset($_GET['val_tahun']) ? intval($_GET['val_tahun']) : intval(date('Y'));

// Membangun query pencarian data berdasarkan filter
$query = "SELECT pay.id AS pembayaran_id, pay.tgl_bayar, pay.jumlah, pay.status_pembayaran, 
                 p.id AS sewa_id, p.tgl_sewa, p.tgl_kembali, 
                 m.nama AS mobil_nama, u.nama AS user_nama 
          FROM pembayaran pay
          JOIN penyewaan p ON pay.penyewaan_id = p.id
          JOIN mobil m ON p.mobil_id = m.id
          JOIN users u ON p.user_id = u.id
          WHERE pay.status_pembayaran = 'lunas'";

$params = [];
$types = "";

if ($filter_tipe === 'harian') {
    $query .= " AND DATE(pay.tgl_bayar) = ?";
    $params[] = $val_hari;
    $types .= "s";
} elseif ($filter_tipe === 'bulanan') {
    $query .= " AND MONTH(pay.tgl_bayar) = ? AND YEAR(pay.tgl_bayar) = ?";
    $params[] = $val_bulan;
    $params[] = $val_tahun;
    $types .= "ii";
} elseif ($filter_tipe === 'tahunan') {
    $query .= " AND YEAR(pay.tgl_bayar) = ?";
    $params[] = $val_tahun;
    $types .= "i";
}

$query .= " ORDER BY pay.tgl_bayar DESC";

// Eksekusi Prepared Statement
$stmt = $koneksi->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$total_pendapatan = 0;
$laporan_data = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $laporan_data[] = $row;
        $total_pendapatan += floatval($row['jumlah']);
    }
}
$stmt->close();
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-file-invoice-dollar text-warning me-2"></i>Laporan Pendapatan Rental</h2>
        <p class="text-muted">Analisis rekapitulasi keuangan pendapatan sewa, filter periode pencatatan, dan cetak dokumen resmi untuk laporan fisik.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<!-- PANEL FILTER LAPORAN -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card glass-card p-4">
            <h5 class="luxury-font text-white mb-3"><i class="fas fa-filter text-warning me-2"></i>Filter Periode Pendapatan</h5>
            <form action="" method="GET" class="row g-3 align-items-end">
                
                <!-- Pilihan Tipe Filter -->
                <div class="col-md-3">
                    <label for="filter_tipe" class="form-label text-light">Jenis Filter</label>
                    <select name="filter_tipe" id="filter_tipe" class="form-select glass-input" onchange="toggleFilterFields()">
                        <option value="semua" <?= $filter_tipe === 'semua' ? 'selected' : ''; ?>>Semua Pendapatan</option>
                        <option value="harian" <?= $filter_tipe === 'harian' ? 'selected' : ''; ?>>Laporan Harian</option>
                        <option value="bulanan" <?= $filter_tipe === 'bulanan' ? 'selected' : ''; ?>>Laporan Bulanan</option>
                        <option value="tahunan" <?= $filter_tipe === 'tahunan' ? 'selected' : ''; ?>>Laporan Tahunan</option>
                    </select>
                </div>

                <!-- Input Tanggal (Harian) -->
                <div class="col-md-4 filter-field" id="field_harian" style="display: none;">
                    <label for="val_hari" class="form-label text-light">Pilih Tanggal</label>
                    <input type="date" name="val_hari" id="val_hari" class="form-control glass-input" value="<?= $val_hari; ?>">
                </div>

                <!-- Input Bulan (Bulanan) -->
                <div class="col-md-3 filter-field" id="field_bulan" style="display: none;">
                    <label for="val_bulan" class="form-label text-light">Pilih Bulan</label>
                    <select name="val_bulan" id="val_bulan" class="form-select glass-input">
                        <?php 
                        $bulan_list = [
                            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                        ];
                        foreach ($bulan_list as $key => $name): 
                        ?>
                            <option value="<?= $key; ?>" <?= $val_bulan === $key ? 'selected' : ''; ?>><?= $name; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Input Tahun (Bulanan & Tahunan) -->
                <div class="col-md-2 filter-field" id="field_tahun" style="display: none;">
                    <label for="val_tahun" class="form-label text-light">Pilih Tahun</label>
                    <input type="number" name="val_tahun" id="val_tahun" class="form-control glass-input" value="<?= $val_tahun; ?>" min="2020" max="2030">
                </div>

                <!-- Tombol Submit & Cetak -->
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-gold w-100">
                        <i class="fas fa-search me-1"></i>Filter
                    </button>
                    
                    <!-- Tombol Cetak PDF yang meneruskan filter URL saat ini -->
                    <a href="cetak_pdf.php?filter_tipe=<?= $filter_tipe; ?>&val_hari=<?= $val_hari; ?>&val_bulan=<?= $val_bulan; ?>&val_tahun=<?= $val_tahun; ?>" 
                       target="_blank" class="btn btn-outline-warning w-100">
                        <i class="fas fa-print me-1"></i>Cetak
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TABEL REKAPITULASI PENDAPATAN -->
<div class="row">
    <div class="col-12 mb-5">
        <div class="card glass-card p-4 overflow-hidden">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="luxury-font text-white mb-0"><i class="fas fa-receipt text-warning me-2"></i>Rincian Pendapatan Terkonfirmasi</h5>
                <div class="text-end">
                    <span class="text-muted small d-block">Jumlah Pendapatan Terfilter</span>
                    <strong class="text-warning h5 fw-bold"><?= formatRupiah($total_pendapatan); ?></strong>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0">
                    <thead>
                        <tr>
                            <th>No Bukti</th>
                            <th>Tanggal Pembayaran</th>
                            <th>Pelanggan</th>
                            <th>Unit Mobil</th>
                            <th>Masa Sewa</th>
                            <th class="text-end">Jumlah Masuk</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if (!empty($laporan_data)):
                            foreach ($laporan_data as $data):
                        ?>
                                <tr>
                                    <td><strong>#PAY-<?= $data['pembayaran_id']; ?></strong></td>
                                    <td><?= date('d-m-Y H:i', strtotime($data['tgl_bayar'])); ?> WIB</td>
                                    <td><?= escape($data['user_nama']); ?></td>
                                    <td><strong><?= escape($data['mobil_nama']); ?></strong></td>
                                    <td>
                                        <span class="small text-muted"><?= date('d/m/y', strtotime($data['tgl_sewa'])); ?> s/d <?= date('d/m/y', strtotime($data['tgl_kembali'])); ?></span>
                                    </td>
                                    <td class="text-end text-success fw-bold"><?= formatRupiah($data['jumlah']); ?></td>
                                </tr>
                        <?php 
                            endforeach;
                        else: 
                        ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="fas fa-search-minus display-6 mb-2"></i>
                                    <p class="mb-0">Tidak ada data transaksi pendapatan lunas pada periode ini.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Script Toggle Visibility Input Filter -->
<script>
function toggleFilterFields() {
    const tipe = document.getElementById("filter_tipe").value;
    
    // Sembunyikan semua field filter terlebih dahulu
    document.getElementById("field_harian").style.display = "none";
    document.getElementById("field_bulan").style.display = "none";
    document.getElementById("field_tahun").style.display = "none";

    // Tampilkan field yang sesuai tipe
    if (tipe === "harian") {
        document.getElementById("field_harian").style.display = "block";
    } else if (tipe === "bulanan") {
        document.getElementById("field_bulan").style.display = "block";
        document.getElementById("field_tahun").style.display = "block";
    } else if (tipe === "tahunan") {
        document.getElementById("field_tahun").style.display = "block";
    }
}

// Jalankan fungsi saat halaman dimuat pertama kali agar input sinkron
document.addEventListener("DOMContentLoaded", toggleFilterFields);
</script>

<?php 
// Impor footer admin
require_once 'footer.php'; 
?>
