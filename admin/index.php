<?php
session_start();
include("../components/db.php");

// Protect admin page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include("../components/admin_nav.php");

// ================= DATABASE QUERIES =================

// Get total stock
$totalStockQuery = $conn->query("SELECT SUM(stock) AS total_stock FROM products");
$totalStock = $totalStockQuery && $totalStockQuery->num_rows > 0 ? $totalStockQuery->fetch_assoc()['total_stock'] : 0;

// Get products (for table and stock chart)
$products = [];
$productQuery = $conn->query("SELECT id, product_name, price, stock FROM products  ORDER BY stock ASC LIMIT 3");
if ($productQuery && $productQuery->num_rows > 0) {
    while ($row = $productQuery->fetch_assoc()) {
        $products[] = $row;
    }
}

// Count total orders
$totalOrdersQuery = $conn->query("SELECT COUNT(*) AS total_orders FROM orders");
$totalOrders = ($totalOrdersQuery && $totalOrdersQuery->num_rows > 0)
    ? $totalOrdersQuery->fetch_assoc()['total_orders']
    : 0;

$revenueQuery = $conn->query("SELECT SUM(total_amount) AS total_revenue FROM orders");
$revenue = ($revenueQuery && $revenueQuery->num_rows > 0)
    ? $revenueQuery->fetch_assoc()['total_revenue']
    : 0;


