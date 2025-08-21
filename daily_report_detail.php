<?php
require 'src/function.php';
require 'src/cek.php';

// Validasi ID Laporan dari URL
$report_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($report_id <= 0) { header("Location: projects.php"); exit; }

// Ambil data laporan utama
$stmt_report = mysqli_prepare($conn, "
    SELECT dr.*, p.name as project_name, u.name as user_name
    FROM daily_reports dr
    JOIN projects p ON dr.project_id = p.id
    JOIN users u ON dr.user_id = u.id
    WHERE dr.id = ?
");
mysqli_stmt_bind_param($stmt_report, "i", $report_id);
mysqli_stmt_execute($stmt_report);
$report = mysqli_stmt_get_result($stmt_report)->fetch_assoc();
if (!$report) { die("Daily report not found."); }

// Ambil data terkait (manpower, equipment, progress)
$manpower = mysqli_query($conn, "SELECT dm.*, wi.name as work_item_name FROM daily_manpower dm JOIN work_items wi ON dm.work_item_id = wi.id WHERE dm.daily_report_id = $report_id")->fetch_all(MYSQLI_ASSOC);
$equipment = mysqli_query($conn, "SELECT * FROM daily_equipment WHERE daily_report_id = $report_id")->fetch_all(MYSQLI_ASSOC);
$progress = mysqli_query($conn, "SELECT dw.*, wi.name as work_item_name FROM daily_work_progress dw JOIN work_items wi ON dw.work_item_id = wi.id WHERE dw.daily_report_id = $report_id")->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Daily Report Detail - Warehouse CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; background-color: #f8fafc; } </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <div class="mb-8">
                    <a href="project_detail.php?id=<?= $report['project_id']; ?>#dailyReportsTab" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Project Detail</a>
                    <h1 class="text-3xl font-bold text-gray-800">Daily Report: <?= date('d F Y', strtotime($report['report_date'])); ?></h1>
                    <p class="text-gray-500">Project: <strong><?= htmlspecialchars($report['project_name']); ?></strong> | Reported by: <strong><?= htmlspecialchars($report['user_name']); ?></strong></p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 space-y-8">
                        <!-- Work Progress -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Work Progress</h3>
                            <div class="space-y-4">
                                <?php if(empty($progress)): ?><p class="text-gray-500">No work progress recorded for this day.</p><?php endif; ?>
                                <?php foreach($progress as $p): ?>
                                <div class="p-4 border rounded-lg">
                                    <p class="font-semibold text-gray-700"><?= htmlspecialchars($p['work_item_name']); ?></p>
                                    <p class="text-gray-600 mt-1"><?= nl2br(htmlspecialchars($p['description'])); ?></p>
                                    <?php if($p['photo_documentation']): ?>
                                    <a href="uploads/daily_progress/<?= $p['photo_documentation']; ?>" target="_blank" class="mt-2 inline-block">
                                        <img src="uploads/daily_progress/<?= $p['photo_documentation']; ?>" alt="Documentation" class="h-24 rounded-md hover:opacity-80 transition">
                                    </a>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- General Notes -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">General Notes & Issues</h3>
                            <p class="text-gray-600"><?= !empty($report['general_notes']) ? nl2br(htmlspecialchars($report['general_notes'])) : 'No general notes recorded.'; ?></p>
                        </div>
                    </div>

                    <div class="space-y-8">
                        <!-- Weather -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Weather</h3>
                            <div class="flex justify-around">
                                <div class="text-center"><p class="text-sm text-gray-500">Morning</p><p class="font-bold text-lg"><?= $report['weather_morning']; ?></p></div>
                                <div class="text-center"><p class="text-sm text-gray-500">Afternoon</p><p class="font-bold text-lg"><?= $report['weather_afternoon']; ?></p></div>
                            </div>
                        </div>
                        <!-- Manpower -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Manpower</h3>
                            <ul class="space-y-2 text-sm">
                                <?php if(empty($manpower)): ?><p class="text-gray-500 text-sm">No manpower recorded.</p><?php endif; ?>
                                <?php foreach($manpower as $m): ?>
                                <li class="flex justify-between items-center">
                                    <span class="text-gray-600"><?= htmlspecialchars($m['role']); ?> <em class="text-gray-400 text-xs">(<?= htmlspecialchars($m['work_item_name']); ?>)</em></span>
                                    <span class="font-bold text-gray-800"><?= $m['quantity']; ?></span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                        <!-- Equipment -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Equipment</h3>
                            <ul class="space-y-2 text-sm">
                                <?php if(empty($equipment)): ?><p class="text-gray-500 text-sm">No equipment recorded.</p><?php endif; ?>
                                <?php foreach($equipment as $e): ?>
                                <li class="flex justify-between items-center">
                                    <span class="text-gray-600"><?= htmlspecialchars($e['equipment_name']); ?></span>
                                    <span class="font-bold text-gray-800"><?= $e['hours_worked']; ?> hrs</span>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
