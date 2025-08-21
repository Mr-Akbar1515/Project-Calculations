<?php
// Menggunakan path absolut untuk memastikan file selalu termuat.
require_once __DIR__ . '/src/function.php';
require_once __DIR__ . '/src/cek.php';

// [PERBAIKAN FINAL] Menggunakan sintaks lengkap dan benar untuk pustaka endroid/qr-code v4+.
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Label\LabelAlignment;
use Endroid\QrCode\Label\Font\NotoSans;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

// 1. Validasi ID dari URL
$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($invoice_id <= 0) { header("Location: invoices.php"); exit; }

// 2. Ambil data utama invoice
$stmt_inv = mysqli_prepare($conn, "
    SELECT i.*, po.po_number, s.nama_supplier, p.name as project_name, u.name as creator_name
    FROM invoices i
    JOIN purchase_orders po ON i.po_id = po.id
    JOIN suppliers s ON i.supplier_id = s.id_supplier
    LEFT JOIN projects p ON i.project_id = p.id
    JOIN users u ON i.created_by_user_id = u.id
    WHERE i.id = ?
");
mysqli_stmt_bind_param($stmt_inv, "i", $invoice_id);
mysqli_stmt_execute($stmt_inv);
$invoice = mysqli_stmt_get_result($stmt_inv)->fetch_assoc();
if (!$invoice) { die("Invoice not found."); }

// 3. Ambil riwayat pembayaran
$stmt_payments = mysqli_prepare($conn, "
    SELECT ip.*, u.name as recorder_name
    FROM invoice_payments ip
    JOIN users u ON ip.recorded_by_user_id = u.id
    WHERE ip.invoice_id = ? ORDER BY ip.payment_date DESC
");
mysqli_stmt_bind_param($stmt_payments, "i", $invoice_id);
mysqli_stmt_execute($stmt_payments);
$payments = mysqli_stmt_get_result($stmt_payments)->fetch_all(MYSQLI_ASSOC);

// 4. Kalkulasi sisa tagihan
$total_paid = array_sum(array_column($payments, 'amount_paid'));
$amount_due = $invoice['total_amount'] - $total_paid;

// 5. [PERBAIKAN FINAL] Generate QR Code menggunakan sintaks Builder v4+ yang benar.
$verification_url = APP_BASE_URL . 'verify_invoice.php?id=' . $invoice_id;
$result = Builder::create()
    ->writer(new PngWriter())
    ->writerOptions([])
    ->data($verification_url)
    ->encoding(new Encoding('UTF-8'))
    ->errorCorrectionLevel(ErrorCorrectionLevel::High) // Menggunakan Enum dengan penulisan yang benar
    ->size(300)
    ->margin(10)
    ->roundBlockSizeMode(RoundBlockSizeMode::Margin)
    ->build();

// Dapatkan data URI dari hasil build
$qr_code_data_uri = $result->getDataUri();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Invoice Detail: <?= htmlspecialchars($invoice['invoice_number']); ?></title>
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
                <div class="mb-6">
                    <a href="invoices.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Invoice List</a>
                    <h1 class="text-3xl font-bold text-gray-800">Invoice #<?= htmlspecialchars($invoice['invoice_number']); ?></h1>
                    <p class="text-gray-500">From: <?= htmlspecialchars($invoice['nama_supplier']); ?></p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-2 space-y-8">
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                            <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-4">Payment History</h3>
                            <div class="space-y-4">
                                <?php if(empty($payments)): ?> <p class="text-gray-500 text-sm">No payments have been recorded for this invoice yet.</p> <?php endif; ?>
                                <?php foreach($payments as $payment): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <p class="font-semibold text-lg text-green-600"><?= formatrupiah($payment['amount_paid']); ?></p>
                                            <p class="text-sm text-gray-500">Paid on <?= date('d M Y', strtotime($payment['payment_date'])); ?> via <?= htmlspecialchars($payment['payment_method']); ?></p>
                                            <p class="text-xs text-gray-400 mt-1">Recorded by <?= htmlspecialchars($payment['recorder_name']); ?></p>
                                        </div>
                                    </div>
                                    <?php if(!empty($payment['notes'])): ?><p class="text-sm text-gray-600 bg-gray-50 p-2 rounded-md mt-2"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($payment['notes'])); ?></p><?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="space-y-8">
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                             <h3 class="text-lg font-semibold text-gray-800 border-b pb-4 mb-4">Invoice Summary</h3>
                             <dl class="text-sm space-y-3">
                                <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd class="font-semibold text-gray-800"><?= htmlspecialchars($invoice['status']); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Invoice Date</dt><dd class="font-semibold text-gray-800"><?= date('d M Y', strtotime($invoice['invoice_date'])); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Due Date</dt><dd class="font-semibold text-gray-800"><?= date('d M Y', strtotime($invoice['due_date'])); ?></dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Related PO</dt><dd><a href="po_detail.php?id=<?= $invoice['po_id']; ?>" class="font-semibold text-blue-600 hover:underline"><?= htmlspecialchars($invoice['po_number']); ?></a></dd></div>
                                <?php if($invoice['project_id']): ?><div class="flex justify-between"><dt class="text-gray-500">Project</dt><dd><a href="project_detail.php?id=<?= $invoice['project_id']; ?>" class="font-semibold text-blue-600 hover:underline"><?= htmlspecialchars($invoice['project_name']); ?></a></dd></div><?php endif; ?>
                                <?php if($invoice['attachment_file']): ?><div class="flex justify-between"><dt class="text-gray-500">Attachment</dt><dd><a href="uploads/invoices/<?= $invoice['attachment_file']; ?>" target="_blank" class="font-semibold text-blue-600 hover:underline">View File</a></dd></div><?php endif; ?>
                            </dl>
                            <hr class="my-4">
                            <dl class="text-sm space-y-3">
                                <div class="flex justify-between text-base"><dt class="text-gray-500">Total Amount</dt><dd class="font-bold text-gray-800"><?= formatrupiah($invoice['total_amount']); ?></dd></div>
                                <div class="flex justify-between text-base"><dt class="text-gray-500">Total Paid</dt><dd class="font-bold text-green-600">- <?= formatrupiah($total_paid); ?></dd></div>
                                <div class="flex justify-between text-lg border-t pt-2 mt-2"><dt class="font-bold text-gray-800">Amount Due</dt><dd class="font-bold text-red-600"><?= formatrupiah($amount_due); ?></dd></div>
                            </dl>
                        </div>

                        <div class="bg-white p-6 rounded-2xl shadow-md">
                             <h3 class="text-lg font-semibold text-gray-800 mb-4">Actions</h3>
                             <div class="space-y-3">
                                <a href="handlers/export_handler.php?type=pdf&id=<?= $invoice_id; ?>" target="_blank" class="w-full inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-red-600 hover:bg-red-700">
                                    <i class="fas fa-file-pdf mr-2"></i>Print to PDF
                                </a>
                                <a href="handlers/export_handler.php?type=excel&id=<?= $invoice_id; ?>" class="w-full inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-white bg-green-600 hover:bg-green-700">
                                    <i class="fas fa-file-excel mr-2"></i>Export to Excel
                                </a>
                                <button onclick="openModal('qrCodeModal')" class="w-full inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50">
                                    <i class="fas fa-qrcode mr-2"></i>Show QR Code
                                </button>
                             </div>
                        </div>

                        <?php if($amount_due > 0): ?>
                        <div class="bg-white p-6 rounded-2xl shadow-md">
                             <h3 class="text-lg font-semibold text-gray-800 mb-4">Record New Payment</h3>
                             <form method="POST" action="handlers/invoice_handler.php">
                                <input type="hidden" name="invoice_id" value="<?= $invoice_id; ?>">
                                <input type="hidden" name="project_id" value="<?= $invoice['project_id']; ?>">
                                <div class="space-y-4">
                                    <div><label class="text-sm font-medium">Payment Date*</label><input type="date" name="payment_date" class="mt-1 block w-full rounded-md border-gray-300" value="<?= date('Y-m-d'); ?>" required></div>
                                    <div><label class="text-sm font-medium">Amount Paid*</label><input type="number" name="amount_paid" class="mt-1 block w-full rounded-md border-gray-300" max="<?= $amount_due; ?>" required></div>
                                    <div><label class="text-sm font-medium">Payment Method</label><input type="text" name="payment_method" class="mt-1 block w-full rounded-md border-gray-300" placeholder="e.g., Bank Transfer"></div>
                                    <div><label class="text-sm font-medium">Notes</label><textarea name="notes" class="mt-1 block w-full rounded-md border-gray-300" rows="2"></textarea></div>
                                </div>
                                <button type="submit" name="record_payment" class="mt-6 w-full bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700">Save Payment</button>
                             </form>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <div id="qrCodeModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white p-6 rounded-lg shadow-xl text-center">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Scan for Verification</h3>
            <img src="<?= $qr_code_data_uri; ?>" alt="Invoice Verification QR Code" class="mx-auto">
            <p class="text-xs text-gray-500 mt-2">Scan this code to view the invoice status publicly.</p>
            <button onclick="closeModal('qrCodeModal')" class="mt-4 px-4 py-2 bg-gray-200 rounded-md">Close</button>
        </div>
    </div>

    <script>
        function openModal(modalId) { document.getElementById(modalId).classList.remove('hidden'); }
        function closeModal(modalId) { document.getElementById(modalId).classList.add('hidden'); }
    </script>
</body>
</html>
