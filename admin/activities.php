<?php 
session_start();
require '../db.php'; 

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { 
    header("Location: ../login.php"); 
    exit(); 
}

// --- 1. PHP: รับค่าสถานะการกรอง ---
// ค่าเริ่มต้น: แสดงเฉพาะ 'pending' (กิจกรรมที่ต้องตรวจสอบ)
$filter_status = $_GET['status'] ?? 'all'; 

// กำหนดเงื่อนไข SQL สำหรับการกรอง
$where_clause = '';
$params = [];

if ($filter_status !== 'all') {
    // กรองตามสถานะที่กำหนด (pending, approved, rejected)
    $where_clause = " WHERE a.status = ?";
    $params[] = $filter_status;
}
// หาก $filter_status เป็น 'all', $where_clause จะว่างเปล่า ทำให้แสดงทั้งหมด

// --- 2. PHP: ดึงข้อมูลกิจกรรมที่กรองแล้ว ---
try {
    $sql = "
        SELECT 
            a.*, 
            u.username, 
            t.type_name, 
            t.point_value 
        FROM activities a 
        JOIN users u ON a.user_id = u.id 
        JOIN activity_types t ON a.type_id = t.id 
        {$where_clause}
        ORDER BY a.submitted_at DESC
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $activities = $stmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
    $activities = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - ตรวจสอบกิจกรรม</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-list-check mr-3 text-green-400"></i> ACTIVITY MANAGEMENT</h1>

        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
            
            <div class="mb-6 flex space-x-3 border-b border-gray-700 pb-4">
                <?php 
                    $statuses = ['pending' => 'รอดำเนินการ', 'approved' => 'อนุมัติแล้ว', 'rejected' => 'ถูกปฏิเสธ', 'all' => 'ทั้งหมด'];
                    foreach ($statuses as $key => $label): 
                        $isActive = ($filter_status === $key);
                        $class = $isActive 
                            ? 'bg-green-600 text-white font-bold shadow-md' 
                            : 'bg-gray-700 text-gray-300 hover:bg-gray-600';
                ?>
                    <a href="activities.php?status=<?php echo $key; ?>" 
                       class="px-4 py-2 rounded-lg text-sm transition <?php echo $class; ?>">
                        <?php echo $label; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                        <tr>
                            <th class="p-3">ID</th>
                            <th class="p-3">ผู้ใช้</th>
                            <th class="p-3">กิจกรรม</th>
                            <th class="p-3">คะแนน</th>
                            <th class="p-3">เวลาส่ง</th>
                            <th class="p-3">สถานะ</th>
                            <th class="p-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($activities)): ?>
                            <tr><td colspan="7" class="p-5 text-center text-gray-500">ไม่พบกิจกรรมที่อยู่ในสถานะ **<?php echo $statuses[$filter_status]; ?>**</td></tr>
                        <?php else: ?>
                            <?php foreach ($activities as $row): ?>
                            <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                                <td class="p-3 text-gray-400">#<?php echo htmlspecialchars($row['id']); ?></td>
                                <td class="p-3 font-medium text-white"><?php echo htmlspecialchars($row['username']); ?></td>
                                <td class="p-3 text-green-400"><?php echo htmlspecialchars($row['type_name']); ?></td>
                                <td class="p-3 text-yellow-400"><?php echo number_format($row['point_value']); ?></td>
                                <td class="p-3 text-gray-400"><?php echo date('Y-m-d H:i', strtotime($row['submitted_at'])); ?></td>
                                <td class="p-3">
                                    <?php 
                                        $status_class = [
                                            'pending' => 'bg-yellow-500',
                                            'approved' => 'bg-green-600',
                                            'rejected' => 'bg-red-600',
                                        ][$row['status']] ?? 'bg-gray-500';
                                    ?>
                                    <span class="px-2 py-1 rounded-full text-xs font-bold text-white <?php echo $status_class; ?>">
                                        <?php echo $statuses[$row['status']] ?? ucfirst($row['status']); ?>
                                    </span>
                                </td>
                                <td class="p-3 space-x-2">
                                    <a href="activity_detail.php?id=<?php echo $row['id']; ?>" class="bg-gray-700 text-gray-200 hover:bg-gray-600 px-3 py-1 rounded-md text-xs font-bold transition">
                                        <i class="fas fa-eye mr-1"></i> ดู
                                    </a>
                                    <?php if ($row['status'] == 'pending'): ?>
                                        <a href="approve.php?id=<?php echo $row['id']; ?>&act=approve" class="bg-green-600 text-white hover:bg-green-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                            <i class="fas fa-check"></i> อนุมัติ
                                        </a>
                                        <a href="approve.php?id=<?php echo $row['id']; ?>&act=reject" class="bg-red-600 text-white hover:bg-red-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                            <i class="fas fa-times"></i> ปฏิเสธ
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>
    <?php // สมมติว่าไฟล์ sweetalert_script.php มี logic การแสดงแจ้งเตือน ?>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // SweetAlert2 Logic สำหรับแสดง Success/Error Message
        
        // 1. Success Message
        <?php if (isset($_SESSION['success'])): ?>
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ!',
                text: "<?php echo $_SESSION['success']; ?>",
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>
        
        // 2. Error Message
        <?php if (isset($_SESSION['error'])): ?>
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด!',
                text: "<?php echo $_SESSION['error']; ?>",
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 4000,
                timerProgressBar: true,
            });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    });
    </script>
</body>
</html>