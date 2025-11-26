<?php 
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require '../db.php'; 


// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// 1. ตรวจสอบ ID
$activity_id = $_GET['id'] ?? null;
if (!$activity_id) {
    $_SESSION['error'] = "ไม่พบรหัสกิจกรรมที่ต้องการตรวจสอบ";
    header("Location: activities.php");
    exit();
}

// 2. ดึงรายละเอียดกิจกรรม
try {
    // *** แก้ไขจุดที่ 1: เปลี่ยน u.full_name เป็น u.firstname, u.lastname ***
    $stmt = $pdo->prepare("
        SELECT 
            a.*, 
            u.username, 
            u.firstname,
            u.lastname,
            t.type_name, 
            t.point_value 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        JOIN activity_types t ON a.type_id = t.id 
        WHERE a.id = ?
    ");
    $stmt->execute([$activity_id]);
    $activity = $stmt->fetch();

    if (!$activity) {
        $_SESSION['error'] = "ไม่พบกิจกรรม ID #" . htmlspecialchars($activity_id);
        header("Location: activities.php");
        exit();
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
    header("Location: activities.php");
    exit();
}

// กำหนดสีตามสถานะ
$statusClass = match($activity['status']) { 
    'pending' => 'bg-yellow-600/50 text-yellow-300', 
    'approved' => 'bg-green-600/50 text-green-300', 
    'rejected' => 'bg-red-600/50 text-red-300' 
};
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - รายละเอียดกิจกรรม #<?php echo $activity_id; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    
    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-white">รายละเอียดกิจกรรม #<?php echo $activity['id']; ?></h1>
            <a href="activities.php" class="text-green-400 hover:text-green-300 flex items-center gap-1">
                <i class="fas fa-arrow-left"></i> กลับสู่รายการ
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 h-fit">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-info-circle mr-2 text-green-400"></i> ข้อมูลกิจกรรม</h2>

                <div class="mb-4">
                    <span class="text-sm font-semibold uppercase px-4 py-1 rounded-full <?php echo $statusClass; ?>">
                        สถานะ: <?php echo ucfirst($activity['status']); ?>
                    </span>
                    <?php if ($activity['status'] == 'approved'): ?>
                        <span class="ml-4 text-sm text-green-400"><i class="fas fa-check-circle mr-1"></i> อนุมัติแล้วโดย Admin</span>
                    <?php endif; ?>
                </div>

                <div class="space-y-4">
                    <p>
                        <span class="block text-sm font-medium text-gray-400">ชื่อผู้ส่ง:</span>
                        <span class="text-white font-semibold text-lg">
                            <?php echo htmlspecialchars($activity['firstname'] . ' ' . $activity['lastname']); ?> 
                            (<span class="text-green-400"><?php echo htmlspecialchars($activity['username']); ?></span>)
                        </span>
                    </p>
                    <p>
                        <span class="block text-sm font-medium text-gray-400">ประเภทกิจกรรม:</span>
                        <span class="text-white text-lg"><?php echo htmlspecialchars($activity['type_name']); ?></span>
                    </p>
                    <p>
                        <span class="block text-sm font-medium text-gray-400">คะแนนที่ได้รับ:</span>
                        <span class="text-green-400 font-bold text-xl">+<?php echo number_format($activity['point_value']); ?> คะแนน</span>
                    </p>
                    <p>
                        <span class="block text-sm font-medium text-gray-400">วันที่และเวลาส่ง:</span>
                        <span class="text-white"><?php echo date('d M Y H:i', strtotime($activity['submitted_at'])); ?> น.</span>
                    </p>
                    <div class="pt-4 border-t border-gray-700">
                        <span class="block text-sm font-medium text-gray-400 mb-2">รายละเอียด:</span>
                        <div class="bg-gray-700 p-4 rounded-lg">
                            <p class="whitespace-pre-wrap text-gray-200"><?php echo htmlspecialchars($activity['description']); ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-1 space-y-6">
                
                <div class="bg-gray-800 p-4 rounded-xl shadow-lg border border-gray-700">
                    <h3 class="text-lg font-bold text-white mb-3"><i class="fas fa-image mr-2 text-gray-400"></i> รูปภาพหลักฐาน</h3>
                    <a href="../<?php echo htmlspecialchars($activity['image_path']); ?>" target="_blank">
                        <img src="../<?php echo htmlspecialchars($activity['image_path']); ?>" 
                             alt="หลักฐานกิจกรรม" 
                             class="w-full h-auto rounded-lg object-cover border border-gray-600 hover:opacity-80 transition cursor-pointer">
                    </a>
                    <p class="text-xs text-gray-500 mt-2 text-center">คลิกที่รูปเพื่อดูภาพขนาดเต็ม</p>
                </div>

                <?php if ($activity['status'] == 'pending'): ?>
                <div class="bg-gray-800 p-4 rounded-xl shadow-lg border border-gray-700">
                    <h3 class="text-lg font-bold text-white mb-3"><i class="fas fa-gavel mr-2 text-green-400"></i> ดำเนินการ</h3>
                    <div class="flex flex-col space-y-3">
                        <a href="approve.php?id=<?php echo $activity['id']; ?>&act=approve" 
                           class="w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-check"></i> อนุมัติกิจกรรม
                        </a>
                        <a href="approve.php?id=<?php echo $activity['id']; ?>&act=reject" 
                           class="w-full bg-red-600 text-white py-3 rounded-lg font-bold hover:bg-red-700 transition shadow-md flex items-center justify-center gap-2">
                            <i class="fas fa-times"></i> ปฏิเสธกิจกรรม
                        </a>
                    </div>
                </div>
                <?php else: ?>
                <div class="bg-gray-800 p-4 rounded-xl shadow-lg border border-gray-700 text-center">
                    <p class="text-gray-400 font-semibold"><i class="fas fa-check mr-2"></i> กิจกรรมนี้ได้รับการตัดสินแล้ว</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</body>
</html>