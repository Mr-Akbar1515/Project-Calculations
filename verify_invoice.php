<?php
/**
 * verify_invoice.php
 * Halaman publik untuk verifikasi status invoice melalui QR Code.
 * Tidak memerlukan sesi login.
 */
require 'src/function.php'; // Hanya untuk koneksi DB dan fungsi helper

// Ambil ID invoice dari URL
$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Inisialisasi variabel
$page_title = "Verification Failed";
$invoice_data = null;
$verification_status = "NOT FOUND";
$status_class = "danger"; // Warna header (Bootstrap)

if ($invoice_id > 0) {
    // Ambil data invoice dari database dengan aman
    $stmt = mysqli_prepare($conn, "
        SELECT 
            i.invoice_number, i.invoice_date, i.due_date, i.total_amount, i.status,
            s.nama_supplier,
            po.po_number
        FROM invoices i
        JOIN suppliers s ON i.supplier_id = s.id_supplier
        JOIN purchase_orders po ON i.po_id = po.id
        WHERE i.id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $invoice_id);
    mysqli_stmt_execute($stmt);
    $invoice_data = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if ($invoice_data) {
        $page_title = "Invoice #" . htmlspecialchars($invoice_data['invoice_number']);
        $verification_status = "VERIFIED DOCUMENT";
        $status_class = "success";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title; ?></title>
    <!-- Menggunakan Bootstrap untuk tampilan yang bersih dan profesional -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #e9ecef; }
        .verification-card { max-width: 600px; margin: 3rem auto; border: none; border-radius: 0.75rem; box-shadow: 0 0.5rem 1.5rem rgba(0,0,0,0.1); }
        .card-header { border-top-left-radius: 0.75rem; border-top-right-radius: 0.75rem; }
        dt { font-weight: 500; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card verification-card">
            <div class="card-header bg-<?= $status_class; ?> text-white text-center py-3">
                <h4 class="mb-0 fw-bold"><?= $verification_status; ?></h4>
            </div>
            <div class="card-body p-4 p-md-5">
                <div class="text-center mb-4">
                    <!-- Anda bisa mengganti ini dengan URL logo perusahaan Anda -->
                    <h3 class="fw-bold">Warehouse CMS</h3>
                </div>
                <hr>
                <?php if ($invoice_data): ?>
                    <h5 class="card-subtitle mb-3 text-center">Invoice Summary</h5>
                    <dl class="row">
                        <dt class="col-5">Invoice Number</dt>
                        <dd class="col-7">: <?= htmlspecialchars($invoice_data['invoice_number']); ?></dd>
                        
                        <dt class="col-5">Supplier</dt>
                        <dd class="col-7">: <?= htmlspecialchars($invoice_data['nama_supplier']); ?></dd>
                        
                        <dt class="col-5">Related PO</dt>
                        <dd class="col-7">: <?= htmlspecialchars($invoice_data['po_number']); ?></dd>
                        
                        <dt class="col-5">Invoice Date</dt>
                        <dd class="col-7">: <?= date('d F Y', strtotime($invoice_data['invoice_date'])); ?></dd>

                        <dt class="col-5">Total Amount</dt>
                        <dd class="col-7">: <?= formatrupiah($invoice_data['total_amount']); ?></dd>

                        <dt class="col-5">Payment Status</dt>
                        <dd class="col-7 fw-bold">: <?= htmlspecialchars($invoice_data['status']); ?></dd>
                    </dl>
                <?php else: ?>
                    <p class="text-center text-danger">The requested invoice could not be found. Please check the QR code and try again.</p>
                <?php endif; ?>
            </div>
            <div class="card-footer text-center text-muted small py-3">
                Verified by Warehouse CMS &copy; <?= date('Y'); ?>
            </div>
        </div>
    </div>
</body>
</html>
