<?php 
require '../db.php';

// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Logic การบันทึกข้อมูล
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $password = $_POST['password'];
    $user_id = $_SESSION['user_id'];

    try {
        if (!empty($password)) {
            // กรณีเปลี่ยนรหัสผ่านด้วย
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ?, password = ? WHERE id = ?");
            $stmt->execute([$firstname, $lastname, $hashed_password, $user_id]);
        } else {
            // กรณีเปลี่ยนแค่ชื่อ
            $stmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ? WHERE id = ?");
            $stmt->execute([$firstname, $lastname, $user_id]);
        }
        
        // อัพเดท Session ชื่อใหม่ทันที
        $_SESSION['firstname'] = $firstname;
        $_SESSION['lastname'] = $lastname;
        $success_msg = "บันทึกข้อมูลส่วนตัวเรียบร้อยแล้ว";

    } catch (PDOException $e) {
        $error_msg = "เกิดข้อผิดพลาด: " . $e->getMessage();
    }
}

// ดึงข้อมูลล่าสุดของ Admin
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - ข้อมูลส่วนตัว</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans">

    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <div class="max-w-4xl mx-auto">
            
            <h1 class="text-3xl font-bold text-white mb-8">
                <i class="fas fa-user-cog text-blue-400"></i> EDIT PROFILE
            </h1>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                
                <div class="bg-gray-700 p-6 rounded-xl shadow-sm border border-gray-700 text-center h-fit">
                    <div class="w-24 h-24 bg-green-100 text-green-700 rounded-full flex items-center justify-center mx-auto text-4xl mb-4">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h2 class="text-xl font-bold text-white"><?php echo htmlspecialchars($admin['username']); ?></h2>
                    <p class="text-green-400 font-semibold mb-4">Administrator</p>
                    <p class="text-xs text-gray-400">วันที่สมัคร: <?php echo date('d/m/Y', strtotime($admin['created_at'])); ?></p>
                </div>

                <div class="md:col-span-2 bg-gray-700 p-8 rounded-xl shadow-sm border border-gray-700">
                    
                    <?php if(isset($success_msg)): ?>
                        <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-6 border border-green-200 flex items-center gap-2">
                            <i class="fas fa-check-circle"></i> <?php echo $success_msg; ?>
                        </div>
                    <?php endif; ?>

                    <?php if(isset($error_msg)): ?>
                        <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-6 border border-red-200">
                            <?php echo $error_msg; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อผู้ใช้งาน (Username)</label>
                            <input type="text" value="<?php echo htmlspecialchars($admin['username']); ?>" disabled 
                                   class="w-full px-4 py-3 bg-gray-700 border rounded-lg text-gray-white cursor-not-allowed">
                            <p class="text-xs text-red-400 mt-1">*ไม่สามารถเปลี่ยนชื่อผู้ใช้งานได้</p>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อ</label>
                            <input type="text" name="firstname" value="<?php echo htmlspecialchars($admin['firstname']); ?>" required 
                                   class="w-full p-3 rounded-lg bg-gray-600 border border-gray-600 text-white focus:ring-green-500 outline-none">
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-400 mb-1">นามสกุล</label>
                            <input type="text" name="lastname" value="<?php echo htmlspecialchars($admin['lastname']); ?>" required 
                                   class="w-full p-3 rounded-lg bg-gray-600 border border-gray-600 text-white focus:ring-green-500 outline-none">
                        </div>

                        <div class="border-t pt-4 mt-2">
                            <label class="block text-sm font-medium text-gray-400 mb-1">เปลี่ยนรหัสผ่านใหม่</label>
                            <input type="password" name="password" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยน" 
                                   class="w-full p-3 rounded-lg bg-gray-600 border border-gray-600 text-white focus:ring-green-500 outline-none">
                            <p class="text-xs text-gray-400 mt-1">ใส่รหัสผ่านใหม่เฉพาะเมื่อต้องการเปลี่ยนเท่านั้น</p>
                        </div>

                        <div class="pt-4 flex justify-end">
                            <button type="submit" class="bg-green-800 text-white px-6 py-3 rounded-lg font-bold hover:bg-green-900 transition shadow-lg flex items-center gap-2">
                                <i class="fas fa-save"></i> บันทึกการเปลี่ยนแปลง
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</body>
</html>