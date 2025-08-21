<?php
// [PERBAIKAN] Path diubah dari '../src/' menjadi 'src/' agar sesuai dengan struktur direktori
require 'src/function.php';
require 'src/cek.php';

// 1. Validasi PO ID dari URL
$po_id = isset($_GET['po_id']) ? (int)$_GET['po_id'] : 0;
if ($po_id <= 0) {
    header("Location: purchase_orders.php");
    exit;
}

// 2. Ambil data utama PO
$stmt_po = mysqli_prepare($conn, "
    SELECT 
        po.id, po.po_number, po.order_date,
        s.nama_supplier,
        p.name as project_name,
        po.project_id, po.supplier_id
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.id_supplier
    LEFT JOIN projects p ON po.project_id = p.id
    WHERE po.id = ?
");
mysqli_stmt_bind_param($stmt_po, "i", $po_id);
mysqli_stmt_execute($stmt_po);
$po_header = mysqli_stmt_get_result($stmt_po)->fetch_assoc();

if (!$po_header) {
    die("Purchase Order not found.");
}

// 3. Ambil item-item dari PO beserta jumlah yang sudah diterima
$stmt_items = mysqli_prepare($conn, "
    SELECT 
        pi.id as po_item_id, 
        pi.description, 
        pi.quantity as quantity_ordered,
        COALESCE((
            SELECT SUM(gri.quantity_received) 
            FROM goods_receipt_items gri 
            WHERE gri.po_item_id = pi.id
        ), 0) as quantity_already_received
    FROM po_items pi
    WHERE pi.po_id = ?
");
mysqli_stmt_bind_param($stmt_items, "i", $po_id);
mysqli_stmt_execute($stmt_items);
$po_items = mysqli_stmt_get_result($stmt_items)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Record Goods Receipt - Warehouse CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; background-color: #f8fafc; } </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <!-- [PERBAIKAN] Path diubah dari '../templates/' menjadi 'templates/' -->
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <div class="mb-8">
                    <a href="po_detail.php?id=<?= $po_id; ?>" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to PO Detail</a>
                    <h1 class="text-3xl font-bold text-gray-800">Record Goods Receipt</h1>
                    <p class="text-gray-500">For Purchase Order: <strong><?= htmlspecialchars($po_header['po_number']); ?></strong></p>
                </div>

                <form method="POST" action="handlers/goods_receipt_handler.php" enctype="multipart/form-data" class="space-y-8">
                    <!-- Hidden fields untuk data penting -->
                    <input type="hidden" name="po_id" value="<?= $po_id; ?>">
                    <input type="hidden" name="project_id" value="<?= $po_header['project_id'] ?? ''; ?>">
                    <input type="hidden" name="supplier_id" value="<?= $po_header['supplier_id']; ?>">

                    <!-- Informasi Umum Penerimaan -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Receipt Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="receipt_date" class="block text-sm font-medium text-gray-700 mb-1">Receipt Date*</label>
                                <input type="date" name="receipt_date" id="receipt_date" value="<?= date('Y-m-d'); ?>" required class="block w-full mt-1 border-gray-300 rounded-md shadow-sm">
                            </div>
                            <div>
                                <label for="delivery_note_photo" class="block text-sm font-medium text-gray-700 mb-1">Delivery Note Photo</label>
                                <input type="file" name="delivery_note_photo" id="delivery_note_photo" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept="image/*">
                            </div>
                            <div class="md:col-span-2">
                                <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                                <textarea name="notes" id="notes" rows="3" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm" placeholder="e.g., Diterima dalam kondisi baik, ada 1 sak semen sobek."></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Daftar Item yang Diterima -->
                    <div class="bg-white p-6 rounded-2xl shadow-md">
                        <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-6">Received Items</h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="text-left text-gray-500">
                                    <tr>
                                        <th class="py-2 px-4 w-1/2">Description</th>
                                        <th class="py-2 px-4 text-center">Ordered</th>
                                        <th class="py-2 px-4 text-center">Received</th>
                                        <th class="py-2 px-4 text-center">Remaining</th>
                                        <th class="py-2 px-4 w-1/5 text-center">Receive Now*</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($po_items as $item): 
                                        $remaining = $item['quantity_ordered'] - $item['quantity_already_received'];
                                    ?>
                                    <tr class="border-t">
                                        <td class="py-3 px-4 font-medium text-gray-800"><?= htmlspecialchars($item['description']); ?></td>
                                        <td class="py-3 px-4 text-center"><?= $item['quantity_ordered']; ?></td>
                                        <td class="py-3 px-4 text-center text-green-600 font-semibold"><?= $item['quantity_already_received']; ?></td>
                                        <td class="py-3 px-4 text-center text-red-600 font-semibold"><?= $remaining; ?></td>
                                        <td class="py-3 px-4">
                                            <input type="hidden" name="items[<?= $item['po_item_id'] ?>][description]" value="<?= htmlspecialchars($item['description']) ?>">
                                            <input type="number" name="items[<?= $item['po_item_id'] ?>][quantity_received]" 
                                                   class="block w-full border-gray-300 rounded-md shadow-sm text-sm text-right" 
                                                   value="<?= $remaining > 0 ? $remaining : 0; ?>" 
                                                   step="0.01" min="0" max="<?= $remaining; ?>" required>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4">
                        <a href="po_detail.php?id=<?= $po_id; ?>" class="px-6 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                        <button type="submit" name="add_goods_receipt" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Receipt</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</body>
</html>
