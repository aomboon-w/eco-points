<?php
session_start();
require '../db.php'; 

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// *** แก้ไขจุดที่ 1: เปลี่ยนค่าเริ่มต้นเป็น 'all' เพื่อให้เห็นรายการทั้งหมดเมื่อเข้าหน้าครั้งแรก ***
$filter_status = $_GET['status'] ?? 'all'; 

try {
    // *** แก้ไขจุดที่ 2: เปลี่ยน u.full_name เป็น CONCAT(u.firstname, ' ', u.lastname) AS full_name ***
    $sql = "
        SELECT 
            rh.*, 
            u.username,
            CONCAT(u.firstname, ' ', u.lastname) AS full_name,
            r.name AS reward_name,
            r.image_path
        FROM redeem_history rh
        JOIN users u ON rh.user_id = u.id
        JOIN rewards r ON rh.reward_id = r.id
    ";
    
    $params = [];
    if ($filter_status !== 'all') {
        $sql .= " WHERE rh.delivery_status = ?";
        $params[] = $filter_status;
    }
    
    $sql .= " ORDER BY rh.redeemed_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $redemptions = $stmt->fetchAll();

} catch (PDOException $e) {
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage();
    $redemptions = [];
}

// Function สำหรับแสดงสถานะแบบมีสี (ซ้ำกับฝั่ง user เพื่อให้ Admin เห็นภาพ)
function get_admin_status_badge($status) {
    $status_map = [
        'Pending_Approval' => ['text' => 'รออนุมัติ', 'class' => 'bg-yellow-600/50 text-yellow-300'],
        'Approved' => ['text' => 'รอดำเนินการจัดส่ง', 'class' => 'bg-blue-600/50 text-blue-300'],
        'Shipped' => ['text' => 'จัดส่งแล้ว', 'class' => 'bg-green-600/50 text-green-300'],
        'Rejected' => ['text' => 'ปฏิเสธ', 'class' => 'bg-red-600/50 text-red-300'],
    ];
    $info = $status_map[$status] ?? ['text' => 'ไม่ทราบสถานะ', 'class' => 'bg-gray-600/50 text-gray-400'];
    return '<span class="px-2 py-1 rounded-md text-xs font-semibold ' . $info['class'] . '">' . $info['text'] . '</span>';
}

