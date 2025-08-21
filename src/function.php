<?php
// src/function.php (Versi Final dengan Path Terpusat)

// Memuat file konfigurasi terlebih dahulu.
require_once __DIR__ . '/config.php';

// [PERBAIKAN FINAL] Memuat autoloader dari direktori 'logistic' yang stabil.
// Path ini naik dua level dari 'src' ke 'public_html', lalu masuk ke 'logistic/vendor'.
require_once __DIR__ . '/../../logistic/vendor/autoload.php';

// Memastikan sesi dimulai dengan aman.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek ulang koneksi database.
if (!$conn) {
    die("Koneksi database gagal: Gagal memuat dari function.php.");
}

// --- FUNGSI-FUNGSI BANTUAN GLOBAL ---
if (!function_exists('formatrupiah')) {
    function formatrupiah($number) {
        if ($number === null || !is_numeric($number)) {
            return 'Rp 0';
        }
        return 'Rp ' . number_format($number, 0, ',', '.');
    }
}
?>
