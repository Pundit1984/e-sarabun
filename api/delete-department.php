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
    echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์ในการลบฝ่าย']);
    exit();
}

// ตรวจสอบ method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$department_id = $_POST['department_id'] ?? '';

if (empty($department_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสฝ่าย']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $db->beginTransaction();
    
    // ตรวจสอบฝ่าย
    $query = "SELECT * FROM departments WHERE id = :department_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $department_id);
    $stmt->execute();
    $department = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$department) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'ไม่พบฝ่ายที่ต้องการลบ']);
        exit();
    }
    
    // ตรวจสอบงานในฝ่าย
    $query = "SELECT COUNT(*) as count FROM sections WHERE department_id = :department_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $department_id);
    $stmt->execute();
    $sections_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // ตรวจสอบผู้ใช้ในฝ่าย
    $query = "SELECT COUNT(*) as count FROM users WHERE department_id = :department_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $department_id);
    $stmt->execute();
    $users_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // ตรวจสอบเอกสารที่ส่งถึงฝ่าย
    $query = "SELECT COUNT(*) as count FROM documents WHERE receiver_department_id = :department_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $department_id);
    $stmt->execute();
    $documents_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($sections_count > 0 || $users_count > 0 || $documents_count > 0) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        
        $reasons = [];
        if ($sections_count > 0) $reasons[] = "มีงาน {$sections_count} งาน";
        if ($users_count > 0) $reasons[] = "มีผู้ใช้ {$users_count} คน";
        if ($documents_count > 0) $reasons[] = "มีเอกสาร {$documents_count} เอกสาร";
        
        echo json_encode([
            'success' => false, 
            'message' => 'ไม่สามารถลบฝ่ายนี้ได้ เนื่องจาก' . implode(', ', $reasons),
            'details' => [
                'sections' => $sections_count,
                'users' => $users_count,
                'documents' => $documents_count
            ]
        ]);
        exit();
    }
    
    // ลบฝ่าย
    $query = "DELETE FROM departments WHERE id = :department_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $department_id);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบฝ่ายได้']);
        exit();
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'ลบฝ่าย "' . $department['name'] . '" เรียบร้อยแล้ว',
        'department_name' => $department['name']
    ]);
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    
    error_log("Error deleting department: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ']);
}
?>