<?php
ob_start();
require '../src/function.php';
require '../src/cek.php';

// Cek jika ini adalah form V2 (dengan progres kuantitatif)
if (isset($_POST['add_daily_report_v2'])) {
    $project_id = (int)$_POST['project_id'];
    $user_id = (int)$_SESSION['iduser'];
    $report_date = $_POST['report_date'];
    $weather_morning = $_POST['weather_morning'];
    $weather_afternoon = $_POST['weather_afternoon'];
    $general_notes = trim($_POST['general_notes']);
    $progress_data = $_POST['progress'] ?? [];

    mysqli_begin_transaction($conn);
    try {
        // 1. Insert ke tabel utama `daily_reports`
        $stmt_report = mysqli_prepare($conn, "INSERT INTO daily_reports (project_id, user_id, report_date, weather_morning, weather_afternoon, general_notes) VALUES (?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt_report, "iissss", $project_id, $user_id, $report_date, $weather_morning, $weather_afternoon, $general_notes);
        mysqli_stmt_execute($stmt_report);
        $daily_report_id = mysqli_insert_id($conn);

        $updated_work_items = []; // Catat work item mana saja yang perlu di-recalculate

        // 2. Insert data Progres Kuantitatif
        if (!empty($progress_data)) {
            $stmt_progress = mysqli_prepare($conn, "INSERT INTO daily_work_progress (daily_report_id, work_item_id, budget_item_id, description, volume_completed) VALUES (?, ?, ?, ?, ?)");
            foreach ($progress_data as $progress) {
                $volume_completed = (float)($progress['volume_completed'] ?? 0);
                if ($volume_completed > 0) {
                    $work_item_id = (int)$progress['work_item_id'];
                    $budget_item_id = (int)$progress['budget_item_id'];
                    $description = trim($progress['description']);
                    
                    mysqli_stmt_bind_param($stmt_progress, "iiisd", $daily_report_id, $work_item_id, $budget_item_id, $description, $volume_completed);
                    mysqli_stmt_execute($stmt_progress);

                    // Tandai work item ini untuk dihitung ulang progresnya
                    if (!in_array($work_item_id, $updated_work_items)) {
                        $updated_work_items[] = $work_item_id;
                    }
                }
            }
        }

        // 3. [LOGIKA BARU] Recalculate progress percentage untuk setiap work item yang terpengaruh
        foreach ($updated_work_items as $work_item_id) {
            // Dapatkan total budget untuk work item ini
            $stmt_budget = mysqli_prepare($conn, "SELECT budget_allocated FROM work_items WHERE id = ?");
            mysqli_stmt_bind_param($stmt_budget, "i", $work_item_id);
            mysqli_stmt_execute($stmt_budget);
            $total_budget_work_item = (float)mysqli_stmt_get_result($stmt_budget)->fetch_assoc()['budget_allocated'];

            if ($total_budget_work_item > 0) {
                // Hitung total nilai pekerjaan yang sudah selesai
                $stmt_value = mysqli_prepare($conn, "
                    SELECT SUM(dwp.volume_completed * (bi.total_amount / bi.volume)) as total_value
                    FROM daily_work_progress dwp
                    JOIN budget_items bi ON dwp.budget_item_id = bi.id
                    WHERE dwp.work_item_id = ? AND bi.volume > 0
                ");
                mysqli_stmt_bind_param($stmt_value, "i", $work_item_id);
                mysqli_stmt_execute($stmt_value);
                $total_value_completed = (float)mysqli_stmt_get_result($stmt_value)->fetch_assoc()['total_value'];

                // Hitung persentase baru
                $new_percentage = round(($total_value_completed / $total_budget_work_item) * 100);
                if ($new_percentage > 100) $new_percentage = 100;

                // Update persentase di tabel work_items
                $stmt_update = mysqli_prepare($conn, "UPDATE work_items SET progress_percentage = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_update, "ii", $new_percentage, $work_item_id);
                mysqli_stmt_execute($stmt_update);
            }
        }

        mysqli_commit($conn);
        $_SESSION['message'] = "Daily report for $report_date has been created and progress has been automatically updated.";
        header("location:../project_detail.php?id=" . $project_id . "#dailyReportsTab");

    } catch (Exception $e) {
        mysqli_rollback($conn);
        $_SESSION['error_message'] = "Failed to create daily report: " . $e->getMessage();
        header("location:../daily_report_create.php?project_id=" . $project_id);
    }
    exit;
}

// Fallback untuk handler lama jika masih digunakan, atau redirect
// (Kode handler lama bisa diletakkan di sini jika diperlukan)
header('location:../index.php');
ob_end_flush();
?>
