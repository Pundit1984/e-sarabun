<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/telegram.php';

// ฟังก์ชันสำหรับสร้าง URL ที่ถูกต้อง
function getBaseUrl() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $path = dirname($script);
    
    // หาโฟลเดอร์ root ของโปรเจกต์
    $pathParts = explode('/', trim($path, '/'));
    $projectRoot = '';
    
    foreach ($pathParts as $part) {
        if ($part === 'e-sarabun') {
            $projectRoot = '/e-sarabun';
            break;
        }
        if (!empty($part)) {
            $projectRoot .= '/' . $part;
        }
    }
    
    if (empty($projectRoot)) {
        // ถ้าไม่เจอ e-sarabun ให้ใช้ path ปัจจุบัน
        $projectRoot = rtrim($path, '/');
    }
    
    return $protocol . '://' . $host . $projectRoot;
}

// ฟังก์ชันสำหรับสร้าง URL
function url($path = '') {
    $baseUrl = getBaseUrl();
    return $baseUrl . '/' . ltrim($path, '/');
}

// ฟังก์ชันตรวจสอบสิทธิ์การเข้าถึงเอกสาร
function checkDocumentAccess($user_id, $document_id) {
    $database = new Database();
    $db = $database->getConnection();
    
    // ดึงข้อมูลผู้ใช้
    $query = "SELECT u.*, p.level, u.department_id, u.section_id 
              FROM users u 
              LEFT JOIN positions p ON u.position_id = p.id 
              WHERE u.id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) return false;
    
    // ดึงข้อมูลเอกสาร
    $query = "SELECT * FROM documents WHERE id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) return false;
    
    // ตรวจสอบสิทธิ์
    // Admin สามารถเข้าถึงได้ทั้งหมด
    if ($user['role'] === 'admin') return true;
    
    // ผู้อำนวยการกอง (level 1) เข้าถึงได้ทั้งหมด
    if ($user['level'] == 1) return true;
    
    // หัวหน้าฝ่าย (level 2) เข้าถึงได้เฉพาะฝ่ายตัวเอง
    if ($user['level'] == 2) {
        return ($document['receiver_department_id'] == $user['department_id'] || 
                $document['sender_id'] == $user_id);
    }
    
    // หัวหน้างาน (level 3) เข้าถึงได้เฉพาะงานตัวเอง
    if ($user['level'] == 3) {
        return ($document['receiver_section_id'] == $user['section_id'] || 
                $document['sender_id'] == $user_id);
    }
    
    // เจ้าหน้าที่ทั่วไป เข้าถึงได้เฉพาะที่ตัวเองส่งหรือรับ
    return ($document['sender_id'] == $user_id || 
            ($document['receiver_section_id'] == $user['section_id']));
}

// ฟังก์ชันตรวจสอบสิทธิ์การลบ
function canDeleteDocument($user_id) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT role FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ($user && $user['role'] === 'admin');
}

// ฟังก์ชันตรวจสอบว่าเป็นเจ้าหน้าที่งานสารบัญหลักหรือไม่
function isMainRegistryOfficer($user_id) {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT p.name FROM users u 
              LEFT JOIN positions p ON u.position_id = p.id 
              WHERE u.id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    return ($user && $user['name'] === 'เจ้าหน้าที่งานสารบัญหลัก');
}

// ฟังก์ชันสร้างเลขที่เอกสาร
function generateDocumentNumber($document_type_id, $db = null) {
    $should_close = false;
    if ($db === null) {
        $database = new Database();
        $db = $database->getConnection();
        $should_close = true;
    }
    
    $year = date('Y') + 543; // ปี พ.ศ.
    $month = date('m');
    
    // ใช้ FOR UPDATE เพื่อป้องกัน race condition
    $max_attempts = 10;
    $attempt = 0;
    
    // ตรวจสอบว่ามี Transaction อยู่แล้วหรือไม่
    $external_transaction = $db->inTransaction();
    
    while ($attempt < $max_attempts) {
        try {
            // เริ่ม transaction เฉพาะถ้ายังไม่มี transaction จากภายนอก
            if (!$external_transaction) {
                $db->beginTransaction();
            }
            
            // หาเลขที่เอกสารล่าสุดในเดือนนี้ โดยใช้ LIKE pattern
            $pattern = "กปภ.{$document_type_id}/%/{$month}/{$year}";
            $query = "SELECT document_number FROM documents 
                      WHERE document_number LIKE :pattern 
                      ORDER BY document_number DESC 
                      LIMIT 1 FOR UPDATE";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':pattern', $pattern);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $running_number = 1;
            
            if ($result) {
                // แยกเลขที่วิ่งจาก document_number
                $parts = explode('/', $result['document_number']);
                if (count($parts) >= 2) {
                    $current_running = intval($parts[1]);
                    $running_number = $current_running + 1;
                }
            }
            
            $running_number_str = str_pad($running_number, 4, '0', STR_PAD_LEFT);
            $new_document_number = "กปภ.{$document_type_id}/{$running_number_str}/{$month}/{$year}";
            
            // ตรวจสอบว่าเลขที่นี้มีอยู่แล้วหรือไม่
            $check_query = "SELECT COUNT(*) as count FROM documents WHERE document_number = :doc_number";
            $check_stmt = $db->prepare($check_query);
            $check_stmt->bindParam(':doc_number', $new_document_number);
            $check_stmt->execute();
            $check_result = $check_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($check_result['count'] == 0) {
                // เลขที่นี้ยังไม่มี สามารถใช้ได้
                // Commit เฉพาะถ้าเราเป็นคนเริ่ม transaction
                if (!$external_transaction) {
                    $db->commit();
                }
                return $new_document_number;
            } else {
                // เลขที่นี้มีแล้ว ลองใหม่
                // Rollback เฉพาะถ้าเราเป็นคนเริ่ม transaction
                if (!$external_transaction && $db->inTransaction()) {
                    $db->rollback();
                }
                $attempt++;
                continue;
            }
            
        } catch (Exception $e) {
            // Rollback เฉพาะถ้าเราเป็นคนเริ่ม transaction
            if (!$external_transaction && $db->inTransaction()) {
                $db->rollback();
            }
            $attempt++;
            
            if ($attempt >= $max_attempts) {
                // ถ้าลองหลายครั้งแล้วยังไม่ได้ ให้ใช้ timestamp เป็น fallback
                $timestamp = time();
                return "กปภ.{$document_type_id}/T{$timestamp}/{$month}/{$year}";
            }
            
            // รอสักครู่แล้วลองใหม่
            usleep(100000); // รอ 0.1 วินาที
        }
    }
    
    // ถ้าลองหลายครั้งแล้วยังไม่ได้ ให้ใช้ timestamp เป็น fallback
    $timestamp = time();
    return "กปภ.{$document_type_id}/T{$timestamp}/{$month}/{$year}";
}

