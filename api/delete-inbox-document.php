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

// ตรวจสอบสิทธิ์การลบเอกสารกล่องขาเข้า
if (!hasPermission('delete_inbox_document')) {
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
    
    // ตรวจสอบเอกสาร (ไม่จำกัด sender_id เพราะเป็นเอกสารขาเข้า)
    $query = "SELECT * FROM documents WHERE id = :document_id AND status IN ('sent', 'received')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'ไม่พบเอกสารที่ต้องการลบ']);
        exit();
    }
    
    // ลบไฟล์แนบหลัก (ถ้ามี)
    if (!empty($document['file_path']) && file_exists(__DIR__ . '/../' . $document['file_path'])) {
        unlink(__DIR__ . '/../' . $document['file_path']);
    }
    
    // ลบไฟล์แนบจาก document_attachments (ถ้ามี)
    $attachQuery = "SELECT file_path FROM document_attachments WHERE document_id = :document_id";
    $attachStmt = $db->prepare($attachQuery);
    $attachStmt->bindParam(':document_id', $document_id);
    $attachStmt->execute();
    $attachments = $attachStmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($attachments as $attach) {
        if (!empty($attach['file_path']) && file_exists(__DIR__ . '/../' . $attach['file_path'])) {
            unlink(__DIR__ . '/../' . $attach['file_path']);
        }
    }
    
    // ลบ attachments จากฐานข้อมูล
    $deleteAttachQuery = "DELETE FROM document_attachments WHERE document_id = :document_id";
    $deleteAttachStmt = $db->prepare($deleteAttachQuery);
    $deleteAttachStmt->bindParam(':document_id', $document_id);
    $deleteAttachStmt->execute();
    
    // ลบการติดตามเอกสาร
    $query = "DELETE FROM document_tracking WHERE document_id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    
    // ลบเอกสาร
    $query = "DELETE FROM documents WHERE id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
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
    
    // Log การลบ
    error_log("User {$user['id']} ({$user['username']}) deleted inbox document ID: {$document_id}");
    
    echo json_encode([
        'success' => true, 
        'message' => 'ลบเอกสารเรียบร้อยแล้ว',
        'document_number' => $document['document_number'] ?? '',
        'document_title' => $document['title']
    ]);
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollback();
    }
    
    error_log("Error deleting inbox document: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ: ' . $e->getMessage()]);
}
?>
