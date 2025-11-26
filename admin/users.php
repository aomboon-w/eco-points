<?php 
session_start(); // เริ่มต้น Session เพื่อใช้แจ้งเตือน
require '../db.php';

// เช็คสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// --- Logic การทำงาน (Backend) ---

// 1. ลบสมาชิก
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    
    // ป้องกันไม่ให้ลบตัวเอง
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้";
    } else {
        try {
            // ลบกิจกรรมของ User นี้ก่อน
            $pdo->prepare("DELETE FROM activities WHERE user_id = ?")->execute([$id]);
            // ลบ User
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
            
            $_SESSION['success'] = "ลบสมาชิกเรียบร้อยแล้ว";
        } catch (Exception $e) {
            $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
    header("Location: users.php");
    exit();
}

// 2. เปลี่ยน Role (User <-> Admin)
if (isset($_GET['toggle_role'])) {
    $id = $_GET['toggle_role'];
    $current_role = $_GET['role'];
    $new_role = ($current_role == 'admin') ? 'user' : 'admin';
    
    // ป้องกันการเปลี่ยน Role ตัวเอง
    if ($id == $_SESSION['user_id']) {
        $_SESSION['error'] = "ไม่สามารถเปลี่ยนสิทธิ์บัญชีที่กำลังใช้งานอยู่ได้";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
            $stmt->execute([$new_role, $id]);
            
            $_SESSION['success'] = "เปลี่ยนสิทธิ์ผู้ใช้สำเร็จ!";
        } catch (Exception $e) {
            $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
    header("Location: users.php");
    exit();
}

// 3. แก้ไขข้อมูลสมาชิกและคะแนน (EDIT) **(ปรับปรุงส่วนนี้)**
if (isset($_POST['action']) && $_POST['action'] === 'edit_user') {
    $id = (int)$_POST['id'];
    $username = trim($_POST['username']);
    $firstname = trim($_POST['firstname']);
    $lastname = trim($_POST['lastname']);
    $points = (int)$_POST['points']; // **รับค่าคะแนนที่แก้ไข**
    
    try {
        if (empty($username) || empty($firstname) || empty($lastname)) {
            throw new Exception("กรุณากรอกข้อมูลให้ครบถ้วน");
        }
        
        // ตรวจสอบ Username ซ้ำ (ยกเว้น Username ของตัวเอง)
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
        $checkStmt->execute([$username, $id]);
        if ($checkStmt->fetchColumn() > 0) {
            throw new Exception("ชื่อผู้ใช้ (Username) นี้มีคนใช้แล้ว");
        }

        // **อัปเดตข้อมูลรวมถึงคะแนน**
        $stmt = $pdo->prepare("UPDATE users SET username = ?, firstname = ?, lastname = ?, points = ? WHERE id = ?");
        $stmt->execute([$username, $firstname, $lastname, $points, $id]);
        
        $_SESSION['success'] = "แก้ไขข้อมูลสมาชิกและคะแนน ID #{$id} สำเร็จ";

        // หาก Admin แก้ไข username หรือชื่อตัวเอง ต้องอัปเดต Session ด้วย
        if ($id == $_SESSION['user_id']) {
             $_SESSION['username'] = $username;
        }

    } catch (Exception $e) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการแก้ไข: " . $e->getMessage();
    }
    header("Location: users.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - จัดการสมาชิก</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans">

    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-white"><i class="fas fa-users mr-3 text-green-400"></i>USER MANAGEMENT</h1>
            <span class="bg-green-100 text-green-800 py-1 px-3 rounded-full text-sm">
                ทั้งหมด: <?php echo $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(); ?> คน
            </span>
        </div>

        <?php if (isset($_SESSION['success'])): ?>
            <script>
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ!',
                    text: '<?php echo $_SESSION['success']; ?>',
                    showConfirmButton: false,
                    timer: 1500
                });
            </script>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <script>
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาด',
                    text: '<?php echo $_SESSION['error']; ?>'
                });
            </script>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-gray-700 text-gray-400 uppercase rounded-xl">
                    <tr>
                        <th class="p-4 font-semibold">ID</th>
                        <th class="p-4 font-semibold">ชื่อผู้ใช้</th>
                        <th class="p-4 font-semibold">ชื่อ</th>
                        <th class="p-4 font-semibold">นามสกุล</th>
                        <th class="p-4 font-semibold">คะแนน</th>
                        <th class="p-4 font-semibold">สิทธิ์ (Role)</th>
                        <th class="p-4 font-semibold text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-600">
                    <?php
                    $stmt = $pdo->query("SELECT * FROM users ORDER BY id ASC");
                    while ($row = $stmt->fetch()):
                        $is_me = ($row['id'] == $_SESSION['user_id']);
                        $role_color = ($row['role'] == 'admin') ? 'bg-purple-900 text-purple-200' : 'bg-gray-700 text-gray-300';
                    ?>
                    <tr class="hover:bg-gray-700 transition border-gray-700">
                        <td class="p-4 text-gray-500">#<?php echo $row['id']; ?></td>
                        <td class="p-4 font-medium text-white"><?php echo htmlspecialchars($row['username']); ?></td>
                        <td class="p-4 text-white"><?php echo htmlspecialchars($row['firstname']); ?></td>
                        <td class="p-4 text-white"><?php echo htmlspecialchars($row['lastname']); ?></td>
                        <td class="p-4 font-bold text-green-400"><?php echo number_format($row['points']); ?></td>
                        <td class="p-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $role_color; ?>">
                                <?php echo strtoupper($row['role']); ?>
                            </span>
                        </td>
                        <td class="p-4 text-center">
                            <button onclick="openEditModal(
                                <?php echo $row['id']; ?>, 
                                '<?php echo htmlspecialchars($row['username'], ENT_QUOTES); ?>', 
                                '<?php echo htmlspecialchars($row['firstname'], ENT_QUOTES); ?>', 
                                '<?php echo htmlspecialchars($row['lastname'], ENT_QUOTES); ?>',
                                <?php echo $row['points']; ?> // **ส่งค่า points ไปด้วย**
                            )"
                                    class="text-yellow-400 hover:text-yellow-300 mr-3 transition" title="แก้ไขข้อมูล/คะแนน">
                                <i class="fas fa-edit"></i>
                            </button>
                            
                            <?php if (!$is_me): ?>
                                <button onclick="confirmToggleRole(<?php echo $row['id']; ?>, '<?php echo $row['role']; ?>', '<?php echo htmlspecialchars($row['username']); ?>')" 
                                   class="text-blue-400 hover:text-blue-300 mr-3 transition" title="สลับสิทธิ์ Admin/User">
                                    <i class="fas fa-user-shield"></i>
                                </button>
                                
                                <button onclick="confirmDelete(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['username']); ?>')" 
                                   class="text-red-400 hover:text-red-300 transition" title="ลบสมาชิก">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            <?php else: ?>
                                <span class="text-xs text-gray-500">(บัญชีคุณ)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
    
    <div id="editUserModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center transition-opacity">
        <div class="bg-gray-800 p-6 rounded-xl shadow-2xl border border-gray-600 w-full max-w-lg transform transition-all scale-100">
            <h2 class="text-xl font-bold text-white mb-4"><i class="fas fa-user-edit mr-2 text-yellow-400"></i> แก้ไขข้อมูลสมาชิกและคะแนน</h2>
            
            <form action="users.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit_user">
                <input type="hidden" name="id" id="edit_user_id">

                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">คะแนนรวม (Points)</label>
                    <input type="number" name="points" id="edit_points" required min="0"
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อผู้ใช้ (Username)</label>
                    <input type="text" name="username" id="edit_username" required
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อจริง (First Name)</label>
                        <input type="text" name="firstname" id="edit_firstname" required
                               class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">นามสกุล (Last Name)</label>
                        <input type="text" name="lastname" id="edit_lastname" required
                               class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                    </div>
                </div>
                
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded-lg">ยกเลิก</button>
                    <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg font-bold">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // ฟังก์ชันเปิด Modal แก้ไข **(ปรับปรุงฟังก์ชันนี้)**
        function openEditModal(id, username, firstname, lastname, points) { // **รับ points มาเพิ่ม**
            document.getElementById('edit_user_id').value = id;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_firstname').value = firstname;
            document.getElementById('edit_lastname').value = lastname;
            document.getElementById('edit_points').value = points; // **ใส่ค่าคะแนนลงใน input**
            
            // แสดง Modal
            document.getElementById('editUserModal').classList.remove('hidden');
        }

        // ฟังก์ชันปิด Modal
        function closeEditModal() {
            document.getElementById('editUserModal').classList.add('hidden');
        }

        // ฟังก์ชันยืนยันการเปลี่ยน Role (โค้ดเดิม)
        function confirmToggleRole(id, currentRole, username) {
            const newRole = (currentRole === 'admin') ? 'USER' : 'ADMIN';
            
            Swal.fire({
                title: 'เปลี่ยนสิทธิ์ผู้ใช้?',
                html: `คุณต้องการเปลี่ยนสิทธิ์ของ <b>${username}</b> <br>จาก ${currentRole.toUpperCase()} เป็น <b class="text-blue-500">${newRole}</b> ใช่หรือไม่?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3B82F6', 
                cancelButtonColor: '#6B7280', 
                confirmButtonText: 'ใช่, เปลี่ยนเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `users.php?toggle_role=${id}&role=${currentRole}`;
                }
            })
        }

        // ฟังก์ชันยืนยันการลบ (โค้ดเดิม)
        function confirmDelete(id, username) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                html: `คุณต้องการลบบัญชี <b>${username}</b> ใช่หรือไม่?<br><span class="text-sm text-red-400">ประวัติกิจกรรมทั้งหมดของคนนี้จะถูกลบด้วย</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444', 
                cancelButtonColor: '#6B7280', 
                confirmButtonText: 'ใช่, ลบเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `users.php?delete=${id}`;
                }
            })
        }
    </script>
</body>
</html>