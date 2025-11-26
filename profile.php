<?php 
require 'db.php';
// เช็คว่า Login หรือยัง
if(!isset($_SESSION['user_id'])) { header("location: login.php"); exit(); }

// ดึงข้อมูลล่าสุด
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// อัปเดตข้อมูลเมื่อกด Submit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $new_password = $_POST['password'];
    
    if(!empty($new_password)) {
        // กรณีเปลี่ยนรหัสผ่าน
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $upStmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ?, password = ? WHERE id = ?");
        $upStmt->execute([$firstname, $lastname, $hash, $_SESSION['user_id']]);
    } else {
        // กรณีเปลี่ยนแค่ชื่อ
        $upStmt = $pdo->prepare("UPDATE users SET firstname = ?, lastname = ? WHERE id = ?");
        $upStmt->execute([$firstname, $lastname, $_SESSION['user_id']]);
    }
    $_SESSION['success'] = "บันทึกข้อมูลเรียบร้อยแล้ว";
    header("location: profile.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Profile</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
</head>
<body class="bg-gray-50 font-sans text-gray-800">

    <?php require 'navbar.php'; ?>
            <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>
    <div class="container mx-auto px-4 py-10 relative z-10">
        <br><br>
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Edit Profile</h1>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="bg-white p-6 rounded-xl shadow-lg border border-gray-200 text-center h-fit">
                <div class="w-24 h-24 bg-green-100 text-green-700 rounded-full flex items-center justify-center mx-auto text-4xl mb-4">
                    <i class="fas fa-user"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-800 mb-1"><?php echo htmlspecialchars($user['username']); ?></h2>
                <p class="text-sm text-gray-500 mb-4">สถานะ: สมาชิก</p>
                <div class="bg-green-700 text-white p-3 rounded-lg">
                    <p class="text-xl font-bold"><?php echo number_format($user['points']); ?></p>
                    <p class="text-xs">คะแนนสะสมทั้งหมด</p>
                </div>
            </div>

            <div class="lg:col-span-2 bg-white p-8 rounded-xl shadow-lg border border-gray-200">
                <h2 class="text-xl font-bold text-green-900 mb-6 border-b pb-2">จัดการข้อมูลบัญชี</h2>
                
                <?php if(isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 text-green-700 p-3 rounded-lg mb-6 text-center border border-green-200">
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อผู้ใช้งาน (Username)</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" disabled class="w-full px-4 py-3 bg-gray-100 border rounded-lg text-gray-500 cursor-not-allowed">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">ชื่อ</label>
                        <input type="text" name="firstname" value="<?php echo htmlspecialchars($user['firstname']); ?>" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">นามสกุล</label>
                        <input type="text" name="lastname" value="<?php echo htmlspecialchars($user['lastname']); ?>" required class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
                    </div>

                    <div class="border-t pt-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">เปลี่ยนรหัสผ่านใหม่</label>
                        <input type="password" name="password" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยน" class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-green-500 outline-none">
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
<?php require 'navbar_script.php'; // **ใส่ JavaScript ที่นี่ (ก่อนปิด body)** ?>
</body>
</html>