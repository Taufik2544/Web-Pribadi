# Panduan Instalasi & Penggunaan - Sistem Informasi Rental Mobil Luxury

Aplikasi Sistem Informasi Rental Mobil Luxury ini dirancang menggunakan **PHP Native (MySQLi)**, **Bootstrap 5**, **Leaflet.js** (GPS Tracking), dan **Chart.js** (Dashboard Analytics). Struktur folder dan penulisan kode dibuat rapi dan mudah dipahami, sangat cocok sebagai referensi tugas kuliah mahasiswa semester 2.

---

## 🛠️ Prasyarat (Prerequisites)
Pastikan komputer Anda sudah terinstal web server lokal. Rekomendasi:
*   **XAMPP** (versi PHP 7.4 / 8.0 / 8.1 / 8.2)
*   Web Browser (Google Chrome / Mozilla Firefox / Microsoft Edge)

---

## 🚀 Langkah-Langkah Instalasi (XAMPP)

### Langkah 1: Pindahkan Folder Proyek
1.  Unduh seluruh file proyek ini.
2.  Buat folder baru bernama `luxury-rental` di dalam direktori root server Apache Anda (biasanya di `C:\xampp\htdocs\`).
3.  Letakkan seluruh struktur folder proyek ini ke dalam `C:\xampp\htdocs\luxury-rental\`.
    *   *Struktur yang benar:* File `index.php` dari proyek ini berada langsung di dalam `C:\xampp\htdocs\luxury-rental\index.php`.

### Langkah 2: Aktifkan XAMPP Control Panel
1.  Buka aplikasi **XAMPP Control Panel**.
2.  Klik tombol **Start** pada modul **Apache** dan **MySQL** hingga indikator berwarna hijau.

### Langkah 3: Import Database MySQL
1.  Buka web browser dan akses alamat: [http://localhost/phpmyadmin](http://localhost/phpmyadmin)
2.  Buat database baru dengan mengklik menu **New** (Baru) di sisi kiri.
3.  Masukkan nama database: **`luxury_rental`** lalu klik tombol **Create** (Buat).
4.  Pilih database `luxury_rental` yang baru dibuat tersebut.
5.  Klik tab **Import** (Impor) di bagian atas.
6.  Klik tombol **Choose File** (Pilih File) dan cari file **`database.sql`** yang berada di dalam folder proyek Anda (`C:\xampp\htdocs\luxury-rental\database.sql`).
7.  Gulir ke bawah dan klik tombol **Import** (Impor / Kirim).
8.  Tunggu beberapa saat hingga muncul notifikasi hijau tanda database berhasil di-import.

---

## 🔑 Informasi Akun Default untuk Login
Aplikasi dilengkapi dengan sistem auto-seed jika tabel user kosong untuk menjaga kecocokan enkripsi server PHP Anda. Anda dapat langsung masuk menggunakan akun default berikut:

### 1. Akun Administrator (Admin Panel)
*   **Email:** `admin@luxuryrental.com`
*   **Password:** `admin123`
*   **Hak Akses:** Dapat mengelola unit mobil (tambah/edit/hapus), koordinat GPS, transaksi penyewaan, status pembayaran, dan melihat visualisasi grafik pendapatan serta mencetak laporan rekap.

### 2. Akun Pelanggan (Customer Area)
*   **Email:** `faisal@gmail.com`
*   **Password:** `admin123`
*   **Hak Akses:** Dapat melakukan registrasi pelanggan baru, login, melihat daftar armada mobil beserta lokasi GPS real-time, sewa mobil (dengan kalkulator biaya otomatis), melihat riwayat transaksi, mengunggah bukti bayar transfer, dan membatalkan pesanan (jika belum disetujui admin).

---

## 🌐 Cara Mengakses Aplikasi di Browser
Buka browser Anda lalu masukkan alamat URL berikut:

*   **Landing Page Utama (Portal Publik):**  
    [http://localhost/luxury-rental/index.php](http://localhost/luxury-rental/index.php)
*   **Halaman Login:**  
    [http://localhost/luxury-rental/login.php](http://localhost/luxury-rental/login.php)
*   **Halaman Registrasi Pelanggan:**  
    [http://localhost/luxury-rental/register.php](http://localhost/luxury-rental/register.php)

---

## 🗺️ Fitur Unggulan Proyek
1.  **Peta Pelacakan GPS Leaflet.js**:
    *   **Peta Publik/User:** Menampilkan koordinat langsung lokasi semua mobil. Marker hijau untuk mobil "Tersedia" dan merah untuk mobil "Disewa".
    *   **Peta Admin (Coordinate Picker):** Pada form Tambah & Edit mobil, admin cukup **klik pada peta** atau menggeser pin marker untuk mengisi input Latitude dan Longitude secara otomatis (no-manual typing).
2.  **Kalkulator Sewa JavaScript**: Menghitung secara dinamis durasi hari sewa dan estimasi biaya perkalian tarif per hari ketika user memilih tanggal di form pemesanan.
3.  **Grafik Interaktif Chart.js**: Visualisasi data di dashboard admin menggunakan 3 jenis grafik:
    *   *Bar Chart* (Unit mobil paling sering disewa)
    *   *Pie Chart* (Ketersediaan mobil)
    *   *Line Chart* (Tren finansial bulanan)
4.  **Sistem Keamanan Prepared Statement**: Mencegah celah SQL Injection dengan memisahkan parsing query data dari inputan form user.
5.  **Cetak Laporan Print-Friendly**: Format bersih bergaya kop surat resmi instansi dengan fitur cetak PDF otomatis via driver browser (`window.print()`).
