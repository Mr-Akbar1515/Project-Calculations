<?php
/**
 * export_handler.php
 * Versi Komplet & Sempurna
 * Menangani semua permintaan ekspor data (PDF untuk Invoice & Purchase Order).
 * Memerlukan login dan pustaka Composer.
 */
require '../src/function.php';
require '../src/cek.php';

// Validasi input dasar
$type = $_GET['type'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    die("Invalid ID specified.");
}

// =================================================================
// LOGIKA EKSPOR (ROUTING BERDASARKAN TIPE)
// =================================================================

switch ($type) {
    case 'pdf':
        generate_invoice_pdf($conn, $id);
        break;
    
    case 'pdf_po':
        generate_po_pdf($conn, $id);
        break;

    // Anda bisa menambahkan case lain di sini, misalnya 'excel_invoice', 'excel_po', dll.

    default:
        // Jika tipe tidak valid, redirect ke halaman utama
        header('Location: ../index.php');
        exit;
}


// =================================================================
// FUNGSI UNTUK GENERATE PDF INVOICE
// =================================================================
function generate_invoice_pdf($conn, $invoice_id) {
    // Ambil semua data invoice yang diperlukan
    $stmt = mysqli_prepare($conn, "
        SELECT i.*, po.po_number, s.nama_supplier, s.alamat, s.telepon, p.name as project_name
        FROM invoices i
        JOIN purchase_orders po ON i.po_id = po.id
        JOIN suppliers s ON i.supplier_id = s.id_supplier
        LEFT JOIN projects p ON i.project_id = p.id
        WHERE i.id = ?
    ");
    mysqli_stmt_bind_param($stmt, "i", $invoice_id);
    mysqli_stmt_execute($stmt);
    $invoice = mysqli_stmt_get_result($stmt)->fetch_assoc();

    if (!$invoice) {
        die("Invoice not found.");
    }

    // Ambil riwayat pembayaran
    $payments_query = mysqli_query($conn, "SELECT * FROM invoice_payments WHERE invoice_id = $invoice_id ORDER BY payment_date ASC");
    $payments = mysqli_fetch_all($payments_query, MYSQLI_ASSOC);
    $total_paid = array_sum(array_column($payments, 'amount_paid'));
    $amount_due = $invoice['total_amount'] - $total_paid;

    // --- Mulai Pembuatan PDF ---
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Warehouse CMS');
    $pdf->SetTitle('Invoice ' . $invoice['invoice_number']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 10);

    // KONTEN HTML UNTUK PDF INVOICE
    $html = '
    <style>
        h1 { font-size: 24px; font-weight: bold; color: #333; }
        h2 { font-size: 14px; font-weight: bold; color: #555; border-bottom: 1px solid #ddd; padding-bottom: 5px; margin-bottom: 10px;}
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px; text-align: left; }
        .header-table td { padding: 2px 0; }
        .summary-table td { font-size: 12px; }
        .summary-table .total { font-weight: bold; font-size: 14px; }
        .payment-history th { background-color: #f2f2f2; font-weight: bold; }
        .payment-history td { border-bottom: 1px solid #eee; }
    </style>
    <h1>INVOICE</h1>
    <table class="header-table">
        <tr>
            <td width="50%">
                <b>To:</b><br>
                Gurtex Warehouse<br>
                Denpasar, Bali, Indonesia
            </td>
            <td width="50%" style="text-align: right;">
                <b>Invoice #:</b> ' . htmlspecialchars($invoice['invoice_number']) . '<br>
                <b>Date:</b> ' . date('d M Y', strtotime($invoice['invoice_date'])) . '<br>
                <b>Due Date:</b> ' . date('d M Y', strtotime($invoice['due_date'])) . '
            </td>
        </tr>
        <tr><td colspan="2"><br><br></td></tr>
        <tr>
            <td width="50%">
                <b>From (Supplier):</b><br>
                ' . htmlspecialchars($invoice['nama_supplier']) . '<br>
                ' . nl2br(htmlspecialchars($invoice['alamat'])) . '<br>
                Tel: ' . htmlspecialchars($invoice['telepon']) . '
            </td>
            <td width="50%"></td>
        </tr>
    </table>
    <br><br>
    
    <h2>Summary</h2>
    <table class="summary-table">
        <tr>
            <td width="70%">Total Amount</td>
            <td width="30%" style="text-align: right;">' . formatrupiah($invoice['total_amount']) . '</td>
        </tr>
        <tr>
            <td>Total Paid</td>
            <td style="text-align: right;">- ' . formatrupiah($total_paid) . '</td>
        </tr>
        <tr class="total">
            <td>Amount Due</td>
            <td style="text-align: right;">' . formatrupiah($amount_due) . '</td>
        </tr>
    </table>
    <br><br>

    <h2>Payment History</h2>
    <table class="payment-history">
        <thead>
            <tr>
                <th width="25%"><b>Date</b></th>
                <th width="25%" style="text-align: right;"><b>Amount Paid</b></th>
                <th width="25%"><b>Method</b></th>
                <th width="25%"><b>Notes</b></th>
            </tr>
        </thead>
        <tbody>';
        
    if (!empty($payments)) {
        foreach($payments as $p) {
            $html .= '<tr>
                <td>' . date('d M Y', strtotime($p['payment_date'])) . '</td>
                <td style="text-align: right;">' . formatrupiah($p['amount_paid']) . '</td>
                <td>' . htmlspecialchars($p['payment_method']) . '</td>
                <td>' . htmlspecialchars($p['notes']) . '</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="4" style="text-align: center;">No payments recorded.</td></tr>';
    }

    $html .= '</tbody></table>';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('invoice_' . $invoice['invoice_number'] . '.pdf', 'I');
    exit;
}


// =================================================================
// FUNGSI UNTUK GENERATE PDF PURCHASE ORDER
// =================================================================
function generate_po_pdf($conn, $po_id) {
    // Ambil semua data PO yang diperlukan
    $stmt_po = mysqli_prepare($conn, "SELECT po.*, s.nama_supplier, s.alamat as supplier_alamat, s.telepon as supplier_telepon, p.name as project_name FROM purchase_orders po JOIN suppliers s ON po.supplier_id = s.id_supplier LEFT JOIN projects p ON po.project_id = p.id WHERE po.id = ?");
    mysqli_stmt_bind_param($stmt_po, "i", $po_id);
    mysqli_stmt_execute($stmt_po);
    $po = mysqli_stmt_get_result($stmt_po)->fetch_assoc();
    if (!$po) die("Purchase Order not found.");

    // Ambil item-item PO
    $stmt_items = mysqli_prepare($conn, "SELECT * FROM po_items WHERE po_id = ?");
    mysqli_stmt_bind_param($stmt_items, "i", $po_id);
    mysqli_stmt_execute($stmt_items);
    $po_items = mysqli_stmt_get_result($stmt_items)->fetch_all(MYSQLI_ASSOC);

    // --- Mulai Pembuatan PDF ---
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Warehouse CMS');
    $pdf->SetTitle('Purchase Order ' . $po['po_number']);
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetMargins(15, 15, 15);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 10);

    // KONTEN HTML UNTUK PDF PO
    $html = '
    <style>
        h1 { font-size: 24px; font-weight: bold; color: #333; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px; text-align: left; }
        .header-table td { padding: 2px 0; }
        .items-table th { background-color: #f2f2f2; font-weight: bold; border: 1px solid #ddd; }
        .items-table td { border: 1px solid #ddd; }
        .total-row td { font-weight: bold; font-size: 12px; border-top: 2px solid #333; }
    </style>
    <h1>PURCHASE ORDER</h1>
    <table class="header-table">
        <tr>
            <td width="60%">
                <b>To (Supplier):</b><br>
                ' . htmlspecialchars($po['nama_supplier']) . '<br>
                ' . nl2br(htmlspecialchars($po['supplier_alamat'])) . '<br>
                Tel: ' . htmlspecialchars($po['supplier_telepon']) . '
            </td>
            <td width="40%" style="text-align: right;">
                <b>PO #:</b> ' . htmlspecialchars($po['po_number']) . '<br>
                <b>Date:</b> ' . date('d M Y', strtotime($po['order_date'])) . '<br>
                <b>Project:</b> ' . htmlspecialchars($po['project_name'] ?? 'General') . '
            </td>
        </tr>
    </table>
    <br><br><br>
    
    <table class="items-table">
        <thead>
            <tr>
                <th width="10%"><b>No.</b></th>
                <th width="45%"><b>Description</b></th>
                <th width="15%" style="text-align:center;"><b>Quantity</b></th>
                <th width="15%" style="text-align:right;"><b>Unit Price</b></th>
                <th width="15%" style="text-align:right;"><b>Subtotal</b></th>
            </tr>
        </thead>
        <tbody>';
        
    $no = 1;
    foreach($po_items as $item) {
        $subtotal = $item['quantity'] * $item['unit_price'];
        $html .= '<tr>
            <td style="text-align:center;">' . $no++ . '</td>
            <td>' . htmlspecialchars($item['description']) . '</td>
            <td style="text-align:center;">' . $item['quantity'] . '</td>
            <td style="text-align:right;">' . formatrupiah($item['unit_price']) . '</td>
            <td style="text-align:right;">' . formatrupiah($subtotal) . '</td>
        </tr>';
    }

    $html .= '
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4" style="text-align:right;">GRAND TOTAL</td>
                <td style="text-align:right;">' . formatrupiah($po['total_amount']) . '</td>
            </tr>
        </tfoot>
    </table>
    <br><br><br>
    <p>Notes: Please include the PO Number on all correspondence and invoices.</p>
    ';

    $pdf->writeHTML($html, true, false, true, false, '');
    $pdf->Output('PO_' . $po['po_number'] . '.pdf', 'I');
    exit;
}
?>
