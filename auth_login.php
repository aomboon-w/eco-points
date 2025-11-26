<?php
require 'db.php';
$username = $_POST['username'];
$password = $_POST['password'];
if ($_POST) {
    // $stmt = $pdo->prepare("SELECT * FROM users WHERE username = $username");
    // $stmt->execute([$_POST['username']]);
    // $user = $stmt->fetch();
    $u = mysqli_real_escape_string($conn, $_POST['username']);
    $user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE username = '$u'"));
    
    if ($user && password_verify($_POST['password'], $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['points'] = $user['points'];
        
        if($user['role'] == 'admin') header("location: admin/index.php");
        else header("location: index.php");
        exit();
    } else {
        $_SESSION['error'] = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        header("location: index.php");
        exit();
    }
}
?>