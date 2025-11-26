<div id="loginModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center transition-opacity">
    <div class="bg-white p-8 rounded-xl shadow-2xl w-full max-w-sm transform transition-all scale-100">
        <h2 class="text-2xl font-bold text-gray-800 mb-4 text-center">เข้าสู่ระบบ</h2>
        <form action="auth_login.php" method="POST" class="space-y-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700">ชื่อผู้ใช้ (Username)</label>
                <input type="text" id="username" name="username" required
                       class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                <input type="password" id="password" name="password" required
                       class="w-full p-3 border border-gray-300 rounded-lg focus:ring-green-500 focus:border-green-500">
            </div>
            <button type="submit" class="w-full bg-green-600 text-white p-3 rounded-lg font-bold hover:bg-green-700 transition">เข้าสู่ระบบ</button>
        </form>
        <p class="text-center mt-4 text-sm">
            ยังไม่มีบัญชี? <a href="register.php" class="text-green-700 hover:underline font-medium">สมัครสมาชิก</a>
        </p>
        <button onclick="closeLoginModal()" class="absolute top-3 right-3 text-gray-500 hover:text-gray-800">
             <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<script>
    function openLoginModal() {
        document.getElementById('loginModal').classList.remove('hidden');
    }

    function closeLoginModal() {
        document.getElementById('loginModal').classList.add('hidden');
    }
</script>