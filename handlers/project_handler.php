<?php
/**
 * project_handler.php
 * File ini berfungsi sebagai prosesor di belakang layar untuk semua aksi
 * yang terkait dengan manajemen proyek.
 * Versi: Final 3.0
 */

ob_start();
require '../src/function.php';
require '../src/cek.php';

// =================================================================
// FUNGSI BANTUAN (HELPER FUNCTION)
// =================================================================
function handle_file_upload($file_input_name, $prefix = 'file_', $upload_dir = '../uploads/') {
    if (isset($_FILES[$file_input_name]) && $_FILES[$file_input_name]['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file = $_FILES[$file_input_name];
        $file_ext = strtolower(pathinfo(basename($file['name']), PATHINFO_EXTENSION));
        $new_file_name = $prefix . uniqid() . '.' . $file_ext;
        $target_path = $upload_dir . $new_file_name;
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'docx', 'xlsx'];
        if (in_array($file_ext, $allowed_ext) && move_uploaded_file($file['tmp_name'], $target_path)) {
            return $new_file_name;
        }
    }
    return null;
}

// =================================================================
// HANDLERS
// =================================================================

// --- Handler untuk membuat proyek baru ---
if (isset($_POST['add_new_project'])) {
    $name = trim($_POST['name']);
    $location = trim($_POST['location']);
    $start_date = $_POST['start_date'];
    $work_plan_file = handle_file_upload('work_plan_file', 'plan_');
    $spec_file = handle_file_upload('spec_file', 'spec_');
    
    $stmt = mysqli_prepare($conn, "INSERT INTO projects (name, location, start_date, work_plan_file, spec_file) VALUES (?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssss", $name, $location, $start_date, $work_plan_file, $spec_file);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "New project created successfully.";
    } else {
        $_SESSION['error_message'] = "Failed to create project: " . mysqli_stmt_error($stmt);
    }
    header('location:../projects.php');
    exit;
}

// --- Handler untuk menambah sub-tugas (Work Item) ---
if (isset($_POST['add_work_item'])) {
    $project_id = (int)$_POST['project_id'];
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    
    $stmt = mysqli_prepare($conn, "INSERT INTO work_items (project_id, name, description) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iss", $project_id, $name, $description);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "New sub-task added successfully.";
    } else {
        $_SESSION['error_message'] = "Failed to add sub-task: " . mysqli_stmt_error($stmt);
    }
    header("location:../project_detail.php?id=" . $project_id . "#progressTab");
    exit;
}