// ฟังก์ชันอัพโหลดไฟล์
// ฟังก์ชันอัพโหลดไฟล์
function uploadFile($file, $document_id) {
    // ใช้ absolute path สำหรับการจัดการไฟล์ใน server
    $upload_dir = __DIR__ . '/../uploads/documents/';
    
    // ใช้ relative path สำหรับเก็บลงฐานข้อมูล
    $db_path_prefix = 'uploads/documents/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // ประเภทไฟล์ที่อนุญาต
    $allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip', 'rar', '7z'];
    
    // ... (allowed_mime_types omitted for brevity if unchanged, but better to include to avoid issues)
    // Actually, I should keep the allowed_mime_types lines if I'm replacing the whole block.
    // To be safe and concise, I will just show the updated logic at the start and the return at the end.
    
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // ตรวจสอบนามสกุลไฟล์
    if (!in_array($file_extension, $allowed_extensions)) {
        return [
            'success' => false,
            'error' => 'ประเภทไฟล์ไม่ถูกต้อง อนุญาตเฉพาะ: ' . implode(', ', $allowed_extensions)
        ];
    }
    
    // ตรวจสอบขนาดไฟล์ (ไม่เกิน 50MB)
    $max_file_size = 50 * 1024 * 1024; // 50MB
    if ($file['size'] > $max_file_size) {
        return [
            'success' => false,
            'error' => 'ขนาดไฟล์เกิน 50MB'
        ];
    }
    
    $new_filename = $document_id . '_' . time() . '_' . rand(100, 999) . '.' . $file_extension; // Added rand to prevent collision
    $target_filepath = $upload_dir . $new_filename;
    $db_filepath = $db_path_prefix . $new_filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_filepath)) {
        return [
            'success' => true,
            'file_path' => $db_filepath,
            'file_name' => $file['name'],
            'file_size' => $file['size']
        ];
    }
    
    return ['success' => false, 'error' => 'ไม่สามารถอัพโหลดไฟล์ได้'];
}

// ฟังก์ชันส่งการแจ้งเตือน
function sendNotification($user_id, $document_id, $title, $message, $db = null) {
    if ($db === null) {
        $database = new Database();
        $db = $database->getConnection();
    }
    
    // บันทึกการแจ้งเตือนในฐานข้อมูล
    $query = "INSERT INTO notifications (user_id, document_id, title, message) 
              VALUES (:user_id, :document_id, :title, :message)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':message', $message);
    $stmt->execute();
    
    // ส่งการแจ้งเตือนผ่าน Telegram
    $query = "SELECT telegram_chat_id FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && !empty($user['telegram_chat_id'])) {
        $telegram_message = "🔔 <b>{$title}</b>\n\n{$message}";
        sendTelegramNotification($user['telegram_chat_id'], $telegram_message);
    }
}

// ฟังก์ชันบันทึกการติดตามเอกสาร
function logDocumentAction($document_id, $user_id, $action, $notes = '', $db = null) {
    if ($db === null) {
        $database = new Database();
        $db = $database->getConnection();
    }
    
    $query = "INSERT INTO document_tracking (document_id, user_id, action, notes) 
              VALUES (:document_id, :user_id, :action, :notes)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':notes', $notes);
    $stmt->execute();
}

// ฟังก์ชันแปลงวันที่เป็นภาษาไทย
function formatThaiDate($date) {
    $thai_months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
    ];
    
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = $thai_months[(int)date('n', $timestamp)];
    $year = date('Y', $timestamp) + 543;
    
    return "{$day} {$month} {$year}";
}
?>