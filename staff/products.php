<?php
session_start();
include("../components/db.php");

// Protect admin page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'staff') {
    header("Location: ../login.php");
    exit;
}

include("../components/staff_nav.php");

// Fetch products
$products = mysqli_query($conn, "SELECT * FROM products ORDER BY id DESC");
?>

<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>MLRS</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
:root {
  --tw-primary: #2563eb;
  --tw-accent1: #60a5fa;
  --tw-accent2: #43991f;
  --tw-accent3: #fdd400;
}
body.blur {
  filter: blur(5px);
  transition: filter 0.3s ease;
}
</style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

<main id="dashboard" class="flex-1 p-6 lg:p-8">
  <div class="bg-white p-6 rounded-xl shadow-lg overflow-x-auto">
    <h1 class="text-2xl font-bold mb-4 text-green-600">Inventory List</h1>
    <table class="w-full border-collapse text-sm">
      <thead>
        <tr class="bg-gradient-to-r from-green-500 to-yellow-400 text-white">
          <th class="p-3 text-center">ID</th>
          <th class="p-3 text-center">Image</th>
          <th class="p-3 text-center">Product Name</th>
          <th class="p-3 text-center">Stock</th>
          <th class="p-3 text-center">Price</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php if (mysqli_num_rows($products) > 0): ?>
          <?php while($product = mysqli_fetch_assoc($products)): ?>
            <tr class="text-center hover:bg-gray-50 transition">
              <td class="p-3"><?= $product['id'] ?></td>
              <td class="p-3 text-center">
                <img src="../<?= htmlspecialchars($product['image_path']) ?>" width="60" class="mx-auto rounded-lg shadow">
              </td>
              <td class="p-3"><?= htmlspecialchars($product['product_name']) ?></td>
              <td class="p-3"><?= $product['stock'] ?></td>
              <td class="p-3">₱<?= number_format($product['price'], 2) ?></td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="6" class="text-center py-4 text-gray-500">No products available.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</main>

<script>
function confirmDelete(id) {
  if (confirm('Are you sure you want to delete this product?')) {
    window.location.href = 'products.php?delete=' + id;
  }
}
function openModal(id) {
  document.body.classList.add('blur');
  document.getElementById(id).showModal();
}
function closeModal(id) {
  document.body.classList.remove('blur');
  document.getElementById(id).close();
}
function previewImage(event, previewId) {
  const image = document.getElementById(previewId);
  const file = event.target.files[0];
  if (file) {
    const reader = new FileReader();
    reader.onload = e => image.src = e.target.result;
    reader.readAsDataURL(file);
  }
}
</script>

</body>
</html>
