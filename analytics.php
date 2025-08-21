<?php
require 'src/function.php';
require 'src/cek.php';

// =================================================================
// 1. PENGAMBILAN DATA UNTUK WIDGET GLOBAL (TIDAK TERGANTUNG PROYEK)
// =================================================================

// --- Data untuk Widget 3: Alokasi Biaya Sumber Daya ---
$cost_allocation_query = mysqli_query($conn, "
    SELECT 
        resource_type, 
        SUM(total_amount) as total
    FROM budget_items
    GROUP BY resource_type
");
$cost_allocation_data = ['labels' => [], 'values' => []];
while($row = mysqli_fetch_assoc($cost_allocation_query)) {
    $cost_allocation_data['labels'][] = $row['resource_type'];
    $cost_allocation_data['values'][] = $row['total'];
}

// --- Data untuk Widget 2: Papan Peringkat Kinerja Supplier ---
$supplier_leaderboard_query = mysqli_query($conn, "
    SELECT
        s.nama_supplier,
        COUNT(po.id) as total_po,
        SUM(po.total_amount) as total_value
    FROM suppliers s
    JOIN purchase_orders po ON s.id_supplier = po.supplier_id
    WHERE po.status = 'Approved'
    GROUP BY s.id_supplier
    ORDER BY total_value DESC
    LIMIT 10
");
$supplier_data = mysqli_fetch_all($supplier_leaderboard_query, MYSQLI_ASSOC);

// =================================================================
// 2. PENGAMBILAN DATA UNTUK WIDGET ANALISIS PROYEK (JIKA DIPILIH)
// =================================================================

// Ambil daftar proyek untuk filter
$projects_for_filter_query = mysqli_query($conn, "SELECT id, name FROM projects WHERE status IN ('Ongoing', 'Completed') ORDER BY name ASC");
$projects_for_filter = mysqli_fetch_all($projects_for_filter_query, MYSQLI_ASSOC);

$selected_project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$chart_data = null;

if ($selected_project_id > 0) {
    // Ambil data proyek yang dipilih
    $stmt_project = mysqli_prepare($conn, "SELECT name, start_date, total_budget FROM projects WHERE id = ?");
    mysqli_stmt_bind_param($stmt_project, "i", $selected_project_id);
    mysqli_stmt_execute($stmt_project);
    $project = mysqli_stmt_get_result($stmt_project)->fetch_assoc();

    if ($project && $project['start_date'] && $project['total_budget'] > 0) {
        $start_time = strtotime($project['start_date']);
        $total_budget = (float)$project['total_budget'];
        $weekly_data = [];

        // --- 2a. Ambil Kurva Rencana (Planned) ---
        $stmt_planned = mysqli_prepare($conn, "SELECT week_number, planned_progress FROM project_schedules WHERE project_id = ?");
        mysqli_stmt_bind_param($stmt_planned, "i", $selected_project_id);
        mysqli_stmt_execute($stmt_planned);
        $schedules = mysqli_stmt_get_result($stmt_planned)->fetch_all(MYSQLI_ASSOC);
        foreach ($schedules as $schedule) {
            $weekly_data[$schedule['week_number']]['planned'] = (float)$schedule['planned_progress'];
        }

        // --- 2b. Ambil Kurva Progres Riil (Actual Progress) ---
        $stmt_progress = mysqli_prepare($conn, "
            SELECT dr.report_date, SUM(dwp.volume_completed * (bi.total_amount / bi.volume)) as daily_value
            FROM daily_work_progress dwp
            JOIN daily_reports dr ON dwp.daily_report_id = dr.id
            JOIN budget_items bi ON dwp.budget_item_id = bi.id
            WHERE dr.project_id = ? AND bi.volume > 0
            GROUP BY dr.report_date ORDER BY dr.report_date ASC
        ");
        mysqli_stmt_bind_param($stmt_progress, "i", $selected_project_id);
        mysqli_stmt_execute($stmt_progress);
        $progress_values = mysqli_stmt_get_result($stmt_progress)->fetch_all(MYSQLI_ASSOC);
        
        $cumulative_progress_value = 0;
        foreach ($progress_values as $pv) {
            $week_number = floor((strtotime($pv['report_date']) - $start_time) / (7 * 86400)) + 1;
            $cumulative_progress_value += (float)$pv['daily_value'];
            $weekly_data[$week_number]['progress'] = round(($cumulative_progress_value / $total_budget) * 100, 2);
        }

        // --- 2c. Ambil Kurva Biaya Riil (Actual Cost) ---
        $stmt_cost = mysqli_prepare($conn, "
            (SELECT order_date as date, dp_amount as amount FROM purchase_orders WHERE project_id = ? AND dp_amount > 0)
            UNION ALL
            (SELECT ip.payment_date as date, ip.amount_paid as amount FROM invoice_payments ip JOIN invoices i ON ip.invoice_id = i.id WHERE i.project_id = ?)
            ORDER BY date ASC
        ");
        mysqli_stmt_bind_param($stmt_cost, "ii", $selected_project_id, $selected_project_id);
        mysqli_stmt_execute($stmt_cost);
        $cost_values = mysqli_stmt_get_result($stmt_cost)->fetch_all(MYSQLI_ASSOC);

        $cumulative_cost_value = 0;
        foreach ($cost_values as $cv) {
            $week_number = floor((strtotime($cv['date']) - $start_time) / (7 * 86400)) + 1;
            $cumulative_cost_value += (float)$cv['amount'];
            $weekly_data[$week_number]['cost'] = round(($cumulative_cost_value / $total_budget) * 100, 2);
        }

        // --- 2d. Proses data mingguan menjadi format chart ---
        if (!empty($weekly_data)) {
            $max_week = max(array_keys($weekly_data));
            $chart_data = ['labels' => [], 'planned' => [], 'progress' => [], 'cost' => []];
            for ($i = 1; $i <= $max_week; $i++) {
                $chart_data['labels'][] = "Week " . $i;
                $chart_data['planned'][] = $weekly_data[$i]['planned'] ?? end($chart_data['planned']) ?? 0;
                $chart_data['progress'][] = $weekly_data[$i]['progress'] ?? end($chart_data['progress']) ?? 0;
                $chart_data['cost'][] = $weekly_data[$i]['cost'] ?? end($chart_data['cost']) ?? 0;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Analytics Dashboard - Warehouse CMS</title>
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
                    <h1 class="text-3xl font-bold text-gray-800">Analytics Dashboard</h1>
                    <p class="text-gray-500">High-level strategic overview of all projects.</p>
                </div>

                <!-- WIDGET 1: ANALISIS PROFITABILITAS PROYEK -->
                <div class="bg-white p-6 rounded-2xl shadow-md mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Project Profitability Analysis</h3>
                    <form method="GET" class="flex items-end space-x-4 mb-4">
                        <div>
                            <label for="project_id" class="block text-sm font-medium text-gray-700 mb-1">Select Project:</label>
                            <select name="project_id" id="project_id" class="block w-full md:w-96 mt-1 border-gray-300 rounded-md shadow-sm" onchange="this.form.submit()">
                                <option value="">-- Choose a project to analyze --</option>
                                <?php foreach($projects_for_filter as $p): ?>
                                <option value="<?= $p['id']; ?>" <?= $selected_project_id == $p['id'] ? 'selected' : ''; ?>><?= htmlspecialchars($p['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </form>
                    <div>
                        <?php if ($chart_data): ?>
                            <canvas id="profitabilityChart"></canvas>
                        <?php else: ?>
                            <div class="text-center p-8 border-2 border-dashed rounded-lg">
                                <p class="text-gray-500">Please select a project to view the profitability analysis chart.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- WIDGET 2: KINERJA SUPPLIER -->
                    <div class="lg:col-span-2 bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Supplier Leaderboard</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="text-left text-gray-500"><tr><th class="py-2 px-4">Supplier</th><th class="py-2 px-4 text-center">Total POs</th><th class="py-2 px-4 text-right">Total Purchase Value</th></tr></thead>
                                <tbody class="divide-y">
                                    <?php foreach($supplier_data as $supplier): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4 font-semibold text-gray-800"><?= htmlspecialchars($supplier['nama_supplier']); ?></td>
                                        <td class="py-3 px-4 text-center"><?= $supplier['total_po']; ?></td>
                                        <td class="py-3 px-4 text-right font-medium"><?= formatrupiah($supplier['total_value']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- WIDGET 3: ALOKASI BIAYA -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Resource Cost Allocation</h3>
                        <canvas id="costAllocationChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- LOGIKA UNTUK WIDGET 3: ALOKASI BIAYA ---
        const costCtx = document.getElementById('costAllocationChart');
        if (costCtx) {
            new Chart(costCtx, {
                type: 'doughnut',
                data: {
                    labels: <?= json_encode($cost_allocation_data['labels']); ?>,
                    datasets: [{
                        data: <?= json_encode($cost_allocation_data['values']); ?>,
                        backgroundColor: ['rgba(59, 130, 246, 0.7)', 'rgba(239, 68, 68, 0.7)', 'rgba(245, 158, 11, 0.7)'],
                        borderColor: ['#ffffff'],
                        borderWidth: 2
                    }]
                },
                options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
            });
        }

        // --- LOGIKA UNTUK WIDGET 1: PROFITABILITAS PROYEK ---
        const profitabilityCtx = document.getElementById('profitabilityChart');
        <?php if ($chart_data): ?>
        if (profitabilityCtx) {
            new Chart(profitabilityCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($chart_data['labels']); ?>,
                    datasets: [
                        { label: 'Planned Progress', data: <?= json_encode($chart_data['planned']); ?>, borderColor: 'rgba(22, 163, 74, 1)', backgroundColor: 'rgba(22, 163, 74, 0.1)', tension: 0.1, borderDash: [5, 5] },
                        { label: 'Actual Progress', data: <?= json_encode($chart_data['progress']); ?>, borderColor: 'rgba(59, 130, 246, 1)', backgroundColor: 'rgba(59, 130, 246, 0.1)', tension: 0.1, fill: true },
                        { label: 'Actual Cost', data: <?= json_encode($chart_data['cost']); ?>, borderColor: 'rgba(239, 68, 68, 1)', backgroundColor: 'rgba(239, 68, 68, 0.1)', tension: 0.1 }
                    ]
                },
                options: {
                    responsive: true,
                    scales: { y: { beginAtZero: true, ticks: { callback: value => value + '%' } } }
                }
            });
        }
        <?php endif; ?>
    });
    </script>
</body>
</html>
