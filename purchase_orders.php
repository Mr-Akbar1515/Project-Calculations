<?php
require 'src/function.php';
require 'src/cek.php';

// Query yang sama, namun sekarang dengan penanganan error yang robust
$query_string = "
    SELECT 
        po.*,
        p.name as project_name,
        s.nama_supplier as supplier_name,
        u.name as creator_name,
        (SELECT SUM(pi.quantity) FROM po_items pi WHERE pi.po_id = po.id) as total_ordered,
        (SELECT SUM(gri.quantity_received) 
         FROM goods_receipt_items gri 
         JOIN goods_receipts gr ON gri.goods_receipt_id = gr.id 
         WHERE gr.po_id = po.id) as total_received
    FROM 
        purchase_orders po
    LEFT JOIN 
        projects p ON po.project_id = p.id
    LEFT JOIN 
        suppliers s ON po.supplier_id = s.id_supplier
    JOIN
        users u ON po.created_by = u.id
    ORDER BY 
        po.order_date DESC, po.id DESC
";

$query_pos = mysqli_query($conn, $query_string);

// [PERBAIKAN] Menambahkan pengecekan error. Jika query gagal, hentikan eksekusi dan tampilkan pesan error.
// Ini akan mencegah halaman menjadi putih/kosong dan membantu debugging.
if (!$query_pos) {
    die("SQL Error: " . mysqli_error($conn));
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Purchase Orders - Warehouse CMS</title>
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
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Purchase Orders</h1>
                        <p class="text-gray-500">Manage all purchase orders for projects and operations.</p>
                    </div>
                    <a href="po_create.php" class="mt-4 md:mt-0 inline-flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Create New PO
                    </a>
                </div>

                <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3">PO Number</th>
                                    <th class="px-6 py-3">Supplier</th>
                                    <th class="px-6 py-3">Order Date</th>
                                    <th class="px-6 py-3 text-center">Payment Status</th>
                                    <th class="px-6 py-3 text-center">Receiving Status</th>
                                    <th class="px-6 py-3 text-right">Total Amount</th>
                                    <th class="px-6 py-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($query_pos) > 0): ?>
                                    <?php while($po = mysqli_fetch_assoc($query_pos)): 
                                        $payment_badge_color = 'bg-gray-100 text-gray-800';
                                        if($po['payment_status'] == 'DP') $payment_badge_color = 'bg-yellow-100 text-yellow-800';
                                        if($po['payment_status'] == 'Paid') $payment_badge_color = 'bg-green-100 text-green-800';

                                        $total_ordered = (float)($po['total_ordered'] ?? 0);
                                        $total_received = (float)($po['total_received'] ?? 0);
                                        
                                        if ($total_ordered > 0) {
                                            if ($total_received >= $total_ordered) {
                                                $receiving_status = 'Fully Received';
                                                $receiving_badge_color = 'bg-teal-100 text-teal-800';
                                            } elseif ($total_received > 0) {
                                                $receiving_status = 'Partially Received';
                                                $receiving_badge_color = 'bg-blue-100 text-blue-800';
                                            } else {
                                                $receiving_status = 'Not Received';
                                                $receiving_badge_color = 'bg-red-100 text-red-800';
                                            }
                                        } else {
                                            $receiving_status = 'No Items';
                                            $receiving_badge_color = 'bg-gray-100 text-gray-800';
                                        }
                                    ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <th class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                            <?= htmlspecialchars($po['po_number']); ?>
                                            <p class="font-normal text-xs text-gray-500"><?= htmlspecialchars($po['project_name'] ?? 'General'); ?></p>
                                        </th>
                                        <td class="px-6 py-4"><?= htmlspecialchars($po['supplier_name'] ?? 'N/A'); ?></td>
                                        <td class="px-6 py-4"><?= date('d M Y', strtotime($po['order_date'])); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?= $payment_badge_color ?>"><?= htmlspecialchars($po['payment_status']); ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?= $receiving_badge_color ?>"><?= $receiving_status; ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-700"><?= formatrupiah($po['total_amount']); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <a href="po_detail.php?id=<?= $po['id']; ?>" class="font-medium text-blue-600 hover:underline">View Details</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-10"><p class="text-gray-500">No Purchase Orders Found.</p></td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
