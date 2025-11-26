<?php
session_start();
require 'db.php';
require 'navbar.php'; // สมมติว่ามี navbar.php
$is_logged_in = isset($_SESSION['user_id']) && $_SESSION['role'] === 'user';

try {
    // ดึงรายการประกาศที่ Active ทั้งหมด
    $stmt = $pdo->query("SELECT * FROM announcements WHERE is_active = TRUE ORDER BY created_at DESC");
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    // Handle error if necessary
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูลประกาศ: " . $e->getMessage();
    $announcements = [];
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <title>ประกาศทั้งหมด | Eco Saver</title>
    <meta charset="UTF-8">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
</head>

<body class="bg-white min-h-screen relative">
    
    <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>
    <br><br><br>
    <!-- <?php require 'navbar.php'; // ถ้า navbar อยู่ในไฟล์แยก ?> -->

    <main class="container mx-auto p-4 md:p-8 pt-24 relative z-10"> 
        <div class="max-w-4xl mx-auto">
            <h1 class="text-4xl font-extrabold text-gray-800 mb-8 border-b-4 border-green-500 pb-2">
                <i class="fas fa-bullhorn text-green-600 mr-3"></i>ANNOUNCEMENTS
            </h1>
        </div>

        <?php if (empty($announcements)): ?>
            <div class="max-w-4xl mx-auto text-center p-10 bg-gray-50 rounded-xl shadow-lg mt-10">
                <p class="text-xl text-gray-500 font-semibold"><i class="fas fa-info-circle mr-2"></i> ขณะนี้ยังไม่มีประกาศ</p>
            </div>
        <?php else: ?>
            <div class="max-w-4xl mx-auto space-y-8">
                <?php foreach ($announcements as $announcement): ?>
                <!-- Card -->
                <div class="flex flex-col md:flex-row bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition-shadow duration-300 border border-gray-100">
                    
                    <!-- Image Side -->
                    <div class="md:w-1/3 relative h-64 md:h-auto">
                        <?php if (!empty($announcement['image_path'])): ?>
                            <img src="uploads/<?php echo htmlspecialchars($announcement['image_path']); ?>" 
                                 alt="<?php echo htmlspecialchars($announcement['title']); ?>" 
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
                                    <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                </span>
                                <span class="px-3 py-1 text-xs font-bold text-green-700 bg-green-100 rounded-full">
                                    News
                                </span>
                            </div>

                            <h2 class="text-2xl font-bold text-gray-900 mb-3 leading-tight">
                                <?php echo htmlspecialchars($announcement['title']); ?>
                            </h2>

                            <div class="text-gray-600 mb-6 line-clamp-3">
                                <?php echo htmlspecialchars($announcement['content']); ?>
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
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>
    
    <?php if (isset($_SESSION['error'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: '<?php echo $_SESSION['error']; ?>',
            toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true
        });
    </script>
    <?php unset($_SESSION['error']); endif; ?>
<?php require 'navbar_script.php'; // **ใส่ JavaScript ที่นี่ (ก่อนปิด body)** ?>
    </body>
</html>