<?php require 'db.php';
require 'login_modal.php';
require 'register_modal.php';
$stmt = $pdo->query("SELECT id, username, firstname, lastname, points FROM users WHERE role = 'user' ORDER BY points DESC, created_at ASC");
$users = $stmt->fetchAll();

$current_user_id = $_SESSION['user_id'] ?? null;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <title>Leaderboard</title>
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
});
</script>
</head>
<body class="bg-white font-sans text-gray-800 relative min-h-screen pt-20">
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
    <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>
    
    <div class="relative z-10"> 
        <?php require 'navbar.php'; ?>

        <div class="container mx-auto px-4 py-10">
            <h1 class="text-3xl font-bold text-gray-800 mb-8 flex items-center gap-3">
                <i class="fas fa-trophy text-green-700"></i> Leaderboard
            </h1>

            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-green-700 text-white shadow-md rounded-t-lg">
                            <tr>
                                <th scope="col" class="p-4 rounded-tl-xl text-center">อันดับ</th>
                                <th scope="col" class="p-4">ชื่อผู้ใช้งาน</th>
                                <th scope="col" class="p-4 hidden md:table-cell">ชื่อ</th>
                                <th scope="col" class="p-4 hidden md:table-cell">นามสกุล</th>
                                <th scope="col" class="p-4 text-center rounded-tr-xl">คะแนน</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr class="border-b"><td colspan="4" class="p-4 text-center text-gray-500">ยังไม่มีผู้เข้าร่วมโครงการ</td></tr>
                            <?php else: ?>
                                <?php foreach ($users as $index => $user): 
                                    $rank = $index + 1;
                                    $is_current_user = $user['id'] == $current_user_id;
                                    
                                    // กำหนดสไตล์สำหรับ 3 อันดับแรก
                                    $rank_style = '';
                                    $rank_icon = $rank;
                                    if ($rank === 1) {
                                        $rank_style = 'bg-yellow-100/50 text-yellow-700 font-extrabold shadow-inner';
                                        $rank_icon = '<i class="fas fa-medal text-xl"></i>';
                                    } elseif ($rank === 2) {
                                        $rank_style = 'bg-gray-100/50 text-gray-600 font-bold';
                                        $rank_icon = '<i class="fas fa-medal text-lg"></i>';
                                    } elseif ($rank === 3) {
                                        $rank_style = 'bg-amber-50/50 text-amber-600 font-semibold';
                                        $rank_icon = '<i class="fas fa-medal text-md"></i>';
                                    }

                                    // สไตล์สำหรับผู้ใช้ปัจจุบัน
                                    if ($is_current_user) {
                                        $row_style = 'bg-green-50 border-2 border-green-500 font-bold';
                                    } else {
                                        $row_style = 'border-b hover:bg-gray-50 transition';
                                    }
                                ?>
                                <tr class="<?php echo $row_style; ?>">
                                    <td class="p-4 text-center text-lg <?php echo $rank_style; ?>">
                                        <?php echo $rank_icon; ?>
                                    </td>
                                    <td class="p-4 text-gray-900">
                                        <?php echo htmlspecialchars($user['username']); ?> 
                                        <?php if ($is_current_user): ?>
                                            <span class="ml-2 text-xs bg-green-200 text-green-800 px-2 py-0.5 rounded-full">คุณ</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-gray-600 hidden md:table-cell">
                                        <?php echo htmlspecialchars($user['firstname']); ?>
                                    </td>
                                    <td class="p-4 text-gray-600 hidden md:table-cell">
                                        <?php echo htmlspecialchars($user['lastname']); ?>
                                    </td>
                                    <td class="p-4 text-center text-xl text-green-700 font-extrabold">
                                        <?php echo number_format($user['points']); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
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