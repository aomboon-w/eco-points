<?php
$host = 'localhost';
$db   = 'ecopoints';
$user = 'root';
$pass = ''; // ใส่รหัสผ่านถ้ามี
$dsn = "mysql:host=$host;dbname=$db;charset=utf8mb4";

$conn = mysqli_connect($host, $user, $pass, $db);
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    if (session_status() === PHP_SESSION_NONE) session_start();
} catch (\PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>