<?php
// Hubungkan koneksi database & session
require_once '../config/koneksi.php';

// Memeriksa autentikasi session admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Akses ditolak. Halaman ini hanya untuk Administrator.");
}

// Inisialisasi variabel filter dari URL
$filter_tipe = isset($_GET['filter_tipe']) ? $_GET['filter_tipe'] : 'semua';
$val_hari = isset($_GET['val_hari']) ? $_GET['val_hari'] : date('Y-m-d');
$val_bulan = isset($_GET['val_bulan']) ? intval($_GET['val_bulan']) : intval(date('m'));
$val_tahun = isset($_GET['val_tahun']) ? intval($_GET['val_tahun']) : intval(date('Y'));

// Membangun query pencarian data
$query = "SELECT pay.id AS pembayaran_id, pay.tgl_bayar, pay.jumlah, 
                 p.id AS sewa_id, p.tgl_sewa, p.tgl_kembali, 
                 m.nama AS mobil_nama, u.nama AS user_nama 
          FROM pembayaran pay
          JOIN penyewaan p ON pay.penyewaan_id = p.id
          JOIN mobil m ON p.mobil_id = m.id
          JOIN users u ON p.user_id = u.id
          WHERE pay.status_pembayaran = 'lunas'";

$params = [];
$types = "";
$label_periode = "Semua Periode";

if ($filter_tipe === 'harian') {
    $query .= " AND DATE(pay.tgl_bayar) = ?";
    $params[] = $val_hari;
    $types .= "s";
    $label_periode = "Harian: " . date('d-m-Y', strtotime($val_hari));
} elseif ($filter_tipe === 'bulanan') {
    $query .= " AND MONTH(pay.tgl_bayar) = ? AND YEAR(pay.tgl_bayar) = ?";
    $params[] = $val_bulan;
    $params[] = $val_tahun;
    $types .= "ii";
    
    $bulan_list = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $label_periode = "Bulanan: " . $bulan_list[$val_bulan] . " " . $val_tahun;
} elseif ($filter_tipe === 'tahunan') {
    $query .= " AND YEAR(pay.tgl_bayar) = ?";
    $params[] = $val_tahun;
    $types .= "i";
    $label_periode = "Tahunan: " . $val_tahun;
}

$query .= " ORDER BY pay.tgl_bayar ASC";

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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Pendapatan Rental - <?= $label_periode; ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #ffffff;
            color: #000000;
            font-family: 'Times New Roman', Times, serif;
            font-size: 12pt;
        }
        .header-laporan {
            border-bottom: 3px double #000000;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .table-print th {
            background-color: #f2f2f2 !important;
            border-color: #000000 !important;
            color: #000000 !important;
        }
        .table-print td {
            border-color: #000000 !important;
        }
        .signature-section {
            margin-top: 50px;
            display: flex;
            justify-content: flex-end;
        }
        .signature-box {
            text-align: center;
            width: 250px;
        }
        @media print {
            .no-print {
                display: none;
            }
            body {
                padding: 0;
                margin: 0;
            }
        }
    </style>
</head>
<body>

    <!-- Tombol Cetak Manual (Hanya Tampil di Browser, Tidak Ikut Terprint) -->
    <div class="container my-3 no-print text-end">
        <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Cetak Dokumen</button>
        <button onclick="window.close()" class="btn btn-secondary btn-sm"> Tutup Halaman</button>
        <hr>
    </div>

    <!-- Dokumen Cetak Laporan -->
    <div class="container py-4">
        
        <!-- Kop Surat Laporan -->
        <div class="header-laporan text-center">
            <h2 class="fw-bold mb-1">LUXURY CAR RENTAL</h2>
            <p class="mb-0 small">Sewa Mobil Premium & Sport | Jl. Sudirman No. 45, Jakarta</p>
            <p class="mb-0 small">Email: info@luxuryrental.com | Telp: +62 812-3456-7890</p>
        </div>

        <!-- Judul Laporan -->
        <div class="text-center mb-4">
            <h4 class="fw-bold text-uppercase mb-1">LAPORAN REKAPITULASI PENDAPATAN RENTAL</h4>
            <p class="text-muted">Periode: <strong><?= $label_periode; ?></strong></p>
        </div>

        <!-- Rincian Parameter Ekspor -->
        <div class="row small mb-3">
            <div class="col-6">
                Tanggal Cetak: <?= date('d-m-Y H:i'); ?> WIB<br>
                Dicetak Oleh: <?= escape($_SESSION['nama']); ?>
            </div>
            <div class="col-6 text-end">
                Status Pembayaran: <strong>Lunas (Terkonfirmasi)</strong>
            </div>
        </div>

        <!-- Tabel Rekap Data -->
        <table class="table table-bordered table-print align-middle">
            <thead>
                <tr class="text-center">
                    <th>No</th>
                    <th>No Transaksi</th>
                    <th>Nama Pelanggan</th>
                    <th>Unit Mobil Luxury</th>
                    <th>Tanggal Bayar</th>
                    <th>Durasi Sewa</th>
                    <th>Pendapatan (Rp)</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if (!empty($laporan_data)):
                    $no = 1;
                    foreach ($laporan_data as $row):
                        // Hitung selisih hari
                        $sewa_date = new DateTime($row['tgl_sewa']);
                        $kembali_date = new DateTime($row['tgl_kembali']);
                        $durasi = $sewa_date->diff($kembali_date)->days;
                ?>
                        <tr>
                            <td class="text-center"><?= $no++; ?></td>
                            <td class="text-center">#TR-<?= $row['sewa_id']; ?></td>
                            <td><?= escape($row['user_nama']); ?></td>
                            <td><?= escape($row['mobil_nama']); ?></td>
                            <td class="text-center"><?= date('d-m-Y H:i', strtotime($row['tgl_bayar'])); ?></td>
                            <td class="text-center"><?= $durasi; ?> Hari</td>
                            <td class="text-end fw-bold">Rp <?= number_format($row['jumlah'], 0, ',', '.'); ?></td>
                        </tr>
                <?php 
                    endforeach;
                else: 
                ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada transaksi pendapatan lunas pada periode ini.</td>
                    </tr>
                <?php endif; ?>
                <!-- Baris Total Penjumlahan -->
                <tr class="table-secondary fw-bold">
                    <td colspan="6" class="text-end">TOTAL PENDAPATAN KESELURUHAN:</td>
                    <td class="text-end text-success">Rp <?= number_format($total_pendapatan, 0, ',', '.'); ?></td>
                </tr>
            </tbody>
        </table>

        <!-- Tanda Tangan Laporan -->
        <div class="signature-section">
            <div class="signature-box">
                <p>Jakarta, <?= date('d F Y'); ?></p>
                <p class="mb-5">Mengetahui, <br><strong>Direktur Utama</strong></p>
                <br>
                <p class="mt-4 border-top border-dark d-inline-block px-4">Administrator Luxury Rental</p>
            </div>
        </div>

    </div>

    <!-- Script auto-trigger print dialog saat halaman termuat penuh -->
    <script>
        window.onload = function() {
            // Memberi jeda 500ms agar rendering tabel bootstrap selesai sebelum dialog print muncul
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
