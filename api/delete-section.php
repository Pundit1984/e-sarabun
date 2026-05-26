<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

// ตรวจสอบการเข้าสู่ระบบ
if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

$user = getCurrentUser();

// ตรวจสอบสิทธิ์ admin
if (!hasPermission('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์ในการลบงาน']);
    exit();
}

// ตรวจสอบ method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$section_id = $_POST['section_id'] ?? '';

if (empty($section_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสงาน']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $db->beginTransaction();
    
    // ตรวจสอบงาน
    $query = "SELECT s.*, d.name as department_name FROM sections s 
              LEFT JOIN departments d ON s.department_id = d.id 
              WHERE s.id = :section_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->execute();
    $section = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$section) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'ไม่พบงานที่ต้องการลบ']);
        exit();
    }
    
    // ตรวจสอบผู้ใช้ในงาน
    $query = "SELECT COUNT(*) as count FROM users WHERE section_id = :section_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->execute();
    $users_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // ตรวจสอบเอกสารที่ส่งถึงงาน
    $query = "SELECT COUNT(*) as count FROM documents WHERE receiver_section_id = :section_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->execute();
    $documents_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($users_count > 0 || $documents_count > 0) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        
        $reasons = [];
        if ($users_count > 0) $reasons[] = "มีผู้ใช้ {$users_count} คน";
        if ($documents_count > 0) $reasons[] = "มีเอกสาร {$documents_count} เอกสาร";
        
        echo json_encode([
            'success' => false, 
            'message' => 'ไม่สามารถลบงานนี้ได้ เนื่องจาก' . implode(', ', $reasons),
            'details' => [
                'users' => $users_count,
                'documents' => $documents_count
            ]
        ]);
        exit();
    }
    
    // ลบงาน
    $query = "DELETE FROM sections WHERE id = :section_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบงานได้']);
        exit();
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'ลบงาน "' . $section['name'] . '" เรียบร้อยแล้ว',
        'section_name' => $section['name'],
        'department_name' => $section['department_name']
    ]);
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    
    error_log("Error deleting section: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ']);
}
?>