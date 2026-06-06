<?php
// Impor header admin (melakukan pengecekan session & koneksi database)
require_once 'header.php';

// 1. HITUNG STATISTIK UTAMA (KPI)
// A. Total Mobil
$res_mobil = $koneksi->query("SELECT COUNT(*) as total FROM mobil");
$total_mobil = $res_mobil ? $res_mobil->fetch_assoc()['total'] : 0;

// B. Total Pelanggan
$res_user = $koneksi->query("SELECT COUNT(*) as total FROM users WHERE role = 'pelanggan'");
$total_pelanggan = $res_user ? $res_user->fetch_assoc()['total'] : 0;

// C. Total Transaksi
$res_transaksi = $koneksi->query("SELECT COUNT(*) as total FROM penyewaan");
$total_transaksi = $res_transaksi ? $res_transaksi->fetch_assoc()['total'] : 0;

// D. Total Pendapatan Realisasi (Pembayaran Lunas)
$res_pendapatan = $koneksi->query("SELECT SUM(jumlah) as total FROM pembayaran WHERE status_pembayaran = 'lunas'");
$total_pendapatan = $res_pendapatan ? $res_pendapatan->fetch_assoc()['total'] : 0;
if (empty($total_pendapatan)) $total_pendapatan = 0;
// 2. QUERY GRAFIK 1: BAR CHART (Mobil yang paling sering disewa)
$query_bar = "SELECT m.nama, COUNT(p.id) AS total_sewa 
              FROM penyewaan p 
              JOIN mobil m ON p.mobil_id = m.id 
              GROUP BY p.mobil_id 
              ORDER BY total_sewa DESC 
              LIMIT 5";
$res_bar = $koneksi->query($query_bar);
$bar_labels = [];
$bar_data = [];
if ($res_bar) {
    while ($row = $res_bar->fetch_assoc()) {
        $bar_labels[] = $row['nama'];
        $bar_data[] = intval($row['total_sewa']);
    }
}

// 3. QUERY GRAFIK 2: PIE CHART (Persentase Status Mobil)
$query_pie = "SELECT status, COUNT(*) AS jumlah FROM mobil GROUP BY status";
$res_pie = $koneksi->query($query_pie);
$pie_labels = ['tersedia', 'disewa'];
$pie_data = [0, 0]; // Index 0: Tersedia, Index 1: Disewa
if ($res_pie) {
    while ($row = $res_pie->fetch_assoc()) {
        if ($row['status'] === 'tersedia') $pie_data[0] = intval($row['jumlah']);
        elseif ($row['status'] === 'disewa') $pie_data[1] = intval($row['jumlah']);
    }
}

// 4. QUERY GRAFIK 3: LINE CHART (Tren Pendapatan Bulanan Tahun Berjalan)
$tahun_sekarang = date('Y');
$query_line = "SELECT MONTH(tgl_bayar) AS bulan, SUM(jumlah) AS total_bulan 
               FROM pembayaran 
               WHERE status_pembayaran = 'lunas' AND YEAR(tgl_bayar) = ?
               GROUP BY MONTH(tgl_bayar)";
$stmt_line = $koneksi->prepare($query_line);
$stmt_line->bind_param("i", $tahun_sekarang);
$stmt_line->execute();
$res_line = $stmt_line->get_result();

// Inisialisasi data 12 bulan
$bulanan_data = array_fill(1, 12, 0);
if ($res_line) {
    while ($row = $res_line->fetch_assoc()) {
        $bulanan_data[intval($row['bulan'])] = floatval($row['total_bulan']);
    }
}
$stmt_line->close();

$line_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$line_data = array_values($bulanan_data);
?>

<div class="row mb-5">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2">Dashboard Administrator</h2>
        <p class="text-muted">Ikhtisar metrik bisnis, statistik armada, dan tren finansial real-time.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<!-- SECTION KARTU STATISTIK (KPI CARDS) -->
