<?php
require 'src/function.php';
require 'src/cek.php';

// Query untuk mengambil semua data invoice
$query_invoices = mysqli_query($conn, "
    SELECT 
        i.*,
        po.po_number,
        s.nama_supplier,
        p.name as project_name
    FROM invoices i
    JOIN purchase_orders po ON i.po_id = po.id
    JOIN suppliers s ON i.supplier_id = s.id_supplier
    LEFT JOIN projects p ON i.project_id = p.id
    ORDER BY i.invoice_date DESC, i.id DESC
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <title>Invoicing - Warehouse CMS</title>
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
                        <h1 class="text-3xl font-bold text-gray-800">Invoicing</h1>
                        <p class="text-gray-500">Manage all incoming supplier invoices.</p>
                    </div>
                    <a href="invoice_create.php" class="mt-4 md:mt-0 inline-flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add New Invoice
                    </a>
                </div>

                <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3">Invoice #</th>
                                    <th class="px-6 py-3">Supplier</th>
                                    <th class="px-6 py-3">Due Date</th>
                                    <th class="px-6 py-3 text-center">Status</th>
                                    <th class="px-6 py-3 text-right">Total Amount</th>
                                    <th class="px-6 py-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($query_invoices) > 0): ?>
                                    <?php while($inv = mysqli_fetch_assoc($query_invoices)): 
                                        // Logika untuk badge status
                                        $status_badge = '';
                                        $is_overdue = strtotime($inv['due_date']) < time() && !in_array($inv['status'], ['Fully Paid']);
                                        
                                        if ($is_overdue) {
                                            $status_badge = 'bg-red-100 text-red-800';
                                            $status_text = 'Overdue';
                                        } else {
                                            switch ($inv['status']) {
                                                case 'Pending': $status_badge = 'bg-yellow-100 text-yellow-800'; $status_text = 'Pending'; break;
                                                case 'Partially Paid': $status_badge = 'bg-blue-100 text-blue-800'; $status_text = 'Partially Paid'; break;
                                                case 'Fully Paid': $status_badge = 'bg-green-100 text-green-800'; $status_text = 'Fully Paid'; break;
                                                default: $status_badge = 'bg-gray-100 text-gray-800'; $status_text = 'Unknown'; break;
                                            }
                                        }
                                    ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <th class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                            <?= htmlspecialchars($inv['invoice_number']); ?>
                                            <p class="font-normal text-xs text-gray-500">PO: <?= htmlspecialchars($inv['po_number']); ?></p>
                                        </th>
                                        <td class="px-6 py-4"><?= htmlspecialchars($inv['nama_supplier']); ?></td>
                                        <td class="px-6 py-4 <?= $is_overdue ? 'text-red-600 font-semibold' : '' ?>"><?= date('d M Y', strtotime($inv['due_date'])); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?= $status_badge ?>"><?= $status_text; ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-700"><?= formatrupiah($inv['total_amount']); ?></td>
                                        <td class="px-6 py-4 text-center">
                                            <!-- [PERBAIKAN] Link diubah ke nama file yang baru -->
                                            <a href="invoice_view.php?id=<?= $inv['id']; ?>" class="font-medium text-blue-600 hover:underline">View Details</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center py-10"><p class="text-gray-500">No invoices found.</p></td></tr>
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
