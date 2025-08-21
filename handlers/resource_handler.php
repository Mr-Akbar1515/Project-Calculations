<?php
ob_start();
require '../src/function.php';
require '../src/cek.php';

// Fungsi helper untuk menghindari duplikasi kode
function handle_request($conn, $table_name, $post_data, $columns, $types, $id_column) {
    // Logika untuk Tambah (Create)
    if (isset($_POST['add_' . $table_name])) {
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $stmt = mysqli_prepare($conn, "INSERT INTO $table_name (" . implode(',', $columns) . ") VALUES ($placeholders)");
        $values = array_map(fn($col) => $post_data[$col], $columns);
        mysqli_stmt_bind_param($stmt, $types, ...$values);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "New resource in '$table_name' added successfully.";
        } else {
            $_SESSION['error_message'] = "Failed to add resource: " . mysqli_stmt_error($stmt);
        }
    }
    // Logika untuk Edit (Update)
    elseif (isset($_POST['edit_' . $table_name])) {
        $id = (int)$post_data[$id_column];
        $set_clause = implode('=?, ', $columns) . '=?';
        $stmt = mysqli_prepare($conn, "UPDATE $table_name SET $set_clause WHERE $id_column=?");
        $values = array_map(fn($col) => $post_data[$col], $columns);
        $values[] = $id;
        mysqli_stmt_bind_param($stmt, $types . 'i', ...$values);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "Resource in '$table_name' updated successfully.";
        } else {
            $_SESSION['error_message'] = "Failed to update resource: " . mysqli_stmt_error($stmt);
        }
    }
    // Logika untuk Hapus (Delete)
    elseif (isset($_POST['delete_' . $table_name])) {
        $id = (int)$post_data[$id_column];
        $stmt = mysqli_prepare($conn, "DELETE FROM $table_name WHERE $id_column = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "Resource from '$table_name' deleted successfully.";
        } else {
            $_SESSION['error_message'] = "Failed to delete resource: " . mysqli_stmt_error($stmt);
        }
    }
}

// Menentukan tabel dan kolom mana yang akan dioperasikan berdasarkan POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_master_materials']) || isset($_POST['edit_master_materials']) || isset($_POST['delete_master_materials'])) {
        handle_request($conn, 'master_materials', $_POST, ['name', 'unit', 'standard_price'], 'ssd', 'id');
    } elseif (isset($_POST['add_master_labor']) || isset($_POST['edit_master_labor']) || isset($_POST['delete_master_labor'])) {
        handle_request($conn, 'master_labor', $_POST, ['role', 'daily_rate'], 'sd', 'id');
    } elseif (isset($_POST['add_master_equipment']) || isset($_POST['edit_master_equipment']) || isset($_POST['delete_master_equipment'])) {
        handle_request($conn, 'master_equipment', $_POST, ['name', 'hourly_rate'], 'sd', 'id');
    }
}

header('location:../resources.php');
ob_end_flush();
exit;
?>
