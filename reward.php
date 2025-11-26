<?php
session_start();
require 'db.php'; // เปลี่ยนเป็น '../db.php' เนื่องจากไฟล์ reward.php ควรอยู่ในระดับเดียวกับ index.php ของผู้ใช้ (เช่น /reward.php)
require 'navbar.php';

// ตรวจสอบสิทธิ์ผู้ใช้
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

try {
    // ดึงคะแนนของผู้ใช้ปัจจุบัน
    $userStmt = $pdo->prepare("SELECT points FROM users WHERE id = ?");
    $userStmt->execute([$user_id]);
    $userPoints = $userStmt->fetchColumn() ?? 0;

    // ดึงรายการของรางวัลทั้งหมด
    $rewardsStmt = $pdo->query("SELECT * FROM rewards WHERE is_active = 1 ORDER BY point_cost ASC");
    $rewards = $rewardsStmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
    $rewards = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Reward</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
    /* คัดลอก CSS Blur Effect จาก index.php มา */
    .bg-blur-effect {
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
        z-index: 0; 
    }
    .bg-blur-effect > div {
        border-radius: 9999px; 
        filter: blur(100px); 
    }
    .bg-blur-effect > div:first-child {
        background-color: rgb(220, 252, 231); /* Minty Green (Green-100/200) */
        opacity: 0.5;
    }
    .bg-blur-effect > div:last-child {
        background-color: rgb(180, 240, 200); 
        opacity: 0.3;
    }
    </style>
</head>
<body class="bg-white font-sans text-gray-800 relative min-h-screen pt-20"> 
    
    <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>

    <div class="relative z-10">
        <?php // require 'navbar.php'; // สมมติว่ามีไฟล์ navbar สำหรับ users ?>

        <main class="container mx-auto p-8 pt-16">
            <div class="flex justify-between items-center mb-8 border-b border-gray-200 pb-4">
                <h1 class="text-4xl font-extrabold text-gray-900"><i class="fas fa-gift mr-3 text-yellow-600"></i> แลกของรางวัล</h1>
                <div class="text-right">
                    <p class="text-lg font-medium text-gray-600">คะแนนสะสมของคุณ:</p>
                    <p class="text-4xl font-bold text-green-700"><?php echo number_format($userPoints); ?> pts</p>
                </div>
            </div>

            <?php // require 'sweetalert_script.php'; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($rewards)): ?>
                    <div class="col-span-full text-center py-10 bg-gray-50 rounded-xl shadow-lg border border-gray-200">
                        <p class="text-xl text-gray-500">😔 ขณะนี้ยังไม่มีของรางวัลให้แลก</p>
                    </div>
                <?php endif; ?>

                <?php foreach ($rewards as $reward): 
                    $canRedeem = $userPoints >= $reward['point_cost'];
                    // ปรับปุ่มให้เป็นสีเขียว/เหลือง ตามธีม
                    $buttonClass = $canRedeem && $reward['stock'] > 0 
                                 ? 'bg-yellow-600 hover:bg-yellow-700 shadow-yellow-500/30' 
                                 : 'bg-gray-400 cursor-not-allowed opacity-70';
                    $stockClass = $reward['stock'] > 0 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700';
                ?>
                <div class="bg-white rounded-xl shadow-xl overflow-hidden transform hover:scale-[1.02] transition duration-300 border border-gray-200">
                    
                    <?php if (!empty($reward['image_path'])): ?>
                    <img src="rewards/<?php echo htmlspecialchars($reward['image_path']); ?>" 
                         alt="<?php echo htmlspecialchars($reward['name']); ?>" 
                         class="w-full h-48 object-cover border-b border-gray-200">
                    <?php else: ?>
                    <div class="w-full h-48 flex items-center justify-center bg-gray-100 text-gray-400">
                        <i class="fas fa-box text-6xl"></i>
                    </div>
                    <?php endif; ?>

                    <div class="p-6">
                        <h2 class="text-2xl font-bold text-gray-900 mb-2"><?php echo htmlspecialchars($reward['name']); ?></h2>
                        <p class="text-sm text-gray-600 mb-4 h-12 overflow-hidden"><?php echo htmlspecialchars($reward['description']); ?></p>
                        
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-3xl font-extrabold text-red-600">
                                <i class="fas fa-coins mr-1"></i> <?php echo number_format($reward['point_cost']); ?>
                            </span>
                            <span class="text-sm font-semibold px-3 py-1 rounded-full <?php echo $stockClass; ?>">
                                คงเหลือ: <?php echo number_format($reward['stock']); ?>
                            </span>
                        </div>
                        
                        <button 
                            <?php echo $canRedeem && $reward['stock'] > 0 ? 'onclick="confirmRedeem('.$reward['id'].', \''.htmlspecialchars($reward['name']).'\', '.$reward['point_cost'].')"' : 'disabled'; ?>
                            class="w-full py-3 rounded-lg font-bold text-white transition shadow-lg <?php echo $buttonClass; ?>">
                            <?php if ($reward['stock'] <= 0): ?>
                                <i class="fas fa-times-circle mr-1"></i> สินค้าหมด
                            <?php elseif (!$canRedeem): ?>
                                <i class="fas fa-lock mr-1"></i> คะแนนไม่พอ
                            <?php else: ?>
                                <i class="fas fa-shopping-cart mr-1"></i> แลกเลย!
                            <?php endif; ?>
                        </button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>

    <script>
        function confirmRedeem(rewardId, rewardName, pointCost) {
            Swal.fire({
                title: 'ยืนยันการแลกรางวัล?',
                html: `คุณต้องการแลก <b>${rewardName}</b> โดยใช้คะแนน <b class="text-red-600">${pointCost}</b> คะแนนใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10B981', // green-500
                cancelButtonColor: '#EF4444', // red-500
                confirmButtonText: 'ใช่, แลกเลย!',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    // สมมติว่า redeem_process.php อยู่ในโฟลเดอร์เดียวกัน
                    window.location.href = 'redeem_process.php?reward_id=' + rewardId; 
                }
            })
        }
    </script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // สำหรับ Success Notification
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
        
        // สำหรับ Error Notification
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
    <?php require 'navbar_script.php'; // **ใส่ JavaScript ที่นี่ (ก่อนปิด body)** ?>
</body>
</html>