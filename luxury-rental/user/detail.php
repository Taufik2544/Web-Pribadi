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
    echo "<div class='alert alert-danger glass-card text-center text-white my-5'>Mobil tidak ditemukan. <br><a href='index.php' class='btn btn-gold btn-sm mt-3'>Kembali ke Katalog</a></div>";
    require_once 'footer.php';
    exit;
}

$mobil = $result->fetch_assoc();
$stmt->close();

// Fallback images
$fallback_images = [
    'BMW M4 Competition' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&q=80&w=600',
    'Rolls-Royce Phantom' => 'https://images.unsplash.com/photo-1632245889027-e406faaa19cc?auto=format&fit=crop&q=80&w=600',
    'Ferrari 458 Italia' => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&q=80&w=600',
    'Aston Martin Vantage' => 'https://images.unsplash.com/photo-1606016159991-dfe4f974be5c?auto=format&fit=crop&q=80&w=600',
    'Lamborghini Urus' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&q=80&w=600'
];

$img_src = '';
if (!empty($mobil['gambar']) && file_exists('../uploads/' . $mobil['gambar'])) {
    $img_src = '../uploads/' . $mobil['gambar'];
} else {
    $img_src = isset($fallback_images[$mobil['nama']]) ? $fallback_images[$mobil['nama']] : 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&q=80&w=600';
}
?>

<div class="row mb-4">
    <div class="col-12">
        <a href="index.php" class="btn btn-outline-light btn-sm"><i class="fas fa-arrow-left me-2"></i>Kembali ke Katalog</a>
    </div>
</div>

<div class="row g-4">
    <!-- Kolom Kiri: Detail Deskripsi Mobil -->
    <div class="col-lg-6">
        <div class="card glass-card overflow-hidden mb-4">
            <div style="height: 350px; overflow: hidden;">
                <img src="<?= $img_src; ?>" class="w-100 h-100 object-fit-cover" alt="<?= escape($mobil['nama']); ?>">
            </div>
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-warning text-uppercase fw-bold"><?= escape($mobil['brand']); ?></span>
                    <span class="badge <?= $mobil['status'] === 'tersedia' ? 'badge-available' : 'badge-rented'; ?> px-3 py-2 fs-6">
                        <i class="fas <?= $mobil['status'] === 'tersedia' ? 'fa-check-circle' : 'fa-times-circle'; ?> me-1"></i>
                        <?= ucfirst($mobil['status']); ?>
                    </span>
                </div>
                <h2 class="luxury-font text-white mb-3"><?= escape($mobil['nama']); ?></h2>
                
                <div class="row text-light bg-secondary bg-opacity-25 rounded p-3 mb-4 g-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Tahun Kendaraan</small>
                        <strong style="font-size: 1.1rem;"><i class="fas fa-calendar-alt text-warning me-2"></i><?= escape($mobil['tahun']); ?></strong>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Harga Sewa per Hari</small>
                        <strong class="text-warning" style="font-size: 1.15rem;"><i class="fas fa-tags me-2"></i><?= formatRupiah($mobil['harga_per_hari']); ?></strong>
                    </div>
                </div>

                <h5 class="luxury-font text-white mb-3"><i class="fas fa-info-circle text-warning me-2"></i>Spesifikasi Utama</h5>
                <ul class="list-group list-group-flush bg-transparent text-light border-0">
                    <li class="list-group-item bg-transparent text-light border-secondary px-0 py-2 d-flex justify-content-between">
                        <span><i class="fas fa-cog text-warning me-2"></i>Transmisi</span>
                        <strong>Automatic (A/T)</strong>
                    </li>
                    <li class="list-group-item bg-transparent text-light border-secondary px-0 py-2 d-flex justify-content-between">
                        <span><i class="fas fa-gas-pump text-warning me-2"></i>Bahan Bakar</span>
                        <strong>Pertamax Turbo / Premium Gasoline</strong>
                    </li>
                    <li class="list-group-item bg-transparent text-light border-secondary px-0 py-2 d-flex justify-content-between">
                        <span><i class="fas fa-users text-warning me-2"></i>Kapasitas</span>
                        <strong>2 - 5 Penumpang</strong>
                    </li>
                    <li class="list-group-item bg-transparent text-light border-0 px-0 py-2 d-flex justify-content-between">
                        <span><i class="fas fa-satellite-dish text-warning me-2"></i>Pelacak GPS Aktif</span>
                        <strong class="text-success">Ya (Real-time Terhubung)</strong>
                    </li>
                </ul>

                <div class="mt-4">
                    <?php if ($mobil['status'] === 'tersedia'): ?>
                        <a href="sewa.php?id=<?= $mobil['id']; ?>" class="btn btn-gold btn-lg w-100 py-3 font-weight-bold">
                            <i class="fas fa-key me-2"></i>Sewa Sekarang
                        </a>
                    <?php else: ?>
                        <button class="btn btn-secondary btn-lg w-100 py-3" disabled>
                            <i class="fas fa-times me-2"></i>Mobil Sedang Disewa
                        </button>
                        <p class="text-danger small text-center mt-2 mb-0"><i class="fas fa-info-circle me-1"></i>Maaf, mobil ini sedang tidak tersedia untuk saat ini.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Kolom Kanan: Peta Pelacakan GPS Leaflet.js -->
    <div class="col-lg-6">
        <div class="card glass-card p-4 h-100 d-flex flex-column">
            <h4 class="luxury-font text-white mb-2"><i class="fas fa-map-marked-alt text-warning me-2"></i>Lokasi GPS Real-time Mobil</h4>
            <p class="text-muted small">Peta di bawah ini mendeteksi posisi koordinat lintang (Latitude) dan bujur (Longitude) mobil luxury ini secara langsung.</p>
            
            <div class="alert alert-secondary bg-dark bg-opacity-50 border-secondary text-light small py-2 mb-3">
                <i class="fas fa-info-circle text-warning me-2"></i>Koordinat Saat Ini: <strong><?= escape($mobil['latitude']); ?>, <?= escape($mobil['longitude']); ?></strong>
            </div>
            
            <!-- Div Peta Leaflet -->
            <div id="singleCarMap" class="map-container flex-grow-1" style="min-height: 350px;"></div>
        </div>
    </div>
