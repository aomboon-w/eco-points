<?php 
// ไม่ต้อง require db.php ในไฟล์นี้ เพราะมันจะถูก require ในหน้าหลักอยู่แล้ว 
// และป้องกันการเกิด error ในกรณีที่มันถูกเรียกซ้ำ

// ตรวจสอบว่าผู้ใช้ Login อยู่หรือไม่ ถ้า Login แล้วไม่ต้องแสดง Modal
if (isset($_SESSION['user_id'])) {
    return; // หยุดการทำงานถ้าผู้ใช้ Login แล้ว
}
?>

<div id="registerModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center transition-opacity p-4">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-md transform transition-all scale-100">
        <h2 class="text-2xl font-bold text-gray-800 mb-6 text-center">สมัครสมาชิกใหม่</h2>
        
        <form action="register_db.php" method="POST" class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="reg_firstname" class="block text-sm font-medium text-gray-700">ชื่อจริง (First Name)</label>
                    <input type="text" id="reg_firstname" name="firstname" required
                           class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                </div>
                <div>
                    <label for="reg_lastname" class="block text-sm font-medium text-gray-700">นามสกุล (Last Name)</label>
                    <input type="text" id="reg_lastname" name="lastname" required
                           class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
                </div>
            </div>

            <div>
                <label for="reg_username" class="block text-sm font-medium text-gray-700">ชื่อผู้ใช้ (Username)</label>
                <input type="text" id="reg_username" name="username" required
                       class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
            </div>

            <div>
                <label for="reg_password" class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                <input type="password" id="reg_password" name="password" required
                       class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
            </div>

            <button type="submit" class="w-full bg-green-600 text-white p-3 rounded-lg font-bold hover:bg-green-700 transition mt-6">
                <i class="fas fa-user-plus mr-1"></i> สมัครสมาชิก
            </button>
        </form>
        
        <p class="text-center mt-4 text-sm text-gray-600">
            มีบัญชีแล้ว? 
            <button onclick="closeRegisterModal(); openLoginModal();" class="text-green-700 hover:underline font-medium">
                เข้าสู่ระบบ
            </button>
        </p>

        <button onclick="closeRegisterModal()" class="absolute top-3 right-3 text-gray-500 hover:text-gray-800">
             <i class="fas fa-times text-xl"></i>
        </button>
    </div>
</div>

<script>
    function openRegisterModal() {
        document.getElementById('registerModal').classList.remove('hidden');
    }

    function closeRegisterModal() {
        document.getElementById('registerModal').classList.add('hidden');
    }

    // เพิ่มฟังก์ชันสำหรับปิดเมื่อคลิกภายนอก (Optional)
    // document.getElementById('registerModal').addEventListener('click', function(e) {
    //     if (e.target === this) {
    //         closeRegisterModal();
    //     }
    // });
</script>