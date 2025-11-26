<?php 
session_start();
require '../db.php'; 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') { header("Location: ../login.php"); exit(); }

// ดึงหมวดหมู่ทั้งหมด
$stmt = $pdo->query("SELECT * FROM activity_types ORDER BY point_value DESC");
$types = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - จัดการหมวดหมู่</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-tags mr-3 text-green-400"></i>ACTIVITY TYPES MANAGEMENT</h1>

        <?php // ส่วนแสดงผลแจ้งเตือน (SweetAlert2 จะทำงานถ้ามี Session) ?>
        <?php 
            if (isset($_SESSION['success'])) { echo "<script>Swal.fire({icon: 'success', title: 'สำเร็จ', text: '{$_SESSION['success']}', timer: 1500, showConfirmButton: false});</script>"; unset($_SESSION['success']); }
            if (isset($_SESSION['error'])) { echo "<script>Swal.fire({icon: 'error', title: 'เกิดข้อผิดพลาด', text: '{$_SESSION['error']}'});</script>"; unset($_SESSION['error']); }
        ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 lg:col-span-1 h-fit">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-plus-circle mr-2 text-green-400"></i> เพิ่มหมวดหมู่ใหม่</h2>
                
                <form action="process_type.php" method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="add"> <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อหมวดหมู่</label>
                        <input type="text" name="type_name" required placeholder="เช่น ปั่นจักรยาน, แยกขยะ"
                               class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-green-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-400 mb-1">คะแนนที่ได้รับ</label>
                        <input type="number" name="point_value" required min="1" placeholder="เช่น 50, 100"
                               class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-green-500 outline-none">
                    </div>
                    <button type="submit" class="w-full bg-green-600 text-white py-3 rounded-lg font-bold hover:bg-green-700 transition shadow-lg">
                        <i class="fas fa-plus"></i> เพิ่มหมวดหมู่
                    </button>
                </form>
            </div>
            
            <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 lg:col-span-2">
                <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-tags mr-2 text-green-400"></i> รายการหมวดหมู่ทั้งหมด</h2>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full text-left text-sm">
                        <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                            <tr>
                                <th class="p-3">#ID</th>
                                <th class="p-3">ชื่อหมวดหมู่</th>
                                <th class="p-3">คะแนน</th>
                                <th class="p-3">เครื่องมือ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($types as $row): ?>
                            <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                                <td class="p-3 font-medium"><?php echo $row['id']; ?></td>
                                <td class="p-3 text-white"><?php echo htmlspecialchars($row['type_name']); ?></td>
                                <td class="p-3 text-green-400 font-bold"><?php echo '+'.$row['point_value']; ?></td>
                                <td class="p-3 space-x-2">
                                    <button onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['type_name'], ENT_QUOTES); ?>', <?php echo $row['point_value']; ?>)" 
                                            class="bg-yellow-600 text-white hover:bg-yellow-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                        <i class="fas fa-edit"></i> แก้ไข
                                    </button>
                                    
                                    <button onclick="confirmDelete(<?php echo $row['id']; ?>)" 
                                            class="bg-red-600 text-white hover:bg-red-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

    <div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50 flex items-center justify-center transition-opacity">
        <div class="bg-gray-800 p-6 rounded-xl shadow-2xl border border-gray-600 w-full max-w-md transform transition-all scale-100">
            <h2 class="text-xl font-bold text-white mb-4"><i class="fas fa-edit mr-2 text-yellow-400"></i> แก้ไขหมวดหมู่</h2>
            
            <form action="process_type.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">ชื่อหมวดหมู่</label>
                    <input type="text" name="type_name" id="edit_name" required
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-400 mb-1">คะแนนที่ได้รับ</label>
                    <input type="number" name="point_value" id="edit_points" required min="1"
                           class="w-full p-3 rounded-lg bg-gray-700 border border-gray-600 text-white focus:ring-yellow-500 outline-none">
                </div>
                
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" onclick="closeEditModal()" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded-lg">ยกเลิก</button>
                    <button type="submit" class="bg-yellow-600 hover:bg-yellow-700 text-white px-4 py-2 rounded-lg font-bold">บันทึกการแก้ไข</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // ฟังก์ชันเปิด Modal แก้ไข
        function openEditModal(id, name, points) {
            // เอาค่าที่ส่งมาใส่ลงใน Input ของ Modal
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_name').value = name;
            document.getElementById('edit_points').value = points;
            
            // แสดง Modal
            document.getElementById('editModal').classList.remove('hidden');
        }

        // ฟังก์ชันปิด Modal
        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }

        // ฟังก์ชันยืนยันการลบด้วย SweetAlert2
        function confirmDelete(id) {
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "หากลบแล้วจะไม่สามารถกู้คืนได้!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444', // Red
                cancelButtonColor: '#6B7280', // Gray
                confirmButtonText: 'ใช่, ลบเลย',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `process_type.php?action=delete&id=${id}`;
                }
            })
        }
    </script>
</body>
</html>