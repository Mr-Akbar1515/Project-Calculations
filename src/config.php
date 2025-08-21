<?php
// src/config.php
// Konfigurasi untuk Sistem Manajemen Konstruksi Warehouse

// **Konfigurasi Database Baru**
// Menggunakan kredensial yang telah Anda sediakan.
define('DB_HOST', 'localhost');
define('DB_NAME', 'u518057081_warehouse'); // Database baru
define('DB_USER', 'u518057081_gurtexwarehous'); // User baru
define('DB_PASSWORD', 'GTXW@terproofing2024'); // Password baru

// **Koneksi ke Database**
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASSWORD, DB_NAME);

// Cek koneksi
if (!$conn) {
    // Hentikan eksekusi dan tampilkan error jika koneksi gagal.
    die("Koneksi database gagal: " . mysqli_connect_error());
}

// **Pengaturan URL Utama Website**
// Diarahkan ke subdomain baru.
define('APP_BASE_URL', 'https://warehouse.gurtexproject.com/');

// **Pengaturan Waktu & Error Reporting (Sama seperti sebelumnya)**
date_default_timezone_set('Asia/Jakarta');
error_reporting(E_ALL);
ini_set('display_errors', 1); // Nonaktifkan (set ke 0) saat sudah production.

?>
