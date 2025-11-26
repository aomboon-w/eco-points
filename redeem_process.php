<?php
session_start();
// สมมติว่าไฟล์ db.php อยู่ที่โฟลเดอร์ระดับบน (../)
require 'db.php'; 

// ตรวจสอบสิทธิ์ผู้ใช้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    $_SESSION['error'] = "กรุณาเข้าสู่ระบบในฐานะผู้ใช้งานเพื่อแลกรางวัล";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$reward_id = $_GET['reward_id'] ?? null;

if (!$reward_id || !is_numeric($reward_id)) {
    $_SESSION['error'] = "รหัสของรางวัลไม่ถูกต้อง";
    header("Location: reward.php");
    exit();
}

try {
    // 1. เริ่มต้น PDO Transaction
    // การใช้ Transaction สำคัญมากเพื่อให้มั่นใจว่า: (หักคะแนน) และ (ลดสต็อก) สำเร็จพร้อมกัน
    $pdo->beginTransaction();

    // 2. ล็อกและดึงข้อมูลรางวัลที่ต้องการแลก
    // ใช้ SELECT ... FOR UPDATE เพื่อล็อกแถวนี้ไม่ให้ผู้ใช้อื่นแลกพร้อมกัน
    $rewardStmt = $pdo->prepare("SELECT * FROM rewards WHERE id = ? AND is_active = 1 FOR UPDATE");
    $rewardStmt->execute([$reward_id]);
    $reward = $rewardStmt->fetch(PDO::FETCH_ASSOC);

    if (!$reward) {
        throw new Exception("ไม่พบของรางวัล หรือของรางวัลนี้ไม่เปิดให้แลกแล้ว");
    }

    $cost = (int)$reward['point_cost'];
    $reward_name = $reward['name'];

    // 3. ดึงคะแนนของผู้ใช้ปัจจุบัน
    $userStmt = $pdo->prepare("SELECT points FROM users WHERE id = ? FOR UPDATE");
    $userStmt->execute([$user_id]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);
    $current_points = (int)$user['points'];

    // 4. ตรวจสอบเงื่อนไข
    if ($current_points < $cost) {
        throw new Exception("คะแนนสะสมไม่เพียงพอสำหรับการแลกรางวัลนี้ (ต้องการ {$cost} คะแนน)");
    }
    if ($reward['stock'] <= 0) {
        throw new Exception("ขออภัย! ของรางวัล **{$reward_name}** หมดสต็อกแล้ว");
    }

    // 5. ดำเนินการแลกรางวัล (Transaction Core)
    
    // 5.1 หักคะแนนผู้ใช้
    $pdo->prepare("UPDATE users SET points = points - ? WHERE id = ?")
        ->execute([$cost, $user_id]);

    // 5.2 ลดจำนวนสต็อกของรางวัล
    $pdo->prepare("UPDATE rewards SET stock = stock - 1 WHERE id = ?")
        ->execute([$reward_id]);

    // 5.3 (สำคัญ) บันทึกรายการแลกรางวัลลงในตาราง redeem_history
    // ต้องสร้างตารางนี้ในฐานข้อมูลก่อน!
    $pdo->prepare("INSERT INTO redeem_history (user_id, reward_id, points_used) VALUES (?, ?, ?)")
        ->execute([$user_id, $reward_id, $cost]);

    // 6. ยืนยันการเปลี่ยนแปลงทั้งหมด
    $pdo->commit();

    $_SESSION['success'] = "🎊 แลกรางวัล **{$reward_name}** สำเร็จ! คะแนนของคุณถูกหัก {$cost} คะแนน";

} catch (PDOException $e) {
    // Rollback ในกรณีเกิดข้อผิดพลาดฐานข้อมูล
    $pdo->rollBack();
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการทำรายการ (DB): " . $e->getMessage();
} catch (Exception $e) {
    // Rollback ในกรณีเกิดข้อผิดพลาดเงื่อนไข (เช่น คะแนนไม่พอ, สต็อกหมด)
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['error'] = "ไม่สามารถแลกรางวัลได้: " . $e->getMessage();
}

header("Location: reward.php");
exit();
?>