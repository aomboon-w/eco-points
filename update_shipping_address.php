<?php
session_start();
require 'db.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['redeem_id'])) {
    header("Location: redeem_history.php");
    exit();
}

// ตรวจสอบสิทธิ์ผู้ใช้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$redeem_id = (int)$_POST['redeem_id'];
$address = trim($_POST['shipping_address']);

if (empty($address)) {
    $_SESSION['error'] = "กรุณากรอกที่อยู่จัดส่งให้ครบถ้วน";
    header("Location: redeem_history.php");
    exit();
}

try {
    // อัปเดตที่อยู่และเปลี่ยนสถานะเป็น 'Approved' เพื่อแจ้งให้ Admin ทราบว่าพร้อมจัดส่ง
    $stmt = $pdo->prepare("
        UPDATE redeem_history 
        SET shipping_address = ?, 
            delivery_status = 'Approved' 
        WHERE id = ? AND user_id = ? AND shipping_address IS NULL
    ");
    $stmt->execute([$address, $redeem_id, $user_id]);

    if ($stmt->rowCount()) {
        $_SESSION['success'] = "บันทึกที่อยู่จัดส่งสำเร็จ! รายการของคุณกำลังรอ Admin ดำเนินการ";
    } else {
        $_SESSION['error'] = "ไม่สามารถบันทึกที่อยู่ได้ (รายการนี้ถูกบันทึกไปแล้วหรือไม่มีอยู่จริง)";
    }

} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
}

header("Location: redeem_history.php");
exit();
?>