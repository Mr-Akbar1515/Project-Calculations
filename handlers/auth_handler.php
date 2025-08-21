<?php
// handlers/auth_handler.php
// VERSI FINAL - Disesuaikan untuk tabel 'users' pada database warehouse.

ob_start(); // Memulai output buffering untuk mencegah error 'headers already sent'
require '../src/function.php'; // function.php akan memuat config.php dan memulai sesi

// Cek apakah form login telah disubmit
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password_input = $_POST['password'];

    // [PERBAIKAN] Query sekarang mencari di tabel 'users' yang benar
    $query = "SELECT id, name, email, password, role FROM users WHERE email = ?";
    
    // Menggunakan Prepared Statements untuk keamanan maksimal
    $stmt = mysqli_prepare($conn, $query);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        // Verifikasi password yang diinput dengan hash di database
        if ($user && password_verify($password_input, $user['password'])) {
            // Jika login berhasil:
            
            session_regenerate_id(true); // Mencegah session fixation attacks
            
            // Set variabel sesi yang akan digunakan di seluruh aplikasi
            $_SESSION['log'] = true;
            $_SESSION['iduser'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['nama_pengguna'] = $user['name'];
            $_SESSION['user_role'] = $user['role']; // [PENTING] Menyimpan peran pengguna

            // Arahkan ke dashboard utama
            header('location: ../index.php');
            exit();
        } else {
            // Jika login gagal (email tidak ditemukan atau password salah)
            $_SESSION['error_message'] = "Email atau Password yang Anda masukkan salah.";
            header('location: ../login.php');
            exit();
        }
        mysqli_stmt_close($stmt);
    } else {
        // Jika terjadi error pada sistem
        $_SESSION['error_message'] = "Terjadi kesalahan pada sistem. Silakan coba lagi nanti.";
        header('location: ../login.php');
        exit();
    }
}

// Jika file ini diakses langsung tanpa POST, redirect ke halaman login
header('location: ../login.php');
ob_end_flush();
?>
