<?php
require 'src/function.php';
require 'src/cek.php';

// Ambil semua data master
$materials = mysqli_query($conn, "SELECT * FROM master_materials ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
$labors = mysqli_query($conn, "SELECT * FROM master_labor ORDER BY role ASC")->fetch_all(MYSQLI_ASSOC);
$equipments = mysqli_query($conn, "SELECT * FROM master_equipment ORDER BY name ASC")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Resource Management - Warehouse CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .tab-active { border-color: #2563eb; color: #1d4ed8; }
        .tab-inactive { border-color: transparent; color: #6b7280; }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <div class="mb-8">
                    <h1 class="text-3xl font-bold text-gray-800">Resource Management</h1>
                    <p class="text-gray-500">Manage master data for materials, labor, and equipment.</p>
                </div>

                <!-- Notifikasi -->
                <?php if (isset($_SESSION['message']) || isset($_SESSION['error_message'])): ?>
                <div id="notification" class="<?= isset($_SESSION['message']) ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700' ?> border-l-4 p-4 mb-6 rounded-lg relative" role="alert">
                    <p><?= htmlspecialchars($_SESSION['message'] ?? $_SESSION['error_message']); ?></p>
                    <button onclick="document.getElementById('notification').style.display='none'" class="absolute top-0 bottom-0 right-0 px-4 py-3"><i class="fas fa-times"></i></button>
                </div>
                <?php unset($_SESSION['message'], $_SESSION['error_message']); endif; ?>

                <div class="border-b border-gray-200">
                    <nav class="-mb-px flex space-x-6" id="resource-tabs">
                        <a href="#materialsTab" class="tab-link py-4 px-1 border-b-2 font-medium text-sm">Materials</a>
                        <a href="#laborTab" class="tab-link py-4 px-1 border-b-2 font-medium text-sm">Labor</a>
                        <a href="#equipmentTab" class="tab-link py-4 px-1 border-b-2 font-medium text-sm">Equipment</a>
                    </nav>
                </div>

                <div id="tab-content" class="mt-6">
                    <!-- Materials Tab -->
                    <div id="materialsTab" class="tab-pane">
                        <div class="flex justify-end mb-4">
                            <button onclick="openModal('materials', 'add')" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Add Material</button>
                        </div>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-6 py-3">Name</th><th class="px-6 py-3">Unit</th><th class="px-6 py-3 text-right">Standard Price</th><th class="px-6 py-3 text-center">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach($materials as $item): ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($item['name']) ?></td>
                                        <td class="px-6 py-4"><?= htmlspecialchars($item['unit']) ?></td>
                                        <td class="px-6 py-4 text-right"><?= formatrupiah($item['standard_price']) ?></td>
                                        <td class="px-6 py-4 text-center space-x-4">
                                            <button onclick='openModal("materials", "edit", <?= json_encode($item) ?>)' class="text-yellow-500 hover:text-yellow-700"><i class="fas fa-edit fa-lg"></i></button>
                                            <button onclick='openDeleteModal("materials", <?= $item["id"] ?>, "<?= htmlspecialchars($item["name"]) ?>")' class="text-red-500 hover:text-red-700"><i class="fas fa-trash fa-lg"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Labor Tab -->
                    <div id="laborTab" class="tab-pane">
                         <div class="flex justify-end mb-4">
                            <button onclick="openModal('labor', 'add')" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Add Labor Role</button>
                        </div>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-6 py-3">Role</th><th class="px-6 py-3 text-right">Daily Rate</th><th class="px-6 py-3 text-center">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach($labors as $item): ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($item['role']) ?></td>
                                        <td class="px-6 py-4 text-right"><?= formatrupiah($item['daily_rate']) ?></td>
                                        <td class="px-6 py-4 text-center space-x-4">
                                            <button onclick='openModal("labor", "edit", <?= json_encode($item) ?>)' class="text-yellow-500 hover:text-yellow-700"><i class="fas fa-edit fa-lg"></i></button>
                                            <button onclick='openDeleteModal("labor", <?= $item["id"] ?>, "<?= htmlspecialchars($item["role"]) ?>")' class="text-red-500 hover:text-red-700"><i class="fas fa-trash fa-lg"></i></button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <!-- Equipment Tab -->
                    <div id="equipmentTab" class="tab-pane">
                        <div class="flex justify-end mb-4">
                            <button onclick="openModal('equipment', 'add')" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700"><i class="fas fa-plus mr-2"></i>Add Equipment</button>
                        </div>
                        <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                            <table class="w-full text-sm">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-50"><tr><th class="px-6 py-3">Name</th><th class="px-6 py-3 text-right">Hourly Rate</th><th class="px-6 py-3 text-center">Actions</th></tr></thead>
                                <tbody>
                                    <?php foreach($equipments as $item): ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <td class="px-6 py-4 font-medium text-gray-900"><?= htmlspecialchars($item['name']) ?></td>
                                        <td class="px-6 py-4 text-right"><?= formatrupiah($item['hourly_rate']) ?></td>
                                        <td class="px-6 py-4 text-center space-x-4">
                                            <button onclick='openModal("equipment", "edit", <?= json_encode($item) ?>)' class="text-yellow-500 hover:text-yellow-700"><i class="fas fa-edit fa-lg"></i></button>
                                            <button onclick='openDeleteModal("equipment", <?= $item["id"] ?>, "<?= htmlspecialchars($item["name"]) ?>")' class="text-red-500 hover:text-red-700"><i class="fas fa-trash fa-lg"></i></button>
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

    <!-- Universal Add/Edit Modal -->
    <div id="resourceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-lg shadow-lg rounded-md bg-white">
            <form method="post" action="handlers/resource_handler.php">
                <input type="hidden" name="id" id="resource-id">
                <div class="flex justify-between items-center border-b pb-3 mb-6">
                    <h3 class="text-xl font-semibold text-gray-800" id="modalTitle"></h3>
                    <button type="button" class="close-modal-btn text-gray-400 hover:text-gray-600"><i class="fas fa-times fa-lg"></i></button>
                </div>
                <div id="modal-body" class="space-y-4"></div>
                <div class="flex justify-end space-x-2 mt-8">
                    <button type="button" class="close-modal-btn px-4 py-2 bg-gray-200 text-gray-800 rounded-md">Cancel</button>
                    <button type="submit" id="modalSubmitBtn" class="px-4 py-2 bg-blue-600 text-white rounded-md">Save</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Universal Delete Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <form method="post" action="handlers/resource_handler.php">
                <input type="hidden" name="id" id="delete-id">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100"><i class="fas fa-exclamation-triangle text-red-600 fa-lg"></i></div>
                    <h3 class="text-lg font-medium text-gray-900 mt-4">Delete Resource</h3>
                    <p class="text-sm text-gray-500 mt-2">Are you sure you want to delete <strong id="delete-name"></strong>? This cannot be undone.</p>
                    <div class="flex justify-center space-x-2 mt-6">
                        <button type="button" class="close-delete-modal-btn px-4 py-2 bg-gray-200 text-gray-800 rounded-md w-24">Cancel</button>
                        <button type="submit" id="deleteSubmitBtn" class="px-4 py-2 bg-red-600 text-white rounded-md w-24">Delete</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // --- Tab Management ---
        const tabs = document.querySelectorAll('.tab-link');
        const tabPanes = document.querySelectorAll('.tab-pane');
        tabs.forEach(tab => {
            tab.addEventListener('click', e => {
                e.preventDefault();
                tabs.forEach(t => t.classList.replace('tab-active', 'tab-inactive'));
                tab.classList.replace('tab-inactive', 'tab-active');
                tabPanes.forEach(p => p.style.display = 'none');
                document.querySelector(tab.getAttribute('href')).style.display = 'block';
            });
        });
        tabs[0].click(); // Activate first tab by default

        // --- Modal Management ---
        const resourceModal = document.getElementById('resourceModal');
        const deleteModal = document.getElementById('deleteModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalBody = document.getElementById('modal-body');
        const modalSubmitBtn = document.getElementById('modalSubmitBtn');
        const resourceIdInput = document.getElementById('resource-id');
        const deleteIdInput = document.getElementById('delete-id');
        const deleteNameSpan = document.getElementById('delete-name');
        const deleteSubmitBtn = document.getElementById('deleteSubmitBtn');

        const modalTemplates = {
            materials: {
                title: (action) => `${action === 'add' ? 'Add' : 'Edit'} Material`,
                body: (data = {}) => `
                    <div><label class="block text-sm font-medium">Name*</label><input type="text" name="name" value="${data.name || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required></div>
                    <div class="grid grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium">Unit*</label><input type="text" name="unit" value="${data.unit || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required></div>
                        <div><label class="block text-sm font-medium">Standard Price*</label><input type="number" name="standard_price" value="${data.standard_price || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required step="0.01"></div>
                    </div>`
            },
            labor: {
                title: (action) => `${action === 'add' ? 'Add' : 'Edit'} Labor Role`,
                body: (data = {}) => `
                    <div><label class="block text-sm font-medium">Role*</label><input type="text" name="role" value="${data.role || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required></div>
                    <div><label class="block text-sm font-medium">Daily Rate*</label><input type="number" name="daily_rate" value="${data.daily_rate || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required step="0.01"></div>`
            },
            equipment: {
                title: (action) => `${action === 'add' ? 'Add' : 'Edit'} Equipment`,
                body: (data = {}) => `
                    <div><label class="block text-sm font-medium">Name*</label><input type="text" name="name" value="${data.name || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required></div>
                    <div><label class="block text-sm font-medium">Hourly Rate*</label><input type="number" name="hourly_rate" value="${data.hourly_rate || ''}" class="mt-1 block w-full border-gray-300 rounded-md" required step="0.01"></div>`
            }
        };

        function openModal(type, action, data = {}) {
            const template = modalTemplates[type];
            modalTitle.textContent = template.title(action);
            modalBody.innerHTML = template.body(data);
            resourceIdInput.value = data.id || '';
            modalSubmitBtn.name = `${action}_master_${type}`;
            resourceModal.classList.remove('hidden');
        }

        function openDeleteModal(type, id, name) {
            deleteIdInput.value = id;
            deleteNameSpan.textContent = name;
            deleteSubmitBtn.name = `delete_master_${type}`;
            deleteModal.classList.remove('hidden');
        }

        document.querySelectorAll('.close-modal-btn').forEach(btn => btn.addEventListener('click', () => resourceModal.classList.add('hidden')));
        document.querySelectorAll('.close-delete-modal-btn').forEach(btn => btn.addEventListener('click', () => deleteModal.classList.add('hidden')));
    </script>
</body>
</html>
