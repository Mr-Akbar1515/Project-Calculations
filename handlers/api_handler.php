<?php
// handlers/api_handler.php
require '../src/function.php';
require '../src/cek.php';

header('Content-Type: application/json');

// API untuk mengambil daftar sub-tugas (Work Items)
if (isset($_GET['get_work_items'])) {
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

// API untuk mengambil daftar sumber daya master
if (isset($_GET['get_resources'])) {
    $resource_type = $_GET['get_resources'];
    $response = [];
    switch ($resource_type) {
        case 'Material':
            $result = mysqli_query($conn, "SELECT id, name, unit, standard_price FROM master_materials ORDER BY name ASC");
            $response = mysqli_fetch_all($result, MYSQLI_ASSOC);
            break;
        case 'Labor':
            $result = mysqli_query($conn, "SELECT id, role as name, 'day' as unit, daily_rate as standard_price FROM master_labor ORDER BY role ASC");
            $response = mysqli_fetch_all($result, MYSQLI_ASSOC);
            break;
        case 'Equipment':
            $result = mysqli_query($conn, "SELECT id, name, 'hour' as unit, hourly_rate as standard_price FROM master_equipment ORDER BY name ASC");
            $response = mysqli_fetch_all($result, MYSQLI_ASSOC);
            break;
    }
    echo json_encode($response);
    exit;
}

// API untuk mengambil item-item RAB (Budget Items) berdasarkan work_item_id
if (isset($_GET['get_budget_items'])) {
    $work_item_id = (int)$_GET['get_budget_items'];
    if ($work_item_id > 0) {
        $stmt = mysqli_prepare($conn, "
            SELECT 
                bi.id, bi.unit, bi.volume as volume_rab,
                CASE 
                    WHEN bi.resource_type = 'Material' THEN mm.name 
                    WHEN bi.resource_type = 'Labor' THEN ml.role 
                    ELSE me.name 
                END as resource_name,
                COALESCE((SELECT SUM(dwp.volume_completed) FROM daily_work_progress dwp WHERE dwp.budget_item_id = bi.id), 0) as total_completed
            FROM budget_items bi
            LEFT JOIN master_materials mm ON bi.resource_id = mm.id AND bi.resource_type = 'Material'
            LEFT JOIN master_labor ml ON bi.resource_id = ml.id AND bi.resource_type = 'Labor'
            LEFT JOIN master_equipment me ON bi.resource_id = me.id AND bi.resource_type = 'Equipment'
            WHERE bi.work_item_id = ?
            ORDER BY resource_name ASC
        ");
        mysqli_stmt_bind_param($stmt, "i", $work_item_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    } else {
        echo json_encode([]);
    }
    exit;
}

// [ENDPOINT BARU] API untuk mengambil PO yang valid untuk dibuatkan invoice
if (isset($_GET['get_po_by_supplier'])) {
    $supplier_id = (int)$_GET['get_po_by_supplier'];
    if ($supplier_id > 0) {
        // Mengambil PO yang status pembayarannya BUKAN 'Invoiced' atau 'Paid' dan status PO-nya 'Approved'
        // Diasumsikan PO harus 'Approved' dulu sebelum bisa ditagih. Jika tidak, hapus `AND status = 'Approved'`
        $stmt = mysqli_prepare($conn, "SELECT id, po_number, total_amount FROM purchase_orders WHERE supplier_id = ? AND payment_status NOT IN ('Invoiced', 'Paid') AND status = 'Approved' ORDER BY order_date DESC");
        mysqli_stmt_bind_param($stmt, "i", $supplier_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        echo json_encode($result->fetch_all(MYSQLI_ASSOC));
    } else {
        echo json_encode([]);
    }
    exit;
}


// Jika tidak ada parameter API yang cocok, kembalikan error.
http_response_code(400);
echo json_encode(['error' => 'Invalid API request']);
exit;
?>
