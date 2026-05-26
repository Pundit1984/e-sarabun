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

// ตรวจสอบสิทธิ์การลบเอกสารร่าง
if (!hasPermission('delete_draft_document')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์ลบเอกสาร']);
    exit();
}

// ตรวจสอบ method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$document_id = $_POST['document_id'] ?? '';

if (empty($document_id)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสเอกสาร']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $db->beginTransaction();
    
    // ตรวจสอบเอกสาร
    $query = "SELECT * FROM documents WHERE id = :document_id AND sender_id = :user_id AND status = 'draft'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'ไม่พบเอกสารร่างที่ต้องการลบ']);
        exit();
    }
    
    // ลบไฟล์แนบ (ถ้ามี)
    if (!empty($document['file_path']) && file_exists(__DIR__ . '/../' . $document['file_path'])) {
        unlink(__DIR__ . '/../' . $document['file_path']);
    }
    
    // ลบการติดตามเอกสาร
    $query = "DELETE FROM document_tracking WHERE document_id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    
    // ลบเอกสาร
    $query = "DELETE FROM documents WHERE id = :document_id AND sender_id = :user_id AND status = 'draft'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    
    if ($stmt->rowCount() === 0) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบเอกสารได้']);
        exit();
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'ลบเอกสารร่างเรียบร้อยแล้ว',
        'document_number' => $document['document_number']
    ]);
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    
    error_log("Error deleting draft document: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ']);
}
?>