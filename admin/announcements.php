<?php
session_start();
require '../db.php';
// ตรวจสอบสิทธิ์ Admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$message_type = '';

// --- Logic: เพิ่ม/แก้ไข/ลบ ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. เพิ่ม/แก้ไข ประกาศ
    $title = $_POST['title'] ?? '';
    $content = $_POST['content'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $id = $_POST['id'] ?? null;
    $image_path = $_POST['current_image'] ?? null; // เก็บ path เดิมไว้ก่อน

    // ตรวจสอบการอัพโหลดไฟล์รูปภาพใหม่
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/announcements/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $imageFileType = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $newFileName = $uploadDir . uniqid('ann') . '.' . $imageFileType;
        
        // ย้ายไฟล์
        if (move_uploaded_file($_FILES['image']['tmp_name'], $newFileName)) {
            // ลบไฟล์เก่าถ้ามี
            if ($image_path && file_exists($image_path)) {
                unlink($image_path);
            }
            $image_path = $newFileName;
        } else {
            $_SESSION['error'] = "เกิดข้อผิดพลาดในการอัพโหลดรูปภาพ";
            header("Location: announcements.php");
            exit();
        }
    }
    
    if ($id) {
        // แก้ไข
        $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ?, image_path = ?, is_active = ? WHERE id = ?");
        $stmt->execute([$title, $content, $image_path, $is_active, $id]);
        $_SESSION['success'] = "อัปเดตประกาศ ID #{$id} เรียบร้อยแล้ว";
    } else {
        // เพิ่มใหม่
        $stmt = $pdo->prepare("INSERT INTO announcements (title, content, image_path, is_active) VALUES (?, ?, ?, ?)");
        $stmt->execute([$title, $content, $image_path, $is_active]);
        $_SESSION['success'] = "เพิ่มประกาศใหม่เรียบร้อยแล้ว";
    }
    header("Location: announcements.php");
    exit();
} 

// 2. ลบประกาศ
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    // ดึง path รูปภาพเพื่อลบไฟล์
    $stmt = $pdo->prepare("SELECT image_path FROM announcements WHERE id = ?");
    $stmt->execute([$id]);
    $announcement = $stmt->fetch();

    $pdo->prepare("DELETE FROM announcements WHERE id = ?")->execute([$id]);
    
    // ลบไฟล์รูปภาพ
    if ($announcement && $announcement['image_path'] && file_exists($announcement['image_path'])) {
        unlink($announcement['image_path']);
    }

    $_SESSION['success'] = "ลบประกาศ ID #{$id} เรียบร้อยแล้ว";
    header("Location: announcements.php");
    exit();
}

// 3. ดึงรายการประกาศทั้งหมด
$stmt = $pdo->query("SELECT * FROM announcements ORDER BY created_at DESC");
$announcements = $stmt->fetchAll();

