<?php
session_start();
require '../db.php';

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// รับค่า Action จากทั้ง GET (สำหรับลบ) และ POST (สำหรับฟอร์ม)
$action = $_REQUEST['action'] ?? null;

if (!$action) {
    header("Location: types.php");
    exit();
}

try {
    // --- 1. เพิ่มข้อมูล (ADD) ---
    if ($action === 'add') {
        $name = trim($_POST['type_name']);
        $points = (int)$_POST['point_value'];

        if (empty($name) || $points <= 0) {
            throw new Exception("กรุณากรอกชื่อและคะแนนให้ถูกต้อง");
        }

        $stmt = $pdo->prepare("INSERT INTO activity_types (type_name, point_value) VALUES (?, ?)");
        $stmt->execute([$name, $points]);
        
        $_SESSION['success'] = "เพิ่มหมวดหมู่สำเร็จ";
    } 
    
    // --- 2. แก้ไขข้อมูล (EDIT) ---
    elseif ($action === 'edit') {
        $id = (int)$_POST['id'];
        $name = trim($_POST['type_name']);
        $points = (int)$_POST['point_value'];

        if (empty($name) || $points <= 0) {
            throw new Exception("ข้อมูลไม่ถูกต้อง");
        }

        $stmt = $pdo->prepare("UPDATE activity_types SET type_name = ?, point_value = ? WHERE id = ?");
        $stmt->execute([$name, $points, $id]);

        $_SESSION['success'] = "แก้ไขหมวดหมู่สำเร็จ";
    }

    // --- 3. ลบข้อมูล (DELETE) ---
    elseif ($action === 'delete') {
        $id = (int)$_GET['id'];

        // เช็คก่อนว่ามีกิจกรรมที่ใช้ Type นี้อยู่ไหม (เพื่อป้องกัน Error Foreign Key)
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE type_id = ?");
        $checkStmt->execute([$id]);
        if ($checkStmt->fetchColumn() > 0) {
            throw new Exception("ไม่สามารถลบได้ เนื่องจากมีกิจกรรมในระบบที่ใช้หมวดหมู่นี้อยู่");
        }

        $stmt = $pdo->prepare("DELETE FROM activity_types WHERE id = ?");
        $stmt->execute([$id]);

        $_SESSION['success'] = "ลบหมวดหมู่เรียบร้อยแล้ว";
    }

} catch (Exception $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
}

// กลับไปหน้าเดิม
header("Location: types.php");
exit();
?>