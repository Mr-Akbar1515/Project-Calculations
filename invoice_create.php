<?php
require 'src/function.php';
require 'src/cek.php';

// Mengambil data supplier untuk dropdown
$suppliers_query = mysqli_query($conn, "SELECT id_supplier, nama_supplier FROM suppliers ORDER BY nama_supplier ASC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Add New Invoice - Warehouse CMS</title>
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
                    <a href="invoices.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Invoice List</a>
                    <h1 class="text-3xl font-bold text-gray-800">Add New Invoice</h1>
                    <p class="text-gray-500">Record a new invoice received from a supplier.</p>
                </div>

                <div class="bg-white p-8 rounded-2xl shadow-md max-w-4xl mx-auto">
                    <form method="POST" action="handlers/invoice_handler.php" enctype="multipart/form-data" class="space-y-6">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="supplier_id" class="block text-sm font-medium text-gray-700 mb-1">Supplier*</label>
                                <select id="supplier_id" name="supplier_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" required>
                                    <option value="">-- Select Supplier --</option>
                                    <?php while($s = mysqli_fetch_assoc($suppliers_query)): ?>
                                    <option value="<?= $s['id_supplier']; ?>"><?= htmlspecialchars($s['nama_supplier']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div>
                                <label for="po_id" class="block text-sm font-medium text-gray-700 mb-1">Related Purchase Order*</label>
                                <select id="po_id" name="po_id" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" required disabled>
                                    <option value="">-- Select supplier first --</option>
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label for="invoice_number" class="block text-sm font-medium text-gray-700 mb-1">Invoice Number (from supplier)*</label>
                            <input type="text" id="invoice_number" name="invoice_number" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" required>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="invoice_date" class="block text-sm font-medium text-gray-700 mb-1">Invoice Date*</label>
                                <input type="date" id="invoice_date" name="invoice_date" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" value="<?= date('Y-m-d'); ?>" required>
                            </div>
                            <div>
                                <label for="due_date" class="block text-sm font-medium text-gray-700 mb-1">Due Date*</label>
                                <input type="date" id="due_date" name="due_date" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" required>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="total_amount" class="block text-sm font-medium text-gray-700 mb-1">Total Amount*</label>
                                <input type="number" id="total_amount" name="total_amount" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" step="0.01" required placeholder="e.g., 5000000">
                            </div>
                             <div>
                                <label for="attachment_file" class="block text-sm font-medium text-gray-700 mb-1">Invoice Attachment (PDF/Image)</label>
                                <input class="block w-full text-sm text-gray-500 mt-1 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" type="file" id="attachment_file" name="attachment_file">
                            </div>
                        </div>

                        <div class="flex justify-end space-x-3 pt-4">
                            <a href="invoices.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                            <button type="submit" name="add_new_invoice" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Invoice</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const supplierSelect = document.getElementById('supplier_id');
        const poSelect = document.getElementById('po_id');
        const totalAmountInput = document.getElementById('total_amount');

        supplierSelect.addEventListener('change', async function() {
            const supplierId = this.value;
            poSelect.innerHTML = '<option value="">Loading...</option>';
            poSelect.disabled = true;
            totalAmountInput.value = '';

            if (!supplierId) {
                poSelect.innerHTML = '<option value="">-- Select supplier first --</option>';
                return;
            }

            try {
                const response = await fetch(`handlers/api_handler.php?get_po_by_supplier=${supplierId}`);
                const pos = await response.json();
                
                let options = '<option value="">-- Select a PO --</option>';
                if (pos.length > 0) {
                    pos.forEach(po => {
                        options += `<option value="${po.id}" data-amount="${po.total_amount}">${po.po_number} (${formatRupiah(po.total_amount)})</option>`;
                    });
                } else {
                    options = '<option value="">-- No valid PO found for this supplier --</option>';
                }
                poSelect.innerHTML = options;
                poSelect.disabled = false;
            } catch (error) {
                console.error('Failed to fetch POs:', error);
                poSelect.innerHTML = '<option value="">-- Error loading POs --</option>';
            }
        });

        poSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                totalAmountInput.value = selectedOption.dataset.amount;
            } else {
                totalAmountInput.value = '';
            }
        });

        const formatRupiah = (num) => {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
        };
    });
    </script>
</body>
</html>
