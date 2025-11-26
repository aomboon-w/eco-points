<?php
session_start(); // ตรวจสอบให้แน่ใจว่าได้เริ่มต้น Session แล้ว
require 'db.php';

$firstname = $_POST['firstname'] ?? '';
$lastname = $_POST['lastname'] ?? '';
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if ($_POST) {
    // 1. ตรวจสอบข้อมูลเบื้องต้น
    if (empty($firstname) || empty($lastname) || empty($username) || empty($password)) {
        $_SESSION['error'] = "กรุณากรอกข้อมูลให้ครบถ้วน";
        header("location: register.php");
        exit();
    }
    
    $pass = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        // 2. ใช้ Prepared Statement เพื่อความปลอดภัย (ที่ดีกว่าการใช้ string interpolation แบบเดิม)
        $stmt = $pdo->prepare("INSERT INTO users (username, password, firstname, lastname, role, points) VALUES (?, ?, ?, ?, 'user', 0)");
        
        if ($stmt->execute([$username, $pass, $firstname, $lastname])) { 
            
            // --- SUCCESS LOGIC: ตั้งค่า Session Flag พิเศษ ---
            $_SESSION['reg_success_prompt_login'] = true; 
            
            // Redirect ไปยังหน้าหลัก (index.php) ซึ่งมีโค้ด Modal และ SweetAlert
            header("location: index.php"); 
            exit();
            
        } else {
            // กรณีเกิดข้อผิดพลาดในการ execute (ไม่น่าจะเกิดขึ้นถ้า PDO ถูกตั้งค่าให้โยน Exception)
            throw new Exception("ไม่สามารถบันทึกข้อมูลผู้ใช้ได้");
        }

    } catch(PDOException $e) {
        // 3. จัดการข้อผิดพลาด (เช่น Username ซ้ำ)
        if ($e->getCode() === '23000' || strpos($e->getMessage(), 'Duplicate entry') !== false) {
             $_SESSION['error'] = "ชื่อผู้ใช้ (Username) นี้ถูกใช้ไปแล้ว กรุณาลองใหม่อีกครั้ง";
        } else {
             $_SESSION['error'] = "เกิดข้อผิดพลาดในการลงทะเบียน: " . $e->getMessage();
        }
        header("location: register.php");
        exit();
    } catch(Exception $e) {
        $_SESSION['error'] = "เกิดข้อผิดพลาด: " . $e->getMessage();
        header("location: register.php");
        exit();
    }
}
?>