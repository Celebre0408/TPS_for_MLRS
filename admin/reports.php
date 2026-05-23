<?php
session_start();
include("../components/db.php");
require '../vendor/autoload.php';
use Dompdf\Dompdf;

// Protect admin page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// ===== DATE RANGE FILTER =====
$start_date = isset($_GET['from']) ? $_GET['from'] : '';
$end_date = isset($_GET['to']) ? $_GET['to'] : '';

$date_query = "";
if (!empty($start_date) && !empty($end_date)) {
    $date_query = "WHERE DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
} elseif (!empty($start_date)) {
    $date_query = "WHERE DATE(o.order_date) >= '$start_date'";
} elseif (!empty($end_date)) {
    $date_query = "WHERE DATE(o.order_date) <= '$end_date'";
}

// ===== PAGINATION =====
$limit = 100;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ===== FETCH ORDERS =====
$order_history = $conn->query("
    SELECT o.*, p.product_name 
    FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    $date_query
    ORDER BY o.id DESC
    LIMIT $limit OFFSET $offset
");

// ===== TOTAL ROWS =====
$count_sql = "SELECT COUNT(*) as total FROM orders o $date_query";
$total_result = $conn->query($count_sql);
$total_rows = ($total_result && $total_result->num_rows > 0) ? $total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_rows / $limit);

// ===== DELETE =====
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM orders WHERE id = $id");
    header("Location: " . strtok($_SERVER["REQUEST_URI"], '?'));
    exit;
}

