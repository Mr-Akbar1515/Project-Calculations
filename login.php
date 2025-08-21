<?php
// login.php
// Memulai sesi untuk menangani pesan error atau data sesi lainnya.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Jika pengguna sudah login, arahkan langsung ke dashboard.
// Mencegah pengguna yang sudah login melihat halaman login lagi.
if (isset($_SESSION['log']) && $_SESSION['log'] === true) {
    header('location:index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Login - Warehouse Construction CMS</title>
    <!-- Menggunakan CDN untuk Tailwind CSS untuk styling modern -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Memuat Font Inter dari Google Fonts untuk tipografi yang lebih baik -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Menggunakan Font Awesome untuk ikon -->
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <style>
        /* Mengaplikasikan font Inter ke seluruh halaman */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f0f2f5; /* Warna latar yang lebih lembut */
        }
        /* Style untuk efek gradien pada latar belakang */
        .bg-gradient-custom {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">

    <div class="w-full max-w-4xl mx-auto bg-white rounded-2xl shadow-2xl flex overflow-hidden">
        <!-- Kolom Kiri: Informasi & Branding -->
        <div class="w-1/2 p-12 bg-gradient-custom text-white hidden md:flex flex-col justify-between">
            <div>
                <div class="flex items-center space-x-3 mb-8">
                    <i class="fas fa-warehouse fa-2x"></i>
                    <h1 class="text-3xl font-bold tracking-tight">Warehouse CMS</h1>
                </div>
                <p class="text-lg text-blue-100">
                    Your integrated solution for managing complex construction projects from start to finish.
                </p>
            </div>
            <div class="mt-8">
                <p class="text-sm text-blue-200">&copy; <?= date('Y'); ?> Gurtex Waterproofing. All Rights Reserved.</p>
            </div>
        </div>

        <!-- Kolom Kanan: Form Login -->
        <div class="w-full md:w-1/2 p-8 md:p-12">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">Welcome Back</h2>
            <p class="text-gray-600 mb-8">Please enter your credentials to log in.</p>

            <!-- Menampilkan pesan error jika ada -->
            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-lg" role="alert">
                    <p class="font-bold">Login Failed</p>
                    <p><?= htmlspecialchars($_SESSION['error_message']); ?></p>
                </div>
                <?php unset($_SESSION['error_message']); // Hapus pesan setelah ditampilkan ?>
            <?php endif; ?>

            <form action="handlers/auth_handler.php" method="POST">
                <div class="mb-5">
                    <label for="email" class="block text-gray-700 font-medium mb-2">Email Address</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-envelope text-gray-400"></i>
                        </span>
                        <input type="email" id="email" name="email"
                               class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="you@example.com" required>
                    </div>
                </div>

                <div class="mb-6">
                    <label for="password" class="block text-gray-700 font-medium mb-2">Password</label>
                    <div class="relative">
                         <span class="absolute inset-y-0 left-0 flex items-center pl-3">
                            <i class="fas fa-lock text-gray-400"></i>
                        </span>
                        <input type="password" id="password" name="password"
                               class="w-full pl-10 pr-3 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="••••••••" required>
                    </div>
                </div>
                
                <div class="flex items-center mb-6">
                    <div class="flex items-center">
                        <input id="remember-me" name="remember-me" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="remember-me" class="ml-2 block text-sm text-gray-900">Remember me</label>
                    </div>
                </div>

                <div>
                    <button type="submit" name="login"
                            class="w-full flex justify-center py-3 px-4 border border-transparent rounded-lg shadow-sm text-lg font-bold text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-transform transform hover:scale-105">
                        Log In
                    </button>
                </div>
            </form>
        </div>
    </div>

</body>
</html>