// 4. ดึงข้อมูลเพื่อแก้ไข (ถ้ามี ID ใน GET)
$edit_announcement = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM announcements WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $edit_announcement = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - จัดการประชาสัมพันธ์</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    <?php require 'sidebar.php'; // สมมติว่ามีไฟล์ sidebar.php สำหรับ Admin ?>

    <main class="ml-64 p-8 text-gray-200">
        
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-bullhorn mr-3 text-green-400"></i>จัดการประชาสัมพันธ์</h1>
        
        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700 mb-8">
            <h2 class="text-2xl font-bold text-white mb-4"><?php echo $edit_announcement ? 'แก้ไขประกาศ #' . htmlspecialchars($edit_announcement['id']) : 'เพิ่มประกาศใหม่'; ?></h2>
            
            <form action="announcements.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="id" value="<?php echo $edit_announcement['id'] ?? ''; ?>">
                <input type="hidden" name="current_image" value="<?php echo $edit_announcement['image_path'] ?? ''; ?>">

                <div>
                    <label for="title" class="block text-sm font-medium text-gray-400">หัวข้อประกาศ</label>
                    <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($edit_announcement['title'] ?? ''); ?>"
                           class="w-full p-3 border border-gray-700 bg-gray-900 rounded-lg focus:ring-green-500 focus:border-green-500 text-white">
                </div>

                <div>
                    <label for="content" class="block text-sm font-medium text-gray-400">เนื้อหา</label>
                    <textarea id="content" name="content" rows="4" required 
                              class="w-full p-3 border border-gray-700 bg-gray-900 rounded-lg focus:ring-green-500 focus:border-green-500 text-white"><?php echo htmlspecialchars($edit_announcement['content'] ?? ''); ?></textarea>
                </div>

                <div>
                    <label for="image" class="block text-sm font-medium text-gray-400">รูปภาพประกอบ (PNG/JPG)</label>
                    <input type="file" id="image" name="image" accept="image/*"
                           class="w-full p-3 border border-gray-700 bg-gray-900 rounded-lg file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100 text-gray-300">
                    
                    <?php if ($edit_announcement && $edit_announcement['image_path']): ?>
                        <p class="text-xs text-gray-400 mt-2">รูปภาพปัจจุบัน: <a href="<?php echo htmlspecialchars($edit_announcement['image_path']); ?>" target="_blank" class="text-blue-400 hover:underline">ดูรูป</a></p>
                    <?php endif; ?>
                </div>

                <div class="flex items-center">
                    <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo (!isset($edit_announcement) || $edit_announcement['is_active']) ? 'checked' : ''; ?>
                           class="h-4 w-4 text-green-600 border-gray-600 rounded focus:ring-green-500 bg-gray-700">
                    <label for="is_active" class="ml-2 block text-sm text-gray-300">แสดงประกาศ (Active)</label>
                </div>

                <div class="flex space-x-3">
                    <button type="submit" class="bg-green-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-green-700 transition">
                        <i class="fas fa-save mr-1"></i> <?php echo $edit_announcement ? 'บันทึกการแก้ไข' : 'เพิ่มประกาศ'; ?>
                    </button>
                    <?php if ($edit_announcement): ?>
                        <a href="announcements.php" class="bg-gray-600 text-white px-6 py-3 rounded-lg font-bold hover:bg-gray-700 transition">
                            <i class="fas fa-times mr-1"></i> ยกเลิก
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        
        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
            <h2 class="text-2xl font-bold text-white mb-4">รายการประกาศทั้งหมด (<?php echo count($announcements); ?>)</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-700">
                    <thead>
                        <tr class="text-left text-gray-400 uppercase text-sm">
                            <th class="p-3">ID</th>
                            <th class="p-3">หัวข้อ</th>
                            <th class="p-3">สถานะ</th>
                            <th class="p-3">วันที่สร้าง</th>
                            <th class="p-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-700">
                        <?php foreach ($announcements as $announcement): ?>
                        <tr class="hover:bg-gray-700 transition">
                            <td class="p-3 font-medium text-white"><?php echo $announcement['id']; ?></td>
                            <td class="p-3 max-w-xs truncate" title="<?php echo htmlspecialchars($announcement['title']); ?>"><?php echo htmlspecialchars($announcement['title']); ?></td>
                            <td class="p-3">
                                <?php 
                                    $status_class = $announcement['is_active'] ? 'bg-green-500' : 'bg-red-500';
                                    $status_text = $announcement['is_active'] ? 'Active' : 'Inactive';
                                ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full <?php echo $status_class; ?> text-white">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>
                            <td class="p-3 text-gray-400 text-sm"><?php echo date('Y-m-d H:i', strtotime($announcement['created_at'])); ?></td>
                            <td class="p-3 space-x-2">
                                <a href="announcements.php?edit_id=<?php echo $announcement['id']; ?>" class="bg-yellow-600 text-white hover:bg-yellow-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                    <i class="fas fa-edit"></i> แก้ไข
                                </a>
                                <button onclick="confirmDelete(<?php echo $announcement['id']; ?>)" class="bg-red-600 text-white hover:bg-red-700 px-3 py-1 rounded-md text-xs font-bold transition">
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
                title: 'ยืนยันการลบประกาศ?',
                text: "ประกาศ ID #" + id + " จะถูกลบอย่างถาวร!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#EF4444',
                cancelButtonColor: '#6B7280',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'announcements.php?delete_id=' + id;
                }
            })
        }
    </script>

    <?php 
    // โค้ด SweetAlert สำหรับแสดงข้อความสำเร็จ/ข้อผิดพลาด (สมมติว่าคุณมีโค้ดนี้ใน sweetalert_script.php หรือในไฟล์หลัก)
    if (isset($_SESSION['success'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'สำเร็จ!',
            text: '<?php echo $_SESSION['success']; ?>',
            toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true
        });
    </script>
    <?php unset($_SESSION['success']); endif; 
    
    if (isset($_SESSION['error'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'เกิดข้อผิดพลาด!',
            text: '<?php echo $_SESSION['error']; ?>',
            toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true
        });
    </script>
    <?php unset($_SESSION['error']); endif; ?>

</body>
</html>