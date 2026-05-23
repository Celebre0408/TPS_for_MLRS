<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('components/db.php');

$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = trim($_POST['email']);
  $password = trim($_POST['password']);

  $stmt = $conn->prepare("SELECT * FROM usr_tbl WHERE email = ?");
  if (!$stmt) die("DB error: " . $conn->error);

  $stmt->bind_param("s", $email);
  $stmt->execute();
  $user = $stmt->get_result()->fetch_assoc();

  if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $user['role'];

    $role = strtolower($user['role']);
    $redirect = [
      'admin' => 'admin/index.php',
      'staff' => 'staff/index.php',
    ][$role] ?? false;

    if ($redirect) {
      header("Location: $redirect");
      exit;
    } else {
      $error_message = "There is a conflict on your account.";
    }
  } else {
    $error_message = $user ? "Invalid password." : "No user found with this email.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Login - MLRS</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
</head>
<body class="bg-gradient-to-tr from-[#e6f4ea] to-[#d0f0d6] font-sans min-h-screen flex items-center justify-center p-4">

<div class="min-h-screen flex items-center justify-center w-full">
  <div class="flex flex-col md:flex-row bg-white rounded-3xl shadow-2xl w-full max-w-5xl overflow-hidden">

    <!-- Left Image -->
    <div class="md:w-1/2 hidden md:block">
      <img 
        src="assets/hero_bg.jpg" 
        alt="Rice Store Illustration" 
        class="h-full w-full object-cover"
      />
    </div>

    <!-- Right Form -->
    <div class="md:w-1/2 w-full p-10 flex flex-col justify-center relative">
      <!-- Decorative circles -->
      <div class="absolute -top-16 -left-16 w-40 h-40 bg-green-400 rounded-full opacity-20"></div>
      <div class="absolute -bottom-16 -right-16 w-40 h-40 bg-green-600 rounded-full opacity-20"></div>

      <div class="flex items-center gap-3 justify-center mb-4">
        <img src="assets/logo.png" class="w-12 h-12" alt="brand-logo" />
        <h2 class="text-2xl font-bold text-green-700">Mhel And Linda Rice Store</h2>
      </div>
      <p class="text-center text-gray-600 mb-6">Login to your MLRS account</p>

      <form class="space-y-5" method="POST" action="login.php">
        <?php if(!empty($error_message)): ?>
          <p class="text-red-700 text-center bg-red-100 p-3 rounded-md border border-red-200 font-medium"><?= htmlspecialchars($error_message) ?></p>
        <?php endif; ?>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1" for="email">Email Address</label>
          <input 
            name="email"
            type="email" 
            id="email"
            placeholder="Enter your email address" 
            required autofocus autocomplete="username"
            class="mt-1 w-full bg-gray-50 border border-gray-300 focus:border-green-600 focus:ring focus:ring-green-300 p-3 rounded-xl outline-none"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1" for="password">Password</label>
          <input 
            name="password"
            id="password" 
            type="password" 
            placeholder="********" 
            required autocomplete="current-password"
            class="mt-1 w-full bg-gray-50 border border-gray-300 focus:border-green-600 focus:ring focus:ring-green-300 p-3 rounded-xl outline-none"
          />
        </div>

        <button type="submit" class="w-full py-3 bg-gradient-to-r from-green-600 to-green-500 text-white rounded-xl font-semibold shadow-lg hover:shadow-none hover:scale-105 transform transition duration-300">
          Login
        </button>

        <p class="text-center"><a href="forgot_password.php" class="text-green-700 hover:text-green-900 hover:underline">Can't Login?</a></p>
      </form>
    </div>
  </div>
</div>

</body>
</html>
