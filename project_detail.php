<?php
/**
 * project_detail.php
 * Halaman ini adalah pusat kendali untuk satu proyek konstruksi.
 * Halaman ini menampilkan semua informasi vital terkait proyek, termasuk:
 * - Ringkasan dan progres (Dashboard & S-Curve)
 * - Rincian anggaran (RAB) dan sub-tugas (Work Items)
 * - Analisis biaya riil vs. anggaran
 * - Jadwal rencana (Planned S-Curve)
 * - Laporan harian dan change orders
 * Versi: Final 5.0
 * Fitur: Lengkap, Aman, Teroptimasi, dan Terkomentari Penuh.
 */

// Memuat fungsi inti dan melakukan pengecekan sesi login
require 'src/function.php';
require 'src/cek.php';

// =================================================================
// BAGIAN 1: VALIDASI & PENGAMBILAN DATA PROYEK UTAMA
// =================================================================

// Mengambil ID proyek dari parameter URL dan memastikan nilainya adalah integer yang valid.
$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($project_id <= 0) {
    // Jika ID tidak valid atau tidak ada, arahkan pengguna kembali ke halaman daftar proyek untuk mencegah error.
    header("Location: projects.php");
    exit;
}

// Mengambil data detail proyek utama dari tabel 'projects'.
// Menggunakan prepared statement (mysqli_prepare) adalah praktik keamanan terbaik untuk mencegah SQL Injection.
$stmt_project = mysqli_prepare($conn, "SELECT * FROM projects WHERE id = ?");
mysqli_stmt_bind_param($stmt_project, "i", $project_id);
mysqli_stmt_execute($stmt_project);
$project = mysqli_stmt_get_result($stmt_project)->fetch_assoc();

// Jika query tidak menghasilkan data (proyek tidak ditemukan), hentikan eksekusi skrip dengan pesan yang jelas.
if (!$project) {
    die("Kesalahan: Proyek dengan ID yang diberikan tidak ditemukan.");
}

// =================================================================
// BAGIAN 2: PENGAMBILAN SEMUA DATA TERKAIT PROYEK SECARA EFISIEN
// =================================================================

