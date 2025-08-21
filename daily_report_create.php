<?php
require 'src/function.php';
require 'src/cek.php';

$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
if ($project_id <= 0) { header("Location: projects.php"); exit; }

$project_query = mysqli_prepare($conn, "SELECT name FROM projects WHERE id = ?");
mysqli_stmt_bind_param($project_query, "i", $project_id);
mysqli_stmt_execute($project_query);
$project = mysqli_stmt_get_result($project_query)->fetch_assoc();
if (!$project) { die("Project not found."); }

$work_items_query = mysqli_prepare($conn, "SELECT id, name FROM work_items WHERE project_id = ? ORDER BY name ASC");
mysqli_stmt_bind_param($work_items_query, "i", $project_id);
mysqli_stmt_execute($work_items_query);
$work_items_result = mysqli_stmt_get_result($work_items_query);
$work_items = mysqli_fetch_all($work_items_result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Create Daily Report - Warehouse CMS</title>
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
                    <a href="project_detail.php?id=<?= $project_id; ?>#dailyReportsTab" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Project Detail</a>
                    <h1 class="text-3xl font-bold text-gray-800">Create Daily Report</h1>
                    <p class="text-gray-500">For project: <strong><?= htmlspecialchars($project['name']); ?></strong></p>
                </div>

                <form method="POST" action="handlers/daily_report_handler.php" enctype="multipart/form-data" class="space-y-8">
                    <input type="hidden" name="project_id" value="<?= $project_id; ?>">

                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">General Information</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label for="report_date" class="block text-sm font-medium text-gray-700 mb-1">Report Date*</label>
                                <input type="date" name="report_date" id="report_date" value="<?= date('Y-m-d'); ?>" required class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <label for="weather_morning" class="block text-sm font-medium text-gray-700 mb-1">Weather (Morning)*</label>
                                <select name="weather_morning" id="weather_morning" required class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option>Cerah</option><option>Mendung</option><option>Hujan Ringan</option><option>Hujan Deras</option>
                                </select>
                            </div>
                            <div>
                                <label for="weather_afternoon" class="block text-sm font-medium text-gray-700 mb-1">Weather (Afternoon)*</label>
                                <select name="weather_afternoon" id="weather_afternoon" required class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                                    <option>Cerah</option><option>Mendung</option><option>Hujan Ringan</option><option>Hujan Deras</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- [REDESAIN] Bagian Work Progress -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Work Progress (Quantitative)</h3>
                        <div id="progress-container" class="space-y-4"></div>
                        <button type="button" onclick="addProgressRow()" class="mt-4 text-sm font-medium text-blue-600 hover:text-blue-800"><i class="fas fa-plus mr-2"></i>Add Progress Entry</button>
                    </div>

                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">General Notes & Issues</h3>
                        <textarea name="general_notes" id="general_notes" rows="4" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <a href="project_detail.php?id=<?= $project_id; ?>#dailyReportsTab" class="px-6 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                        <button type="submit" name="add_daily_report_v2" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Daily Report</button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <!-- Template untuk dropdown Work Items, digunakan oleh JS -->
    <template id="work-item-options-template">
        <option value="">Select Work Item...</option>
        <?php foreach($work_items as $item): ?>
        <option value="<?= $item['id']; ?>"><?= htmlspecialchars($item['name']); ?></option>
        <?php endforeach; ?>
    </template>

    <script>
        let progressIndex = 0;

        function addProgressRow() {
            const container = document.getElementById('progress-container');
            const index = progressIndex++;
            const workItemOptions = document.getElementById('work-item-options-template').innerHTML;
            
            const row = document.createElement('div');
            row.className = 'p-4 border rounded-lg space-y-3 relative';
            row.innerHTML = `
                <button type="button" onclick="this.parentElement.remove()" class="absolute -top-2.5 -right-2.5 text-red-500 bg-white rounded-full h-6 w-6 flex items-center justify-center border hover:text-red-700"><i class="fas fa-times text-xs"></i></button>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Work Item*</label>
                        <select name="progress[${index}][work_item_id]" onchange="loadBudgetItems(this, ${index})" class="work-item-select block w-full border-gray-300 rounded-md shadow-sm text-sm" required>${workItemOptions}</select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">RAB Item*</label>
                        <select name="progress[${index}][budget_item_id]" onchange="updateProgressDetails(this, ${index})" class="budget-item-select block w-full border-gray-300 rounded-md shadow-sm text-sm" required disabled>
                            <option value="">Select Work Item first...</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Volume Completed Today*</label>
                        <div class="flex items-center">
                            <input type="number" name="progress[${index}][volume_completed]" class="volume-input block w-full border-gray-300 rounded-l-md shadow-sm text-sm text-right" step="0.01" min="0" required>
                            <span class="unit-span inline-flex items-center px-3 text-sm text-gray-500 bg-gray-50 border border-l-0 border-gray-300 rounded-r-md h-10">-</span>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Description / Notes</label>
                        <input type="text" name="progress[${index}][description]" class="block w-full border-gray-300 rounded-md shadow-sm text-sm" placeholder="Optional notes...">
                    </div>
                </div>
                <div class="text-xs text-gray-500 mt-1" id="progress-info-${index}"></div>
            `;
            container.appendChild(row);
        }

        async function loadBudgetItems(selectElement, index) {
            const workItemId = selectElement.value;
            const budgetItemSelect = document.querySelector(`select[name="progress[${index}][budget_item_id]"]`);
            
            budgetItemSelect.innerHTML = '<option value="">Loading...</option>';
            budgetItemSelect.disabled = true;

            if (!workItemId) {
                budgetItemSelect.innerHTML = '<option value="">Select Work Item first...</option>';
                return;
            }

            try {
                const response = await fetch(`handlers/api_handler.php?get_budget_items=${workItemId}`);
                const budgetItems = await response.json();
                
                let options = '<option value="">Select RAB Item...</option>';
                budgetItems.forEach(item => {
                    const remaining = parseFloat(item.volume_rab) - parseFloat(item.total_completed);
                    options += `<option value="${item.id}" data-unit="${item.unit}" data-volume-rab="${item.volume_rab}" data-total-completed="${item.total_completed}">
                                    ${item.resource_name} (Remaining: ${remaining.toFixed(2)})
                                </option>`;
                });
                budgetItemSelect.innerHTML = options;
                budgetItemSelect.disabled = false;
            } catch (error) {
                console.error('Failed to load budget items:', error);
                budgetItemSelect.innerHTML = '<option value="">Error loading items</option>';
            }
        }

        function updateProgressDetails(selectElement, index) {
            const selectedOption = selectElement.options[selectElement.selectedIndex];
            const unitSpan = document.querySelector(`#progress-info-${index}`).parentElement.querySelector('.unit-span');
            const volumeInput = document.querySelector(`#progress-info-${index}`).parentElement.querySelector('.volume-input');
            const progressInfo = document.getElementById(`progress-info-${index}`);

            if (selectedOption.value) {
                const unit = selectedOption.dataset.unit;
                const volumeRab = parseFloat(selectedOption.dataset.volumeRab);
                const totalCompleted = parseFloat(selectedOption.dataset.totalCompleted);
                const remaining = volumeRab - totalCompleted;

                unitSpan.textContent = unit;
                volumeInput.max = remaining;
                progressInfo.textContent = `Total in RAB: ${volumeRab.toFixed(2)} ${unit}. Already completed: ${totalCompleted.toFixed(2)} ${unit}.`;
            } else {
                unitSpan.textContent = '-';
                volumeInput.max = null;
                progressInfo.textContent = '';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            addProgressRow();
        });
    </script>
</body>
</html>