$all_statuses = ['all', 'Pending_Approval', 'Approved', 'Shipped', 'Rejected'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Admin - จัดการการแลกรางวัล</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="shortcut icon" href="images/favicon.ico" type="image/x-icon">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-gray-900 font-sans"> 
    
    <?php require 'sidebar.php'; // ใช้ sidebar ของ Admin ?>

    <main class="ml-64 p-8 text-gray-200">
        <h1 class="text-3xl font-bold text-white mb-8"><i class="fas fa-box-open mr-3 text-yellow-400"></i> REDEEM MANGEMENT</h1>

        <?php // SweetAlert2 Script ของ Admin ?>
        <?php 
            if (isset($_SESSION['success'])) { echo "<script>Swal.fire({icon: 'success', title: 'สำเร็จ!', text: '{$_SESSION['success']}', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000, timerProgressBar: true});</script>"; unset($_SESSION['success']); }
            if (isset($_SESSION['error'])) { echo "<script>Swal.fire({icon: 'error', title: 'เกิดข้อผิดพลาด!', text: '{$_SESSION['error']}', toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true});</script>"; unset($_SESSION['error']); }
        ?>

        <div class="bg-gray-800 p-6 rounded-xl shadow-lg border border-gray-700">
            <div class="mb-4 flex space-x-2 border-b border-gray-700 pb-3">
                <?php foreach ($all_statuses as $s): ?>
                    <a href="?status=<?php echo $s; ?>" class="px-4 py-2 text-sm rounded-lg font-semibold transition 
                        <?php echo $filter_status === $s ? 'bg-green-600 text-white shadow-md' : 'bg-gray-700 hover:bg-gray-600 text-gray-300'; ?>">
                        <?php 
                            echo ($s === 'all' ? 'ทั้งหมด' : 
                                  ($s === 'Pending_Approval' ? 'รออนุมัติ' : 
                                  ($s === 'Approved' ? 'รอดำเนินการจัดส่ง' : 
                                  ($s === 'Shipped' ? 'จัดส่งแล้ว' : 'ปฏิเสธ'))));
                        ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                        <tr>
                            <th class="p-3">#ID</th>
                            <th class="p-3">ผู้ใช้</th>
                            <th class="p-3">รางวัล/คะแนน</th>
                            <th class="p-3">สถานะ</th>
                            <th class="p-3">ที่อยู่จัดส่ง</th>
                            <th class="p-3">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($redemptions)): ?>
                            <tr><td colspan="6" class="p-3 text-center text-gray-500">ไม่พบประวัติการแลกรางวัลในสถานะนี้</td></tr>
                        <?php endif; ?>

                        <?php foreach ($redemptions as $item): ?>
                        <tr class="border-b border-gray-700 hover:bg-gray-700 transition">
                            <td class="p-3 font-medium text-gray-400"><?php echo $item['id']; ?></td>
                            <td class="p-3 text-white">
                                <strong><?php echo htmlspecialchars($item['username']); ?></strong> 
                                <span class="text-xs text-gray-400 block">(<?php echo htmlspecialchars($item['full_name']); ?>)</span>
                            </td>
                            <td class="p-3 text-green-400">
                                <?php echo htmlspecialchars($item['reward_name']); ?><br>
                                <span class="text-xs text-red-400 font-bold"><i class="fas fa-coins mr-1"></i> <?php echo number_format($item['points_used']); ?></span>
                            </td>
                            <td class="p-3">
                                <?php echo get_admin_status_badge($item['delivery_status']); ?><br>
                                <?php if ($item['tracking_number']): ?><span class="text-xs text-gray-500">Tracking: <?php echo htmlspecialchars($item['tracking_number']); ?></span><?php endif; ?>
                            </td>
                            <td class="p-3">
                                <?php if ($item['shipping_address']): ?>
                                    <button onclick="viewAddress('<?php echo htmlspecialchars(addslashes($item['full_name'])); ?>', '<?php echo htmlspecialchars(addslashes($item['shipping_address'])); ?>', '<?php echo htmlspecialchars(addslashes($item['admin_note'])); ?>')" 
                                            class="text-blue-400 hover:text-blue-300 text-sm font-semibold"><i class="fas fa-map-marked-alt mr-1"></i> ดูที่อยู่</button>
                                <?php else: ?>
                                    <span class="text-red-400 text-xs">ผู้ใช้ยังไม่ระบุที่อยู่</span>
                                <?php endif; ?>
                            </td>
                            <td class="p-3">
                                <button onclick="openStatusModal(<?php echo $item['id']; ?>, '<?php echo $item['delivery_status']; ?>', '<?php echo htmlspecialchars(addslashes($item['tracking_number'])); ?>', '<?php echo htmlspecialchars(addslashes($item['admin_note'])); ?>')" 
                                        class="bg-blue-600 text-white hover:bg-blue-700 px-3 py-1 rounded-md text-xs font-bold transition">
                                    <i class="fas fa-sync-alt"></i> อัปเดตสถานะ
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
    function openStatusModal(id, currentStatus, trackingNumber, adminNote) {
        Swal.fire({
            title: `อัปเดตสถานะการแลกรางวัล #${id}`,
            html: `
                <form id="updateStatusForm" action="update_redeem_status.php" method="POST" class="text-left space-y-4 pt-4">
                    <input type="hidden" name="id" value="${id}">
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700">สถานะ</label>
                        <select name="status" id="status" required class="mt-1 block w-full border border-gray-300 bg-white rounded-md shadow-sm p-2 text-gray-900">
                            <option value="Pending_Approval">รออนุมัติ</option>
                            <option value="Approved">รอดำเนินการจัดส่ง (พร้อมที่อยู่)</option>
                            <option value="Shipped">จัดส่งแล้ว</option>
                            <option value="Rejected">ปฏิเสธ</option>
                        </select>
                    </div>
                    <div>
                        <label for="tracking_number" class="block text-sm font-medium text-gray-700">เลขที่จัดส่ง (ถ้ามี)</label>
                        <input type="text" name="tracking_number" id="tracking_number" value="${trackingNumber || ''}" placeholder="ระบุเลขติดตามพัสดุ" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 text-gray-900">
                    </div>
                    <div>
                        <label for="admin_note" class="block text-sm font-medium text-gray-700">ข้อความถึงผู้ใช้ (เหตุผล/หมายเหตุ)</label>
                        <textarea name="admin_note" id="admin_note" rows="3" placeholder="เช่น เหตุผลที่ปฏิเสธ, คำแนะนำในการรับของ" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm p-2 text-gray-900">${adminNote || ''}</textarea>
                    </div>
                </form>
            `,
            showCancelButton: true,
            confirmButtonText: 'บันทึกสถานะ',
            cancelButtonText: 'ยกเลิก',
            focusConfirm: false,
            didOpen: () => {
                document.getElementById('status').value = currentStatus;
            },
            preConfirm: () => {
                // ส่งฟอร์มเมื่อกดบันทึก
                document.getElementById('updateStatusForm').submit();
            },
            customClass: {
                container: 'text-gray-900',
                popup: 'bg-gray-100 rounded-lg',
                title: 'text-gray-900',
                confirmButton: 'bg-green-600 hover:bg-green-700',
                cancelButton: 'bg-gray-500 hover:bg-gray-600',
            }
        })
    }

    function viewAddress(fullName, address, adminNote) {
        Swal.fire({
            title: `ที่อยู่จัดส่งของ ${fullName}`,
            html: `
                <div class="text-left space-y-3 p-3 bg-gray-50 border border-gray-200 rounded-lg text-gray-900">
                    <h3 class="font-bold text-lg text-green-700">ที่อยู่:</h3>
                    <p class="whitespace-pre-wrap text-sm">${address}</p>
                    ${adminNote ? `<h3 class="font-bold text-lg text-blue-700 mt-4">หมายเหตุของ Admin:</h3><p class="whitespace-pre-wrap text-sm">${adminNote}</p>` : ''}
                </div>
            `,
            confirmButtonText: 'ปิด',
            customClass: {
                container: 'text-gray-900',
            }
        });
    }
    </script>
</body>
</html>