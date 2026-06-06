<?php
// Impor header admin
require_once 'header.php';

$error = '';
$success = '';

// Folder target upload gambar
$target_dir = "../uploads/";
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// 1. PROSES TAMBAH MOBIL
if (isset($_POST['action']) && $_POST['action'] === 'tambah') {
    $nama = trim($_POST['nama']);
    $brand = trim($_POST['brand']);
    $tahun = intval($_POST['tahun']);
    $harga = floatval($_POST['harga']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $status = $_POST['status'];

    if (!empty($nama) && !empty($brand) && $tahun > 0 && $harga > 0) {
        $gambar_name = '';
        
        // Handle Upload Gambar
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $file_name = $_FILES['gambar']['name'];
            $file_tmp = $_FILES['gambar']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_ext = ['jpg', 'jpeg', 'png'];
            if (in_array($file_ext, $allowed_ext)) {
                $gambar_name = "mobil_" . time() . "." . $file_ext;
                move_uploaded_file($file_tmp, $target_dir . $gambar_name);
            } else {
                $error = "Format file gambar tidak valid. Gunakan JPG, JPEG, atau PNG.";
            }
        }

        if (empty($error)) {
            // Memulai transaksi
            $koneksi->begin_transaction();
            try {
                // Insert ke tabel mobil
                $stmt = $koneksi->prepare("INSERT INTO mobil (nama, brand, tahun, harga_per_hari, status, gambar, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("ssisssdd", $nama, $brand, $tahun, $harga, $status, $gambar_name, $latitude, $longitude);
                $stmt->execute();
                
                $mobil_id = $koneksi->insert_id;
                $stmt->close();

                // Insert ke tabel gps_tracking
                $stmt_gps = $koneksi->prepare("INSERT INTO gps_tracking (mobil_id, latitude, longitude) VALUES (?, ?, ?)");
                $stmt_gps->bind_param("idd", $mobil_id, $latitude, $longitude);
                $stmt_gps->execute();
                $stmt_gps->close();

                $koneksi->commit();
                $success = "Data mobil baru berhasil ditambahkan.";
            } catch (Exception $e) {
                $koneksi->rollback();
                $error = "Gagal menyimpan data mobil: " . $e->getMessage();
            }
        }
    } else {
        $error = "Harap lengkapi semua kolom input data mobil.";
    }
}

// 2. PROSES UPDATE MOBIL (Edit)
if (isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = intval($_POST['id']);
    $nama = trim($_POST['nama']);
    $brand = trim($_POST['brand']);
    $tahun = intval($_POST['tahun']);
    $harga = floatval($_POST['harga']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $status = $_POST['status'];

    if ($id > 0 && !empty($nama) && !empty($brand) && $tahun > 0 && $harga > 0) {
        $gambar_name = '';

        // Ambil info gambar lama
        $stmt_old = $koneksi->prepare("SELECT gambar FROM mobil WHERE id = ?");
        $stmt_old->bind_param("i", $id);
        $stmt_old->execute();
        $res_old = $stmt_old->get_result()->fetch_assoc();
        $gambar_old = $res_old['gambar'];
        $stmt_old->close();

        // Handle Upload Gambar Baru (Opsional)
        if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
            $file_name = $_FILES['gambar']['name'];
            $file_tmp = $_FILES['gambar']['tmp_name'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_ext = ['jpg', 'jpeg', 'png'];
            if (in_array($file_ext, $allowed_ext)) {
                $gambar_name = "mobil_" . time() . "." . $file_ext;
                if (move_uploaded_file($file_tmp, $target_dir . $gambar_name)) {
                    // Hapus gambar lama dari server jika ada
                    if (!empty($gambar_old) && file_exists($target_dir . $gambar_old)) {
                        unlink($target_dir . $gambar_old);
                    }
                }
            } else {
                $error = "Format file gambar tidak valid. Gunakan JPG, JPEG, atau PNG.";
            }
        } else {
            // Jika tidak ada gambar baru yang diunggah, tetap gunakan gambar lama
            $gambar_name = $gambar_old;
        }

        if (empty($error)) {
            $koneksi->begin_transaction();
            try {
                // Update tabel mobil
                $stmt = $koneksi->prepare("UPDATE mobil SET nama = ?, brand = ?, tahun = ?, harga_per_hari = ?, status = ?, gambar = ?, latitude = ?, longitude = ? WHERE id = ?");
                $stmt->bind_param("ssisssddi", $nama, $brand, $tahun, $harga, $status, $gambar_name, $latitude, $longitude, $id);
                $stmt->execute();
                $stmt->close();

                // Catat perubahan koordinat ke riwayat gps_tracking
                $stmt_gps = $koneksi->prepare("INSERT INTO gps_tracking (mobil_id, latitude, longitude) VALUES (?, ?, ?)");
                $stmt_gps->bind_param("idd", $id, $latitude, $longitude);
                $stmt_gps->execute();
                $stmt_gps->close();

                $koneksi->commit();
                $success = "Data mobil berhasil diperbarui.";
            } catch (Exception $e) {
                $koneksi->rollback();
                $error = "Gagal memperbarui data mobil: " . $e->getMessage();
            }
        }
    } else {
        $error = "Harap lengkapi semua kolom input edit mobil.";
    }
}

// 3. PROSES HAPUS MOBIL
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    
    // Ambil info gambar sebelum dihapus dari database
    $stmt_img = $koneksi->prepare("SELECT gambar FROM mobil WHERE id = ?");
    $stmt_img->bind_param("i", $delete_id);
    $stmt_img->execute();
    $res_img = $stmt_img->get_result()->fetch_assoc();
    
    if ($res_img) {
        $gambar_file = $res_img['gambar'];
        
        // Hapus record di database (Cascading delete akan menghapus baris tabel relasi gps_tracking)
        $stmt_del = $koneksi->prepare("DELETE FROM mobil WHERE id = ?");
        $stmt_del->bind_param("i", $delete_id);
        
        if ($stmt_del->execute()) {
            // Hapus fisik gambar di server
            if (!empty($gambar_file) && file_exists($target_dir . $gambar_file)) {
                unlink($target_dir . $gambar_file);
            }
            $success = "Data mobil berhasil dihapus.";
        } else {
            $error = "Gagal menghapus data mobil dari database.";
        }
        $stmt_del->close();
    }
    $stmt_img->close();
}

// Ambil data seluruh mobil untuk ditampilkan ke tabel
$result_mobil = $koneksi->query("SELECT * FROM mobil ORDER BY id DESC");
?>

<div class="row mb-4">
    <div class="col-md-8">
        <h2 class="luxury-font text-white mb-2"><i class="fas fa-car text-warning me-2"></i>Manajemen Armada Mobil</h2>
        <p class="text-muted">Kelola data spesifikasi mobil luxury, edit harga sewa, kelola ketersediaan, serta perbarui titik koordinat GPS real-time.</p>
        <div class="bg-warning mb-4" style="width: 80px; height: 3px;"></div>
    </div>
    <div class="col-md-4 text-md-end">
        <button class="btn btn-gold px-4 py-2" data-bs-toggle="modal" data-bs-target="#addMobilModal">
            <i class="fas fa-plus me-2"></i>Tambah Unit Mobil
        </button>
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

<!-- Tabel CRUD Mobil -->
<div class="row">
    <div class="col-12">
        <div class="card glass-card p-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table table-hover table-luxury align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Gambar</th>
                            <th>Nama & Brand</th>
                            <th>Tahun</th>
                            <th>Harga Sewa / Hari</th>
                            <th>Status</th>
                            <th>Posisi GPS (Lat, Long)</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        if ($result_mobil && $result_mobil->num_rows > 0):
                            $mobil_list = [];
                            while ($row = $result_mobil->fetch_assoc()):
                                $mobil_list[] = $row;
                                // Fallback Unsplash Image
                                $fallback_images = [
                                    'BMW M4 Competition' => 'https://images.unsplash.com/photo-1617814076367-b759c7d7e738?auto=format&fit=crop&q=80&w=150',
                                    'Rolls-Royce Phantom' => 'https://images.unsplash.com/photo-1632245889027-e406faaa19cc?auto=format&fit=crop&q=80&w=150',
                                    'Ferrari 458 Italia' => 'https://images.unsplash.com/photo-1583121274602-3e2820c69888?auto=format&fit=crop&q=80&w=150',
                                    'Aston Martin Vantage' => 'https://images.unsplash.com/photo-1606016159991-dfe4f974be5c?auto=format&fit=crop&q=80&w=150',
                                    'Lamborghini Urus' => 'https://images.unsplash.com/photo-1614162692292-7ac56d7f7f1e?auto=format&fit=crop&q=80&w=150'
                                ];

                                $img_src = '';
                                if (!empty($row['gambar']) && file_exists('../uploads/' . $row['gambar'])) {
                                    $img_src = '../uploads/' . $row['gambar'];
                                } else {
                                    $img_src = isset($fallback_images[$row['nama']]) ? $fallback_images[$row['nama']] : 'https://images.unsplash.com/photo-1549399542-7e3f8b79c341?auto=format&fit=crop&q=80&w=150';
                                }
                        ?>
                                <tr>
                                    <td>
                                        <img src="<?= $img_src; ?>" class="rounded shadow-sm" style="width: 80px; height: 50px; object-fit: cover;" alt="<?= escape($row['nama']); ?>">
                                    </td>
                                    <td>
                                        <strong class="text-light"><?= escape($row['nama']); ?></strong>
                                        <span class="text-muted d-block small"><?= escape($row['brand']); ?></span>
                                    </td>
                                    <td><?= escape($row['tahun']); ?></td>
                                    <td class="text-warning fw-bold"><?= formatRupiah($row['harga_per_hari']); ?></td>
                                    <td>
                                        <span class="badge <?= $row['status'] === 'tersedia' ? 'badge-available' : 'badge-rented'; ?> px-2 py-1">
                                            <?= ucfirst($row['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="small text-muted"><i class="fas fa-compass me-1"></i><?= escape($row['latitude']); ?>, <?= escape($row['longitude']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-2">
                                            <!-- Tombol Edit -->
                                            <button type="button" class="btn btn-gold btn-sm" data-bs-toggle="modal" data-bs-target="#editMobilModal<?= $row['id']; ?>">
                                                <i class="fas fa-edit me-1"></i>Edit
                                            </button>
                                            
                                            <!-- Tombol Hapus -->
                                            <a href="mobil.php?delete_id=<?= $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data mobil <?= escape($row['nama']); ?> ini?')">
                                                <i class="fas fa-trash me-1"></i>Hapus
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                        <?php 
                            endwhile;
                        else: 
                        ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="fas fa-car-crash display-6 mb-2"></i>
                                    <p class="mb-0">Belum ada unit mobil luxury terdaftar.</p>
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
// Render Modal Edit Mobil di luar tabel
if (!empty($mobil_list)):
    foreach ($mobil_list as $row):
?>
    <!-- MODAL EDIT MOBIL -->
    <div class="modal fade" id="editMobilModal<?= $row['id']; ?>" tabindex="-1" aria-hidden="true" style="z-index: 1055;">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-secondary text-light border-secondary">
                <div class="modal-header border-bottom border-dark">
                    <h5 class="modal-title luxury-font text-warning"><i class="fas fa-edit me-2"></i>Edit Data Mobil Luxury</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="" method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $row['id']; ?>">
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Mobil</label>
                                <input type="text" name="nama" class="form-control glass-input" value="<?= escape($row['nama']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Brand</label>
                                <input type="text" name="brand" class="form-control glass-input" value="<?= escape($row['brand']); ?>" required>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label class="form-label">Tahun Kendaraan</label>
                                <input type="number" name="tahun" class="form-control glass-input" value="<?= $row['tahun']; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Harga Sewa / Hari (Rp)</label>
                                <input type="number" name="harga" class="form-control glass-input" value="<?= $row['harga_per_hari']; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select glass-input">
                                    <option value="tersedia" <?= $row['status'] === 'tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                                    <option value="disewa" <?= $row['status'] === 'disewa' ? 'selected' : ''; ?>>Disewa</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Ganti Gambar Mobil (Opsional)</label>
                            <input type="file" name="gambar" class="form-control glass-input" accept="image/*">
                            <span class="text-muted small">Biarkan kosong jika tidak ingin mengganti gambar.</span>
                        </div>

                        <hr class="border-secondary my-3">
                        <h6 class="text-warning luxury-font mb-2"><i class="fas fa-map-marker-alt me-1"></i>Peta GPS Koordinat Mobil (Klik peta untuk mengubah titik)</h6>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="latitude" id="edit_lat_<?= $row['id']; ?>" class="form-control glass-input" value="<?= $row['latitude']; ?>" readonly required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="longitude" id="edit_lng_<?= $row['id']; ?>" class="form-control glass-input" value="<?= $row['longitude']; ?>" readonly required>
                            </div>
                        </div>

                        <!-- Container Peta Leaflet untuk Modal Edit -->
                        <div id="map_edit_<?= $row['id']; ?>" style="height: 250px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);"></div>
                    </div>
                    <div class="modal-footer border-top border-dark">
                        <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-gold btn-sm">Simpan Perubahan <i class="fas fa-save ms-1"></i></button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Script Inisialisasi Peta Edit -->
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        const modalId = "editMobilModal<?= $row['id']; ?>";
        const modalEl = document.getElementById(modalId);
        let mapEdit = null;
        let markerEdit = null;

        modalEl.addEventListener('shown.bs.modal', function () {
            const lat = parseFloat(document.getElementById("edit_lat_<?= $row['id']; ?>").value) || -6.17511;
            const lng = parseFloat(document.getElementById("edit_lng_<?= $row['id']; ?>").value) || 106.86503;

            if (!mapEdit) {
                // Inisialisasi map jika belum
                mapEdit = L.map("map_edit_<?= $row['id']; ?>").setView([lat, lng], 13);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19
                }).addTo(mapEdit);

                // Buat penanda posisi saat ini
                markerEdit = L.marker([lat, lng], {draggable: true}).addTo(mapEdit);

                // Update input koordinat saat marker digeser
                markerEdit.on('dragend', function (e) {
                    const position = markerEdit.getLatLng();
                    document.getElementById("edit_lat_<?= $row['id']; ?>").value = position.lat.toFixed(8);
                    document.getElementById("edit_lng_<?= $row['id']; ?>").value = position.lng.toFixed(8);
                });

                // Update input dan posisi marker saat peta diklik
                mapEdit.on('click', function(e) {
                    const lat = e.latlng.lat;
                    const lng = e.latlng.lng;
                    markerEdit.setLatLng([lat, lng]);
                    document.getElementById("edit_lat_<?= $row['id']; ?>").value = lat.toFixed(8);
                    document.getElementById("edit_lng_<?= $row['id']; ?>").value = lng.toFixed(8);
                });
            } else {
                // Update letak pusat peta jika data berubah
                mapEdit.setView([lat, lng], 13);
                markerEdit.setLatLng([lat, lng]);
            }

            // Wajib memanggil invalidateSize agar peta ter-render utuh saat modal Bootstrap muncul
            setTimeout(function(){
                mapEdit.invalidateSize();
            }, 100);
        });
    });
    </script>
