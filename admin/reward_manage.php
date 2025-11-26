<?php
session_start();
require '../db.php'; 

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$reward_to_edit = null;
if (isset($_GET['edit_id'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM rewards WHERE id = ?");
        $stmt->execute([$_GET['edit_id']]);
        $reward_to_edit = $stmt->fetch();
    } catch (PDOException $e) {
        $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูลเพื่อแก้ไข: " . $e->getMessage();
    }
}

// ดึงรายการของรางวัลทั้งหมด
$rewardsStmt = $pdo->query("SELECT * FROM rewards ORDER BY id DESC");
$rewards = $rewardsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - จัดการของรางวัล</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    
    <?php require 'sidebar.php'; ?>

    <main class="ml-64 p-8 text-gray-200">
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-trophy mr-3 text-yellow-400"></i> REWARD MANAGEMENT</h1>

        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 mb-8">
            <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2">
                <i class="fas fa-plus-circle mr-2 text-green-400"></i> 
                <?php echo $reward_to_edit ? 'แก้ไขรางวัล: ' . htmlspecialchars($reward_to_edit['name']) : 'เพิ่มของรางวัลใหม่'; ?>
            </h2>
            
            <form action="reward_process.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <?php if ($reward_to_edit): ?>
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="id" value="<?php echo $reward_to_edit['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="action" value="insert">
                <?php endif; ?>
                
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-400">ชื่อรางวัล</label>
                    <input type="text" name="name" id="name" required 
                           value="<?php echo htmlspecialchars($reward_to_edit['name'] ?? ''); ?>"
                           class="mt-1 block w-full bg-gray-700 border-gray-600 rounded-md shadow-sm p-3 text-white focus:ring-green-500 focus:border-green-500">
                </div>
                
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-400">รายละเอียด</label>
                    <textarea name="description" id="description" rows="3" required 
                              class="mt-1 block w-full bg-gray-700 border-gray-600 rounded-md shadow-sm p-3 text-white focus:ring-green-500 focus:border-green-500"><?php echo htmlspecialchars($reward_to_edit['description'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="point_cost" class="block text-sm font-medium text-gray-400">คะแนนที่ใช้แลก</label>
                        <input type="number" name="point_cost" id="point_cost" required min="1"
                               value="<?php echo htmlspecialchars($reward_to_edit['point_cost'] ?? ''); ?>"
                               class="mt-1 block w-full bg-gray-700 border-gray-600 rounded-md shadow-sm p-3 text-white focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label for="stock" class="block text-sm font-medium text-gray-400">จำนวนคงเหลือ (Stock)</label>
                        <input type="number" name="stock" id="stock" required min="0"
                               value="<?php echo htmlspecialchars($reward_to_edit['stock'] ?? ''); ?>"
                               class="mt-1 block w-full bg-gray-700 border-gray-600 rounded-md shadow-sm p-3 text-white focus:ring-green-500 focus:border-green-500">
                    </div>
                    <div>
                        <label for="image" class="block text-sm font-medium text-gray-400">รูปภาพรางวัล (ถ้ามี)</label>
                        <input type="file" name="image" id="image" accept="image/*"
                               class="mt-1 block w-full text-sm text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                        <?php if ($reward_to_edit && $reward_to_edit['image_path']): ?>
                            <p class="mt-1 text-xs text-gray-500">รูปภาพเดิม: <?php echo htmlspecialchars($reward_to_edit['image_path']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div>
                    <label class="inline-flex items-center">
                        <input type="checkbox" name="is_active" value="1" 
                               <?php echo ($reward_to_edit && $reward_to_edit['is_active'] == 1) || (!$reward_to_edit) ? 'checked' : ''; ?>
                               class="form-checkbox h-5 w-5 text-green-600 bg-gray-700 border-gray-600 rounded focus:ring-green-500">
                        <span class="ml-2 text-gray-400">เปิดใช้งาน (แสดงผลในหน้า User)</span>
                    </label>
                </div>
                
                <div class="flex space-x-4 pt-4">
                    <button type="submit" 
                            class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-lg transition shadow-md">
                        <i class="fas fa-save mr-2"></i> <?php echo $reward_to_edit ? 'บันทึกการแก้ไข' : 'เพิ่มรางวัล'; ?>
                    </button>
                    <?php if ($reward_to_edit): ?>
                        <a href="reward_manage.php" class="bg-gray-600 hover:bg-gray-700 text-white font-bold py-2 px-6 rounded-lg transition shadow-md">
                            <i class="fas fa-times mr-2"></i> ยกเลิก
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
            <h2 class="text-xl font-bold text-white mb-4 border-b border-gray-700 pb-2"><i class="fas fa-list-ul mr-2 text-yellow-400"></i> รายการของรางวัลที่มีอยู่</h2>
            
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                        <tr>
                            <th class="p-3">#ID</th>
                            <th class="p-3">ชื่อรางวัล</th>
                            <th class="p-3">คะแนน</th>
                            <th class="p-3">คงเหลือ</th>
                            <th class="p-3">สถานะ</th>
                            <th class="p-3">รูปภาพ</th>
                            <th class="p-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rewards as $reward): ?>
                        <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                            <td class="p-3 font-medium"><?php echo $reward['id']; ?></td>
                            <td class="p-3 text-white font-semibold"><?php echo htmlspecialchars($reward['name']); ?></td>
                            <td class="p-3 text-red-400 font-bold"><?php echo number_format($reward['point_cost']); ?></td>
                            <td class="p-3 text-white font-bold <?php echo $reward['stock'] <= 5 ? 'text-red-400' : 'text-green-400'; ?>">
                                <?php echo number_format($reward['stock']); ?>
                            </td>
                            <td class="p-3">
                                <span class="px-3 py-1 rounded-full text-xs font-bold <?php echo $reward['is_active'] ? 'bg-green-600/50 text-green-300' : 'bg-red-600/50 text-red-300'; ?>">
                                    <?php echo $reward['is_active'] ? 'เปิดใช้งาน' : 'ปิดใช้งาน'; ?>
                                </span>
                            </td>
                            <td class="p-3">
                                <?php if ($reward['image_path']): ?>
                                    <a href="../rewards/<?php echo htmlspecialchars($reward['image_path']); ?>" target="_blank" class="text-blue-400 hover:text-blue-300"><i class="fas fa-image"></i> ดูรูป</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="p-3 space-x-2">
                                <a href="reward_manage.php?edit_id=<?php echo $reward['id']; ?>" class="bg-yellow-600 text-white hover:bg-yellow-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                    <i class="fas fa-edit"></i> แก้ไข
                                </a>
                                <button onclick="confirmDelete(<?php echo $reward['id']; ?>)" class="bg-red-600 text-white hover:bg-red-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                    <i class="fas fa-trash"></i> ลบ
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'คุณแน่ใจไหม?',
                text: "การลบรางวัลนี้ไม่สามารถย้อนกลับได้!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626', // red-600
                cancelButtonColor: '#4B5563', // gray-600
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'reward_process.php?action=delete&id=' + id;
                }
            })
        }
    </script>
    <?php // require 'sweetalert_script.php'; ?>
</body>
</html>