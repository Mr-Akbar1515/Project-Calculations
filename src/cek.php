<?php
// src/cek.php - Versi 2.0 (Disempurnakan)
// File ini memastikan sesi dimulai sebelum melakukan pengecekan login.
// Ini adalah perbaikan kritis untuk mencegah infinite redirect loop.

// Cek apakah sesi sudah aktif. Jika belum, mulai sesi.
// Ini membuat file ini mandiri dan aman untuk di-include di mana saja.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika variabel sesi 'log' tidak ada atau tidak bernilai true,
// artinya pengguna belum login.
if (!isset($_SESSION['log']) || $_SESSION['log'] !== true) {
    // Arahkan pengguna kembali ke halaman login.
    header('location:login.php');
    // Hentikan eksekusi skrip lebih lanjut.
    exit();
}
