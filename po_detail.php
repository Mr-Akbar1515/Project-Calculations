<?php
require 'src/function.php';
require 'src/cek.php';

// Menggunakan pustaka QR Code v4+ yang sudah terinstal
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

// 1. Validasi PO ID dari URL
$po_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($po_id <= 0) { header("Location: purchase_orders.php"); exit; }

// 2. Ambil data utama PO
$stmt_po = mysqli_prepare($conn, "
    SELECT po.*, s.nama_supplier, p.name as project_name, u.name as creator_name
    FROM purchase_orders po
    JOIN suppliers s ON po.supplier_id = s.id_supplier
    LEFT JOIN projects p ON po.project_id = p.id
    JOIN users u ON po.created_by = u.id
    WHERE po.id = ?
");
mysqli_stmt_bind_param($stmt_po, "i", $po_id);
mysqli_stmt_execute($stmt_po);
$po = mysqli_stmt_get_result($stmt_po)->fetch_assoc();
if (!$po) { die("Purchase Order not found."); }

// 3. Ambil item-item dari PO
$stmt_items = mysqli_prepare($conn, "
    SELECT pi.id as po_item_id, pi.description, pi.quantity, pi.unit_price,
           COALESCE((SELECT SUM(gri.quantity_received) FROM goods_receipt_items gri WHERE gri.po_item_id = pi.id), 0) as total_received
    FROM po_items pi
    WHERE pi.po_id = ?
");
mysqli_stmt_bind_param($stmt_items, "i", $po_id);
mysqli_stmt_execute($stmt_items);
$po_items = mysqli_stmt_get_result($stmt_items)->fetch_all(MYSQLI_ASSOC);

// 4. Ambil riwayat penerimaan barang
$stmt_receipts = mysqli_prepare($conn, "
    SELECT gr.*, u.name as receiver_name 
    FROM goods_receipts gr
    JOIN users u ON gr.received_by_user_id = u.id
    WHERE gr.po_id = ? ORDER BY gr.receipt_date DESC
");
mysqli_stmt_bind_param($stmt_receipts, "i", $po_id);
mysqli_stmt_execute($stmt_receipts);
$receipts_result = mysqli_stmt_get_result($stmt_receipts);

$receipts = [];
while ($receipt = mysqli_fetch_assoc($receipts_result)) {
    $stmt_receipt_items = mysqli_prepare($conn, "SELECT gri.resource_description, gri.quantity_received FROM goods_receipt_items gri WHERE gri.goods_receipt_id = ?");
    mysqli_stmt_bind_param($stmt_receipt_items, "i", $receipt['id']);
    mysqli_stmt_execute($stmt_receipt_items);
    $receipt_items_result = mysqli_stmt_get_result($stmt_receipt_items);
    $receipt['items'] = mysqli_fetch_all($receipt_items_result, MYSQLI_ASSOC);
    $receipts[] = $receipt;
}

// 5. Cek apakah semua barang sudah diterima
$all_items_received = true;
if (empty($po_items)) {
    $all_items_received = false; // Jika tidak ada item, tidak bisa receive
} else {
    foreach ($po_items as $item) {
        if ($item['total_received'] < $item['quantity']) {
            $all_items_received = false;
            break;
        }
    }
}

// 6. [BARU] Generate QR Code
$verification_url = APP_BASE_URL . 'verify_po.php?id=' . $po_id;
$result = Builder::create()
    ->writer(new PngWriter())
    ->data($verification_url)
    ->encoding(new Encoding('UTF-8'))
    ->errorCorrectionLevel(ErrorCorrectionLevel::High)
    ->size(300)
    ->margin(10)
    ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
    ->build();
$qr_code_data_uri = $result->getDataUri();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>PO Detail: <?= htmlspecialchars($po['po_number']); ?></title>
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
                <!-- Header -->
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6">
                    <div>
                        <a href="purchase_orders.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to PO List</a>
                        <h1 class="text-3xl font-bold text-gray-800"><?= htmlspecialchars($po['po_number']); ?></h1>
                        <p class="text-gray-500">Created by <?= htmlspecialchars($po['creator_name']); ?> on <?= date('d M Y', strtotime($po['created_at'])); ?></p>
                    </div>
                    <!-- Tombol Aksi Dinamis -->
                    <div class="flex items-center space-x-2 mt-4 md:mt-0">
                        <?php if ($po['status'] == 'Draft' && $_SESSION['user_role'] == 'Owner'): ?>
                            <form method="POST" action="handlers/po_handler.php">
                                <input type="hidden" name="po_id" value="<?= $po_id; ?>">
                                <button type="submit" name="approve_po" class="inline-flex items-center justify-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg text-white bg-green-600 hover:bg-green-700">
                                    <i class="fas fa-check-circle mr-2"></i>Approve PO
                                </button>
                            </form>
                        <?php elseif ($po['status'] == 'Approved'): ?>
                            <?php if (!$all_items_received): ?>
                            <a href="goods_receipt_create.php?po_id=<?= $po_id; ?>" class="inline-flex items-center justify-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                                <i class="fas fa-box-open mr-2"></i>Receive Goods
                            </a>
                            <?php else: ?>
                            <span class="inline-flex items-center px-5 py-2.5 text-sm font-medium rounded-lg text-white bg-teal-600">
                                <i class="fas fa-check-circle mr-2"></i>All Items Received
                            </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Detail PO -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 space-y-8">
                        <!-- Ordered Items -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-4">Ordered Items</h3>
                            <table class="w-full text-sm">
                                <thead class="text-left text-gray-500"><tr><th class="py-2">Description</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Unit Price</th><th class="py-2 text-right">Subtotal</th></tr></thead>
                                <tbody>
                                <?php foreach($po_items as $item): ?>
                                <tr class="border-t"><td class="py-3 font-medium text-gray-800"><?= htmlspecialchars($item['description']); ?></td><td class="py-3 text-right"><?= $item['quantity']; ?></td><td class="py-3 text-right"><?= formatrupiah($item['unit_price']); ?></td><td class="py-3 text-right font-semibold"><?= formatrupiah($item['quantity'] * $item['unit_price']); ?></td></tr>
                                <?php endforeach; ?>
                                </tbody>
                                <tfoot class="border-t-2 border-gray-300"><tr class="font-bold text-gray-900"><td colspan="3" class="pt-3 text-right">TOTAL</td><td class="pt-3 text-right"><?= formatrupiah($po['total_amount']); ?></td></tr></tfoot>
                            </table>
                        </div>
                        <!-- Receipt History -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-4">Receipt History</h3>
                            <div class="space-y-4">
                                <?php if(empty($receipts)): ?> <p class="text-gray-500 text-sm">No goods have been received for this PO yet.</p> <?php endif; ?>
                                <?php foreach($receipts as $receipt): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <p class="font-semibold text-gray-800">Receipt #<?= $receipt['id']; ?></p>
                                            <p class="text-sm text-gray-500">Received on <?= date('d M Y', strtotime($receipt['receipt_date'])); ?> by <?= htmlspecialchars($receipt['receiver_name']); ?></p>
                                        </div>
                                        <?php if($receipt['delivery_note_photo']): ?>
                                        <a href="uploads/delivery_notes/<?= $receipt['delivery_note_photo']; ?>" target="_blank" class="text-sm text-blue-600 hover:underline">View Delivery Note</a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if(!empty($receipt['notes'])): ?><p class="text-sm text-gray-600 bg-gray-50 p-2 rounded-md mt-2 mb-3"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($receipt['notes'])); ?></p><?php endif; ?>
                                    <table class="w-full text-xs mt-2">
                                        <thead class="bg-gray-50 text-gray-600"><tr><th class="py-1 px-2 text-left">Item Description</th><th class="py-1 px-2 text-right">Quantity Received</th></tr></thead>
                                        <tbody>
                                        <?php foreach($receipt['items'] as $r_item): ?>
                                        <tr class="border-t"><td class="py-1.5 px-2"><?= htmlspecialchars($r_item['resource_description']); ?></td><td class="py-1.5 px-2 text-right font-medium"><?= $r_item['quantity_received']; ?></td></tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <!-- PO Info Sidebar -->
                    <div class="space-y-8">
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-4">PO Information</h3>
                            <dl class="text-sm space-y-3">
                                <div class="flex justify-between"><dt class="text-gray-500">PO Status</dt><dd class="font-semibold text-gray-800"><?= htmlspecialchars($po['status']); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Supplier</dt><dd class="font-semibold text-gray-800 text-right"><?= htmlspecialchars($po['nama_supplier']); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Project</dt><dd class="font-semibold text-gray-800 text-right"><?= htmlspecialchars($po['project_name'] ?? 'General'); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Order Date</dt><dd class="font-semibold text-gray-800"><?= date('d F Y', strtotime($po['order_date'])); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Payment Status</dt><dd class="font-semibold text-gray-800"><?= htmlspecialchars($po['payment_status']); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Amount Paid (DP)</dt><dd class="font-semibold text-gray-800"><?= formatrupiah($po['dp_amount']); ?></dd></div>
                            </dl>
                        </div>

                        <!-- [BARU] Actions Card -->
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                             <h3 class="text-lg font-semibold text-gray-800 mb-4">Actions</h3>
                             <div class="space-y-3">
                                <a href="handlers/export_handler.php?type=pdf_po&id=<?= $po_id; ?>" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700">
                                    <i class="fas fa-file-pdf mr-2"></i>Print to PDF
                                </a>
                                <button onclick="openModal('qrCodeModal')" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50">
                                    <i class="fas fa-qrcode mr-2"></i>Show QR Code
                                </button>
                             </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- [BARU] QR Code Modal -->
    <div id="qrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Scan for Verification</h3>
            <img src="<?= $qr_code_data_uri; ?>" alt="PO Verification QR Code" class="mx-auto">
            <p class="text-xs text-gray-500 mt-2">Scan this code to view the PO status publicly.</p>
            <button onclick="closeModal('qrCodeModal')" class="mt-4 px-4 py-2 bg-gray-200 rounded-md">Close</button>
        </div>
    </div>

    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }
    </script>
</body>
</html>
