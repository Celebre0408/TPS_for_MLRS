<?php
session_start();
include("../components/db.php");

// Protect admin page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit;
}

include("../components/admin_nav.php");

// Handle delete action
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $result = mysqli_query($conn, "SELECT image_path FROM products WHERE id = $id");
    $row = mysqli_fetch_assoc($result);
    if ($row && file_exists("../" . $row['image_path'])) {
        unlink("../" . $row['image_path']);
    }
    mysqli_query($conn, "DELETE FROM products WHERE id = $id");
    echo "<script>alert('🗑️ Product deleted successfully!'); window.location.href='products.php';</script>";
    exit;
}

// Handle edit/update action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_product'])) {
    $id = intval($_POST['product_id']);
    $name = mysqli_real_escape_string($conn, $_POST['product_name']);
    $stock = intval($_POST['stock']);
    $price = floatval($_POST['price']);

    $oldImageQuery = mysqli_query($conn, "SELECT image_path FROM products WHERE id=$id");
    $oldImage = mysqli_fetch_assoc($oldImageQuery)['image_path'];

    $updateSQL = "UPDATE products SET product_name='$name', stock=$stock, price=$price WHERE id=$id";

    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $uploadDir = "../uploads/products/";
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        if (!empty($oldImage) && file_exists("../" . $oldImage)) unlink("../" . $oldImage);

        $fileName = time() . "_" . basename($_FILES['product_image']['name']);
        $targetPath = $uploadDir . $fileName;
        $dbPath = "uploads/products/" . $fileName;
        move_uploaded_file($_FILES['product_image']['tmp_name'], $targetPath);

        $updateSQL = "UPDATE products SET product_name='$name', stock=$stock, price=$price, image_path='$dbPath' WHERE id=$id";
    }

    if (mysqli_query($conn, $updateSQL)) {
        echo "<script>alert('✅ Product updated successfully!'); window.location.href='products.php';</script>";
        exit;
    } else {
        echo "<script>alert('❌ Update failed: " . mysqli_error($conn) . "');</script>";
    }
}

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
          <th class="p-3 text-center">Action</th>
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
              <td class="p-3">
                <div class="flex justify-center gap-3">
                  <button class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 shadow-md"
                          onclick="openModal('modal_<?= $product['id'] ?>')">Edit</button>

                  <button class="bg-red-500 text-white px-4 py-2 rounded-lg hover:bg-red-600 shadow-md"
                          onclick="confirmDelete(<?= $product['id'] ?>)">Delete</button>
                </div>
              </td>
            </tr>

            <!-- Edit Modal -->
            <dialog id="modal_<?= $product['id'] ?>" class="rounded-xl p-4 bg-white shadow-lg w-full max-w-lg relative">
              <form method="dialog">
                <button class="absolute top-2 right-4 text-gray-500 hover:text-gray-700 text-xl"
                        onclick="closeModal('modal_<?= $product['id'] ?>')">×</button>
              </form>

              <h3 class="text-lg font-bold mb-4 text-green-700">Edit Product</h3>

              <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <input type="hidden" name="update_product" value="1">

                <label class="block text-gray-700 font-medium mb-1">Product Name</label>
                <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>"
                       class="border px-3 py-2 rounded-lg w-full mb-3">

                <label class="block text-gray-700 font-medium mb-1">Stock</label>
                <input type="number" name="stock" value="<?= $product['stock'] ?>"
                       class="border px-3 py-2 rounded-lg w-full mb-3">

                <label class="block text-gray-700 font-medium mb-1">Price</label>
                <input type="number" step="0.01" name="price" value="<?= $product['price'] ?>"
                       class="border px-3 py-2 rounded-lg w-full mb-3">

                <!-- Image Upload (Same UI as Add Product Page) -->
                <label class="block text-gray-700 font-medium mb-2">Change Product Image</label>
                <div class="flex flex-col items-center justify-center border-2 border-dashed border-gray-300 rounded-lg p-4 bg-white hover:border-green-500 transition">
                  <label for="image_input_<?= $product['id'] ?>" class="cursor-pointer text-gray-600 font-medium mb-2">
                    Choose New Image
                  </label>
                  <input type="file" accept="image/*" id="image_input_<?= $product['id'] ?>" name="product_image"
                         class="hidden" onchange="previewImage(event, 'preview_<?= $product['id'] ?>')">
                  <img id="preview_<?= $product['id'] ?>" 
                       src="../<?= htmlspecialchars($product['image_path']) ?>" 
                       class="mt-3 rounded-lg shadow-md max-h-40 object-cover">
                </div>

                <div class="flex justify-between mt-5">
                  <button type="submit"
                          class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Save</button>
                </div>
              </form>
            </dialog>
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
