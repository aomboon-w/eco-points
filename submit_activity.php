<?php
require 'db.php';
if(!isset($_SESSION['user_id']) || $_SERVER["REQUEST_METHOD"] != "POST") { header("location: index.php"); exit; }

$target_dir = "uploads/";
if(!is_dir($target_dir)) mkdir($target_dir, 0777, true); // สร้างโฟลเดอร์ถ้าไม่มี

$ext = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
$filename = uniqid() . "_" . time() . "." . $ext;
$target_file = $target_dir . $filename;

if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
    $stmt = $pdo->prepare("INSERT INTO activities (user_id, type_id, description, image_path) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $_POST['type_id'], $_POST['description'], $target_file]);
    // ...
$_SESSION['success'] = "ส่งหลักฐานกิจกรรมเรียบร้อย รอ Admin ตรวจสอบคะแนน";
// ...
} else {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัพโหลดรูปภาพ";
}
header("location: index.php");
?>