<div class="row g-4 mb-5">
    <!-- Card Total Mobil -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card glass-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted text-uppercase small mb-2">Total Mobil</h6>
                    <h3 class="text-white mb-0 fw-bold"><?= number_format($total_mobil); ?></h3>
                </div>
                <div class="fs-1 text-warning bg-warning bg-opacity-10 rounded-3 p-2 px-3">
                    <i class="fas fa-car"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Total Pelanggan -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card glass-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted text-uppercase small mb-2">Total Pelanggan</h6>
                    <h3 class="text-white mb-0 fw-bold"><?= number_format($total_pelanggan); ?></h3>
                </div>
                <div class="fs-1 text-info bg-info bg-opacity-10 rounded-3 p-2 px-3">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Total Transaksi -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card glass-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted text-uppercase small mb-2">Total Transaksi</h6>
                    <h3 class="text-white mb-0 fw-bold"><?= number_format($total_transaksi); ?></h3>
                </div>
                <div class="fs-1 text-success bg-success bg-opacity-10 rounded-3 p-2 px-3">
                    <i class="fas fa-handshake"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Total Pendapatan -->
    <div class="col-sm-6 col-lg-3">
        <div class="stat-card glass-card">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-muted text-uppercase small mb-2">Pendapatan Lunas</h6>
                    <h3 class="text-warning mb-0 fw-bold" style="font-size: 1.35rem;"><?= formatRupiah($total_pendapatan); ?></h3>
                </div>
                <div class="fs-1 text-warning bg-warning bg-opacity-10 rounded-3 p-2 px-3">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SECTION GRAFIK VISUALISASI CHART.JS -->
<div class="row g-4 mb-5">
    <!-- Bar Chart (Mobil Terlaris) -->
    <div class="col-lg-7">
        <div class="card glass-card p-4">
            <h5 class="luxury-font text-white mb-4"><i class="fas fa-chart-bar text-warning me-2"></i>Mobil Terlaris (Frekuensi Sewa)</h5>
            <div style="height: 300px;">
                <canvas id="barChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Pie Chart (Status Ketersediaan Armada) -->
    <div class="col-lg-5">
        <div class="card glass-card p-4">
            <h5 class="luxury-font text-white mb-4"><i class="fas fa-chart-pie text-warning me-2"></i>Status Unit Mobil</h5>
            <div style="height: 300px; display: flex; justify-content: center; align-items: center;">
                <canvas id="pieChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Line Chart (Tren Pendapatan Bulanan) -->
    <div class="col-12">
        <div class="card glass-card p-4">
            <h5 class="luxury-font text-white mb-4"><i class="fas fa-chart-line text-warning me-2"></i>Tren Pendapatan Per Bulan (Tahun <?= $tahun_sekarang; ?>)</h5>
            <div style="height: 350px;">
                <canvas id="lineChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- SCRIPTS INISIALISASI CHART.JS -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Pengaturan Gaya Global Chart.js agar ramah tema Gelap
    Chart.defaults.color = '#9ca3af';
    Chart.defaults.borderColor = 'rgba(255, 255, 255, 0.08)';
    
    // 1. INISIALISASI BAR CHART (Mobil Terlaris)
    const ctxBar = document.getElementById('barChart').getContext('2d');
    new Chart(ctxBar, {
        type: 'bar',
        data: {
            labels: <?= json_encode($bar_labels); ?>,
            datasets: [{
                label: 'Jumlah Transaksi Sewa',
                data: <?= json_encode($bar_data); ?>,
                backgroundColor: 'rgba(212, 175, 55, 0.65)',
                borderColor: 'rgba(212, 175, 55, 1)',
                borderWidth: 1.5,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1 }
                }
            }
        }
    });

    // 2. INISIALISASI PIE CHART (Status Mobil)
    const ctxPie = document.getElementById('pieChart').getContext('2d');
    new Chart(ctxPie, {
        type: 'pie',
        data: {
            labels: ['Tersedia', 'Disewa'],
            datasets: [{
                data: <?= json_encode($pie_data); ?>,
                backgroundColor: [
                    'rgba(16, 185, 129, 0.6)',  // Hijau untuk tersedia
                    'rgba(239, 68, 68, 0.6)'   // Merah untuk disewa
                ],
                borderColor: [
                    'rgba(16, 185, 129, 1)',
                    'rgba(239, 68, 68, 1)'
                ],
                borderWidth: 1.5
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 15, padding: 15 }
                }
            }
        }
    });

    // 3. INISIALISASI LINE CHART (Tren Pendapatan Bulanan)
    const ctxLine = document.getElementById('lineChart').getContext('2d');
    // Membuat gradient warna emas mewah untuk line filling
    const gradient = ctxLine.createLinearGradient(0, 0, 0, 300);
    gradient.addColorStop(0, 'rgba(212, 175, 55, 0.35)');
    gradient.addColorStop(1, 'rgba(212, 175, 55, 0)');

    new Chart(ctxLine, {
        type: 'line',
        data: {
            labels: <?= json_encode($line_labels); ?>,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: <?= json_encode($line_data); ?>,
                fill: true,
                backgroundColor: gradient,
                borderColor: 'rgba(212, 175, 55, 1)',
                borderWidth: 3,
                tension: 0.3,
                pointBackgroundColor: 'rgba(212, 175, 55, 1)',
                pointBorderColor: '#ffffff',
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID', { notation: "compact" }).format(value);
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php 
// Impor footer admin
require_once 'footer.php'; 
?>
