<?php
ob_start();
require '../src/function.php';
require '../src/cek.php';

// Fungsi helper untuk menangani upload file, dipindahkan ke sini untuk modularitas
function handle_receipt_upload($file_input_name, $upload_dir = '../uploads/delivery_notes/') {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file = $_FILES[$file_input_name];
        $file_ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        $new_file_name = 'dn_' . uniqid() . '.' . $file_ext;
        $target_path = $upload_dir . $new_file_name;
        $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
        if (in_array($file_ext, $allowed_ext) && move_uploaded_file($file['tmp_name'], $target_path)) {
            return $new_file_name;
        }
    }
    return null;
}

// Memproses form saat disubmit
if (isset($_POST['add_goods_receipt'])) {
    // 1. Ambil data utama dari form
    $po_id = (int)$_POST['po_id'];
    $project_id = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
    $supplier_id = (int)$_POST['supplier_id'];
    $receipt_date = $_POST['receipt_date'];
    $notes = trim($_POST['notes']);
    $received_by_user_id = (int)$_SESSION['iduser'];

    // 2. Ambil data item yang diterima
    $items_received = $_POST['items'] ?? [];
    
    // 3. Handle upload foto surat jalan
    $delivery_note_photo = handle_receipt_upload('delivery_note_photo');

    // Mulai transaksi database untuk memastikan semua query berhasil atau tidak sama sekali
    mysqli_begin_transaction($conn);

    try {
        // 4. Insert data ke tabel induk `goods_receipts`
        $stmt_receipt = mysqli_prepare($conn, "
            INSERT INTO goods_receipts 
            (po_id, project_id, supplier_id, receipt_date, received_by_user_id, delivery_note_photo, notes) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        mysqli_stmt_bind_param($stmt_receipt, "iiisiss", $po_id, $project_id, $supplier_id, $receipt_date, $received_by_user_id, $delivery_note_photo, $notes);
        mysqli_stmt_execute($stmt_receipt);
        
        // Ambil ID dari record yang baru saja di-insert
        $goods_receipt_id = mysqli_insert_id($conn);
        if ($goods_receipt_id == 0) {
            throw new Exception("Failed to create main receipt record.");
        }

        // 5. Insert setiap item yang diterima ke tabel `goods_receipt_items`
        $stmt_item = mysqli_prepare($conn, "
            INSERT INTO goods_receipt_items 
            (goods_receipt_id, po_item_id, resource_description, quantity_received) 
            VALUES (?, ?, ?, ?)
        ");
        
        $item_inserted = false;
        foreach ($items_received as $po_item_id => $item_data) {
            $quantity_received = (float)$item_data['quantity_received'];
            
            // Hanya insert item yang kuantitasnya lebih dari 0
            if ($quantity_received > 0) {
                $description = $item_data['description'];
                mysqli_stmt_bind_param($stmt_item, "iisd", $goods_receipt_id, $po_item_id, $description, $quantity_received);
                mysqli_stmt_execute($stmt_item);
                $item_inserted = true;
            }
        }
        
        // Jika tidak ada item sama sekali yang diterima, batalkan transaksi
        if (!$item_inserted) {
            throw new Exception("No items were recorded as received. Please input quantity.");
        }

        // 6. Jika semua berhasil, commit transaksi
        mysqli_commit($conn);
        $_SESSION['message'] = "Goods receipt for PO has been recorded successfully.";
        header("Location: ../po_detail.php?id=" . $po_id);

    } catch (Exception $e) {
        // Jika ada error, rollback semua perubahan
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to record receipt: " . $e->getMessage();
        header("Location: ../goods_receipt_create.php?po_id=" . $po_id);
    }
    
    exit;
}

// Jika file diakses langsung, redirect ke halaman utama
header('Location: ../index.php');
ob_end_flush();
?>