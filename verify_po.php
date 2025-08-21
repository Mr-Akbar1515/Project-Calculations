<?php
/**
 * verify_po.php
 * Halaman publik untuk verifikasi status Purchase Order melalui QR Code.
 * Tidak memerlukan sesi login.
 */
require 'src/function.php'; // Hanya untuk koneksi DB dan fungsi helper

// Ambil ID PO dari URL
$po_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Inisialisasi variabel
$page_title = "Verification Failed";
$po_data = null;
$verification_status = "NOT FOUND";
$status_class = "danger"; // Warna header (Bootstrap)

if ($po_id > 0) {
    // Ambil data PO dari database dengan aman
    $stmt = mysqli_prepare($conn, "
        SELECT 
            po.po_number, po.order_date, po.total_amount, po.status,
            s.nama_supplier,
            p.name as project_name
        FROM purchase_orders po
        JOIN suppliers s ON po.supplier_id = s.id_supplier
        LEFT JOIN projects p ON po.project_id = p.id
        WHERE po.id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $po_id);
    mysqli_stmt_execute($stmt);
    $po_data = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if ($po_data) {
        $page_title = "PO #" . htmlspecialchars($po_data['po_number']);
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
                    <h3 class="fw-bold">Warehouse CMS</h3>
                </div>
                <hr>
                <?php if ($po_data): ?>
                    <h5 class="card-subtitle mb-3 text-center">Purchase Order Summary</h5>
                    <dl class="row">
                        <dt class="col-5">PO Number</dt>
                        <dd class="col-7">: <?= htmlspecialchars($po_data['po_number']); ?></dd>
                        
                        <dt class="col-5">Supplier</dt>
                        <dd class="col-7">: <?= htmlspecialchars($po_data['nama_supplier']); ?></dd>
                        
                        <dt class="col-5">Project</dt>
                        <dd class="col-7">: <?= htmlspecialchars($po_data['project_name'] ?? 'General'); ?></dd>
                        
                        <dt class="col-5">Order Date</dt>
                        <dd class="col-7">: <?= date('d F Y', strtotime($po_data['order_date'])); ?></dd>

                        <dt class="col-5">Total Amount</dt>
                        <dd class="col-7">: <?= formatrupiah($po_data['total_amount']); ?></dd>

                        <dt class="col-5">PO Status</dt>
                        <dd class="col-7 fw-bold">: <?= htmlspecialchars($po_data['status']); ?></dd>
                    </dl>
                <?php else: ?>
                    <p class="text-center text-danger">The requested Purchase Order could not be found. Please check the QR code and try again.</p>
                <?php endif; ?>
            </div>
            <div class="card-footer text-center text-muted small py-3">
                Verified by Warehouse CMS &copy; <?= date('Y'); ?>
            </div>
        </div>
    </div>
</body>
</html>
