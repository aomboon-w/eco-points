<?php 
session_start();
require 'db.php'; 
require 'navbar.php';
require 'login_modal.php';
require 'register_modal.php';

// --- ดึงข้อมูลประกาศล่าสุด 1 รายการ ---
try {
    $announcementStmt = $pdo->prepare("SELECT title, content, image_path, created_at FROM announcements WHERE is_active = TRUE ORDER BY created_at DESC LIMIT 1");
    $announcementStmt->execute();
    $latestAnnouncement = $announcementStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Handle error if necessary
    $latestAnnouncement = null;
}

// --- START: PHP Data Fetching (เฉพาะผู้ใช้ที่ Login แล้ว) ---
$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'user';
$userData = null;
$userPoints = 0;
$fullName = 'Guest';
$totalSubmittedCount = 0;
$totalApprovedCount = 0;
$userRank = 0;
$nextReward = null;

if ($is_logged_in) {
    $user_id = $_SESSION['user_id'];
    $username = $_SESSION['username'] ?? 'User';
    
    try {
        // 1. ดึงคะแนนและชื่อเต็มของผู้ใช้
        // **ปรับปรุง SQL: CONCAT(firstname, ' ', lastname) เพื่อให้ใช้แทน full_name ที่ถูกแยกคอลัมน์แล้ว**
        $userStmt = $pdo->prepare("
            SELECT 
                points, 
                CONCAT(firstname, ' ', lastname) AS full_name 
            FROM users 
            WHERE id = ?
        ");
        $userStmt->execute([$user_id]);
        $userData = $userStmt->fetch();
        $userPoints = $userData['points'] ?? 0;
        $fullName = $userData['full_name'] ?? $username;

        // 2. สถิติกิจกรรมส่วนตัว
        $totalSubmitted = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ?");
        $totalSubmitted->execute([$user_id]);
        $totalSubmittedCount = $totalSubmitted->fetchColumn();

        $totalApproved = $pdo->prepare("SELECT COUNT(*) FROM activities WHERE user_id = ? AND status = 'approved'");
        $totalApproved->execute([$user_id]);
        $totalApprovedCount = $totalApproved->fetchColumn();

        // 3. Leaderboard Ranking
        $rankStmt = $pdo->prepare("
            SELECT 
                (SELECT COUNT(id) FROM users WHERE role = 'user' AND points >= u.points) AS rank
            FROM users u 
            WHERE id = ?
        ");
        $rankStmt->execute([$user_id]);
        $userRank = $rankStmt->fetchColumn() ?? 0;

        // 4. ของรางวัลที่ 'ใกล้' จะแลกได้ที่สุด
        $nextRewardStmt = $pdo->prepare("
            SELECT 
                name, 
                point_cost 
            FROM rewards 
            WHERE point_cost > ? AND is_active = 1
            ORDER BY point_cost ASC
            LIMIT 1
        ");
        $nextRewardStmt->execute([$userPoints]);
        $nextReward = $nextRewardStmt->fetch();
        
    } catch (PDOException $e) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
        $userPoints = $totalSubmittedCount = $totalApprovedCount = $userRank = 0;
        $nextReward = null;
    }
}
// --- END: PHP Data Fetching ---
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Home</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <style>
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
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const loginModal = document.getElementById('loginModal');
    
    // ตรวจสอบว่ามีข้อความ Error จาก Session หรือไม่
    <?php if(isset($_SESSION['error'])): ?>
        
        // 1. แสดง Modal ทันทีที่หน้าโหลดเสร็จ
        loginModal.classList.remove('hidden');
        
        // 2. เพิ่มข้อความ Error เข้าไปใน Modal
        const errorHtml = `
            <div id="loginErrorMsg" class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 border border-red-200 text-sm">
                <i class="fas fa-exclamation-triangle mr-2"></i> 
                <?php echo $_SESSION['error']; ?>
            </div>`;

        // แทรกข้อความ Error เข้าไปในฟอร์ม (อาจแทรกที่ h2 หรือก่อน form ก็ได้)
        const modalContent = loginModal.querySelector('.max-w-sm');
        if (modalContent) {
            // ลบข้อความเก่าออกก่อนถ้ามี
            const oldError = modalContent.querySelector('#loginErrorMsg');
            if (oldError) oldError.remove(); 
            
            // แทรก Error ใหม่
            modalContent.querySelector('form').insertAdjacentHTML('beforebegin', errorHtml);
        }
        
        // 3. ลบ Error ออกจาก Session เพื่อไม่ให้แสดงซ้ำ
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    // โค้ดนี้ถูกเพิ่มในส่วน <script> ... document.addEventListener('DOMContentLoaded', function() { ... 

    // --- New Logic for Post-Registration Success: Show Alert and Open Login Modal ---
    <?php if (isset($_SESSION['reg_success_prompt_login']) && $_SESSION['reg_success_prompt_login']): ?>
        Swal.fire({
            icon: 'success',
            title: 'สมัครสมาชิกสำเร็จ!',
            text: 'กรุณาเข้าสู่ระบบเพื่อเริ่มใช้งาน',
            showConfirmButton: true,
            confirmButtonText: 'ตกลง',
            confirmButtonColor: '#10B981', // Green-600
        }).then((result) => {
            // เมื่อผู้ใช้กด 'ตกลง' (Confirm) หรือปิด Modal (Dismiss) ให้เปิด Modal Login
            if (result.isConfirmed || result.dismiss === Swal.DismissReason.close || result.dismiss === Swal.DismissReason.backdrop) {
                // ต้องมีฟังก์ชัน openLoginModal() ที่ถูกเรียกใช้จาก login_modal.php 
                if (typeof openLoginModal === 'function') {
                    openLoginModal(); 
                }
            }
        });
        
        // ลบ Session Flag ออกทันที
        <?php unset($_SESSION['reg_success_prompt_login']); ?>
    <?php endif; ?>

    // *** (โค้ดสำหรับตรวจสอบ $_SESSION['success'] เดิมของคุณ) ***
    <?php if (isset($_SESSION['success'])): ?>
    // ... (โค้ด SweetAlert เดิม) ...
    <?php endif; ?>
    
    // ... (โค้ด SweetAlert สำหรับ Error และโค้ดอื่น ๆ) ...
});
</script>
</head>
<body class="bg-white font-sans text-gray-800 relative min-h-screen pt-20"> 
    
    <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>
    
    <div class="relative z-10"> 

        <div class="container mx-auto px-4 py-10">
            <?php // SweetAlert2 Script (ควรอยู่ท้าย body แต่เอามานี่เพื่อให้ Modal Login ทำงานได้) ?>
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
                
                // สำหรับ Error Notification และเปิด Login Modal
                <?php if (isset($_SESSION['error'])): ?>
                    const loginModal = document.getElementById('loginModal');
                    if (loginModal) {
                        loginModal.classList.remove('hidden');
                        const errorHtml = `
                            <div id="loginErrorMsg" class="bg-red-100 text-red-700 p-3 rounded-lg mb-4 border border-red-200 text-sm">
                                <i class="fas fa-exclamation-triangle mr-2"></i> 
                                <?php echo $_SESSION['error']; ?>
                            </div>`;
                        const modalContent = loginModal.querySelector('.max-w-sm');
                        if (modalContent) {
                            const oldError = modalContent.querySelector('#loginErrorMsg');
                            if (oldError) oldError.remove(); 
                            modalContent.querySelector('form').insertAdjacentHTML('beforebegin', errorHtml);
                        }
                    } else { // Fallback if modal not found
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
                    }
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>
            });
            </script>


            <?php if(!isset($_SESSION['user_id'])): ?>
                <div class="flex flex-col items-center justify-center py-20 md:py-32 min-h-[calc(100vh-10rem)]">
                    
                    <div class="mb-8 bg-gray-50 text-gray-700 px-4 py-2 rounded-full text-sm flex items-center shadow-sm border border-gray-200">
                        ✨ เข้าร่วมโครงการรักษ์โลกของเรา! <a href="register.php" class="text-green-700 hover:text-green-800 font-semibold ml-2 flex items-center gap-1">
                            เรียนรู้เพิ่มเติม <i class="fas fa-arrow-right text-xs"></i>
                        </a>
                    </div>

                    <h1 class="text-5xl md:text-6xl font-extrabold text-gray-900 mb-6 text-center leading-tight">
                        เปลี่ยนสิ่งแวดล้อม <br class="hidden md:block"> ด้วย "คะแนนความดี" ของคุณ
                    </h1>

                    <p class="text-lg md:text-xl text-gray-600 max-w-2xl text-center mb-10">
                        Eco Saver ระบบสะสมคะแนนสำหรับผู้รักษ์โลก ส่งกิจกรรมเพื่อรับคะแนน แข่งขันกับเพื่อนๆ 
                        และสร้างผลกระทบเชิงบวกให้กับโลกของเรา
                    </p>

                    <div class="flex flex-col sm:flex-row gap-4">
                        <button onclick="openRegisterModal()" class="bg-green-600 text-white px-8 py-4 rounded-lg font-bold text-lg hover:bg-green-700 transition shadow-lg shadow-green-600/30 flex items-center justify-center gap-2">
                            <i class="fas fa-leaf"></i> เริ่มต้นรักษ์โลกเลย!
                        </button>
                        <!-- <a href="register.php" 
                           class="bg-green-600 text-white px-8 py-4 rounded-lg font-bold text-lg hover:bg-green-700 transition shadow-lg shadow-green-600/30 flex items-center justify-center gap-2">
                            <i class="fas fa-leaf"></i> เริ่มต้นรักษ์โลกเลย!
                        </a> -->
                        <a href="leaderboard.php" 
                           class="px-8 py-4 rounded-lg font-semibold text-lg text-gray-700 hover:bg-gray-50 transition border border-gray-300 flex items-center justify-center gap-2">
                            <i class="fas fa-trophy"></i> ดู Leaderboard
                        </a>
                    </div>
                </div>
            <?php else: ?>
                   <div class="relative z-10">
        
        <?php // **************************************************** ?>
        <?php // --- 1. ส่วนสำหรับผู้ใช้ที่ Login เข้ามาแล้ว (DASHBOARD) --- ?>
        <?php // **************************************************** ?>
            
            <main class="container mx-auto p-8 pt-16">
                <h1 class="text-4xl font-extrabold text-gray-900 mb-2"><i class="fas fa-hand-spock mr-3 text-green-600"></i> ยินดีต้อนรับ, <?php echo htmlspecialchars($fullName); ?>!</h1>
                <p class="text-xl text-gray-500 mb-8">นี่คือภาพรวมความสำเร็จด้านสิ่งแวดล้อมของคุณ</p>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-10">
                    
                    <div class="bg-gradient-to-r from-green-500 to-green-600 p-6 rounded-xl shadow-2xl text-white transform hover:scale-[1.02] transition duration-300">
                        <p class="text-sm font-semibold opacity-80">คะแนนสะสมปัจจุบันของคุณ</p>
                        <p class="text-6xl font-extrabold mt-2"><?php echo number_format($userPoints); ?></p>
                        <div class="mt-4 pt-3 border-t border-green-400/50">
                            <a href="reward.php" class="inline-flex items-center text-sm font-bold bg-white/20 px-3 py-1 rounded-full hover:bg-white/30 transition">
                                <i class="fas fa-gift mr-2"></i> ไปแลกของรางวัล
                            </a>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                        <p class="text-sm font-semibold text-gray-500">อันดับความสำเร็จ (Leaderboard)</p>
                        <p class="text-4xl font-extrabold text-gray-900 mt-1">
                            #<?php echo number_format($userRank); ?> 
                            <span class="text-xl text-gray-500 font-medium">จากผู้ใช้ทั้งหมด</span>
                        </p>
                        <div class="mt-3 text-sm text-gray-600">
                            <i class="fas fa-crown text-yellow-500 mr-1"></i> รักษาอันดับของคุณไว้! 
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                        <?php if ($nextReward): ?>
                            <p class="text-sm font-semibold text-gray-500">เป้าหมายรางวัลถัดไป</p>
                            <h3 class="text-2xl font-bold text-blue-600 mt-1"><?php echo htmlspecialchars($nextReward['name']); ?></h3>
                            <p class="text-sm text-gray-600 mt-1">ใช้: <span class="font-bold text-red-600"><?php echo number_format($nextReward['point_cost']); ?></span> คะแนน</p>
                            
                            <?php 
                                $required = $nextReward['point_cost'] - $userPoints;
                                $progressPercent = ($userPoints / $nextReward['point_cost']) * 100;
                                $progressPercent = min(100, $progressPercent); // ไม่ให้เกิน 100%
                            ?>
                            
                            <div class="mt-4">
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <div class="bg-green-600 h-2.5 rounded-full" style="width: <?php echo $progressPercent; ?>%"></div>
                                </div>
                                <p class="text-xs text-gray-500 mt-1">
                                    เหลืออีก: <span class="font-bold text-red-600"><?php echo number_format($required); ?></span> คะแนน
                                </p>
                            </div>
                        <?php else: ?>
                            <p class="text-sm font-semibold text-gray-500">เป้าหมายรางวัล</p>
                            <p class="text-xl font-bold text-gray-900 mt-1">คุณแลกรางวัลได้ทุกรายการแล้ว!</p>
                            <a href="reward.php" class="mt-3 inline-block text-sm text-green-600 hover:text-green-700 font-semibold">ดูรายการรางวัลทั้งหมด <i class="fas fa-arrow-right ml-1"></i></a>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="bg-white p-8 rounded-xl shadow-xl border border-gray-200">
                    <h2 class="text-2xl font-bold text-gray-800 mb-5"><i class="fas fa-leaf mr-2 text-green-600"></i> บันทึกความดีต่อโลกของคุณ</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        
                        <div class="border-l-4 border-blue-500 p-4 bg-blue-50 rounded-lg">
                            <p class="text-sm text-blue-600 font-semibold">ส่งกิจกรรมรวม</p>
                            <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($totalSubmittedCount); ?> ครั้ง</p>
                            <p class="text-xs text-gray-500 mt-1">จำนวนการส่งกิจกรรมของคุณ</p>
                        </div>

                        <div class="border-l-4 border-green-500 p-4 bg-green-50 rounded-lg">
                            <p class="text-sm text-green-600 font-semibold">กิจกรรมที่อนุมัติ</p>
                            <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($totalApprovedCount); ?> ครั้ง</p>
                            <p class="text-xs text-gray-500 mt-1">จำนวนกิจกรรมที่คุณได้คะแนน</p>
                        </div>

                        <div class="border-l-4 border-yellow-500 p-4 bg-yellow-50 rounded-lg">
                            <p class="text-sm text-yellow-600 font-semibold">กิจกรรมรออนุมัติ</p>
                            <?php $pendingCount = $totalSubmittedCount - $totalApprovedCount; ?>
                            <p class="text-3xl font-extrabold text-gray-900 mt-1"><?php echo number_format($pendingCount); ?> ครั้ง</p>
                            <p class="text-xs text-gray-500 mt-1">อดใจรอ Admin ตรวจสอบหน่อยนะ</p>
                        </div>
                    </div>
                    <br>
                    <h1 class="text-3xl font-bold text-gray-800 mb-6">SUBMIT ACTIVITY</h1>
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 h-fit">
                        <h2 class="text-xl font-bold text-green-900 mb-4 border-b pb-2"><i class="fas fa-paper-plane mr-2"></i> ส่งกิจกรรมใหม่</h2>
                        
                        <form action="submit_activity.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                            <div>
                                <label class="block text-sm text-gray-600">เลือกหมวดหมู่</label>
                                <select name="type_id" required class="w-full mt-1 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                                    <?php 
                                    $stmt = $pdo->query("SELECT * FROM activity_types");
                                    while($row = $stmt->fetch()) echo "<option value='{$row['id']}'>{$row['type_name']} (+{$row['point_value']} คะแนน)</option>";
                                    ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">รายละเอียด</label>
                                <textarea name="description" required placeholder="อธิบายสิ่งที่ทำ..." class="w-full mt-1 p-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm text-gray-600">รูปภาพหลักฐาน</label>
                                <input type="file" name="image" required accept="image/*" class="w-full mt-1 text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                            </div>
                            <button type="submit" class="w-full bg-green-500 text-white py-3 rounded-lg font-bold hover:bg-green-600 transition shadow-md shadow-green-500/30"><i class="fas fa-plus-circle mr-3"></i>ส่งข้อมูล</button>
                        </form>
                    </div>

                    <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                        <h2 class="text-xl font-bold text-green-900 mb-4 border-b pb-2"><i class="fas fa-history mr-2"></i> ประวัติกิจกรรมล่าสุด</h2>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-gray-50 text-gray-600 border-b"><tr><th class="p-3 rounded-l">วันที่</th><th class="p-3">กิจกรรม</th><th class="p-3">คะแนน</th><th class="p-3 rounded-r">สถานะ</th></tr></thead>
                                <tbody>
                                    <?php
                                    $stmt = $pdo->prepare("SELECT a.*, t.type_name, t.point_value FROM activities a JOIN activity_types t ON a.type_id = t.id WHERE a.user_id = ? ORDER BY a.submitted_at DESC LIMIT 10");
                                    $stmt->execute([$_SESSION['user_id']]);
                                    while($row = $stmt->fetch()):
                                        $statusClass = match($row['status']) { 'pending'=>'text-yellow-600 bg-yellow-50', 'approved'=>'text-green-600 bg-green-50', 'rejected'=>'text-red-600 bg-red-50' };
                                    ?>
                                    <tr class="border-b hover:bg-gray-50 transition">
                                        <td class="p-3"><?php echo date('d/m/Y', strtotime($row['submitted_at'])); ?></td>
                                        <td class="p-3 font-medium"><?php echo htmlspecialchars($row['type_name']); ?></td>
                                        <td class="p-3 text-green-700 font-bold"><?php echo $row['status'] == 'approved' ? '+'.$row['point_value'] : '0'; ?></td>
                                        <td class="p-3"><span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $statusClass; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                    <!-- <div class="mt-8 text-center">
                        <a href="submit_activity.php" class="inline-flex items-center text-xl bg-green-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-green-700 transition shadow-lg">
                            <i class="fas fa-plus-circle mr-3"></i> ส่งกิจกรรมใหม่เพื่อรับคะแนน
                        </a>
                    </div> -->

                </div>
                            
      <!-- <?php if (empty($latestAnnouncement)): ?>
            <div class="max-w-4xl mx-auto text-center p-10 bg-gray-50 rounded-xl shadow-lg mt-10">
                <p class="text-xl text-gray-500 font-semibold"><i class="fas fa-info-circle mr-2"></i> ขณะนี้ยังไม่มีประกาศ</p>
            </div>
        <?php else: ?>
            <div class="max-w-4xl mx-auto space-y-8">
                Card -->
                 <br>
                <div class="flex flex-col md:flex-row bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-shadow duration-300 border border-gray-100">
                    
                    <!-- Image Side -->
                    <div class="md:w-1/3 relative h-64 md:h-auto">
                        <?php if (!empty($latestAnnouncement['image_path'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($latestAnnouncement['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($latestAnnouncement['title']); ?>" 
                                 class="w-full h-full object-cover absolute inset-0">
                        <?php else: ?>
                            <div class="w-full h-full bg-gray-200 flex items-center justify-center absolute inset-0">
                                <i class="fas fa-image text-gray-400 text-4xl"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Content Side -->
                    <div class="p-6 md:p-8 flex flex-col justify-between flex-grow md:w-2/3">
                        <div>
                            <div class="flex items-center space-x-3 mb-3">
                                <span class="text-sm text-green-600 font-semibold">
                                    <?php echo date('M d, Y', strtotime($latestAnnouncement['created_at'])); ?>
                                </span>
                                <span class="px-3 py-1 text-xs font-bold text-green-700 bg-green-100 rounded-full">
                                    News
                                </span>
                            </div>

                            <h2 class="text-2xl font-bold text-gray-900 mb-3 leading-tight">
                                <?php echo htmlspecialchars($latestAnnouncement['title']); ?>
                            </h2>

                            <div class="text-gray-600 mb-6 line-clamp-3">
                                <?php echo htmlspecialchars($latestAnnouncement['content']); ?>
                            </div>
                        </div>

                        <div class="flex items-center pt-4 border-t border-gray-100">
                            <div class="w-10 h-10 rounded-full bg-gray-300 overflow-hidden mr-3">
                                <img src="https://ui-avatars.com/api/?name=Admin&background=10B981&color=fff" alt="Admin" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <p class="text-sm font-bold text-gray-900">Admin Team</p>
                                <p class="text-xs text-gray-500">Co-Founder / CTO</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

            </main>
        
            <?php endif; ?>
        </div>

    </div>
    <div id="loginModal" class="fixed inset-0 bg-gray-900 bg-opacity-70 hidden z-[100] transition-opacity duration-300 ease-out">
    
    <div class="flex justify-center items-center min-h-screen">
        <div class="bg-white p-8 rounded-xl shadow-2xl max-w-sm w-full mx-4 relative transform transition-all duration-300 ease-out scale-100 opacity-100">
            
            <button onclick="document.getElementById('loginModal').classList.add('hidden');" 
                    class="absolute top-4 right-4 text-gray-400 hover:text-gray-700 transition">
                <i class="fas fa-times text-xl"></i>
            </button>
            
            <h2 class="text-2xl font-bold text-gray-900 mb-6 pb-2 text-center">เข้าสู่ระบบ</h2>
            
            <form action="auth_login.php" method="POST" class="space-y-4"> 
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                </div>
                
                <button type="submit" 
                        class="w-full bg-green-700 text-white py-3 mt-4 rounded-lg font-bold hover:bg-green-800 transition shadow-md shadow-green-500/30">
                    เข้าสู่ระบบ
                </button>
            </form>
            
            <p class="text-center text-sm text-gray-500 mt-4 pt-4 border-t">
                ยังไม่มีบัญชี? <a href="register.php" class="text-green-700 hover:underline font-medium">สมัครสมาชิก</a>
            </p>

        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. ตรวจสอบว่ามีข้อความสำเร็จ (Success) ใน Session หรือไม่
    <?php if (isset($_SESSION['success'])): ?>
        const successMessage = "<?php echo $_SESSION['success']; ?>";
        
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: successMessage,
            toast: true, // ทำให้เป็น Toast Notification
            position: 'top-end', // ตำแหน่งบนขวา
            showConfirmButton: false,
            timer: 3000, // แสดง 3 วินาที
            timerProgressBar: true,
        });

        // 2. ลบ Session ออกทันทีหลังจากแสดง
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    // **เพิ่ม Logic สำหรับ Error Message (ถ้ามี) **
    <?php if (isset($_SESSION['error'])): ?>
        // หากมีการ Redirect กลับมาพร้อม Error (เช่น Login ไม่สำเร็จ)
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