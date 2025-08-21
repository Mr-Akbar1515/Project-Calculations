<?php
ob_start();
require '../src/function.php';
require '../src/cek.php';

// =================================================================
// LOGIKA UNTUK MEMBUAT PURCHASE ORDER BARU
// =================================================================
if (isset($_POST['create_new_po'])) {
    // ... (kode pembuatan PO yang sudah ada tetap sama)
    $purchase_type = $_POST['purchase_type'];
    $project_id = ($purchase_type == 'Project-Based' && !empty($_POST['project_id'])) ? (int)$_POST['project_id'] : null;
    $work_item_id = ($purchase_type == 'Project-Based' && !empty($_POST['work_item_id'])) ? (int)$_POST['work_item_id'] : null;
    $supplier_id = (int)$_POST['supplier_id'];
    $order_date = $_POST['order_date'];
    $amount_paid = (float)$_POST['amount_paid'];
    $items = $_POST['items'];
    $user_id = $_SESSION['iduser'];

    mysqli_begin_transaction($conn);
    try {
        $total_amount = 0;
        foreach ($items as $item) {
            $quantity = (float)($item['quantity'] ?? 0);
            $unit_price = (float)($item['unit_price'] ?? 0);
            $total_amount += $quantity * $unit_price;
        }

        // [REFACTOR] Menentukan status pembayaran dengan toleransi floating point
        $epsilon = 0.001;
        $payment_status = 'Unpaid';
        if ($amount_paid > 0) {
            if ($amount_paid < ($total_amount - $epsilon)) {
                $payment_status = 'DP';
            } else {
                $payment_status = 'Paid';
            }
        }

        $po_number = "PO/WRH/" . date("Ymd") . "/" . strtoupper(substr(md5(time()), 0, 6));

        $stmt_po = mysqli_prepare($conn, "INSERT INTO purchase_orders (po_number, project_id, work_item_id, supplier_id, order_date, total_amount, payment_status, dp_amount, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_po, "siiisdsdi", $po_number, $project_id, $work_item_id, $supplier_id, $order_date, $total_amount, $payment_status, $amount_paid, $user_id);
        mysqli_stmt_execute($stmt_po);
        $po_id = mysqli_insert_id($conn);

        $stmt_item = mysqli_prepare($conn, "INSERT INTO po_items (po_id, description, quantity, unit_price) VALUES (?, ?, ?, ?)");
        foreach ($items as $item) {
            $description = $item['description'] ?? '';
            $quantity = (float)($item['quantity'] ?? 0);
            $unit_price = (float)($item['unit_price'] ?? 0);
            mysqli_stmt_bind_param($stmt_item, "isdd", $po_id, $description, $quantity, $unit_price);
            mysqli_stmt_execute($stmt_item);
        }

        if ($project_id && $amount_paid > 0) {
            $stmt_update_project = mysqli_prepare($conn, "UPDATE projects SET total_cost_real = total_cost_real + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_update_project, "di", $amount_paid, $project_id);
            mysqli_stmt_execute($stmt_update_project);
        }

        mysqli_commit($conn);
        $_SESSION['message'] = "Purchase Order #$po_number created successfully.";
        header('location:../po_detail.php?id=' . $po_id); // Arahkan ke detail PO yang baru dibuat
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to create PO: " . $e->getMessage();
        header('location:../po_create.php');
    }
    exit;
}

// =================================================================
// [LOGIKA BARU] UNTUK MENYETUJUI (APPROVE) PURCHASE ORDER
// =================================================================
if (isset($_POST['approve_po'])) {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Owner') {
        $_SESSION['error_message'] = "You are not authorized to perform this action.";
        header('location:../po_detail.php?id=' . $_POST['po_id']);
        exit;
    }

    $po_id = (int)$_POST['po_id'];

    if ($po_id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE purchase_orders SET status = 'Approved' WHERE id = ? AND status = 'Draft'");
        mysqli_stmt_bind_param($stmt, "i", $po_id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "Purchase Order has been approved.";
        } else {
            $_SESSION['error_message'] = "Failed to approve Purchase Order.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid Purchase Order ID.";
    }
    header('location:../po_detail.php?id=' . $po_id);
    exit;
}


// Handler untuk API call (mengambil work_items)
if (isset($_GET['get_work_items'])) {
    // ... (kode API yang sudah ada tetap sama)
    header('Content-Type: application/json');
    $project_id = (int)$_GET['get_work_items'];
    if ($project_id > 0) {
        $stmt = mysqli_prepare($conn, "SELECT id, name FROM work_items WHERE project_id = ? ORDER BY name ASC");
        mysqli_stmt_bind_param($stmt, "i", $project_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    } else {
        echo json_encode([]);
    }
    exit;
}

header('location:../index.php');
ob_end_flush();
?>