</div>

<!-- Script Leaflet Setup untuk detail mobil tunggal -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const lat = parseFloat("<?= $mobil['latitude']; ?>");
    const lng = parseFloat("<?= $mobil['longitude']; ?>");
    const carName = "<?= escape($mobil['nama']); ?>";
    const carStatus = "<?= $mobil['status']; ?>";

    if (!isNaN(lat) && !isNaN(lng)) {
        // 1. Inisialisasi peta berpusat pada koordinat mobil
        const map = L.map('singleCarMap').setView([lat, lng], 15);
        
        // 2. Gunakan OpenStreetMap layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(map);

        // 3. custom marker
        const markerColor = (carStatus === 'tersedia') ? 'green' : 'red';
        const customIcon = L.divIcon({
            className: 'custom-marker-single',
            html: `<div style="background-color: ${markerColor}; width: 18px; height: 18px; border-radius: 50%; border: 3px solid white; box-shadow: 0 0 12px ${markerColor};"></div>`,
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });

        // 4. Buat marker dengan Popup
        L.marker([lat, lng], {icon: customIcon})
            .bindPopup(`
                <div style="font-family: 'Inter', sans-serif; color: #111827;">
                    <strong style="font-size: 13px;">Unit: ${carName}</strong><br>
                    <span style="font-size: 11px; color: #6b7280;">GPS: ${lat.toFixed(5)}, ${lng.toFixed(5)}</span>
                </div>
            `)
            .addTo(map)
            .openPopup();
    }
});
</script>

<?php 
// Impor footer
require_once 'footer.php'; 
?>
