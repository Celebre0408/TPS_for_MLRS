<?php
session_start();
include("../components/db.php");

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require '../vendor/autoload.php';

// Protect staff page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id']; // Logged-in staff ID

// Function to send low stock email
function sendLowStockEmail($product_name, $stock) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ylsc04binangonan@gmail.com';
        $mail->Password   = 'rpbh gzen crvn yqqx';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->setFrom('ylsc04binangonan@gmail.com', 'MLRS Stock Alert');
        $mail->addAddress('lawrencecelebre0408@gmail.com');

        $mail->isHTML(true);
        $mail->Subject = "Low Stock Alert: {$product_name}";
        $mail->Body = "<p>The stock of <b>{$product_name}</b> is now <b>{$stock}</b>. Consider restocking soon!</p>";

        $mail->send();
    } catch (Exception $e) {
        echo "<p style='color:red;'>Low stock email could not be sent. Mailer Error: {$mail->ErrorInfo}</p>";
    }
}

// Process Order
$orderData = null;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_name = $_POST['customer_name'] ?? '';
    $contact_number = $_POST['contact_number'] ?? '';
    $payment_method = $_POST['payment_method'] ?? '';
    $cash_given = isset($_POST['cash_given']) ? floatval($_POST['cash_given']) : 0;
    $selected_products = $_POST['products'] ?? [];

    if (empty($selected_products) || !array_filter($selected_products)) {
        $error = "Please select at least one product with quantity greater than 0.";
    } else {
        $items = [];
        $grand_total = 0;

        foreach ($selected_products as $id => $quantity) {
            $quantity = intval($quantity);
            if ($quantity <= 0) continue;

            $res = $conn->query("SELECT product_name, price, stock, image_path FROM products WHERE id = $id");
            $product = $res ? $res->fetch_assoc() : null;

            if (!$product) continue;
            if ($quantity > $product['stock']) {
                $error = "Not enough stock for {$product['product_name']} (Available: {$product['stock']}).";
                break;
            }

            $total = $product['price'] * $quantity;
            $grand_total += $total;

            $items[] = [
                'id' => $id,
                'name' => $product['product_name'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'total' => $total,
                'stock' => $product['stock'],
                'image' => $product['image_path']
            ];
        }

        if (empty($items)) {
            $error = "Please select at least one product with quantity greater than 0.";
        }

        $change_amount = null;
        if ($payment_method === 'Cash' && $cash_given < $grand_total) {
            $error = "Insufficient cash!";
        } elseif ($payment_method === 'Cash') {
            $change_amount = $cash_given - $grand_total;
        }

        $gcash_proof = null;
        if ($payment_method === 'GCash' && isset($_FILES['gcash_proof']) && $_FILES['gcash_proof']['error'] === 0) {
            $uploadDir = "../uploads/proofs/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
            $fileName = time() . "_" . basename($_FILES["gcash_proof"]["name"]);
            $targetFile = $uploadDir . $fileName;
            move_uploaded_file($_FILES["gcash_proof"]["tmp_name"], $targetFile);
            $gcash_proof = $targetFile;
        }

        if (empty($error)) {
            $conn->begin_transaction();
            try {
                foreach ($items as $it) {
                    $stmt = $conn->prepare("INSERT INTO orders 
                        (product_id, user_id, customer_name, contact_number, quantity, total_amount, payment_method, gcash_proof, cash_given, change_amount, order_date)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    $stmt->bind_param(
                        "iissidssdd",
                        $it['id'],
                        $user_id,
                        $customer_name,
                        $contact_number,
                        $it['quantity'],
                        $it['total'],
                        $payment_method,
                        $gcash_proof,
                        $cash_given,
                        $change_amount
                    );
                    $stmt->execute();

                    $new_stock = $it['stock'] - $it['quantity'];
                    $conn->query("UPDATE products SET stock = $new_stock WHERE id = {$it['id']}");

                    if ($new_stock < 100) {
                        sendLowStockEmail($it['name'], $new_stock);
                    }
                }

                $conn->commit();

                $orderData = [
                    'customer_name' => $customer_name,
                    'contact_number' => $contact_number,
                    'payment_method' => $payment_method,
                    'cash_given' => $cash_given,
                    'change_amount' => $change_amount,
                    'grand_total' => $grand_total,
                    'items' => $items,
                    'gcash_proof' => $gcash_proof,
                    'order_date' => date('Y-m-d H:i:s')
                ];
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Transaction failed: " . $e->getMessage();
            }
        }
    }
}

// Fetch products & order history of the logged-in staff
$products = $conn->query("SELECT id, product_name, price, stock, image_path FROM products");
$order_history = $conn->query("SELECT o.*, p.product_name FROM orders o
    LEFT JOIN products p ON o.product_id = p.id
    WHERE o.user_id = $user_id
    ORDER BY o.id DESC LIMIT 20");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>MLRS</title>
<script src="https://cdn.tailwindcss.com"></script>
<script>
function togglePaymentFields() {
    const method = document.getElementById("payment_method").value;
    document.getElementById("gcash_proof_field").classList.toggle("hidden", method !== "GCash");
    document.getElementById("cash_field").classList.toggle("hidden", method !== "Cash");
}

function printReceipt() {
    const receipt = document.getElementById('receipt').innerHTML;
    const newWin = window.open('', '_blank');
    newWin.document.write(`
        <html><head><title>Receipt</title>
        <link href="https://cdn.tailwindcss.com" rel="stylesheet">
        <style>
          body { background: #fff; color: #000; font-family: 'Courier New', monospace; padding: 20px; }
          h3 { font-size: 24px; margin-bottom: 10px; text-align:center; }
          hr { border-color: #000; margin: 10px 0; }
          .item { display:flex; justify-content:space-between; margin-bottom:5px; }
          .total { font-weight:bold; margin-top:10px; }
          .payment-info { margin-top:5px; }
        </style>
        </head>
        <body>
        ${receipt}
        </body></html>`);
    newWin.document.close();
    newWin.print();
}
</script>
</head>
<body class="bg-gray-100 min-h-screen">

<?php include("../components/admin_nav.php"); ?>

<div class="flex flex-col items-center justify-center px-4 py-8">
  <div class="bg-white shadow-lg rounded-xl w-full max-w-3xl p-6 mb-6">
    <h2 class="text-2xl font-bold text-center text-green-600 mb-6">Place Order</h2>

    <?php if (!empty($error)): ?>
      <div class="bg-red-100 text-red-700 p-3 mb-4 rounded"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-4">
      <div>
        <label class="font-semibold text-lg block mb-2">Select Products</label>
        <div class="mt-6 p-4 bg-green-200 rounded-lg">
            <h3 class="font-bold mb-2">Oder Summary</h3>
            <div id="live_summary_list" class="text-sm"></div>
            <hr class="my-2">
            <p class="font-bold text-lg">Total: ₱<span id="live_grand_total">0.00</span></p>
        </div><br>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <?php while($p = $products->fetch_assoc()): ?>
          <div class="flex items-center border rounded-lg p-3 bg-gray-50 hover:bg-gray-100 transition">
            <img src="../<?= htmlspecialchars($p['image_path']) ?>" 
                 alt="<?= htmlspecialchars($p['product_name']) ?>" 
                 class="w-20 h-20 object-cover rounded mr-4 flex-shrink-0">
            <div class="flex-1 text-sm">
              <div class="font-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
              <div class="text-gray-600 stock-text" data-stock="<?= $p['stock'] ?>">
                ₱<?= number_format($p['price'],2) ?> | Stock: <?= $p['stock'] ?>
            </div>
              <input type="number" name="products[<?= $p['id'] ?>]" min="0" placeholder="Qty"
                     class="w-20 p-1 border rounded mt-1 text-center">
            </div>
          </div>
          <?php endwhile; ?>
        </div>
      </div>

      <div>
        <label class="font-semibold">Customer Name</label>
        <input type="text" name="customer_name" class="w-full p-2 border rounded" required>
      </div>

      <div>
        <label class="font-semibold">Contact Number</label>
        <input type="text" name="contact_number" class="w-full p-2 border rounded" required>
      </div>

      <div>
        <label class="font-semibold">Payment Method</label>
        <select name="payment_method" id="payment_method" class="w-full p-2 border rounded" required onchange="togglePaymentFields()">
          <option value="">Select</option>
          <option value="Cash">Cash</option>
          <option value="GCash">GCash</option>
        </select>
      </div>

      <div id="cash_field" class="hidden">
        <label class="font-semibold">Cash Given</label>
        <input type="number" step="0.01" name="cash_given" class="w-full p-2 border rounded">
      </div>

      <div id="gcash_proof_field" class="hidden">
        <label class="font-semibold">Upload GCash Proof</label>
        <input type="file" name="gcash_proof" accept="image/*" class="w-full">
      </div>

      <button type="submit" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700">
        Submit Order
      </button>
    </form>
  </div>

  <?php if ($orderData): ?>
  <div id="receipt" class="bg-white shadow-lg rounded-xl mt-8 w-full max-w-md p-6 text-sm">
    <h3>Order Receipt</h3>
    <hr>
    <p><b>Customer:</b> <?= htmlspecialchars($orderData['customer_name']) ?></p>
    <p><b>Contact:</b> <?= htmlspecialchars($orderData['contact_number']) ?></p>
    <p><b>Date:</b> <?= htmlspecialchars($orderData['order_date']) ?></p>
    <hr>
    <h4 class="font-semibold mb-2">Ordered Items:</h4>
    <div>
      <?php foreach ($orderData['items'] as $item): ?>
        <div class="item flex justify-between">
          <span><?= htmlspecialchars($item['name']) ?> × <?= $item['quantity'] ?></span>
          <span>₱<?= number_format($item['total'],2) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
    <hr>
    <p class="total">Total: ₱<?= number_format($orderData['grand_total'],2) ?></p>
    <div class="payment-info">
      <p>Payment: <?= $orderData['payment_method'] ?></p>
      <?php if ($orderData['payment_method'] === 'Cash'): ?>
      <p>Cash Given: ₱<?= number_format($orderData['cash_given'],2) ?></p>
      <p>Change: ₱<?= number_format($orderData['change_amount'],2) ?></p>
      <?php endif; ?>
    </div>
  </div>

  <button onclick="printReceipt()" class="mt-4 bg-black text-white px-4 py-2 rounded-lg hover:bg-gray-800">
    🖨 Print Receipt
  </button>
  <?php endif; ?>
  <script>
// Capture product info (name + price) for instant calculation
const productData = {
  <?php
    $products2 = $conn->query("SELECT id, product_name, price FROM products");
    while ($pp = $products2->fetch_assoc()):
  ?>
    <?= $pp['id'] ?>: { 
        name: "<?= addslashes($pp['product_name']) ?>",
        price: <?= $pp['price'] ?>
    },
  <?php endwhile; ?>
};

function updateLiveOrder() {
    let summaryBox = document.getElementById("live_summary_list");
    let grandTotal = 0;
    summaryBox.innerHTML = ""; // reset

    const qtyInputs = document.querySelectorAll("input[name^='products']");

    qtyInputs.forEach(input => {
        let quantity = parseInt(input.value) || 0;
        if (quantity > 0) {
            let id = input.name.match(/\d+/)[0];
            let item = productData[id];

            if (item) {
                let lineTotal = item.price * quantity;
                grandTotal += lineTotal;

                summaryBox.innerHTML += `
                    <div class="flex justify-between mb-1">
                        <span>${item.name} × ${quantity}</span>
                        <span>₱${lineTotal.toFixed(2)}</span>
                    </div>
                `;
            }
        }
    });

    document.getElementById("live_grand_total").innerText = grandTotal.toFixed(2);
}

// Attach event listener to every quantity input
document.addEventListener("DOMContentLoaded", () => {
    const qtyInputs = document.querySelectorAll("input[name^='products']");
    qtyInputs.forEach(input => {
        input.addEventListener("input", updateLiveOrder);
    });
});
</script>
<script>
// --- LIVE TOTAL CALCULATION ---
function updateLiveTotal() {
    let grandTotal = 0;

    document.querySelectorAll(".qty-input").forEach(input => {
        const qty = parseFloat(input.value) || 0;
        const price = parseFloat(input.dataset.price);

        grandTotal += qty * price;
    });

    document.getElementById("live_total_amount").innerText = grandTotal.toFixed(2);
}

// --- HIGHLIGHT STOCK BELOW 100 ---
function highlightLowStock() {
    document.querySelectorAll(".stock-text").forEach(stockEl => {
        const stock = parseInt(stockEl.dataset.stock);
        if (stock < 100) {
            stockEl.style.color = "red";
            stockEl.style.fontWeight = "bold";
        }
    });
}

window.onload = () => {
    highlightLowStock();
};
</script>

</div>
</body>
</html>
