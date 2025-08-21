<?php
// src/cek.php - Versi 3.0 (Disempurnakan dengan Role Check)
// File ini memastikan sesi dimulai, pengguna login, dan peran pengguna (role) tersedia di sesi.

// Cek apakah sesi sudah aktif. Jika belum, mulai sesi.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika pengguna belum login, arahkan ke halaman login.
if (!isset($_SESSION['log']) || $_SESSION['log'] !== true) {
    header('location:login.php');
    exit();
}

// [LOGIKA BARU] Pastikan peran pengguna (user_role) ada di dalam sesi.
// Jika tidak ada, ambil dari database untuk memastikan konsistensi.
if (!isset($_SESSION['user_role']) && isset($_SESSION['iduser'])) {
    // Membutuhkan koneksi database untuk mengambil peran.
    // Diasumsikan file ini dipanggil dari root, jadi path ke config disesuaikan.
    // Jika file ini dipanggil dari dalam 'src', path-nya harus 'config.php'.
    // Untuk membuatnya robust, kita cek keberadaan file di kedua lokasi.
    if (file_exists('src/config.php')) {
        require_once 'src/config.php';
    } elseif (file_exists('../src/config.php')) {
        require_once '../src/config.php';
    } else {
        // Jika config tidak ditemukan, sebagai fallback, logout saja.
        header('location:logout.php');
        exit();
    }

    $user_id = (int)$_SESSION['iduser'];
    $stmt = mysqli_prepare($conn, "SELECT role FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {
        $_SESSION['user_role'] = $user['role'];
    } else {
        // Jika pengguna tidak ditemukan di DB, sesi tidak valid. Logout.
        header('location:logout.php');
        exit();
    }
}
?>