<?php 
    endforeach;
endif; 
?>


<!-- MODAL TAMBAH MOBIL -->
<div class="modal fade" id="addMobilModal" tabindex="-1" aria-hidden="true" style="z-index: 1055;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content bg-secondary text-light border-secondary">
            <div class="modal-header border-bottom border-dark">
                <h5 class="modal-title luxury-font text-warning"><i class="fas fa-plus me-2"></i>Tambah Armada Mobil Luxury</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="action" value="tambah">
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Mobil</label>
                            <input type="text" name="nama" class="form-control glass-input" placeholder="Contoh: BMW M4 Competition" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Brand</label>
                            <input type="text" name="brand" class="form-control glass-input" placeholder="Contoh: BMW" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Tahun Kendaraan</label>
                            <input type="number" name="tahun" class="form-control glass-input" placeholder="Contoh: 2022" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Harga Sewa / Hari (Rp)</label>
                            <input type="number" name="harga" class="form-control glass-input" placeholder="Contoh: 2500000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status Awal</label>
                            <select name="status" class="form-select glass-input">
                                <option value="tersedia" selected>Tersedia</option>
                                <option value="disewa">Disewa</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Gambar Mobil</label>
                        <input type="file" name="gambar" class="form-control glass-input" accept="image/*" required>
                    </div>

                    <hr class="border-secondary my-3">
                    <h6 class="text-warning luxury-font mb-2"><i class="fas fa-map-marker-alt me-1"></i>Peta Lokasi GPS (Klik peta untuk menetapkan koordinat awal)</h6>
                    
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label">Latitude</label>
                            <input type="text" name="latitude" id="add_lat" class="form-control glass-input" value="-6.17511000" readonly required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Longitude</label>
                            <input type="text" name="longitude" id="add_lng" class="form-control glass-input" value="106.86503000" readonly required>
                        </div>
                    </div>

                    <!-- Container Peta Leaflet untuk Modal Tambah -->
                    <div id="map_add" style="height: 250px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);"></div>
                </div>
                <div class="modal-footer border-top border-dark">
                    <button type="button" class="btn btn-outline-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-gold btn-sm">Simpan Data <i class="fas fa-save ms-1"></i></button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script Inisialisasi Peta Tambah -->
<script>
document.addEventListener("DOMContentLoaded", function() {
    const modalEl = document.getElementById("addMobilModal");
    let mapAdd = null;
    let markerAdd = null;

    modalEl.addEventListener('shown.bs.modal', function () {
        const defaultLat = -6.17511;
        const defaultLng = 106.86503;

        if (!mapAdd) {
            mapAdd = L.map("map_add").setView([defaultLat, defaultLng], 12);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19
            }).addTo(mapAdd);

            markerAdd = L.marker([defaultLat, defaultLng]).addTo(mapAdd);

            // Deteksi Klik pada peta
            mapAdd.on('click', function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;
                
                // Pindahkan marker ke titik klik
                markerAdd.setLatLng([lat, lng]);
                
                // Masukkan koordinat ke field input form
                document.getElementById("add_lat").value = lat.toFixed(8);
                document.getElementById("add_lng").value = lng.toFixed(8);
            });
        }
        
        // Memaksa penyesuaian ukuran render peta dalam modal Bootstrap
        setTimeout(function(){
            mapAdd.invalidateSize();
        }, 100);
    });
});
</script>

<?php 
// Impor footer admin
require_once 'footer.php'; 
?>
