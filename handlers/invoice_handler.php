<?php
ob_start();
require '../src/function.php';
require '../src/cek.php';

// Fungsi helper untuk upload file invoice
function handle_invoice_upload($file_input_name, $upload_dir = '../uploads/invoices/') {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0777, true); }
        $file = $_FILES[$file_input_name];
        $file_ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        $new_file_name = 'inv_' . uniqid() . '.' . $file_ext;
        $target_path = $upload_dir . $new_file_name;
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array($file_ext, $allowed_ext) && move_uploaded_file($file['tmp_name'], $target_path)) {
            return $new_file_name;
        }
    }
    return null;
}

// Handler untuk membuat invoice baru
if (isset($_POST['add_new_invoice'])) {
    $po_id = (int)$_POST['po_id'];
    $supplier_id = (int)$_POST['supplier_id'];
    $invoice_number = trim($_POST['invoice_number']);
    $invoice_date = $_POST['invoice_date'];
    $due_date = $_POST['due_date'];
    $total_amount = (float)$_POST['total_amount'];
    $created_by_user_id = (int)$_SESSION['iduser'];

    // Ambil project_id dari PO terkait
    $po_data = mysqli_query($conn, "SELECT project_id FROM purchase_orders WHERE id=$po_id")->fetch_assoc();
    $project_id = $po_data['project_id'] ? (int)$po_data['project_id'] : null;
    
    $attachment_file = handle_invoice_upload('attachment_file');

    mysqli_begin_transaction($conn);
    try {
        // 1. Insert ke tabel invoices
        $stmt_inv = mysqli_prepare($conn, "INSERT INTO invoices (invoice_number, po_id, supplier_id, project_id, invoice_date, due_date, total_amount, attachment_file, created_by_user_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_inv, "siiissssi", $invoice_number, $po_id, $supplier_id, $project_id, $invoice_date, $due_date, $total_amount, $attachment_file, $created_by_user_id);
        mysqli_stmt_execute($stmt_inv);

        // 2. Update status PO menjadi 'Invoiced'
        $stmt_po = mysqli_prepare($conn, "UPDATE purchase_orders SET payment_status = 'Invoiced' WHERE id = ?");
        mysqli_stmt_bind_param($stmt_po, "i", $po_id);
        mysqli_stmt_execute($stmt_po);

        mysqli_commit($conn);
        $_SESSION['message'] = "Invoice #$invoice_number has been created successfully.";
        header('location:../invoices.php');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to create invoice: " . $e->getMessage();
        header('location:../invoice_create.php');
    }
    exit;
}

// Handler untuk mencatat pembayaran
if (isset($_POST['record_payment'])) {
    $invoice_id = (int)$_POST['invoice_id'];
    $project_id = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
    $payment_date = $_POST['payment_date'];
    $amount_paid = (float)$_POST['amount_paid'];
    $payment_method = trim($_POST['payment_method']);
    $notes = trim($_POST['notes']);
    $recorded_by_user_id = (int)$_SESSION['iduser'];

    mysqli_begin_transaction($conn);
    try {
        // 1. Insert ke tabel invoice_payments
        $stmt_pay = mysqli_prepare($conn, "INSERT INTO invoice_payments (invoice_id, payment_date, amount_paid, payment_method, notes, recorded_by_user_id) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_pay, "isdssi", $invoice_id, $payment_date, $amount_paid, $payment_method, $notes, $recorded_by_user_id);
        mysqli_stmt_execute($stmt_pay);

        // 2. [LOGIKA KRUSIAL] Update total_cost_real di tabel projects
        if ($project_id && $amount_paid > 0) {
            $stmt_proj = mysqli_prepare($conn, "UPDATE projects SET total_cost_real = total_cost_real + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_proj, "di", $amount_paid, $project_id);
            mysqli_stmt_execute($stmt_proj);
        }

        // 3. Update status invoice
        // Ambil total tagihan dan total yang sudah terbayar
        $inv_data_query = mysqli_query($conn, "
            SELECT 
                i.total_amount,
                (SELECT SUM(amount_paid) FROM invoice_payments WHERE invoice_id = i.id) as total_paid
            FROM invoices i WHERE i.id = $invoice_id
        ");
        $inv_data = mysqli_fetch_assoc($inv_data_query);
        $total_amount = (float)$inv_data['total_amount'];
        $total_paid = (float)$inv_data['total_paid'];

        $new_status = 'Partially Paid';
        if ($total_paid >= $total_amount) {
            $new_status = 'Fully Paid';
        }

        $stmt_status = mysqli_prepare($conn, "UPDATE invoices SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_status, "si", $new_status, $invoice_id);
        mysqli_stmt_execute($stmt_status);

        mysqli_commit($conn);
        $_SESSION['message'] = "Payment of " . formatrupiah($amount_paid) . " has been recorded.";
        header("location:../invoice_detail.php?id=" . $invoice_id);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to record payment: " . $e->getMessage();
        header("location:../invoice_detail.php?id=" . $invoice_id);
    }
    exit;
}

header('location:../index.php');
ob_end_flush();
?>