$monthlySalesQuery = $conn->query("
    SELECT 
        DATE_FORMAT(order_date, '%b %Y') AS month_label,
        SUM(total_amount) AS total_sales
    FROM orders
    GROUP BY YEAR(order_date), MONTH(order_date)
    ORDER BY YEAR(order_date), MONTH(order_date)
");

$months = [];
$sales = [];

if ($monthlySalesQuery && $monthlySalesQuery->num_rows > 0) {
    while ($row = $monthlySalesQuery->fetch_assoc()) {
        $months[] = $row['month_label'];
        $sales[] = $row['total_sales'];
    }
}

$query = "
SELECT *
FROM orders
ORDER BY order_date DESC
LIMIT 3
";
$result = $conn->query($query);
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>MLRS</title>

  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

  <style>
    :root{
      --tw-primary: #2563eb;
      --tw-accent1: #60a5fa;
      --tw-accent2: #43991f;
      --tw-accent3: #fdd400;
    }
  </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">
  <main id="dashboard" class="hidden flex-1 p-6 lg:p-8">
    <header class="flex items-center justify-between mb-6">
      <div>
        <h2 id="overview" class="text-2xl lg:text-3xl font-bold">Dashboard</h2>
        <p class="text-sm text-black-500">Welcome back, Admin — quick summary below</p>
      </div>
    </header>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
      <div class="p-4 rounded-lg border bg-[#fdd400]/60 shadow-xl transition-transform hover:-translate-y-1">
        <div class="text-xs text-black">Total Stock</div>
        <div class="mt-2 text-xl font-semibold"><?= number_format($totalStock) ?> kg</div>
        <div class="text-xs text-black mt-1">Across all SKUs</div>
      </div>
      <div class="p-4 rounded-lg border bg-[#43991f]/80 shadow-xl transition-transform hover:-translate-y-1">
        <div class="text-xs text-black">Orders</div>
        <div class="mt-2 text-xl font-semibold"><?= number_format($totalOrders) ?></div>
        <div class="text-xs text-black mt-1">Total orders placed</div>
      </div>
      <div class="p-4 rounded-lg border bg-[#fdd400]/60 shadow-xl transition-transform hover:-translate-y-1">
        <div class="text-xs text-black">Revenue</div>
        <div class="mt-2 text-xl font-semibold">₱ <?= number_format($revenue, 2) ?></div>
        <div class="text-xs text-black mt-1">Based on current stock</div>
      </div>
    </div>

    <!-- Charts -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
      <!-- Real Monthly Sales Chart -->
      <div class="bg-white rounded-lg border p-4 h-44 flex flex-col shadow-lg transition-transform hover:-translate-y-1">
        <h3 class="text-sm font-medium mb-2">Monthly Sales</h3>
        <div class="flex-1">
          <canvas id="salesChart" class="w-full h-full"></canvas>
        </div>
      </div>

      <!-- Stock Chart -->
      <div class="bg-white rounded-lg border p-4 h-44 flex flex-col shadow-lg transition-transform hover:-translate-y-1">
        <h3 class="text-sm font-medium mb-2">Stock Distribution</h3>
        <div class="flex-1">
          <canvas id="stockChart" class="w-full h-full"></canvas>
        </div>
      </div>
    </div>

    <!-- Products & Orders -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
      <!-- Products -->
      <section id="products" class="bg-white rounded-lg border overflow-hidden">
        <div class="p-4">
          <h3 class="text-lg font-semibold">Products</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm divide-y">
            <thead class="bg-gray-50">
              <tr class="text-left">
                <th class="px-3 py-2">ID</th>
                <th class="px-3 py-2">Name</th>
                <th class="px-3 py-2">Price</th>
                <th class="px-3 py-2">Stock</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <?php if (!empty($products)): ?>
                <?php foreach ($products as $p): ?>
                <tr class="hover:bg-gray-50">
                  <td class="px-3 py-2"><?= htmlspecialchars($p['id']) ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($p['product_name']) ?></td>
                  <td class="px-3 py-2">₱ <?= number_format($p['price'], 2) ?></td>
                  <td class="px-3 py-2"><?= number_format($p['stock']) ?> kg</td>
                </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr><td colspan="4" class="text-center py-3 text-gray-500">No products found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Recent Orders -->
      <section id="orders" class="bg-white rounded-lg border overflow-hidden">
        <div class="p-4">
          <h3 class="text-lg font-semibold">Recent Orders</h3>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full text-sm divide-y">
            <thead class="bg-gray-50">
              <tr class="text-left">
                <th class="px-3 py-2">Order #</th>
                <th class="px-3 py-2">Customer</th>
                <th class="px-3 py-2">Total (₱)</th>
                <th class="px-3 py-2">Payment</th>
                <th class="px-3 py-2">Date</th>
              </tr>
            </thead>
            <tbody class="divide-y">
              <?php
              $recentOrdersQuery = $conn->query("
                SELECT id, customer_name, total_amount, payment_method, order_date
                FROM orders
                ORDER BY order_date DESC
                LIMIT 3
              ");

              if ($recentOrdersQuery && $recentOrdersQuery->num_rows > 0):
                while ($order = $recentOrdersQuery->fetch_assoc()):
              ?>
                <tr class="hover:bg-gray-50">
                  <td class="px-3 py-2 font-medium text-gray-800">#<?= htmlspecialchars($order['id']) ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($order['customer_name']) ?></td>
                  <td class="px-3 py-2">₱ <?= number_format($order['total_amount'], 2) ?></td>
                  <td class="px-3 py-2"><?= htmlspecialchars($order['payment_method']) ?></td>
                  <td class="px-3 py-2 text-gray-600">
                    <?= date('M d, Y h:i A', strtotime($order['order_date'])) ?>
                  </td>
                </tr>
              <?php
                endwhile;
              else:
              ?>
                <tr><td colspan="5" class="text-center py-3 text-gray-500">No recent orders found.</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </section>
    </div>

    <footer class="mt-6 text-sm text-gray-500 text-center">
      © <span id="year"></span> Mhel &amp; Linda Rice Store — Built with care.
    </footer>
  </main>

  <!-- Scripts -->
  <script>
    document.getElementById('year').textContent = new Date().getFullYear();

    // PHP → JS
    const productLabels = <?= json_encode(array_column($products, 'product_name')) ?>;
    const stockData = <?= json_encode(array_column($products, 'stock')) ?>;
    const monthlyLabels = <?= json_encode($months) ?>;
    const monthlySales = <?= json_encode($sales, JSON_NUMERIC_CHECK) ?>;

    function cssVar(name){ return getComputedStyle(document.documentElement).getPropertyValue(name) || ''; }

    // ✅ Real Monthly Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
      type: 'line',
      data: {
        labels: monthlyLabels,
        datasets: [{
          label: 'Sales (₱)',
          data: monthlySales,
          borderColor: cssVar('--tw-primary').trim() || '#2563eb',
          backgroundColor: 'rgba(37,99,235,0.12)',
          fill: true,
          tension: 0.35,
          pointRadius: 3
        }]
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          x: { grid: { display: false } },
          y: { beginAtZero: true, ticks: { callback: v => '₱' + v } }
        }
      }
    });

    // Stock Distribution Chart
    const stockCtx = document.getElementById('stockChart').getContext('2d');
    new Chart(stockCtx, {
      type: 'pie',
      data: {
        labels: productLabels,
        datasets: [{
          data: stockData,
          backgroundColor: [
            cssVar('--tw-accent1').trim() || '#60a5fa',
            cssVar('--tw-accent2').trim() || '#34d399',
            cssVar('--tw-accent3').trim() || '#fbbf24'
          ]
        }]
      },
      options: {
        maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom' } }
      }
    });
  </script>
</body>
</html>
