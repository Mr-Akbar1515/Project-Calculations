<?php
require 'src/function.php';
require 'src/cek.php';

// Ambil daftar proyek untuk filter
$projects_query = mysqli_query($conn, "SELECT id, name FROM projects ORDER BY name ASC");

// Logika untuk menampilkan laporan jika proyek dipilih
$selected_project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$project_info = null;
if ($selected_project_id > 0) {
    // [PERBAIKAN BUG & OPTIMISASI] Query disederhanakan untuk hanya mengambil data agregat level proyek,
    // karena hanya itu yang dibutuhkan untuk chart dan ringkasan. Ini mencegah duplikasi data dan lebih efisien.
    $stmt = mysqli_prepare($conn, "
        SELECT 
            p.name as project_name, 
            p.total_budget, 
            p.total_cost_real
        FROM projects p
        WHERE p.id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $selected_project_id);
    mysqli_stmt_execute($stmt);
    $project_info = mysqli_stmt_get_result($stmt)->fetch_assoc();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Financial Reports - Warehouse CMS</title>
    <!-- Menggunakan CDN Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <!-- Font Google Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js untuk visualisasi data -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <!-- Sidebar -->
        <div class="w-64 flex-shrink-0">
            <?php require 'templates/sidebar.php'; ?>
        </div>

        <!-- Konten Utama -->
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <!-- Header Halaman -->
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Financial Reports</h1>
                    <p class="text-gray-500">Generate and view financial summaries for each project.</p>
                </div>

                <!-- Filter Proyek -->
                <div class="bg-white p-6 rounded-2xl shadow-md mb-8">
                    <form method="GET" class="flex flex-col md:flex-row items-end space-y-4 md:space-y-0 md:space-x-4">
                        <div class="flex-grow w-full">
                            <label for="project_id" class="block text-sm font-medium text-gray-700 mb-1">Select Project to Generate Report:</label>
                            <select name="project_id" id="project_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">-- Choose Project --</option>
                                <?php while($p = mysqli_fetch_assoc($projects_query)): ?>
                                <option value="<?= $p['id']; ?>" <?= $selected_project_id == $p['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($p['name']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="w-full md:w-auto">
                            <button type="submit" class="w-full inline-flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                                View Report
                            </button>
                        </div>
                    </form>
                </div>

                <?php if ($project_info): ?>
                <!-- Tampilan Laporan -->
                <div class="bg-white rounded-2xl shadow-md">
                    <div class="p-6 border-b flex flex-col md:flex-row justify-between items-start md:items-center">
                        <div>
                            <h3 class="text-xl font-bold text-gray-800">Report for: <?= htmlspecialchars($project_info['project_name']); ?></h3>
                            <p class="text-gray-500 text-sm">Generated on <?= date('d M Y, H:i'); ?></p>
                        </div>
                        <div class="mt-4 md:mt-0 flex space-x-2">
                            <button class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-medium hover:bg-green-700"><i class="fas fa-file-excel mr-2"></i>Export Excel</button>
                            <button class="px-4 py-2 bg-red-600 text-white rounded-lg text-sm font-medium hover:bg-red-700"><i class="fas fa-file-pdf mr-2"></i>Export PDF</button>
                        </div>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                            <div>
                                <h4 class="text-lg font-semibold text-gray-700 mb-4">Budget vs Actual Cost</h4>
                                <canvas id="budgetChart"></canvas>
                            </div>
                            <div>
                                <h4 class="text-lg font-semibold text-gray-700 mb-4">Cash Flow Summary</h4>
                                <div class="space-y-3">
                                    <div class="flex justify-between items-center p-4 bg-gray-50 rounded-lg">
                                        <span class="font-medium text-gray-600">Total Budget</span>
                                        <span class="font-bold text-lg text-gray-800"><?= formatrupiah($project_info['total_budget']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center p-4 bg-yellow-50 rounded-lg">
                                        <span class="font-medium text-yellow-700">Total Spent (Actual)</span>
                                        <span class="font-bold text-lg text-yellow-800"><?= formatrupiah($project_info['total_cost_real']); ?></span>
                                    </div>
                                    <div class="flex justify-between items-center p-4 bg-green-50 rounded-lg">
                                        <span class="font-medium text-green-700">Remaining Budget</span>
                                        <span class="font-bold text-lg text-green-800"><?= formatrupiah($project_info['total_budget'] - $project_info['total_cost_real']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        const ctx = document.getElementById('budgetChart');
                        new Chart(ctx, {
                            type: 'bar',
                            data: {
                                labels: ['Project Financials'],
                                datasets: [{
                                    label: 'Budget',
                                    data: [<?= $project_info['total_budget'] ?? 0; ?>],
                                    backgroundColor: 'rgba(59, 130, 246, 0.5)',
                                    borderColor: 'rgba(59, 130, 246, 1)',
                                    borderWidth: 1,
                                    borderRadius: 8,
                                }, {
                                    label: 'Actual Cost',
                                    data: [<?= $project_info['total_cost_real'] ?? 0; ?>],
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
                                                    label += new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(context.parsed.y);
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
                                            callback: function(value) {
                                                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', notation: 'compact' }).format(value);
                                            }
                                        }
                                    }
                                }
                            }
                        });
                    });
                </script>
                <?php elseif ($selected_project_id > 0): ?>
                    <div class="bg-white text-center p-8 rounded-2xl shadow-md">
                        <p class="text-gray-500">Report data for the selected project could not be found.</p>
                    </div>
                <?php else: ?>
                    <div class="bg-white text-center p-8 rounded-2xl shadow-md">
                        <p class="text-gray-500">Please select a project from the dropdown above to generate a report.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
