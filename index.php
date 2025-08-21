<?php
require 'src/function.php';
require 'src/cek.php';

// --- PENGAMBILAN DATA UNTUK DASHBOARD ---

// 1. KPI Utama
$kpi_query = mysqli_query($conn, "
    SELECT 
        (SELECT COUNT(id) FROM projects WHERE status = 'Ongoing') as ongoing_projects,
        (SELECT SUM(total_budget) FROM projects) as total_budget_all,
        (SELECT SUM(total_cost_real) FROM projects) as total_cost_all,
        (SELECT COUNT(id) FROM purchase_orders WHERE payment_status != 'Paid' AND status != 'Cancelled') as unpaid_pos
");
$kpi = mysqli_fetch_assoc($kpi_query);

// 2. [PENYEMPURNAAN] Query diubah menggunakan LEFT JOIN untuk efisiensi dan keamanan
$ongoing_projects_query = mysqli_query($conn, "
    SELECT 
        p.*,
        COALESCE(q.overall_progress, 0) as overall_progress
    FROM 
        projects p
    LEFT JOIN (
        SELECT
            project_id,
            SUM(progress_percentage * budget_allocated) / NULLIF(SUM(budget_allocated), 0) as overall_progress
        FROM
            work_items
        GROUP BY
            project_id
    ) q ON p.id = q.project_id
    WHERE 
        p.status = 'Ongoing'
    ORDER BY 
        p.start_date DESC
    LIMIT 5
");

// 3. PO yang Membutuhkan Pembayaran
$pending_po_query = mysqli_query($conn, "
    SELECT po.*, p.name as project_name, s.nama_supplier as supplier_name
    FROM purchase_orders po
    LEFT JOIN projects p ON po.project_id = p.id
    LEFT JOIN suppliers s ON po.supplier_id = s.id_supplier
    WHERE po.payment_status IN ('Unpaid', 'DP') AND po.status != 'Cancelled'
    ORDER BY po.order_date ASC
    LIMIT 5
");

$nama_pengguna = $_SESSION['nama_pengguna'] ?? 'User';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Dashboard - Warehouse CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style> body { font-family: 'Inter', sans-serif; background-color: #f8fafc; } </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Welcome back, <?= htmlspecialchars($nama_pengguna) ?>!</h1>
                    <p class="text-gray-500">Here's a snapshot of your construction projects. Today is <?= date('l, F j, Y') ?>.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white p-6 rounded-2xl shadow-md flex items-center space-x-4">
                        <div class="bg-blue-100 text-blue-600 p-4 rounded-full"><i class="fas fa-hard-hat fa-2x"></i></div>
                        <div>
                            <p class="text-sm text-gray-500">Ongoing Projects</p>
                            <p class="text-3xl font-bold text-gray-800"><?= $kpi['ongoing_projects'] ?? 0; ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-md flex items-center space-x-4">
                        <div class="bg-green-100 text-green-600 p-4 rounded-full"><i class="fas fa-wallet fa-2x"></i></div>
                        <div>
                            <p class="text-sm text-gray-500">Total Budget</p>
                            <p class="text-2xl font-bold text-gray-800"><?= formatrupiah($kpi['total_budget_all'] ?? 0); ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-md flex items-center space-x-4">
                        <div class="bg-yellow-100 text-yellow-600 p-4 rounded-full"><i class="fas fa-receipt fa-2x"></i></div>
                        <div>
                            <p class="text-sm text-gray-500">Total Spent</p>
                            <p class="text-2xl font-bold text-gray-800"><?= formatrupiah($kpi['total_cost_all'] ?? 0); ?></p>
                        </div>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-md flex items-center space-x-4">
                        <div class="bg-red-100 text-red-600 p-4 rounded-full"><i class="fas fa-file-invoice-dollar fa-2x"></i></div>
                        <div>
                            <p class="text-sm text-gray-500">Pending Payments</p>
                            <p class="text-3xl font-bold text-gray-800"><?= $kpi['unpaid_pos'] ?? 0; ?></p>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Financial Overview</h3>
                        <canvas id="financialChart"></canvas>
                    </div>
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Awaiting Payment</h3>
                        <ul class="space-y-4">
                            <?php if(mysqli_num_rows($pending_po_query) > 0): ?>
                                <?php while($po = mysqli_fetch_assoc($pending_po_query)): ?>
                                <li class="flex items-center space-x-4">
                                    <div class="bg-yellow-100 text-yellow-600 p-3 rounded-full"><i class="fas fa-hourglass-half"></i></div>
                                    <div class="flex-grow">
                                        <a href="po_detail.php?id=<?= $po['id']; ?>" class="font-semibold text-gray-700 hover:text-blue-600"><?= htmlspecialchars($po['po_number']); ?></a>
                                        <p class="text-sm text-gray-500"><?= htmlspecialchars($po['supplier_name']); ?></p>
                                    </div>
                                    <span class="text-sm font-bold text-yellow-700"><?= $po['payment_status']; ?></span>
                                </li>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <li class="text-center text-gray-500 py-4">No pending payments. All clear!</li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </div>

                <div class="mt-8 bg-white p-6 rounded-2xl shadow-md">
                     <h3 class="text-xl font-bold text-gray-800 mb-4">Active Projects</h3>
                     <div class="space-y-4">
                        <?php if(mysqli_num_rows($ongoing_projects_query) > 0): ?>
                            <?php while($p = mysqli_fetch_assoc($ongoing_projects_query)): 
                                $progress = round($p['overall_progress']);
                            ?>
                            <a href="project_detail.php?id=<?= $p['id']; ?>" class="block p-4 border rounded-lg hover:bg-gray-50">
                                <div class="flex items-center justify-between">
                                    <p class="font-semibold text-gray-800"><?= htmlspecialchars($p['name']); ?></p>
                                    <p class="text-lg font-bold text-blue-600"><?= $progress; ?>%</p>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2.5 mt-2">
                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?= $progress; ?>%"></div>
                                </div>
                            </a>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="text-center text-gray-500 py-4">No active projects at the moment.</div>
                        <?php endif; ?>
                     </div>
                </div>
            </div>
        </main>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('financialChart');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Finance'],
                    datasets: [{
                        label: 'Total Budget',
                        data: [<?= $kpi['total_budget_all'] ?? 0; ?>],
                        backgroundColor: 'rgba(59, 130, 246, 0.5)',
                        borderColor: 'rgba(59, 130, 246, 1)',
                        borderWidth: 1,
                        borderRadius: 8,
                    }, {
                        label: 'Total Spent',
                        data: [<?= $kpi['total_cost_all'] ?? 0; ?>],
                        backgroundColor: 'rgba(251, 191, 36, 0.5)',
                        borderColor: 'rgba(251, 191, 36, 1)',
                        borderWidth: 1,
                        borderRadius: 8,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) { label += ': '; }
                                    if (context.parsed.y !== null) {
                                        label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(context.parsed.y);
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        y: { 
                            beginAtZero: true,
                            ticks: {
                                callback: function(value, index, values) {
                                    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', notation: 'compact' }).format(value);
                                }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
