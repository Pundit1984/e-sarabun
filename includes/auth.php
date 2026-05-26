<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        if (!$db) {
            return null;
        }
        
        $query = "SELECT u.*, p.name as position_name, p.level, 
                         d.name as department_name, s.name as section_name
                  FROM users u 
                  LEFT JOIN positions p ON u.position_id = p.id
                  LEFT JOIN departments d ON u.department_id = d.id
                  LEFT JOIN sections s ON u.section_id = s.id
                  WHERE u.id = :user_id AND u.is_active = 1";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // ถ้าไม่พบผู้ใช้ ให้ logout
        if (!$user) {
            session_destroy();
            return null;
        }
        
        return $user;
        
    } catch (Exception $e) {
        error_log("Error in getCurrentUser: " . $e->getMessage());
        return null;
    }
}

function login($username, $password) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT * FROM users WHERE username = :username AND is_active = 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['full_name'] = $user['first_name'] . ' ' . $user['last_name'];
        $_SESSION['auto_logout_time'] = $user['auto_logout_time'] ?? 60; // เก็บค่าเวลาออกจากระบบอัตโนมัติ
        
        return true;
    }
    
    return false;
}

function logout() {
    session_destroy();
    header('Location: login.php');
    exit();
}

function hasPermission($permission) {
    $user = getCurrentUser();
    if (!$user) return false;
    
    switch ($permission) {
        case 'admin':
            return $user['role'] === 'admin';
        case 'create_document':
            // เฉพาะ admin, เจ้าหน้าที่งานสารบัญหลัก และเจ้าหน้าที่ธุรการฝ่าย/งาน
            return $user['role'] === 'admin' || $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก' || ($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน';
        case 'send_document':
            // เฉพาะ admin, เจ้าหน้าที่งานสารบัญหลัก และเจ้าหน้าที่ธุรการฝ่าย/งาน
            return $user['role'] === 'admin' || $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก' || ($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน';
        case 'delete_document':
            return $user['role'] === 'admin';
        case 'edit_draft_document':
            // เฉพาะ admin และเจ้าหน้าที่งานสารบัญหลัก สามารถแก้ไขเอกสารร่างได้
            return $user['role'] === 'admin' || $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก';
        case 'delete_draft_document':
            // เฉพาะ admin และเจ้าหน้าที่งานสารบัญหลัก สามารถลบเอกสารร่างได้
            return $user['role'] === 'admin' || $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก';
        case 'delete_inbox_document':
            // เฉพาะ admin และเจ้าหน้าที่งานสารบัญหลัก สามารถลบเอกสารกล่องขาเข้าได้
            return $user['role'] === 'admin' || $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก';
        case 'send_all_departments':
            return $user['position_name'] === 'เจ้าหน้าที่งานสารบัญหลัก';
        case 'view_all_documents':
            return $user['level'] == 1; // ผู้อำนวยการ
        case 'view_department_documents':
            return $user['level'] <= 2; // ผู้อำนวยการ + หัวหน้าฝ่าย
        case 'view_section_documents':
            return $user['level'] <= 3; // ผู้อำนวยการ + หัวหน้าฝ่าย + หัวหน้างาน
        default:
            return false;
    }
}
?>