<?php
session_start();
require '../db.php'; 

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id'])) {
    header("Location: redeem_manage_all.php");
    exit();
}

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    header("Location: ../login.php");
    exit();
}

$redeem_id = (int)$_POST['id'];
$status = $_POST['status'];
$tracking_number = trim($_POST['tracking_number']);
$admin_note = trim($_POST['admin_note']);

$valid_statuses = ['Pending_Approval', 'Approved', 'Shipped', 'Rejected'];

if (!in_array($status, $valid_statuses)) {
    $_SESSION['error'] = "สถานะไม่ถูกต้อง";
    header("Location: redeem_manage_all.php");
    exit();
}

try {
    // ดึงข้อมูลเดิมเพื่อใช้ในกรณีที่มีการปฏิเสธ (Rejected)
    $oldDataStmt = $pdo->prepare("SELECT delivery_status, user_id, reward_id, points_used FROM redeem_history WHERE id = ?");
    $oldDataStmt->execute([$redeem_id]);
    $oldData = $oldDataStmt->fetch();

    if (!$oldData) {
        throw new Exception("ไม่พบรายการแลกรางวัล ID #{$redeem_id}");
    }
    
    // เริ่ม Transaction เพื่อจัดการกรณี Reject (ต้องคืนคะแนน)
    $pdo->beginTransaction();

    // 1. อัปเดตสถานะในตาราง redeem_history
    $stmt = $pdo->prepare("
        UPDATE redeem_history 
        SET delivery_status = ?, 
            tracking_number = ?, 
            admin_note = ?
        WHERE id = ?
    ");
    $stmt->execute([$status, $tracking_number, $admin_note, $redeem_id]);

    // 2. จัดการกรณี "Rejected" (คืนคะแนน)
    $is_rejected_now = ($status === 'Rejected');
    $was_rejected_before = ($oldData['delivery_status'] === 'Rejected');

    // ถ้าสถานะใหม่เป็น Rejected และสถานะเดิมไม่ใช่ Rejected (เพื่อป้องกันการคืนคะแนนซ้ำ)
    if ($is_rejected_now && !$was_rejected_before) {
        $user_id = $oldData['user_id'];
        $points_to_return = $oldData['points_used'];
        
        // คืนคะแนนให้ผู้ใช้
        $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")
            ->execute([$points_to_return, $user_id]);
        
        // **เพิ่มสต็อกรางวัลกลับคืน**
        $pdo->prepare("UPDATE rewards SET stock = stock + 1 WHERE id = ?")
            ->execute([$oldData['reward_id']]);

        $_SESSION['success'] = "รายการ #{$redeem_id} ถูกปฏิเสธและคืนคะแนน {$points_to_return} คะแนนแล้ว";

    // 3. จัดการกรณีเปลี่ยนสถานะจาก Rejected เป็นสถานะอื่น (หักคะแนน/ลดสต็อกอีกครั้ง)
    } elseif (!$is_rejected_now && $was_rejected_before) {
        // หาก Admin เปลี่ยนสถานะจาก Rejected กลับมาเป็นสถานะปกติ (เช่น Approved)
        // ต้องหักคะแนนและลดสต็อกกลับไป
        $user_id = $oldData['user_id'];
        $points_to_subtract = $oldData['points_used'];

        // หักคะแนนผู้ใช้
        $pdo->prepare("UPDATE users SET points = points - ? WHERE id = ?")
            ->execute([$points_to_subtract, $user_id]);

        // ลดสต็อกรางวัล
        $pdo->prepare("UPDATE rewards SET stock = stock - 1 WHERE id = ?")
            ->execute([$oldData['reward_id']]);

        $_SESSION['success'] = "รายการ #{$redeem_id} ถูกอัปเดตสถานะและหักคะแนน/สต็อกแล้ว";
    } else {
        $_SESSION['success'] = "อัปเดตสถานะรายการ #{$redeem_id} เป็น '{$status}' เรียบร้อยแล้ว";
    }

    $pdo->commit();

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการทำรายการ: " . $e->getMessage();
}

header("Location: redeem_manage_all.php" . (isset($_POST['filter_status']) ? "?status=" . $_POST['filter_status'] : ""));
exit();
?>