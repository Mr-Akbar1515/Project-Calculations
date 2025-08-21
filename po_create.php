<?php
require 'src/function.php';
require 'src/cek.php';

// Mengambil data dinamis dari database untuk dropdown
// Query mengambil proyek dengan status 'Planning' dan 'Ongoing'
$projects_query = mysqli_query($conn, "SELECT id, name FROM projects WHERE status IN ('Ongoing', 'Planning') ORDER BY name ASC");
$suppliers_query = mysqli_query($conn, "SELECT id_supplier, nama_supplier FROM suppliers ORDER BY nama_supplier ASC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Create Purchase Order - Warehouse CMS</title>
    <!-- Menggunakan CDN Tailwind CSS & Font Awesome -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <!-- Font Google Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        /* Style kustom untuk input number tanpa panah */
        input[type='number']::-webkit-inner-spin-button,
        input[type='number']::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type='number'] {
            -moz-appearance: textfield;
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
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
                    <div>
                        <a href="purchase_orders.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to PO List</a>
                        <h1 class="text-3xl font-bold text-gray-800">Create New Purchase Order</h1>
                        <p class="text-gray-500">Fill in the details below to create a new PO.</p>
                    </div>
                </div>

                <!-- Form Utama -->
                <form method="POST" action="handlers/po_handler.php" class="space-y-8">
                    <!-- Bagian 1: Purchase Type -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6 flex items-center">
                            <span class="bg-blue-600 text-white rounded-full h-8 w-8 text-sm flex items-center justify-center mr-3">1</span>
                            Purchase Type
                        </h3>
                        <div>
                            <label for="purchase_type" class="block text-sm font-medium text-gray-700 mb-1">Select PO Type*</label>
                            <select id="purchase_type" name="purchase_type" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                <option value="Project-Based">Project-Based (For a specific construction task)</option>
                                <option value="General">General / Operational (For general warehouse needs)</option>
                            </select>
                        </div>
                    </div>

                    <!-- Bagian 2: PO Details -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6 flex items-center">
                            <span class="bg-blue-600 text-white rounded-full h-8 w-8 text-sm flex items-center justify-center mr-3">2</span>
                            PO Details
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <!-- Kolom untuk Proyek, hanya muncul jika diperlukan -->
                            <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6" id="project_fields">
                                <div>
                                    <label for="project_id" class="block text-sm font-medium text-gray-700 mb-1">For Project*</label>
                                    <select id="project_id" name="project_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                        <option value="">-- Select Project --</option>
                                        <?php mysqli_data_seek($projects_query, 0); while($p = mysqli_fetch_assoc($projects_query)): ?>
                                        <option value="<?= $p['id']; ?>"><?= htmlspecialchars($p['name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div>
                                    <label for="work_item_id" class="block text-sm font-medium text-gray-700 mb-1">For Sub-Task (Optional)</label>
                                    <select id="work_item_id" name="work_item_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" disabled>
                                        <option value="">-- Select project first --</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-1">Supplier*</label>
                                <select id="supplier_id" name="supplier_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" required>
                                    <option value="">-- Select Supplier --</option>
                                    <?php mysqli_data_seek($suppliers_query, 0); while($s = mysqli_fetch_assoc($suppliers_query)): ?>
                                    <option value="<?= $s['id_supplier']; ?>"><?= htmlspecialchars($s['nama_supplier']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div>
                                <label for="order_date" class="block text-sm font-medium text-gray-700 mb-1">Order Date*</label>
                                <input type="date" id="order_date" name="order_date" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                        </div>
                    </div>

                    <!-- Bagian 3: Items -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6 flex items-center">
                             <span class="bg-blue-600 text-white rounded-full h-8 w-8 text-sm flex items-center justify-center mr-3">3</span>
                            Items
                        </h3>
                        <div id="po-items-container" class="space-y-3"></div>
                        <button type="button" id="add-item-btn" class="mt-4 text-sm font-medium text-blue-600 hover:text-blue-800"><i class="fas fa-plus mr-2"></i>Add Another Item</button>
                    </div>

                    <!-- Bagian 4: Payment Details -->
                     <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6 flex items-center">
                             <span class="bg-blue-600 text-white rounded-full h-8 w-8 text-sm flex items-center justify-center mr-3">4</span>
                            Payment Details
                        </h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Total Amount</label>
                                <input type="text" id="total_amount_display" class="mt-1 block w-full rounded-md border-gray-200 bg-gray-100 shadow-sm text-right font-semibold" readonly value="Rp 0">
                            </div>
                            <div>
                                <label for="amount_paid" class="block text-sm font-medium text-gray-700">Amount Paid (DP)*</label>
                                <input type="number" id="amount_paid" name="amount_paid" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-right focus:border-blue-500 focus:ring-blue-500" step="1000" value="0" required>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Remaining Balance</label>
                                <input type="text" id="remaining_balance_display" class="mt-1 block w-full rounded-md border-gray-200 bg-gray-100 shadow-sm text-right font-semibold" readonly value="Rp 0">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Tombol Aksi -->
                    <div class="flex justify-end space-x-3">
                        <a href="purchase_orders.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                        <button type="submit" name="create_new_po" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Purchase Order</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- VARIABEL GLOBAL ---
            const container = document.getElementById('po-items-container');
            const addItemBtn = document.getElementById('add-item-btn');
            let itemIndex = 0;

            // --- FUNGSI PEMBANTU ---
            // Fungsi untuk memformat angka menjadi format Rupiah
            const formatRupiah = (num) => {
                return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
            };

            // --- FUNGSI KALKULASI TOTAL ---
            const calculateTotals = () => {
                let totalAmount = 0;
                container.querySelectorAll('.po-item-row').forEach(row => {
                    const qty = parseFloat(row.querySelector('.item-quantity').value) || 0;
                    const price = parseFloat(row.querySelector('.item-price').value) || 0;
                    totalAmount += qty * price;
                });
                const amountPaid = parseFloat(document.getElementById('amount_paid').value) || 0;
                const remainingBalance = totalAmount - amountPaid;
                
                document.getElementById('total_amount_display').value = formatRupiah(totalAmount);
                document.getElementById('remaining_balance_display').value = formatRupiah(remainingBalance);
            };

            // --- FUNGSI PEMBUATAN BARIS ITEM ---
            const createItemRow = () => {
                const index = itemIndex++;
                const row = document.createElement('div');
                row.className = 'grid grid-cols-12 gap-3 items-center po-item-row';
                row.innerHTML = `
                    <div class="col-span-12 md:col-span-5"><input type="text" name="items[${index}][description]" class="block w-full border-gray-300 rounded-md shadow-sm text-sm" placeholder="Item Description" required></div>
                    <div class="col-span-4 md:col-span-2"><input type="number" name="items[${index}][quantity]" class="item-quantity block w-full border-gray-300 rounded-md shadow-sm text-sm text-right" placeholder="Qty" step="0.01" required></div>
                    <div class="col-span-5 md:col-span-3"><input type="number" name="items[${index}][unit_price]" class="item-price block w-full border-gray-300 rounded-md shadow-sm text-sm text-right" placeholder="Unit Price" step="1000" required></div>
                    <div class="col-span-3 md:col-span-2 flex justify-end"><button type="button" class="remove-item-btn text-red-500 hover:text-red-700 h-10 w-10 flex items-center justify-center rounded-lg hover:bg-red-50"><i class="fas fa-trash"></i></button></div>
                `;
                container.appendChild(row);
                // Tambahkan event listener ke input baru untuk kalkulasi real-time
                row.querySelectorAll('.item-quantity, .item-price').forEach(input => {
                    input.addEventListener('input', calculateTotals);
                });
            };
            
            // --- EVENT LISTENERS ---
            addItemBtn.addEventListener('click', createItemRow);
            container.addEventListener('click', function(e) {
                const removeBtn = e.target.closest('.remove-item-btn');
                if (removeBtn) {
                    removeBtn.closest('.po-item-row').remove();
                    calculateTotals();
                }
            });
            document.getElementById('amount_paid').addEventListener('input', calculateTotals);

            // Logika untuk menampilkan/menyembunyikan field proyek
            const purchaseTypeSelect = document.getElementById('purchase_type');
            const projectFields = document.getElementById('project_fields');
            const projectSelect = document.getElementById('project_id');
            purchaseTypeSelect.addEventListener('change', function() {
                if (this.value === 'Project-Based') {
                    projectFields.style.display = 'grid'; // Menggunakan grid agar responsif
                    projectSelect.required = true;
                } else {
                    projectFields.style.display = 'none';
                    projectSelect.required = false;
                    projectSelect.value = ''; // Reset nilai
                }
            });

            // Logika untuk dropdown sub-tugas dinamis
            const workItemSelect = document.getElementById('work_item_id');
            projectSelect.addEventListener('change', function() {
                const projectId = this.value;
                workItemSelect.innerHTML = '<option value="">Loading...</option>';
                workItemSelect.disabled = true;
                if (!projectId) {
                    workItemSelect.innerHTML = '<option value="">-- Select project first --</option>';
                    return;
                }
                // Fetch data dari API handler
                fetch(`handlers/api_handler.php?get_work_items=${projectId}`)
                    .then(response => response.json())
                    .then(data => {
                        let options = '<option value="">-- (Optional) Assign to Sub-Task --</option>';
                        data.forEach(item => {
                            options += `<option value="${item.id}">${item.name}</option>`;
                        });
                        workItemSelect.innerHTML = options;
                        workItemSelect.disabled = false;
                    })
                    .catch(error => {
                        console.error('Error fetching work items:', error);
                        workItemSelect.innerHTML = '<option value="">-- Error loading items --</option>';
                    });
            });

            // --- INISIALISASI ---
            // Buat satu baris item saat halaman pertama kali dimuat
            createItemRow();
        });
    </script>
</body>
</html>
