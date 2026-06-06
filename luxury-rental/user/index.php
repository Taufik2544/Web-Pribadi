<?php
// Impor file header (meliputi session check & koneksi database)
require_once 'header.php';

// Ambil seluruh data mobil dari database
$query = "SELECT * FROM mobil ORDER BY status ASC, nama ASC";
$result = $koneksi->query($query);

// Konversi data mobil ke array untuk koordinat GPS di Leaflet.js
$mobil_data = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $mobil_data[] = $row;
    }
}
?>

<div class="row mb-5">
    <div class="col-12">
        <h2 class="luxury-font text-white mb-2">Katalog Mobil Luxury & Pelacakan Peta</h2>
        <p class="text-muted">Peta interaktif di bawah menampilkan lokasi GPS real-time mobil. Silakan klik penanda peta untuk melihat info cepat atau pilih dari daftar mobil di bawah.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
</div>

<!-- Section Peta Interaktif Pelacakan Real-time -->
<div class="row mb-5">
    <div class="col-12">
        <div class="card glass-card p-3">
            <h5 class="luxury-font text-white mb-3"><i class="fas fa-map-marked-alt text-warning me-2"></i>Peta Lokasi Real-time Seluruh Unit</h5>
            <!-- Div Container untuk Leaflet Map -->
            <div id="carsMap" class="map-container"></div>
        </div>
    </div>
</div>

<!-- Section Daftar Mobil -->
<div class="row g-4 mb-5">
    <div class="col-12">
        <h3 class="luxury-font text-white mb-4"><i class="fas fa-list text-warning me-2"></i>Daftar Armada Unit</h3>
    </div>
    
    <?php 
    if (!empty($mobil_data)):
        foreach ($mobil_data as $mobil):
            // Setup Unsplash fallback untuk gambar dummy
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
            <div class="col-md-6 col-lg-4">
                <div class="card glass-card h-100 overflow-hidden">
                    <div class="position-relative" style="height: 200px; overflow: hidden;">
                        <img src="<?= $img_src; ?>" class="w-100 h-100 object-fit-cover" alt="<?= escape($mobil['nama']); ?>">
                        <span class="position-absolute top-0 end-0 m-3 badge <?= $mobil['status'] === 'tersedia' ? 'badge-available' : 'badge-rented'; ?> px-3 py-1 fs-7">
                            <?= ucfirst($mobil['status']); ?>
                        </span>
                    </div>
                    
                    <div class="card-body p-4 d-flex flex-column">
                        <span class="text-warning text-uppercase small"><?= escape($mobil['brand']); ?></span>
                        <h4 class="card-title text-white luxury-font my-2"><?= escape($mobil['nama']); ?></h4>
                        
                        <div class="row text-muted small my-3">
                            <div class="col-6 mb-2">
                                <i class="fas fa-calendar-alt text-warning me-1"></i> Tahun: <?= escape($mobil['tahun']); ?>
                            </div>
                            <div class="col-6 mb-2">
                                <i class="fas fa-satellite text-warning me-1"></i> GPS Status: Aktif
                            </div>
                            <div class="col-12 mt-1">
                                <i class="fas fa-compass text-warning me-1"></i> Koordinat: <span class="text-light small"><?= escape($mobil['latitude']); ?>, <?= escape($mobil['longitude']); ?></span>
                            </div>
                        </div>
                        
                        <div class="mt-auto border-top border-secondary pt-3 d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-0 small">Harga Sewa / Hari</p>
                                <h5 class="text-warning mb-0 font-weight-bold"><?= formatRupiah($mobil['harga_per_hari']); ?></h5>
                            </div>
                            <a href="detail.php?id=<?= $mobil['id']; ?>" class="btn btn-outline-gold btn-sm px-3">
                                Detail & Sewa <i class="fas fa-chevron-right ms-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
    <?php 
        endforeach;
    else: 
    ?>
        <div class="col-12 text-center my-5">
            <div class="card glass-card p-5">
                <i class="fas fa-car-crash text-warning display-4 mb-3"></i>
                <p class="text-muted">Tidak ada unit mobil luxury yang tersedia.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Script Leaflet.js Setup -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    // 1. Inisialisasi peta berpusat di Jakarta (koordinat pusat rata-rata mobil)
    const map = L.map('carsMap').setView([-6.180, 106.830], 12);
    
    // 2. Gunakan layer peta OpenStreetMap
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // 3. Menyiapkan data mobil dari PHP ke Array JavaScript
    const mobilList = <?= json_encode($mobil_data); ?>;
    
    // Simpan semua marker dalam bounds agar peta bisa menyesuaikan otomatis
    const bounds = [];

    // 4. Melakukan perulangan untuk membuat marker
    mobilList.forEach(function(mobil) {
        const lat = parseFloat(mobil.latitude);
        const lng = parseFloat(mobil.longitude);
        
        if (!isNaN(lat) && !isNaN(lng)) {
            // Tentukan ikon berdasarkan status mobil (tersedia = hijau, disewa = merah)
            const color = (mobil.status === 'tersedia') ? 'green' : 'red';
            const statusLabel = (mobil.status === 'tersedia') ? 'Tersedia' : 'Disewa';
            
            // Custom marker menggunakan HTML/CSS bergaya lingkaran neon
            const customIcon = L.divIcon({
                className: 'custom-marker',
                html: `<div style="background-color: ${color}; width: 14px; height: 14px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 8px ${color};"></div>`,
                iconSize: [14, 14],
                iconAnchor: [7, 7]
            });

            // Format PopUp konten peta
            const popupContent = `
                <div style="font-family: 'Inter', sans-serif; color: #111827; min-width: 180px;">
                    <strong style="font-size: 14px; display:block; margin-bottom: 4px;">${mobil.nama}</strong>
                    <span style="font-size: 11px; color: #6b7280; display:block; margin-bottom: 2px;">Tahun: ${mobil.tahun}</span>
                    <span style="font-size: 12px; color: #b8962e; font-weight: bold; display:block; margin-bottom: 8px;">Rp ${new Intl.NumberFormat('id-ID').format(mobil.harga_per_hari)} / Hari</span>
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 5px;">
                        <span style="font-size: 11px; background: ${(mobil.status === 'tersedia') ? '#d1fae5' : '#fee2e2'}; color: ${(mobil.status === 'tersedia') ? '#065f46' : '#991b1b'}; padding: 2px 8px; border-radius: 4px;">${statusLabel}</span>
                        <a href="detail.php?id=${mobil.id}" style="font-size: 11px; color: #2563eb; text-decoration: none; font-weight: bold;">Detail &raquo;</a>
                    </div>
                </div>
            `;

            // Tambahkan marker ke peta
            const marker = L.marker([lat, lng], {icon: customIcon})
                .bindPopup(popupContent)
                .addTo(map);
                
            bounds.push([lat, lng]);
        }
    });

    // 5. Fit map bounds agar semua unit termuat di layar jika ada data
    if (bounds.length > 0) {
        map.fitBounds(bounds, { padding: [50, 50] });
    }
});
</script>

<?php 
// Impor file footer
require_once 'footer.php'; 
?>
