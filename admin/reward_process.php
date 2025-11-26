<?php
session_start();
// สมมติว่าไฟล์ db.php อยู่ที่โฟลเดอร์ระดับบน (../)
require '../db.php'; 

// ตรวจสอบสิทธิ์ Admin 
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $_SESSION['error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้านี้";
    header("Location: ../login.php");
    exit();
}

$action = $_POST['action'] ?? $_GET['action'] ?? null;
$id = $_POST['id'] ?? $_GET['id'] ?? null;

// ถ้าไม่มีการระบุ action ให้กลับไปหน้าจัดการรางวัล
if (!$action) {
    header("Location: reward_manage.php");
    exit();
}

try {
    // กำหนดโฟลเดอร์สำหรับเก็บรูปภาพรางวัล (ต้องสร้างโฟลเดอร์นี้ที่ระดับบนสุด เช่น /rewards/)
    $uploadDir = '../rewards/'; 
    if (!is_dir($uploadDir)) {
        // สร้างโฟลเดอร์ถ้ายังไม่มี
        mkdir($uploadDir, 0777, true);
    }

    // --- 1. INSERT และ UPDATE Logic ---
    if ($action === 'insert' || $action === 'update') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $point_cost = (int)$_POST['point_cost'];
        $stock = (int)$_POST['stock'];
        // ตรวจสอบว่า checkbox ถูกเลือกหรือไม่
        $is_active = isset($_POST['is_active']) ? 1 : 0;
        $imagePath = null;
        
        // --- การจัดการรูปภาพ ---
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            // สร้างชื่อไฟล์ที่ไม่ซ้ำกัน
            $fileExtension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $fileName = uniqid('reward_') . '.' . $fileExtension;
            $targetFile = $uploadDir . $fileName;
            
            // ตรวจสอบชนิดไฟล์ (ป้องกันการอัปโหลดไฟล์อันตราย)
            $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $_FILES['image']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mimeType, $allowedMimeTypes)) {
                $_SESSION['error'] = "ชนิดไฟล์รูปภาพไม่ถูกต้อง อนุญาตเฉพาะ JPEG, PNG, GIF เท่านั้น";
                header("Location: reward_manage.php" . ($id ? "?edit_id={$id}" : ""));
                exit();
            }

            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetFile)) {
                $imagePath = $fileName;
            } else {
                $_SESSION['error'] = "อัปโหลดรูปภาพไม่สำเร็จ กรุณาลองใหม่อีกครั้ง";
                header("Location: reward_manage.php" . ($id ? "?edit_id={$id}" : ""));
                exit();
            }
        }
        
        if ($action === 'insert') {
            // INSERT
            $stmt = $pdo->prepare("INSERT INTO rewards (name, description, point_cost, stock, image_path, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $point_cost, $stock, $imagePath, $is_active]);
            $_SESSION['success'] = "เพิ่มรางวัล **{$name}** เรียบร้อยแล้ว";

        } elseif ($action === 'update') {
            // UPDATE
            $sql = "UPDATE rewards SET name=?, description=?, point_cost=?, stock=?, is_active=? ";
            $params = [$name, $description, $point_cost, $stock, $is_active];
            
            // ถ้ารูปภาพมีการอัปโหลดใหม่
            if ($imagePath) {
                // 1. ดึงชื่อไฟล์เก่าเพื่อลบทิ้ง (ถ้ามี)
                $oldImgStmt = $pdo->prepare("SELECT image_path FROM rewards WHERE id = ?");
                $oldImgStmt->execute([$id]);
                $oldImagePath = $oldImgStmt->fetchColumn();
                if ($oldImagePath && file_exists($uploadDir . $oldImagePath)) {
                    unlink($uploadDir . $oldImagePath);
                }
                
                // 2. เพิ่ม image_path ใน SQL และ Parameters
                $sql .= ", image_path=? ";
                $params[] = $imagePath;
            }
            
            $sql .= "WHERE id = ?";
            $params[] = $id;

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['success'] = "แก้ไขรางวัล ID #{$id} เรียบร้อยแล้ว";
        }
        
    } 
    // --- 2. DELETE Logic ---
    elseif ($action === 'delete') {
        if ($id) {
            // 1. ดึงชื่อไฟล์เก่าเพื่อลบทิ้ง
            $oldImgStmt = $pdo->prepare("SELECT image_path FROM rewards WHERE id = ?");
            $oldImgStmt->execute([$id]);
            $oldImagePath = $oldImgStmt->fetchColumn();
            if ($oldImagePath && file_exists($uploadDir . $oldImagePath)) {
                unlink($uploadDir . $oldImagePath);
            }
            
            // 2. ลบข้อมูลออกจากฐานข้อมูล
            $stmt = $pdo->prepare("DELETE FROM rewards WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['success'] = "ลบรางวัล ID #{$id} เรียบร้อยแล้ว";
        }
    }

} catch (PDOException $e) {
    // จัดการข้อผิดพลาดฐานข้อมูล
    $_SESSION['error'] = "เกิดข้อผิดพลาดในการจัดการข้อมูล: " . $e->getMessage();
} catch (Exception $e) {
    // จัดการข้อผิดพลาดทั่วไป
    $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
}

// Redirect กลับไปหน้าจัดการรางวัลเสมอ
header("Location: reward_manage.php");
exit();
?>