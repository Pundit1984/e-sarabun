<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$user = getCurrentUser();
if (!hasPermission('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$user_id = $input['user_id'] ?? '';

if (empty($user_id) || !is_numeric($user_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
    exit();
}

// ป้องกันการลบตัวเอง
if ($user_id == $user['id']) {
    echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบบัญชีของตัวเองได้']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // ตรวจสอบว่าผู้ใช้มีอยู่จริงหรือไม่
    $query = "SELECT id, first_name, last_name FROM users WHERE id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $target_user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$target_user) {
        echo json_encode(['success' => false, 'message' => 'ไม่พบผู้ใช้ที่ต้องการลบ']);
        exit();
    }
    
    // ตรวจสอบว่าผู้ใช้มีเอกสารที่เกี่ยวข้องหรือไม่
    $query = "SELECT COUNT(*) as count FROM documents WHERE sender_id = :user_id OR created_by = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $document_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($document_count > 0) {
        echo json_encode([
            'success' => false, 
            'message' => "ไม่สามารถลบผู้ใช้ได้ เนื่องจากมีเอกสารที่เกี่ยวข้อง ($document_count เอกสาร)\nกรุณาปิดใช้งานบัญชีแทน"
        ]);
        exit();
    }
    
    // ลบผู้ใช้
    try {
        $db->beginTransaction();
        
        // ลบการแจ้งเตือน
        $query = "DELETE FROM notifications WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        // ลบการติดตามเอกสาร
        $query = "DELETE FROM document_tracking WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        // ลบผู้ใช้
        $query = "DELETE FROM users WHERE id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        
        $db->commit();
        
        echo json_encode([
            'success' => true, 
            'message' => 'ลบผู้ใช้ ' . $target_user['first_name'] . ' ' . $target_user['last_name'] . ' เรียบร้อยแล้ว'
        ]);
        
    } catch (Exception $e) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        throw $e;
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
}
?>