<?php
session_start(); // **ต้องเพิ่ม session_start() เพื่อใช้ $_SESSION**
require '../db.php';

// ตรวจสอบสิทธิ์ Admin 
// แก้ไขการตรวจสอบสิทธิ์ให้สมบูรณ์ขึ้น
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); // นำไปหน้า login ถ้าไม่มีสิทธิ์
    exit;
}

$id = $_GET['id'] ?? null;
$act = $_GET['act'] ?? null; // 'approve' or 'reject'

if (!$id || !in_array($act, ['approve', 'reject'])) {
    $_SESSION['error'] = "ข้อมูลไม่ถูกต้องสำหรับการดำเนินการ";
    header("location: activities.php");
    exit();
}

try {
    // 1. ดึงข้อมูลคะแนนและผู้ใช้จากกิจกรรมที่กำลังจะถูกดำเนินการ
    $stmt = $pdo->prepare("
        SELECT 
            a.user_id, 
            a.status, 
            t.point_value 
        FROM activities a 
        JOIN activity_types t ON a.type_id = t.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$id]);
    $data = $stmt->fetch();
    
    // ตรวจสอบว่ากิจกรรมมีอยู่และยังอยู่ในสถานะ 'pending'
    if (!$data || $data['status'] !== 'pending') {
        $_SESSION['error'] = "ไม่พบกิจกรรม หรือกิจกรรมถูกดำเนินการไปแล้ว";
        header("location: activities.php");
        exit();
    }

    // 2. เริ่มต้น PDO Transaction เพื่อรับประกันว่าการอัปเดตทั้ง 2 ตารางสำเร็จพร้อมกัน
    $pdo->beginTransaction();

    if ($act == 'approve') {
        // A. อัปเดตสถานะในตาราง activities
        $pdo->prepare("UPDATE activities SET status='approved' WHERE id=?")->execute([$id]);

        // B. เพิ่มคะแนนในตาราง users
        // โค้ดส่วนนี้คือส่วนที่ถูกเพิ่มและแก้ไข
        $point_to_add = $data['point_value'];
        $user_id = $data['user_id'];
        
        $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")
            ->execute([$point_to_add, $user_id]);

        $_SESSION['success'] = "กิจกรรม ID #" . $id . " ถูกอนุมัติเรียบร้อย และเพิ่ม " . $point_to_add . " แต้ม";
    } else { // act == 'reject'
        // อัปเดตสถานะในตาราง activities เป็น rejected
        $pdo->prepare("UPDATE activities SET status='rejected' WHERE id=?")->execute([$id]);
        $_SESSION['success'] = "กิจกรรม ID #" . $id . " ถูกปฏิเสธเรียบร้อย";
    }

    // 3. ยืนยันการเปลี่ยนแปลงทั้งหมด (Commit)
    $pdo->commit();

} catch (PDOException $e) {
    // 4. ยกเลิกการเปลี่ยนแปลงหากมีข้อผิดพลาด (Rollback)
    $pdo->rollBack();
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการทำรายการ: " . $e->getMessage();
}

header("location: activities.php");
exit();
?>