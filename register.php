<?php require 'db.php'; 
require 'navbar.php';?>
<!DOCTYPE html>
<html lang="th">
<head>
    <title>Register</title>
    <script src="https://cdn.tailwindcss.com"></script>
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
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

<body class="bg-white h-screen flex items-center justify-center font-sans">
        <div class="bg-blur-effect">
        <div class="w-[700px] h-[700px] absolute top-[-300px] left-1/2 transform -translate-x-1/2"></div>
        <div class="w-[450px] h-[450px] absolute top-0 right-[-150px]"></div>
    </div>
    <div class="bg-white p-8 rounded-xl shadow-lg w-96 border border-green-100 relative z-10">
        <h2 class="text-2xl font-bold text-center text-green-900 mb-6">สมัครสมาชิก</h2>
        <?php if(isset($_SESSION['error'])): ?>
            <div class="text-red-500 text-sm text-center mb-4"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <form action="register_db.php" method="POST" class="space-y-4">
            <input type="text" name="firstname" placeholder="ชื่อ" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <input type="text" name="lastname" placeholder="นามสกุล" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <input type="text" name="username" placeholder="Username" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <input type="password" name="password" placeholder="Password" required class="w-full p-2 border rounded focus:ring-2 focus:ring-green-500 outline-none">
            <button type="submit" class="w-full bg-green-600 text-white py-2 rounded font-bold hover:bg-green-700 transition">สมัครสมาชิก</button>
        </form>
        <p class="text-center mt-4 text-sm"><a href="login.php" class="text-green-600 hover:underline">มีบัญชีแล้ว? เข้าสู่ระบบ</a></p>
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