// ===== PDF =====
if (isset($_GET['download_pdf'])) {
    $pdf_orders = $conn->query("
        SELECT o.*, p.product_name 
        FROM orders o
        LEFT JOIN products p ON o.product_id = p.id
        $date_query
        ORDER BY o.id DESC
    ");

    $total_qty = 0;
    $total_sales = 0;
    $pdf_data = [];
    while($row = $pdf_orders->fetch_assoc()){
        $total_qty += $row['quantity'];
        $total_sales += $row['total_amount'];
        $pdf_data[] = $row;
    }

    $html = '<html><head>
    <meta charset="UTF-8">
    <style>
    body { font-family: DejaVu Sans, sans-serif; font-size:12px; }
    table { border-collapse: collapse; width: 100%; }
    th, td { border: 1px solid #ccc; padding: 5px; text-align:center; }
    th { background-color:#f0f0f0; }
    </style></head><body>';


    $html .= '<h2>Mhel & Linda Rice Store</h2>
              <h4>Order History Report</h4>
              <p>Printed on '.date('F d, Y h:i A').'</p>';
    if (!empty($start_date) && !empty($end_date)) {
        $html .= '<p>Period: ' . htmlspecialchars($start_date) . ' to ' . htmlspecialchars($end_date) . '</p>';
    } elseif (!empty($start_date)) {
        $html .= '<p>From: ' . htmlspecialchars($start_date) . '</p>';
    } elseif (!empty($end_date)) {
        $html .= '<p>Until: ' . htmlspecialchars($end_date) . '</p>';
    }

    $html .= '<table>
        <thead>
        <tr>
        <th>#</th>
        <th>Customer</th>
        <th>Product</th>
        <th>Qty</th>
        <th>Total</th>
        <th>Payment</th>
        <th>Cash Given</th>
        <th>Change</th>
        <th>Date & Time</th>
        </tr>
        </thead>
        <tbody>';

    if (!empty($pdf_data)) {
        foreach($pdf_data as $h){
            $isGcash = strtolower(trim($h['payment_method'])) === 'gcash';
            $changeDisplay = $isGcash ? 'Online' : number_format($h['change_amount'], 2);
            $html .= '<tr>
                <td>'.$h['id'].'</td>
                <td>'.htmlspecialchars($h['customer_name']).'</td>
                <td>'.htmlspecialchars($h['product_name'] ?? 'N/A').'</td>
                <td>'.$h['quantity'].'</td>
                <td>₱'.number_format($h['total_amount'], 2).'</td>
                <td>'.ucfirst($h['payment_method']).'</td>
                <td>'.($h['cash_given'] ?: '-').'</td>
                <td>'.$changeDisplay.'</td>
                <td>'.date('M d, Y h:i A', strtotime($h['order_date'])).'</td>
            </tr>';
        }
    } else {
        $html .= '<tr><td colspan="9">No orders found for this period.</td></tr>';
    }

    $html .= '</tbody></table>';

    // Summary
    $html .= '<div class="summary">
        <p>Total Orders: '.count($pdf_data).'</p>
        <p>Total Quantity Sold: '.$total_qty.'</p>
        <p>Total Sales: ₱'.number_format($total_sales,2).'</p>
    </div>';

    $html .= '</body></html>';

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait'); // ✅ A4 portrait
    $dompdf->render();
    $dompdf->stream('order_history_'.date('Ymd_His').'.pdf', ["Attachment" => true]);
    exit;
}

include("../components/admin_nav.php");
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Order History</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
/* Responsive table */
.overflow-x-auto { overflow-x:auto; }
/* Responsive pagination with dots */
.pagination { display:flex; flex-wrap:wrap; justify-content:center; gap:0.25rem; }
.pagination a, .pagination span { flex:0 0 auto; min-width:40px; text-align:center; padding:4px 8px; border-radius:4px; border:1px solid #ccc; }
.pagination a:hover { background:#e2e8f0; }
.pagination .active { background:#2563eb; color:#fff; border-color:#2563eb; }
</style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
<main class="flex-1 p-6 lg:p-8">
<div class="flex justify-center">
  <div class="bg-white shadow-xl rounded-2xl mt-8 w-full max-w-7xl p-6 border border-gray-100">

    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
        <h2 class="text-xl md:text-2xl font-semibold text-green-700">Order History Report</h2>
        <form method="GET" class="flex gap-2 flex-wrap">
            <input type="date" name="from" value="<?=htmlspecialchars($start_date)?>" class="border px-3 py-2 rounded">
            <input type="date" name="to" value="<?=htmlspecialchars($end_date)?>" class="border px-3 py-2 rounded">
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">Filter</button>
            <button type="submit" name="download_pdf" value="1" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">Download PDF</button>
        </form>
    </div>

<div class="overflow-x-auto">
  <table class="min-w-full border border-gray-200 text-sm text-gray-700">
    <thead class="bg-gray-100">
      <tr>
        <th class="p-2 border text-center">#</th>
        <th class="p-2 border text-left">Customer</th>
        <th class="p-2 border text-left">Product</th>
        <th class="p-2 border text-center">Qty</th>
        <th class="p-2 border text-right">Total</th>
        <th class="p-2 border text-center">Payment</th>
        <th class="p-2 border text-right">Cash Given</th>
        <th class="p-2 border text-right">Change</th>
        <th class="p-2 border text-center">Date & Time</th>
        <th class="p-2 border text-center no-print">Action</th>
      </tr>
    </thead>
    <tbody>
      <?php if($order_history && $order_history->num_rows > 0): ?>
        <?php $rowCount = 0; while($h = $order_history->fetch_assoc()): 
          $isGcash = strtolower(trim($h['payment_method'])) === 'gcash';
          $changeDisplay = $isGcash ? 'Online' : number_format($h['change_amount'], 2);
          $rowCount++;
          $rowBg = $rowCount % 2 === 0 ? 'bg-gray-50' : 'bg-white';
        ?>
        <tr class="hover:bg-gray-200 transition <?= $rowBg ?>">
          <td class="p-2 border text-center"><?= $h['id'] ?></td>
          <td class="p-2 border"><?= htmlspecialchars($h['customer_name']) ?></td>
          <td class="p-2 border"><?= htmlspecialchars($h['product_name'] ?? 'N/A') ?></td>
          <td class="p-2 border text-center"><?= $h['quantity'] ?></td>
          <td class="p-2 border text-right">₱<?= number_format($h['total_amount'], 2) ?></td>
          <td class="p-2 border text-center"><?= ucfirst($h['payment_method']) ?></td>
          <td class="p-2 border text-right"><?= $h['cash_given'] ?: '-' ?></td>
          <td class="p-2 border text-right"><?= $changeDisplay ?></td>
          <td class="p-2 border text-center"><?= date('M d, Y h:i A', strtotime($h['order_date'])) ?></td>
          <td class="p-2 border text-center no-print">
            <a href="?delete=<?= $h['id'] ?>" 
               onclick="return confirm('Delete this order?')" 
               class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700 transition text-xs">
               Delete
            </a>
          </td>
        </tr>
        <?php endwhile; ?>
      <?php else: ?>
        <tr>
          <td colspan="10" class="text-center p-3 border text-gray-500">No orders found for this period.</td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>


    <!-- Pagination with dots -->
    <?php if($total_pages>1): ?>
    <div class="pagination mt-4">
        <?php 
        $adjacents = 2;
        $start = max(1, $page - $adjacents);
        $end = min($total_pages, $page + $adjacents);
        
        if($page>1) echo '<a href="?page='.($page-1).'&from='.$start_date.'&to='.$end_date.'">Prev</a>';
        if($start>1) { echo '<a href="?page=1&from='.$start_date.'&to='.$end_date.'">1</a>'; if($start>2) echo '<span>...</span>'; }
        for($i=$start;$i<=$end;$i++) echo '<a href="?page='.$i.'&from='.$start_date.'&to='.$end_date.'" class="'.($i==$page?'active':'').'">'.$i.'</a>';
        if($end<$total_pages){ if($end<$total_pages-1) echo '<span>...</span>'; echo '<a href="?page='.$total_pages.'&from='.$start_date.'&to='.$end_date.'">'.$total_pages.'</a>'; }
        if($page<$total_pages) echo '<a href="?page='.($page+1).'&from='.$start_date.'&to='.$end_date.'">Next</a>';
        ?>
    </div>
    <?php endif; ?>

  </div>
</div>
</main>
</body>
</html>