// --- Mengambil semua Sub-Tugas (Work Items) beserta kalkulasi budget dan biaya riil ---
// Query ini melakukan subquery untuk menghitung total anggaran dan total biaya riil untuk setiap sub-tugas.
$stmt_work_items = mysqli_prepare($conn, "
    SELECT 
        wi.*, 
        COALESCE((SELECT SUM(bi.total_amount) FROM budget_items bi WHERE bi.work_item_id = wi.id), 0) as budget_calculated,
        (
            COALESCE((SELECT SUM(po.total_amount) FROM purchase_orders po WHERE po.work_item_id = wi.id AND po.status != 'Cancelled'), 0)
        ) as cost_real
    FROM work_items wi 
    WHERE wi.project_id = ? 
    ORDER BY wi.id ASC
");
mysqli_stmt_bind_param($stmt_work_items, "i", $project_id);
mysqli_stmt_execute($stmt_work_items);
$work_items_result = mysqli_stmt_get_result($stmt_work_items);

// Memproses hasil query ke dalam array yang terstruktur untuk kemudahan penggunaan di frontend.
$work_items = [];
$all_work_item_budgets = [];
$work_item_ids_for_query = [];
while ($item = mysqli_fetch_assoc($work_items_result)) {
    $item['budget_items'] = []; // Inisialisasi array kosong untuk item budget
    $work_items[$item['id']] = $item;
    $all_work_item_budgets[$item['id']] = (float)$item['budget_calculated'];
    $work_item_ids_for_query[] = $item['id'];
}
$total_project_budget = array_sum($all_work_item_budgets);

// --- Mengambil semua Item Anggaran (Budget Items) untuk semua sub-tugas dalam satu query ---
// Ini lebih efisien daripada melakukan query di dalam loop.
if (!empty($work_item_ids_for_query)) {
    $ids_string = implode(',', $work_item_ids_for_query);
    $budget_items_query = "
        SELECT bi.*, CASE 
            WHEN bi.resource_type = 'Material' THEN mm.name 
            WHEN bi.resource_type = 'Labor' THEN ml.role 
            ELSE me.name 
        END as resource_name
        FROM budget_items bi
        LEFT JOIN master_materials mm ON bi.resource_id = mm.id AND bi.resource_type = 'Material'
        LEFT JOIN master_labor ml ON bi.resource_id = ml.id AND bi.resource_type = 'Labor'
        LEFT JOIN master_equipment me ON bi.resource_id = me.id AND bi.resource_type = 'Equipment'
        WHERE bi.work_item_id IN ($ids_string) ORDER BY bi.id ASC";
    $all_budget_items_result = mysqli_query($conn, $budget_items_query);
    while ($budget_item = mysqli_fetch_assoc($all_budget_items_result)) {
        // Memasukkan data item budget ke dalam array sub-tugas yang sesuai.
        $work_items[$budget_item['work_item_id']]['budget_items'][] = $budget_item;
    }
}

// --- Mengambil data pendukung lainnya menggunakan prepared statements ---
// Laporan Harian
$stmt_daily_reports = mysqli_prepare($conn, "SELECT dr.*, u.name as user_name FROM daily_reports dr JOIN users u ON dr.user_id = u.id WHERE dr.project_id = ? ORDER BY dr.report_date DESC");
mysqli_stmt_bind_param($stmt_daily_reports, "i", $project_id);
mysqli_stmt_execute($stmt_daily_reports);
$daily_reports = mysqli_stmt_get_result($stmt_daily_reports)->fetch_all(MYSQLI_ASSOC);

// Change Orders
$stmt_change_orders = mysqli_prepare($conn, "SELECT co.*, u.name as user_name, approver.name as approver_name FROM change_orders co JOIN users u ON co.user_id = u.id LEFT JOIN users approver ON co.approved_by = approver.id WHERE co.project_id = ? ORDER BY co.request_date DESC");
mysqli_stmt_bind_param($stmt_change_orders, "i", $project_id);
mysqli_stmt_execute($stmt_change_orders);
$change_orders = mysqli_stmt_get_result($stmt_change_orders)->fetch_all(MYSQLI_ASSOC);

// Jadwal Rencana Kurva-S
$stmt_schedules = mysqli_prepare($conn, "SELECT * FROM project_schedules WHERE project_id = ? ORDER BY week_number ASC");
mysqli_stmt_bind_param($stmt_schedules, "i", $project_id);
mysqli_stmt_execute($stmt_schedules);
$schedules = mysqli_stmt_get_result($stmt_schedules)->fetch_all(MYSQLI_ASSOC);


// =================================================================
// BAGIAN 3: KALKULASI KURVA-S PROGRES RIIL
// =================================================================
$s_curve_labels = [];
$s_curve_actual = [];

if ($project['start_date'] && $total_project_budget > 0) {
    // Query ini menghitung 'nilai' pekerjaan yang selesai setiap hari berdasarkan volume dan harga RAB.
    $stmt_progress_value = mysqli_prepare($conn, "
        SELECT dr.report_date, SUM(dwp.volume_completed * (bi.total_amount / bi.volume)) as daily_value
        FROM daily_work_progress dwp
        JOIN daily_reports dr ON dwp.daily_report_id = dr.id
        JOIN budget_items bi ON dwp.budget_item_id = bi.id
        WHERE dr.project_id = ? AND bi.volume > 0
        GROUP BY dr.report_date ORDER BY dr.report_date ASC
    ");
    mysqli_stmt_bind_param($stmt_progress_value, "i", $project_id);
    mysqli_stmt_execute($stmt_progress_value);
    $progress_values = mysqli_stmt_get_result($stmt_progress_value)->fetch_all(MYSQLI_ASSOC);

    if (!empty($progress_values)) {
        $weekly_cumulative_progress = [];
        $cumulative_value = 0;
        $project_start_time = strtotime($project['start_date']);
        
        // Mengakumulasi nilai harian menjadi progres kumulatif mingguan.
        foreach ($progress_values as $pv) {
            $week_number = floor((strtotime($pv['report_date']) - $project_start_time) / (7 * 86400)) + 1;
            $cumulative_value += (float)$pv['daily_value'];
            $cumulative_percentage = round(($cumulative_value / $total_project_budget) * 100, 2);
            $weekly_cumulative_progress[$week_number] = $cumulative_percentage > 100 ? 100 : $cumulative_percentage;
        }
        
        // Memformat data untuk digunakan oleh Chart.js
        $max_week = !empty($weekly_cumulative_progress) ? max(array_keys($weekly_cumulative_progress)) : 0;
        for ($i = 1; $i <= $max_week; $i++) {
            $s_curve_labels[] = "W" . $i;
            $s_curve_actual[] = $weekly_cumulative_progress[$i] ?? end($s_curve_actual) ?? 0;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Project Detail: <?= htmlspecialchars($project['name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .tab-active { border-bottom-width: 2px; border-color: #2563eb; color: #1d4ed8; font-weight: 600; }
        .tab-inactive { color: #6b7280; border-bottom-width: 2px; border-color: transparent; }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <!-- Sidebar -->
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>

        <!-- Konten Utama -->
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <!-- Header Halaman -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div>
                        <a href="projects.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Project List</a>
                        <h1 class="text-3xl font-bold text-gray-800"><?= htmlspecialchars($project['name']); ?></h1>
                        <p class="text-gray-500 flex items-center space-x-4 mt-1">
                            <span class="flex items-center"><i class="fas fa-map-marker-alt mr-2 text-gray-400"></i><?= htmlspecialchars($project['location']); ?></span>
                            <span class="text-gray-300">|</span>
                            <span class="flex items-center"><i class="fas fa-calendar-alt mr-2 text-gray-400"></i>Start Date: <?= date('d M Y', strtotime($project['start_date'])); ?></span>
                        </p>
                    </div>
                    <!-- Tombol Aksi untuk mengubah status proyek -->
                    <div class="mt-4 md:mt-0">
                        <button onclick="openModal('updateStatusModal')" class="inline-flex items-center justify-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg text-white bg-gray-600 hover:bg-gray-700">
                            <i class="fas fa-edit mr-2"></i>Update Status
                        </button>
                    </div>
                </div>

                <!-- Navigasi Tab -->
                <div class="border-b border-gray-200 mb-6">
                    <nav class="-mb-px flex space-x-6 overflow-x-auto" id="project-tabs">
                        <a href="#dashboardTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Dashboard</a>
                        <a href="#progressTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Progress</a>
                        <a href="#budgetTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Budget (RAB)</a>
                        <a href="#scheduleTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Schedule (S-Curve)</a>
                        <a href="#costTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Cost Analysis</a>
                        <a href="#dailyReportsTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Daily Reports</a>
                        <a href="#changeOrderTab" class="tab-link py-4 px-1 inline-flex items-center text-sm">Change Orders</a>
                    </nav>
                </div>

                <!-- Konten Tab -->
                <div id="tab-content">
                    <!-- TAB 1: DASHBOARD -->
                    <div id="dashboardTab" class="tab-pane">
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-xl font-bold text-gray-800 mb-4">Project S-Curve</h3>
                            <canvas id="sCurveChart"></canvas>
                        </div>
                    </div>
                    
                    <!-- TAB 2: PROGRESS -->
                    <div id="progressTab" class="tab-pane">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Work Breakdown & Progress</h3>
                            <button onclick="openModal('addWorkItemModal')" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Add Sub-Task</button>
                        </div>
                        <div class="space-y-2">
                            <?php if (empty($work_items)): ?>
                                <div class="text-center p-8 bg-white rounded-lg shadow-sm"><p class="text-gray-500">No sub-tasks added yet.</p></div>
                            <?php else: ?>
                                <?php foreach($work_items as $item): ?>
                                <div class="bg-white rounded-lg shadow-sm p-4">
                                    <div class="flex justify-between items-center">
                                        <p class="font-semibold text-gray-800"><?= htmlspecialchars($item['name']); ?></p>
                                        <p class="text-lg font-bold text-blue-600"><?= $item['progress_percentage']; ?>%</p>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2.5 mt-2">
                                        <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?= $item['progress_percentage']; ?>%;"></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- TAB 3: BUDGET (RAB) -->
                    <div id="budgetTab" class="tab-pane">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Budget Plan (RAB)</h3>
                        <div class="space-y-6">
                            <?php foreach($work_items as $item): ?>
                            <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                                <div class="p-4 bg-gray-50 border-b flex justify-between items-center">
                                    <h4 class="font-semibold text-gray-800"><?= htmlspecialchars($item['name']); ?></h4>
                                    <span class="text-sm font-bold text-gray-600">Total: <?= formatrupiah($item['budget_calculated']); ?></span>
                                </div>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead class="text-left text-gray-500"><tr class="bg-white"><th class="px-4 py-2 w-2/5">Resource</th><th class="px-4 py-2">Volume</th><th class="px-4 py-2">Unit</th><th class="px-4 py-2 text-right">Unit Price</th><th class="px-4 py-2 text-right">Total</th></tr></thead>
                                        <tbody class="divide-y divide-gray-200">
                                            <?php if(empty($item['budget_items'])): ?>
                                                <tr><td colspan="5" class="px-4 py-3 text-center text-gray-500">No budget items added.</td></tr>
                                            <?php else: ?>
                                                <?php foreach($item['budget_items'] as $b_item): ?>
                                                <tr class="hover:bg-gray-50">
                                                    <td class="px-4 py-2 font-medium text-gray-800"><?= htmlspecialchars($b_item['resource_name'] ?? '[DELETED RESOURCE]'); ?></td>
                                                    <td class="px-4 py-2"><?= htmlspecialchars($b_item['volume']); ?></td>
                                                    <td class="px-4 py-2"><?= htmlspecialchars($b_item['unit']); ?></td>
                                                    <td class="px-4 py-2 text-right"><?= formatrupiah($b_item['override_price'] ?? 0); ?></td>
                                                    <td class="px-4 py-2 text-right font-semibold"><?= formatrupiah($b_item['total_amount']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="p-4 bg-gray-50 border-t">
                                    <button onclick="openRabModal(<?= $item['id'] ?>)" class="text-sm font-medium text-blue-600 hover:text-blue-800"><i class="fas fa-plus mr-2"></i>Add Budget Item</button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- TAB 4: SCHEDULE (S-CURVE) -->
                    <div id="scheduleTab" class="tab-pane">
                        <div class="bg-white p-6 rounded-2xl shadow-md max-w-2xl mx-auto">
                            <h3 class="text-xl font-bold text-gray-800 mb-4">Planned Progress Schedule (S-Curve)</h3>
                            <p class="text-sm text-gray-500 mb-6">Input the cumulative planned progress percentage for the end of each week. This data is crucial for the Analytics Dashboard.</p>
                            <form method="POST" action="handlers/project_handler.php">
                                <input type="hidden" name="project_id" value="<?= $project_id; ?>">
                                <div id="schedule-container" class="space-y-3">
                                    <!-- Baris jadwal akan di-generate oleh JavaScript -->
                                </div>
                                <div class="flex justify-between items-center mt-6 pt-4 border-t">
                                    <button type="button" id="add-schedule-row" class="text-sm font-medium text-blue-600 hover:text-blue-800"><i class="fas fa-plus mr-2"></i>Add Week</button>
                                    <button type="submit" name="save_project_schedule" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Schedule</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- TAB 5: COST ANALYSIS -->
                    <div id="costTab" class="tab-pane">
                        <h3 class="text-xl font-bold text-gray-800 mb-4">Cost Analysis</h3>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm text-left text-gray-500">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-6 py-3">Sub-Task</th><th class="px-6 py-3 text-right">Budget</th><th class="px-6 py-3 text-right">Actual Cost</th><th class="px-6 py-3 text-right">Variance</th><th class="px-6 py-3 text-center">Status</th></tr></thead>
                                <tbody>
                                    <?php 
                                    $total_project_cost = 0; 
                                    foreach($work_items as $item): 
                                        $variance = $item['budget_calculated'] - $item['cost_real']; 
                                        $total_project_cost += $item['cost_real']; 
                                    ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <th class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($item['name']); ?></th>
                                        <td class="px-6 py-4 text-right"><?= formatrupiah($item['budget_calculated']); ?></td>
                                        <td class="px-6 py-4 text-right"><?= formatrupiah($item['cost_real']); ?></td>
                                        <td class="px-6 py-4 text-right font-bold <?= $variance >= 0 ? 'text-green-600' : 'text-red-600'; ?>"><?= formatrupiah($variance); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if ($item['budget_calculated'] > 0 && $item['cost_real'] > $item['budget_calculated']): ?>
                                                <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs bg-red-100 text-red-800">Over Budget</span>
                                            <?php elseif ($item['cost_real'] > 0): ?>
                                                <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs bg-green-100 text-green-800">On Track</span>
                                            <?php else: ?>
                                                <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs bg-gray-100 text-gray-800">No Cost</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="bg-gray-800 text-white font-semibold">
                                    <tr>
                                        <td class="px-6 py-3">TOTAL PROJECT</td>
                                        <td class="px-6 py-3 text-right"><?= formatrupiah($total_project_budget); ?></td>
                                        <td class="px-6 py-3 text-right"><?= formatrupiah($total_project_cost); ?></td>
                                        <td class="px-6 py-3 text-right"><?= formatrupiah($total_project_budget - $total_project_cost); ?></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    
                    <!-- TAB 6: DAILY REPORTS -->
                    <div id="dailyReportsTab" class="tab-pane">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Daily Reports</h3>
                            <a href="daily_report_create.php?project_id=<?= $project_id; ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Create New Report</a>
                        </div>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm text-left text-gray-500">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-6 py-3">Report Date</th><th class="px-6 py-3">Reported By</th><th class="px-6 py-3">Weather</th><th class="px-6 py-3 text-center">Action</th></tr></thead>
                                <tbody>
                                    <?php if(empty($daily_reports)): ?><tr><td colspan="4" class="text-center py-10 text-gray-500">No daily reports found.</td></tr><?php endif; ?>
                                    <?php foreach($daily_reports as $report): ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-6 py-4 font-semibold text-gray-900"><?= date('l, d F Y', strtotime($report['report_date'])); ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($report['user_name']); ?></td>
                                        <td class="px-6 py-4 text-xs">Morning: <?= $report['weather_morning']; ?><br>Afternoon: <?= $report['weather_afternoon']; ?></td>
                                        <td class="px-6 py-4 text-center"><a href="daily_report_detail.php?id=<?= $report['id']; ?>" class="font-medium text-blue-600 hover:underline">View Details</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- TAB 7: CHANGE ORDERS -->
                    <div id="changeOrderTab" class="tab-pane">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-xl font-bold text-gray-800">Change Orders</h3>
                            <button onclick="openModal('addChangeOrderModal')" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Submit C.O.</button>
                        </div>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-4 py-2">Title</th><th class="px-4 py-2 text-right">Cost Impact</th><th class="px-4 py-2 text-center">Status</th><th class="px-4 py-2 text-center">Actions</th></tr></thead>
                                <tbody class="divide-y divide-gray-200">
                                    <?php if(empty($change_orders)): ?><tr><td colspan="4" class="text-center py-10 text-gray-500">No change orders found.</td></tr><?php endif; ?>
                                    <?php foreach($change_orders as $co): 
                                        $status_badge = 'bg-yellow-100 text-yellow-800';
                                        if ($co['status'] == 'Approved') $status_badge = 'bg-green-100 text-green-800';
                                        if ($co['status'] == 'Rejected') $status_badge = 'bg-red-100 text-red-800';
                                    ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-2"><p class="font-semibold"><?= htmlspecialchars($co['title']); ?></p><small class="text-gray-500">by <?= htmlspecialchars($co['user_name']); ?> on <?= date('d M Y', strtotime($co['request_date'])); ?></small></td>
                                        <td class="px-4 py-2 text-right font-medium <?= $co['cost_impact'] >= 0 ? 'text-green-600' : 'text-red-600'; ?>"><?= formatrupiah($co['cost_impact']); ?></td>
                                        <td class="px-4 py-2 text-center"><span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?= $status_badge; ?>"><?= $co['status']; ?></span></td>
                                        <td class="px-4 py-2 text-center">
                                            <?php if($co['status'] == 'Pending'): ?>
                                            <div class="flex justify-center space-x-2">
                                                <button onclick="openApprovalModal(<?= $co['id'] ?>, '<?= htmlspecialchars(addslashes($co['title'])) ?>', 'Approved')" class="text-green-500 hover:text-green-700"><i class="fas fa-check-circle fa-lg"></i></button>
                                                <button onclick="openApprovalModal(<?= $co['id'] ?>, '<?= htmlspecialchars(addslashes($co['title'])) ?>', 'Rejected')" class="text-red-500 hover:text-red-700"><i class="fas fa-times-circle fa-lg"></i></button>
                                            </div>
                                            <?php else: ?><small class="text-gray-500">By: <?= htmlspecialchars($co['approver_name'] ?? 'N/A'); ?></small><?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- ================================================================= -->
    <!-- MODALS (Jendela Pop-up) -->
    <!-- ================================================================= -->
    
    <!-- Modal: Update Status Proyek -->
    <div id="updateStatusModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-md">
            <form method="post" action="handlers/project_handler.php">
                <input type="hidden" name="project_id" value="<?= $project_id; ?>">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Update Project Status</h3>
                <p class="text-sm text-gray-500 mb-4">Current Status: <strong class="font-semibold"><?= htmlspecialchars($project['status']); ?></strong></p>
                <div>
                    <label for="new_status" class="block text-sm font-medium text-gray-700">New Status*</label>
                    <select id="new_status" name="new_status" class="mt-1 block w-full rounded-md border-gray-300" required>
                        <option value="Planning" <?= $project['status'] == 'Planning' ? 'selected' : ''; ?>>Planning</option>
                        <option value="Ongoing" <?= $project['status'] == 'Ongoing' ? 'selected' : ''; ?>>Ongoing</option>
                        <option value="Completed" <?= $project['status'] == 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="On Hold" <?= $project['status'] == 'On Hold' ? 'selected' : ''; ?>>On Hold</option>
                        <option value="Cancelled" <?= $project['status'] == 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeModal('updateStatusModal')" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" name="update_project_status" class="px-4 py-2 bg-blue-600 text-white rounded-md">Save Status</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Work Item -->
    <div id="addWorkItemModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-lg">
            <form method="post" action="handlers/project_handler.php">
                <input type="hidden" name="project_id" value="<?= $project_id; ?>">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add New Sub-Task</h3>
                <div class="space-y-4">
                    <div><label class="block text-sm">Sub-Task Name*</label><input type="text" name="name" class="mt-1 block w-full rounded-md border-gray-300" required></div>
                    <div><label class="block text-sm">Description</label><textarea name="description" class="mt-1 block w-full rounded-md border-gray-300" rows="3"></textarea></div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeModal('addWorkItemModal')" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" name="add_work_item" class="px-4 py-2 bg-blue-600 text-white rounded-md">Save Sub-Task</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Budget Item -->
    <div id="rabModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-2xl">
            <form method="post" action="handlers/project_handler.php">
                <input type="hidden" name="project_id" value="<?= $project_id; ?>"><input type="hidden" name="work_item_id" id="rab-work-item-id">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Add Budget Item</h3>
                <div class="space-y-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-sm">Resource Type*</label><select id="resource-type-select" name="resource_type" class="mt-1 block w-full rounded-md border-gray-300" required><option value="">Select...</option><option value="Material">Material</option><option value="Labor">Labor</option><option value="Equipment">Equipment</option></select></div>
                        <div><label class="block text-sm">Resource*</label><select id="resource-id-select" name="resource_id" class="mt-1 block w-full rounded-md border-gray-300" required disabled><option value="">Select Type First</option></select></div>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div><label class="block text-sm">Volume*</label><input type="number" name="volume" class="mt-1 block w-full rounded-md border-gray-300" required step="0.01"></div>
                        <div><label class="block text-sm">Unit</label><input type="text" name="unit" id="rab-unit" class="mt-1 block w-full rounded-md bg-gray-100" readonly></div>
                        <div><label class="block text-sm">Unit Price (Override)</label><input type="number" name="override_price" id="rab-price" class="mt-1 block w-full rounded-md border-gray-300" step="0.01" placeholder="Use standard"></div>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeModal('rabModal')" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" name="add_budget_item" class="px-4 py-2 bg-blue-600 text-white rounded-md">Add Item</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Add Change Order -->
    <div id="addChangeOrderModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-lg">
            <form method="POST" action="handlers/project_handler.php">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Submit Change Order</h3>
                <input type="hidden" name="project_id" value="<?= $project_id; ?>">
                <div class="space-y-4">
                    <div><label class="block text-sm">Title*</label><input type="text" name="title" class="mt-1 block w-full rounded-md border-gray-300" required></div>
                    <div><label class="block text-sm">Description*</label><textarea name="description" class="mt-1 block w-full rounded-md border-gray-300" rows="3" required></textarea></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-sm">Cost Impact (Rp)</label><input type="number" name="cost_impact" class="mt-1 block w-full rounded-md border-gray-300" value="0"></div>
                        <div><label class="block text-sm">Time Impact (Days)</label><input type="number" name="time_impact_days" class="mt-1 block w-full rounded-md border-gray-300" value="0"></div>
                    </div>
                    <input type="hidden" name="request_date" value="<?= date('Y-m-d'); ?>">
                </div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeModal('addChangeOrderModal')" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" name="add_change_order" class="px-4 py-2 bg-blue-600 text-white rounded-md">Submit Request</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Approval Change Order -->
    <div id="approvalModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl w-full max-w-md">
            <form method="post" action="handlers/project_handler.php">
                <h3 class="text-lg font-medium text-gray-900" id="approvalModalLabel">Confirm Action</h3>
                <input type="hidden" name="project_id" value="<?= $project_id; ?>"><input type="hidden" name="change_order_id" id="co_id_input"><input type="hidden" name="new_status" id="co_action_input">
                <p class="text-sm text-gray-500 mt-2">Are you sure you want to <strong id="action_text"></strong> this request: <strong id="co_title_text" class="block mt-1"></strong>?</p>
                <div class="mt-4"><label class="block text-sm">Notes (Optional)</label><textarea name="approval_notes" class="mt-1 block w-full rounded-md border-gray-300" rows="3"></textarea></div>
                <div class="flex justify-end space-x-2 mt-6">
                    <button type="button" onclick="closeModal('approvalModal')" class="px-4 py-2 bg-gray-200 rounded-md">Cancel</button>
                    <button type="submit" name="update_change_order_status" class="px-4 py-2 text-white rounded-md" id="confirm_action_btn">Confirm</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- LOGIKA UTAMA JAVASCRIPT ---

        // --- Logika Navigasi Tab ---
        const tabs = document.querySelectorAll('.tab-link');
        const tabPanes = document.querySelectorAll('.tab-pane');
        const switchTab = (targetId) => {
            tabPanes.forEach(pane => pane.style.display = 'none');
            tabs.forEach(tab => {
                tab.classList.remove('tab-active');
                tab.classList.add('tab-inactive');
            });
            const targetPane = document.querySelector(targetId);
            if (targetPane) {
                targetPane.style.display = 'block';
            }
            const activeTab = document.querySelector(`a[href="${targetId}"]`);
            if (activeTab) {
                activeTab.classList.add('tab-active');
                activeTab.classList.remove('tab-inactive');
            }
        };
        tabs.forEach(tab => {
            tab.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                window.location.hash = targetId.substring(1);
                switchTab(targetId);
            });
        });
        let initialTab = window.location.hash ? window.location.hash : '#dashboardTab';
        if (!document.querySelector(initialTab)) {
            initialTab = '#dashboardTab';
        }
        switchTab(initialTab);

        // --- Logika Modal Universal ---
        window.openModal = (modalId) => document.getElementById(modalId).classList.remove('hidden');
        window.closeModal = (modalId) => document.getElementById(modalId).classList.add('hidden');

        // --- Logika untuk S-Curve Chart ---
        const sCurveCtx = document.getElementById('sCurveChart');
        if (sCurveCtx) {
            new Chart(sCurveCtx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($s_curve_labels); ?>,
                    datasets: [{
                        label: 'Actual Progress (%)',
                        data: <?= json_encode($s_curve_actual); ?>,
                        borderColor: 'rgb(59, 130, 246)',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        fill: true,
                        tension: 0.2
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            ticks: { callback: value => value + '%' }
                        }
                    }
                }
            });
        }

        // --- Logika Modal RAB (Budget) ---
        let resourcesCache = { Material: null, Labor: null, Equipment: null };
        window.openRabModal = function(workItemId) {
            document.getElementById('rab-work-item-id').value = workItemId;
            openModal('rabModal');
        }
        const resourceTypeSelect = document.getElementById('resource-type-select');
        const resourceIdSelect = document.getElementById('resource-id-select');
        resourceTypeSelect.addEventListener('change', async function() {
            const type = this.value;
            resourceIdSelect.disabled = true;
            resourceIdSelect.innerHTML = '<option value="">Loading...</option>';
            if (!type) { resourceIdSelect.innerHTML = '<option value="">Select Type First</option>'; return; }
            if (!resourcesCache[type]) {
                try {
                    const response = await fetch(`handlers/api_handler.php?get_resources=${type}`);
                    resourcesCache[type] = await response.json();
                } catch (error) { console.error('Failed to fetch resources:', error); resourceIdSelect.innerHTML = '<option value="">Error</option>'; return; }
            }
            let options = '<option value="">Select Resource...</option>';
            resourcesCache[type].forEach(res => { options += `<option value="${res.id}" data-unit="${res.unit}" data-price="${res.standard_price}">${res.name}</option>`; });
            resourceIdSelect.innerHTML = options;
            resourceIdSelect.disabled = false;
        });
        resourceIdSelect.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            document.getElementById('rab-unit').value = selected.dataset.unit || '';
            document.getElementById('rab-price').placeholder = selected.dataset.price ? `Std: ${parseFloat(selected.dataset.price).toLocaleString('id-ID')}` : 'Use standard';
        });

        // --- Logika Modal Approval Change Order ---
        window.openApprovalModal = function(coId, coTitle, action) {
            document.getElementById('co_id_input').value = coId;
            document.getElementById('co_title_text').textContent = coTitle;
            document.getElementById('co_action_input').value = action;
            document.getElementById('action_text').textContent = action.toLowerCase();
            const confirmBtn = document.getElementById('confirm_action_btn');
            confirmBtn.className = 'px-4 py-2 text-white rounded-md';
            confirmBtn.classList.add(action === 'Approved' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700');
            confirmBtn.textContent = 'Yes, ' + action;
            openModal('approvalModal');
        }
        
        // --- [LOGIKA SEMPURNA] Untuk mengelola form jadwal S-Curve ---
        const scheduleContainer = document.getElementById('schedule-container');
        const addScheduleBtn = document.getElementById('add-schedule-row');
        const existingSchedules = <?= json_encode($schedules); ?>;

        const reindexWeeks = () => {
            const rows = scheduleContainer.querySelectorAll('.schedule-row');
            rows.forEach((row, i) => {
                const weekNumber = i + 1;
                row.querySelector('label').textContent = `Week ${weekNumber}`;
                const hiddenInput = row.querySelector('input[name*="[week_number]"]');
                if(hiddenInput) hiddenInput.value = weekNumber;
                const progressInput = row.querySelector('input[name*="[planned_progress]"]');
                if(progressInput) progressInput.name = `schedule[${i}][planned_progress]`;
                if(hiddenInput) hiddenInput.name = `schedule[${i}][week_number]`;
            });
        };

        const createScheduleRow = (weekData = null) => {
            const index = scheduleContainer.querySelectorAll('.schedule-row').length;
            const row = document.createElement('div');
            row.className = 'grid grid-cols-12 gap-3 items-center schedule-row';
            
            const weekNumber = weekData ? weekData.week_number : index + 1;
            const progressValue = weekData ? weekData.planned_progress : '';

            row.innerHTML = `
                <div class="col-span-4">
                    <label class="text-sm font-medium text-gray-700">Week ${weekNumber}</label>
                    <input type="hidden" name="schedule[${index}][week_number]" value="${weekNumber}">
                </div>
                <div class="col-span-6">
                    <div class="relative">
                        <input type="number" name="schedule[${index}][planned_progress]" value="${progressValue}" class="block w-full border-gray-300 rounded-md shadow-sm pr-10 text-right" placeholder="e.g., 25" min="0" max="100" required>
                        <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                            <span class="text-gray-500 sm:text-sm">%</span>
                        </div>
                    </div>
                </div>
                <div class="col-span-2 flex justify-end">
                    <button type="button" class="remove-schedule-row text-red-500 hover:text-red-700 h-10 w-10 flex items-center justify-center rounded-lg hover:bg-red-50"><i class="fas fa-trash"></i></button>
                </div>
            `;
            scheduleContainer.appendChild(row);
        };

        if (existingSchedules.length > 0) {
            existingSchedules.forEach(schedule => createScheduleRow(schedule));
        } else {
            createScheduleRow(); 
        }

        addScheduleBtn.addEventListener('click', () => {
            createScheduleRow();
            reindexWeeks();
        });

        scheduleContainer.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.remove-schedule-row');
            if (removeBtn) {
                removeBtn.closest('.schedule-row').remove();
                reindexWeeks();
            }
        });
    });
    </script>
</body>
</html>
