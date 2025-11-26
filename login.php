<?php require 'db.php'; 
if (isset($_SESSION['user_id'])) {
  header('Location: index.php');
  exit;
}
require 'navbar.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <title>Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
</head>

<body class="bg-white h-screen flex items-center justify-center font-sans">

    <div class="bg-white p-8 rounded-xl shadow-lg w-96 border border-green-100">
        <h2 class="text-2xl font-bold text-center text-green-900 mb-6">เข้าสู่ระบบ</h2>
        <?php if(isset($_SESSION['success'])): ?>
            <div class="text-green-600 text-sm text-center mb-4"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
        <?php endif; ?>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="text-red-500 text-sm text-center mb-4"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form action="auth_login.php" method="POST" class="space-y-4">
            <input type="text" name="username" placeholder="Username" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <input type="password" name="password" placeholder="Password" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <button type="submit" class="w-full bg-green-800 text-white py-2 rounded font-bold hover:bg-green-900 transition">เข้าสู่ระบบ</button>
        </form>
        <p class="text-center mt-4 text-sm"><a href="register.php" class="text-green-600 hover:underline">สมัครสมาชิกใหม่</a></p>
    </div>
    
</body>
</html>