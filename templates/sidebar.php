<?php
// templates/sidebar.php - Redesain Profesional
// Menggunakan Tailwind CSS untuk integrasi penuh dengan UI baru.

$current_page = basename($_SERVER['PHP_SELF']);
$nama_pengguna = $_SESSION['nama_pengguna'] ?? 'User';

// Fungsi helper untuk menentukan apakah link aktif
function is_active($pages, $current) {
    return in_array($current, (array)$pages) ? 'bg-blue-800 text-white' : 'text-blue-100 hover:bg-blue-700 hover:text-white';
}
?>
<div class="bg-blue-900 text-white flex flex-col h-full">
    <!-- Branding Header -->
    <div class="px-6 py-4 flex items-center space-x-3 border-b border-blue-800">
        <i class="fas fa-warehouse fa-2x"></i>
        <span class="text-xl font-bold tracking-tight">Warehouse CMS</span>
    </div>

    <!-- Menu Utama -->
    <nav class="flex-grow p-4 space-y-2">
        <div>
            <h3 class="px-4 py-2 text-xs font-semibold text-blue-400 uppercase tracking-wider">Core</h3>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active('index.php', $current_page) ?>" href="index.php">
                <i class="fas fa-tachometer-alt fa-fw w-6 text-center"></i>
                <span>Dashboard</span>
            </a>
        </div>

        <div>
            <h3 class="px-4 py-2 text-xs font-semibold text-blue-400 uppercase tracking-wider">Management</h3>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active(['projects.php', 'project_create.php', 'project_detail.php'], $current_page) ?>" href="projects.php">
                <i class="fas fa-hard-hat fa-fw w-6 text-center"></i>
                <span>Projects</span>
            </a>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active(['purchase_orders.php', 'po_create.php', 'po_detail.php'], $current_page) ?>" href="purchase_orders.php">
                <i class="fas fa-file-invoice-dollar fa-fw w-6 text-center"></i>
                <span>Purchase Orders</span>
            </a>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active(['invoices.php', 'invoice_create.php', 'invoice_detail.php'], $current_page) ?>" href="invoices.php">
                <i class="fas fa-receipt fa-fw w-6 text-center"></i>
                <span>Invoicing</span>
            </a>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active('suppliers.php', $current_page) ?>" href="suppliers.php">
                <i class="fas fa-users fa-fw w-6 text-center"></i>
                <span>Suppliers</span>
            </a>
        </div>

        <div>
            <h3 class="px-4 py-2 text-xs font-semibold text-blue-400 uppercase tracking-wider">Analysis & Users</h3>
            <!-- [MODUL BARU] Menambahkan link untuk Analytics -->
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active('analytics.php', $current_page) ?>" href="analytics.php">
                <i class="fas fa-chart-line fa-fw w-6 text-center"></i>
                <span>Analytics</span>
            </a>
            <?php if ($_SESSION['user_role'] == 'Owner') : ?>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active('reports.php', $current_page) ?>" href="reports.php">
                <i class="fas fa-chart-pie fa-fw w-6 text-center"></i>
                <span>Reports</span>
            </a>
            <a class="flex items-center space-x-3 px-4 py-2.5 rounded-lg transition-colors duration-200 <?= is_active('resources.php', $current_page) ?>" href="resources.php">
                <i class="fas fa-users-cog fa-fw w-6 text-center"></i>
                <span>Resources</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Footer Pengguna -->
    <div class="px-6 py-4 border-t border-blue-800">
        <div class="flex items-center space-x-4">
            <div class="flex-shrink-0">
                <i class="fas fa-user-circle fa-2x text-blue-300"></i>
            </div>
            <div class="flex-grow">
                <p class="text-sm font-semibold text-white"><?= htmlspecialchars($nama_pengguna); ?></p>
                <a href="logout.php" class="text-xs text-blue-300 hover:text-red-400 transition-colors duration-200">
                    Logout <i class="fas fa-sign-out-alt fa-fw ml-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>
