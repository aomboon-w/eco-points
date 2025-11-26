<?php
session_start();
require 'db.php'; 
require 'navbar.php'; 

// ตรวจสอบสิทธิ์ผู้ใช้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // ดึงประวัติการแลกรางวัลของผู้ใช้ พร้อมข้อมูลรางวัล
    $stmt = $pdo->prepare("
        SELECT 
            rh.*, 
            r.name AS reward_name,
            r.image_path
        FROM redeem_history rh
        JOIN rewards r ON rh.reward_id = r.id
        WHERE rh.user_id = ?
        ORDER BY rh.redeemed_at DESC
    ");
    $stmt->execute([$user_id]);
    $history = $stmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
    $history = [];
}

// Function สำหรับแสดงสถานะแบบมีสี
function get_status_badge($status) {
    $status_map = [
        'Pending_Approval' => ['text' => 'รออนุมัติ', 'class' => 'bg-yellow-100 text-yellow-700'],
        'Approved' => ['text' => 'รอดำเนินการจัดส่ง', 'class' => 'bg-blue-100 text-blue-700'],
        'Shipped' => ['text' => 'จัดส่งแล้ว', 'class' => 'bg-green-100 text-green-700'],
        'Rejected' => ['text' => 'ถูกปฏิเสธ', 'class' => 'bg-red-100 text-red-700'],
    ];
    $info = $status_map[$status] ?? ['text' => 'ไม่ทราบสถานะ', 'class' => 'bg-gray-100 text-gray-700'];
    return '<span class="px-3 py-1 rounded-full text-xs font-semibold ' . $info['class'] . '">' . $info['text'] . '</span>';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Redeem history</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <style>
    .bg-blur-effect { position: absolute; inset: 0; overflow: hidden; pointer-events: none; z-index: 0; }
    .bg-blur-effect > div { border-radius: 9999px; filter: blur(100px); }
    .bg-blur-effect > div:first-child { background-color: rgb(220, 252, 231); opacity: 0.5; }
    .bg-blur-effect > div:last-child { background-color: rgb(180, 240, 200); opacity: 0.3; }
    </style>
</head>
<body class="bg-white font-sans text-gray-800 relative min-h-screen pt-20"> 
    
    <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>

    <div class="relative z-10">
        <?php // **NOTE: ต้องมี Navbar/Sidebar สำหรับ User ที่มีลิงก์ไปหน้านี้** ?>

        <main class="container mx-auto p-8 pt-16">
            <div class="flex justify-between items-center mb-8 border-b border-gray-200 pb-4">
                <h1 class="text-4xl font-extrabold text-gray-900"><i class="fas fa-history mr-3 text-blue-600"></i> ประวัติการแลกรางวัล</h1>
            </div>

            <?php // SweetAlert2 Script (นำมาจาก reward.php) ?>
            <?php 
                if (isset($_SESSION['success'])) { echo "<script>Swal.fire({icon: 'success', title: 'สำเร็จ!', text: '{$_SESSION['success']}', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true});</script>"; unset($_SESSION['success']); }
                if (isset($_SESSION['error'])) { echo "<script>Swal.fire({icon: 'error', title: 'เกิดข้อผิดพลาด!', text: '{$_SESSION['error']}', toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true});</script>"; unset($_SESSION['error']); }
            ?>

            <div class="space-y-6">
                <?php if (empty($history)): ?>
                    <div class="text-center py-10 bg-gray-50 rounded-xl shadow-lg border border-gray-200">
                        <p class="text-xl text-gray-500">คุณยังไม่มีประวัติการแลกรางวัล</p>
                        <a href="reward.php" class="mt-4 inline-block text-green-600 hover:text-green-700 font-semibold">ไปหน้าแลกของรางวัล <i class="fas fa-arrow-right ml-1"></i></a>
                    </div>
                <?php endif; ?>

                <?php foreach ($history as $item): ?>
                <div class="bg-white p-6 rounded-xl shadow-lg border-l-4 border-blue-500 hover:shadow-xl transition">
                    <div class="flex items-start justify-between">
                        <div class="flex items-center space-x-4">
                            <img src="rewards/<?php echo htmlspecialchars($item['image_path'] ?? 'default.png'); ?>" 
                                 alt="Reward Image" class="w-16 h-16 object-cover rounded-md border border-gray-200">
                            <div>
                                <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($item['reward_name']); ?></h2>
                                <p class="text-sm text-gray-500">แลกเมื่อ: <?php echo date('d M Y H:i', strtotime($item['redeemed_at'])); ?></p>
                                <p class="text-sm font-semibold text-red-600"><i class="fas fa-coins mr-1"></i> ใช้ <?php echo number_format($item['points_used']); ?> คะแนน</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <?php echo get_status_badge($item['delivery_status']); ?>
                            <?php if ($item['tracking_number']): ?>
                                <p class="text-sm text-gray-500 mt-1">เลขที่จัดส่ง: <span class="font-mono text-gray-700"><?php echo htmlspecialchars($item['tracking_number']); ?></span></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-gray-100 pt-4">
                        <?php if (empty($item['shipping_address'])): ?>
                            <h3 class="text-base font-semibold text-red-600 mb-2"><i class="fas fa-exclamation-triangle mr-2"></i> กรุณาใส่ที่อยู่จัดส่ง</h3>
                            <form action="update_shipping_address.php" method="POST" class="space-y-3">
                                <input type="hidden" name="redeem_id" value="<?php echo $item['id']; ?>">
                                <textarea name="shipping_address" rows="3" required placeholder="บ้านเลขที่, ถนน, ตำบล/แขวง, อำเภอ/เขต, จังหวัด, รหัสไปรษณีย์, เบอร์โทรศัพท์"
                                          class="w-full p-2 border border-gray-300 rounded-md focus:ring-blue-500 focus:border-blue-500"></textarea>
                                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition">
                                    บันทึกที่อยู่จัดส่ง
                                </button>
                            </form>
                        <?php else: ?>
                            <h3 class="text-base font-semibold text-gray-700 mb-1"><i class="fas fa-map-marker-alt mr-2"></i> ที่อยู่จัดส่ง:</h3>
                            <p class="text-sm text-gray-600 whitespace-pre-wrap"><?php echo htmlspecialchars($item['shipping_address']); ?></p>
                            <?php if ($item['admin_note']): ?>
                                <h3 class="text-base font-semibold text-gray-700 mt-3 mb-1"><i class="fas fa-comment-dots mr-2"></i> ข้อความจาก Admin:</h3>
                                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-3 text-sm text-yellow-800 rounded-md">
                                    <?php echo htmlspecialchars($item['admin_note']); ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
    <?php require 'navbar_script.php'; // **ใส่ JavaScript ที่นี่ (ก่อนปิด body)** ?>
</body>
</html>