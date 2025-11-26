<?php 
session_start();
require '../db.php'; // สมมติว่าไฟล์ db.php อยู่ในระดับบนกว่า

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- PHP: ดึงข้อมูลสถิติที่สำคัญสำหรับ Admin ---
try {
    // 1. ผู้ใช้ทั้งหมด (ไม่รวม Admin)
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();

    // 2. กิจกรรมที่รอดำเนินการ (Pending)
    $pendingActivities = $pdo->query("SELECT COUNT(*) FROM activities WHERE status = 'pending'")->fetchColumn();

    // 3. คะแนนที่อนุมัติรวมทั้งหมด (ผลกระทบต่อสิ่งแวดล้อมรวม)
    $totalPointsApproved = $pdo->query("
        SELECT SUM(t.point_value) 
        FROM activities a 
        JOIN activity_types t ON a.type_id = t.id 
        WHERE a.status = 'approved'
    ")->fetchColumn() ?? 0;

    // 4. กิจกรรมที่ส่งมาทั้งหมด
    $totalSubmissions = $pdo->query("SELECT COUNT(*) FROM activities")->fetchColumn();
    
    // 5. **[ใหม่]** จำนวนของรางวัลทั้งหมด
    $totalRewards = $pdo->query("SELECT COUNT(*) FROM rewards")->fetchColumn();
    
    // 6. **[ใหม่]** จำนวนการแลกรางวัลทั้งหมด
    $totalRedemptions = $pdo->query("SELECT COUNT(*) FROM redeem_history")->fetchColumn();

    // 7. **[ใหม่]** กิจกรรมที่มีการส่งมากที่สุด 5 อันดับแรกสำหรับกราฟ
    $topActivitiesStmt = $pdo->query("
        SELECT 
            t.type_name, 
            COUNT(a.id) as submission_count 
        FROM activities a
        JOIN activity_types t ON a.type_id = t.id
        GROUP BY t.type_name
        ORDER BY submission_count DESC
        LIMIT 5
    ");
    $topActivities = $topActivitiesStmt->fetchAll();

    // เตรียมข้อมูลสำหรับ Chart.js
    $topActivitiesChartData = [
        'labels' => array_column($topActivities, 'type_name'),
        'submissions' => array_column($topActivities, 'submission_count'),
    ];
    
    // 8. --- การดึงข้อมูลจริงสำหรับ Graph (จำนวนการส่งกิจกรรม 7 วันล่าสุด) (โค้ดเดิม) ---
    // (ส่วนนี้ไม่เปลี่ยนแปลงมาก แต่รวมในตัวแปร $chartData เพื่อความเรียบร้อย)
    $dates = [];
    $submissions = [];
    $today = new DateTime();
    
    for ($i = 6; $i >= 0; $i--) {
        $date = (clone $today)->modify("-$i day")->format('Y-m-d');
        $displayDate = (clone $today)->modify("-$i day")->format('d M'); // สำหรับแสดงผล
        
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE DATE(submitted_at) = ?");
        $countStmt->execute([$date]);
        $count = $countStmt->fetchColumn();
        
        $dates[] = $displayDate;
        $submissions[] = (int)$count;
    }

    $chartData = [
        'labels' => $dates,
        'submissions' => $submissions,
    ];

} catch (PDOException $e) {
    // จัดการข้อผิดพลาดฐานข้อมูล
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูลสถิติ: " . $e->getMessage();
    $totalUsers = $pendingActivities = $totalPointsApproved = $totalSubmissions = $totalRewards = $totalRedemptions = 0;
    $topActivitiesChartData = ['labels' => [], 'submissions' => []];
    $chartData = ['labels' => [], 'submissions' => []];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.7.1/dist/chart.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-chart-pie mr-3 text-purple-400"></i> DASHBOARD</h1>

        <?php // SweetAlert2 Script (ถ้ามี) ?>
        <?php 
            if (isset($_SESSION['error'])) { echo "<script>Swal.fire({icon: 'error', title: 'เกิดข้อผิดพลาด!', text: '{$_SESSION['error']}', toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true});</script>"; unset($_SESSION['error']); }
        ?>

        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-6 gap-6 mb-10">
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-blue-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">TOTAL USERS</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($totalUsers); ?></p>
            </div>
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-yellow-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">PENDING ACTIVITY</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($pendingActivities); ?></p>
            </div>
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-green-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">TOTAL POINTS</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($totalPointsApproved); ?></p>
            </div>
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-purple-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">TOTAL APPROVED ACTIVITY</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($totalSubmissions); ?></p>
            </div>
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-pink-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">REWARD LIST</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($totalRewards); ?></p>
            </div>
            <div class="bg-gray-800 p-5 rounded-xl shadow-lg border-l-4 border-red-500 hover:bg-gray-700 transition">
                <p class="text-sm font-semibold text-gray-400">REDEEM LIST</p>
                <p class="text-3xl font-extrabold text-white mt-1"><?php echo number_format($totalRedemptions); ?></p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-1 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
                <h2 class="text-xl font-bold text-white mb-4"><i class="fas fa-chart-bar mr-2 text-red-400"></i> 5 POPULAR ACTIVITY</h2>
                <div class="h-80"> 
                    <canvas id="topActivitiesChart"></canvas>
                </div>
            </div>

            <div class="lg:col-span-2 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
                <h2 class="text-xl font-bold text-white mb-4"><i class="fas fa-chart-line mr-2 text-green-400"></i> ACTIVITY SUBMISSION LATEST 7 DAYS</h2>
                <div class="h-80"> 
                    <canvas id="activityChart"></canvas>
                </div>
            </div>
        </div>
        
        <div class="mt-10 bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
            <h2 class="text-xl font-bold text-white mb-4"><i class="fas fa-exclamation-circle mr-2 text-yellow-400"></i> LATEST PENDING ACTIVITY</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                        <tr>
                            <th class="p-3">ผู้ใช้</th>
                            <th class="p-3">กิจกรรม</th>
                            <th class="p-3">เวลาส่ง</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // ดึงกิจกรรมที่รอดำเนินการ 5 รายการล่าสุด
                        $recentPendingStmt = $pdo->query("
                            SELECT a.*, u.username, t.type_name 
                            FROM activities a 
                            JOIN users u ON a.user_id = u.id 
                            JOIN activity_types t ON a.type_id = t.id 
                            WHERE a.status = 'pending' 
                            ORDER BY a.submitted_at DESC 
                            LIMIT 5
                        ");
                        $recentPending = $recentPendingStmt->fetchAll();
                        ?>
                        <?php if (empty($recentPending)): ?>
                            <tr><td colspan="3" class="p-3 text-center text-gray-500">ไม่มีกิจกรรมที่รอดำเนินการ</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentPending as $activity): ?>
                            <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                                <td class="p-3 font-medium text-white"><?php echo htmlspecialchars($activity['username']); ?></td>
                                <td class="p-3 text-green-400"><?php echo htmlspecialchars($activity['type_name']); ?></td>
                                <td class="p-3 text-gray-400"><?php echo date('H:i', strtotime($activity['submitted_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-4 text-center">
                <a href="activities.php" class="inline-flex items-center text-green-400 hover:text-green-300 font-semibold transition">
                    ดูรายการทั้งหมด <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>


    </main>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        
        // --- 1. กราฟการส่งกิจกรรม 7 วันล่าสุด (โค้ดเดิม) ---
        var ctx = document.getElementById('activityChart').getContext('2d');
        var chartData = {
            labels: <?php echo json_encode($chartData['labels']); ?>,
            datasets: [{
                label: 'จำนวนกิจกรรมที่ส่ง',
                data: <?php echo json_encode($chartData['submissions']); ?>,
                backgroundColor: 'rgba(52, 211, 163, 0.7)', // Green-400 with opacity
                borderColor: '#34D399', // Green-400
                borderWidth: 2,
                borderRadius: 4,
            }]
        };
        
        new Chart(ctx, {
            type: 'bar', // ใช้ Bar Chart 
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(255, 255, 255, 0.1)' },
                        ticks: { color: '#D1D5DB' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#D1D5DB' }
                    }
                },
                plugins: {
                    legend: {
                        labels: { color: '#FFFFFF' }
                    }
                }
            }
        });

        // --- 2. กราฟกิจกรรมยอดนิยม 5 อันดับแรก (กราฟใหม่) ---
        var topCtx = document.getElementById('topActivitiesChart').getContext('2d');
        var topChartData = {
            labels: <?php echo json_encode($topActivitiesChartData['labels']); ?>,
            datasets: [{
                label: 'จำนวนการส่ง',
                data: <?php echo json_encode($topActivitiesChartData['submissions']); ?>,
                backgroundColor: [
                    'rgba(239, 68, 68, 0.8)', // Red
                    'rgba(249, 115, 22, 0.8)', // Orange
                    'rgba(250, 204, 21, 0.8)', // Yellow
                    'rgba(34, 197, 94, 0.8)', // Emerald
                    'rgba(59, 130, 246, 0.8)' // Blue
                ],
                borderColor: '#1F2937', // Gray-800
                borderWidth: 1,
            }]
        };

        new Chart(topCtx, {
            type: 'pie', // ใช้ Pie Chart สำหรับสัดส่วน
            data: topChartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right', // แสดง Legend ด้านขวา
                        labels: { 
                            color: '#D1D5DB',
                            font: {
                                size: 10 // ลดขนาดตัวอักษรของ Legend
                            }
                        }
                    },
                    title: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.raw;
                                return label + ' ครั้ง';
                            }
                        }
                    }
                }
            }
        });

    });
    </script>
</body>
</html>