// --- Handler untuk menambah item budget (RAB) ---
if (isset($_POST['add_budget_item'])) {
    $project_id = (int)$_POST['project_id'];
    $work_item_id = (int)$_POST['work_item_id'];
    $resource_type = $_POST['resource_type'];
    $resource_id = (int)$_POST['resource_id'];
    $volume = (float)$_POST['volume'];
    $unit = trim($_POST['unit']);
    $override_price = !empty($_POST['override_price']) ? (float)$_POST['override_price'] : null;

    mysqli_begin_transaction($conn);
    try {
        $price_to_use = 0;
        if ($override_price !== null) {
            $price_to_use = $override_price;
        } else {
            $master_table = '';
            $price_column = '';
            switch ($resource_type) {
                case 'Material': $master_table = 'master_materials'; $price_column = 'standard_price'; break;
                case 'Labor': $master_table = 'master_labor'; $price_column = 'daily_rate'; break;
                case 'Equipment': $master_table = 'master_equipment'; $price_column = 'hourly_rate'; break;
            }
            if ($master_table) {
                $stmt_price = mysqli_prepare($conn, "SELECT $price_column FROM $master_table WHERE id = ?");
                mysqli_stmt_bind_param($stmt_price, "i", $resource_id);
                mysqli_stmt_execute($stmt_price);
                $price_result = mysqli_stmt_get_result($stmt_price)->fetch_assoc();
                $price_to_use = $price_result[$price_column] ?? 0;
            }
        }

        $total_amount = $volume * $price_to_use;
        $stmt_insert = mysqli_prepare($conn, "INSERT INTO budget_items (work_item_id, resource_type, resource_id, volume, unit, override_price, total_amount) VALUES (?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_insert, "isidsdd", $work_item_id, $resource_type, $resource_id, $volume, $unit, $override_price, $total_amount);
        mysqli_stmt_execute($stmt_insert);

        $stmt_update_work_item = mysqli_prepare($conn, "UPDATE work_items SET budget_allocated = budget_allocated + ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_update_work_item, "di", $total_amount, $work_item_id);
        mysqli_stmt_execute($stmt_update_work_item);
        
        $stmt_update_project = mysqli_prepare($conn, "UPDATE projects SET total_budget = total_budget + ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt_update_project, "di", $total_amount, $project_id);
        mysqli_stmt_execute($stmt_update_project);

        mysqli_commit($conn);
        $_SESSION['message'] = "New budget item added successfully.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to add budget item: " . $e->getMessage();
    }
    header("location:../project_detail.php?id=" . $project_id . "#budgetTab");
    exit;
}

// --- Handler untuk menyimpan jadwal Kurva-S ---
if (isset($_POST['save_project_schedule'])) {
    $project_id = (int)$_POST['project_id'];
    $schedules = $_POST['schedule'] ?? [];

    mysqli_begin_transaction($conn);
    try {
        $stmt_delete = mysqli_prepare($conn, "DELETE FROM project_schedules WHERE project_id = ?");
        mysqli_stmt_bind_param($stmt_delete, "i", $project_id);
        mysqli_stmt_execute($stmt_delete);

        if (!empty($schedules)) {
            $stmt_insert = mysqli_prepare($conn, "INSERT INTO project_schedules (project_id, week_number, planned_progress) VALUES (?, ?, ?)");
            foreach ($schedules as $schedule) {
                $week_number = (int)$schedule['week_number'];
                $planned_progress = (float)$schedule['planned_progress'];
                
                if ($week_number > 0 && $planned_progress >= 0 && $planned_progress <= 100) {
                    mysqli_stmt_bind_param($stmt_insert, "iid", $project_id, $week_number, $planned_progress);
                    mysqli_stmt_execute($stmt_insert);
                }
            }
        }
        
        mysqli_commit($conn);
        $_SESSION['message'] = "Project schedule (S-Curve) has been saved successfully.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to save project schedule: " . $e->getMessage();
    }
    header("location:../project_detail.php?id=" . $project_id . "#scheduleTab");
    exit;
}

// --- Handler untuk mengubah status proyek ---
if (isset($_POST['update_project_status'])) {
    $project_id = (int)$_POST['project_id'];
    $new_status = $_POST['new_status'];
    
    // Daftar status yang valid untuk mencegah input yang tidak sah
    $allowed_statuses = ['Planning', 'Ongoing', 'Completed', 'On Hold', 'Cancelled'];

    if (in_array($new_status, $allowed_statuses)) {
        $stmt = mysqli_prepare($conn, "UPDATE projects SET status = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_status, $project_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['message'] = "Project status has been updated to '$new_status'.";
        } else {
            $_SESSION['error_message'] = "Failed to update project status.";
        }
    } else {
        $_SESSION['error_message'] = "Invalid status selected.";
    }
    
    // Arahkan kembali ke halaman detail proyek agar pengguna melihat perubahan
    header("location:../project_detail.php?id=" . $project_id);
    exit;
}


// --- Handler untuk Change Orders ---
if (isset($_POST['add_change_order'])) {
    $project_id = (int)$_POST['project_id'];
    $user_id = (int)$_SESSION['iduser'];
    $request_date = $_POST['request_date'];
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $cost_impact = (float)$_POST['cost_impact'];
    $time_impact_days = (int)$_POST['time_impact_days'];

    $stmt = mysqli_prepare($conn, "INSERT INTO change_orders (project_id, user_id, request_date, title, description, cost_impact, time_impact_days) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "iisssdi", $project_id, $user_id, $request_date, $title, $description, $cost_impact, $time_impact_days);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Change Order Request has been submitted.";
    } else {
        $_SESSION['error_message'] = "Failed to submit Change Order: " . mysqli_stmt_error($stmt);
    }
    header("location:../project_detail.php?id=" . $project_id . "#changeOrderTab");
    exit;
}

if (isset($_POST['update_change_order_status'])) {
    $project_id = (int)$_POST['project_id'];
    $change_order_id = (int)$_POST['change_order_id'];
    $new_status = $_POST['new_status'];
    $approval_notes = trim($_POST['approval_notes']);
    $user_id = (int)$_SESSION['iduser'];
    
    mysqli_begin_transaction($conn);
    try {
        $stmt_get_co = mysqli_prepare($conn, "SELECT cost_impact FROM change_orders WHERE id = ?");
        mysqli_stmt_bind_param($stmt_get_co, "i", $change_order_id);
        mysqli_stmt_execute($stmt_get_co);
        $co_data = mysqli_stmt_get_result($stmt_get_co)->fetch_assoc();
        $cost_impact = (float)($co_data['cost_impact'] ?? 0);
        
        $stmt_update_co = mysqli_prepare($conn, "UPDATE change_orders SET status = ?, approved_by = ?, approval_notes = ?, approved_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt_update_co, "sisi", $new_status, $user_id, $approval_notes, $change_order_id);
        mysqli_stmt_execute($stmt_update_co);
        
        if ($new_status == 'Approved' && $cost_impact != 0) {
            $stmt_update_project = mysqli_prepare($conn, "UPDATE projects SET total_budget = total_budget + ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt_update_project, "di", $cost_impact, $project_id);
            mysqli_stmt_execute($stmt_update_project);
        }
        
        mysqli_commit($conn);
        $_SESSION['message'] = "Change Order status has been updated.";
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to update Change Order: " . $e->getMessage();
    }
    header("location:../project_detail.php?id=" . $project_id . "#changeOrderTab");
    exit;
}


// Fallback redirect jika tidak ada aksi yang cocok
header('location:../index.php');
ob_end_flush();
?>
