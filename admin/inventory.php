<?php
session_start();
include("../components/db.php");

// optional: protect page
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Handle Product Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Directory for uploads
    $uploadDir = "../uploads/products/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $productName = mysqli_real_escape_string($conn, $_POST['product_name']);
    $stock = intval($_POST['stock']);
    $price = floatval($_POST['price']);

    // Handle image upload
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] === 0) {
        $fileTmp = $_FILES['product_image']['tmp_name'];
        $fileName = time() . "_" . basename($_FILES['product_image']['name']);
        $targetPath = $uploadDir . $fileName;
        $dbPath = "uploads/products/" . $fileName;

        $fileType = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];

        if (in_array($fileType, $allowed)) {
            if (move_uploaded_file($fileTmp, $targetPath)) {
                // Insert product into DB
                $sql = "INSERT INTO products (product_name, stock, price, image_path) 
                        VALUES ('$productName', '$stock', '$price', '$dbPath')";
                if (mysqli_query($conn, $sql)) {
                    echo "<script>
                            alert('✅ Product added successfully!');
                            window.location.href = 'inventory.php';
                          </script>";
                    exit;
                } else {
                    echo "<script>alert('❌ Database error: " . mysqli_error($conn) . "');</script>";
                }
            } else {
                echo "<script>alert('❌ Failed to upload image.');</script>";
            }
        } else {
            echo "<script>alert('❌ Invalid file type. Only JPG, JPEG, PNG, GIF allowed.');</script>";
        }
    } else {
        echo "<script>alert('❌ Please select an image.');</script>";
    }
}

include("../components/admin_nav.php");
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
    :root {
      --tw-primary: #2563eb;
      --tw-accent1: #60a5fa;
      --tw-accent2: #43991f;
      --tw-accent3: #fdd400;
    }

    #preloader img {
      transition: transform 0.3s ease;
    }
    #preloader img:hover {
      transform: scale(1.05);
    }
  </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans">

  <main id="dashboard" class="flex-1 p-6 lg:p-8">
    <div class="container mx-auto p-6">

      <!-- Page Title -->
      <div class="mb-8">
        <div class="flex flex-col md:flex-row items-center justify-center md:justify-between relative">
          <!-- Title -->
          <div class="text-center flex-1">
            <h1 class="text-4xl font-extrabold text-transparent bg-clip-text bg-gradient-to-r from-green-600 to-yellow-500">
              Inventory Management
            </h1>
            <p class="text-gray-600 mt-2">Add your Product here</p>
          </div>

          <!-- Button -->
          <div class="mt-4 md:mt-0 md:absolute md:right-0 md:top-1/2 md:-translate-y-1/2">
            <a href="products.php"
              class="inline-block bg-green-600 text-white px-5 py-2 rounded-lg shadow-md hover:bg-green-700 transition">
              View Inventory
            </a>
          </div>
        </div>
      </div>

      <!-- Add Product Form -->
      <form class="mb-8 bg-white/80 backdrop-blur-md p-6 rounded-2xl shadow-lg border border-gray-200 max-w-2xl mx-auto"
            action="inventory.php" method="POST" enctype="multipart/form-data">

        <!-- Image upload -->
        <div class="flex flex-col items-center justify-center border-2 border-dashed border-gray-300 rounded-lg p-6 bg-white hover:border-green-500 transition">
          <label for="product_image" class="cursor-pointer text-gray-600 font-medium mb-2">Choose Product Image</label>
          <input type="file" accept="image/*" id="product_image" name="product_image" required class="hidden" onchange="previewImage(event)">
          <img id="image_preview" src="#" alt="Preview" class="hidden mt-4 rounded-lg shadow-md max-h-48 object-cover">
        </div>

        <!-- Product Name -->
        <div class="mt-5">
          <label class="block text-gray-700 mb-1 font-medium">Product Name</label>
          <input type="text" placeholder="Enter product name" name="product_name" required
                 class="border px-4 py-3 rounded-lg w-full focus:ring-2 focus:ring-green-500 focus:outline-none bg-white text-gray-800 placeholder-gray-400 shadow-sm">
        </div>

        <!-- Stock -->
        <div class="mt-4">
          <label class="block text-gray-700 mb-1 font-medium">Stock</label>
          <input type="number" placeholder="Enter stock quantity" name="stock" required
                 class="border px-4 py-3 rounded-lg w-full focus:ring-2 focus:ring-green-500 focus:outline-none bg-white text-gray-800 placeholder-gray-400 shadow-sm">
        </div>

        <!-- Price -->
        <div class="mt-4">
          <label class="block text-gray-700 mb-1 font-medium">Price</label>
          <input type="number" step="0.01" placeholder="Enter price" name="price" required
                 class="border px-4 py-3 rounded-lg w-full focus:ring-2 focus:ring-green-500 focus:outline-none bg-white text-gray-800 placeholder-gray-400 shadow-sm">
        </div>

        <!-- Submit Button -->
        <div class="flex justify-center mt-6">
          <button type="submit"
                  class="bg-green-600 text-white px-6 py-3 rounded-xl shadow-md hover:bg-green-700 flex items-center gap-2 transition-all">
            Add Product
          </button>
        </div>
      </form>

    </div>

    <!-- JS: Image Preview -->
    <script>
      function previewImage(event) {
        const image = document.getElementById('image_preview');
        const file = event.target.files[0];
        if (file) {
          const reader = new FileReader();
          reader.onload = function(e) {
            image.src = e.target.result;
            image.classList.remove('hidden');
          };
          reader.readAsDataURL(file);
        }
      }
    </script>
  </main>
</body>
</html>
