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
    
    // ตรวจสอบเอกสารและสิทธิ์การเข้าถึง
    $query = "SELECT d.*, dt.name as document_type_name,
                     CONCAT(u.first_name, ' ', u.last_name) as sender_name
              FROM documents d 
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              LEFT JOIN users u ON d.sender_id = u.id
              WHERE d.id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    $document = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$document) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'ไม่พบเอกสารที่ต้องการรับทราบ']);
        exit();
    }
    
    // ตรวจสอบสิทธิ์การเข้าถึงเอกสาร
    if (!checkDocumentAccess($user['id'], $document_id)) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'คุณไม่มีสิทธิ์เข้าถึงเอกสารนี้']);
        exit();
    }
    
    // ตรวจสอบสถานะเอกสาร (ต้องเป็น sent)
    if ($document['status'] !== 'sent') {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        echo json_encode(['success' => false, 'message' => 'เอกสารนี้ไม่สามารถรับทราบได้ (สถานะไม่ถูกต้อง)']);
        exit();
    }
    
    // ตรวจสอบว่าผู้ใช้รับทราบแล้วหรือยัง
    $query = "SELECT COUNT(*) as count FROM document_tracking 
              WHERE document_id = :document_id AND user_id = :user_id AND action = 'รับทราบเอกสาร'";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $already_acknowledged = $stmt->fetch(PDO::FETCH_ASSOC)['count'] > 0;
    
    if ($already_acknowledged) {
        if ($db->inTransaction()) {
            $db->rollback();
        }
        echo json_encode(['success' => false, 'message' => 'คุณได้รับทราบเอกสารนี้แล้ว']);
        exit();
    }
    
    // อัพเดทสถานะเอกสารเป็น 'received' และบันทึกเวลาที่รับทราบ
    $query = "UPDATE documents SET status = 'received', received_date = NOW() WHERE id = :document_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':document_id', $document_id);
    $stmt->execute();
    
    // บันทึกการติดตาม
    $notes = 'รับทราบเอกสาร "' . $document['title'] . '" เมื่อ ' . date('d/m/Y H:i:s');
    logDocumentAction($document_id, $user['id'], 'รับทราบเอกสาร', $notes, $db);
    
    // แจ้งเตือนผู้ส่ง
    $notification_title = 'มีผู้รับทราบเอกสาร';
    $notification_message = $user['first_name'] . ' ' . $user['last_name'] . ' ได้รับทราบเอกสาร "' . $document['title'] . '" แล้ว';
    sendNotification($document['sender_id'], $document_id, $notification_title, $notification_message, $db);
    
    // ส่งการแจ้งเตือนผ่าน Telegram ให้ผู้ส่งเอกสาร
    $query = "SELECT telegram_chat_id, CONCAT(first_name, ' ', last_name) as full_name 
              FROM users WHERE id = :sender_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':sender_id', $document['sender_id']);
    $stmt->execute();
    $sender = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($sender && !empty($sender['telegram_chat_id'])) {
        $telegram_message = "📬 <b>มีผู้รับทราบเอกสาร</b>\n\n";
        $telegram_message .= "👤 <b>ผู้รับทราบ:</b> {$user['first_name']} {$user['last_name']}\n";
        $telegram_message .= "📄 <b>เอกสาร:</b> {$document['title']}\n";
        $telegram_message .= "🔢 <b>เลขที่:</b> {$document['document_number']}\n";
        $telegram_message .= "📋 <b>ประเภท:</b> {$document['document_type_name']}\n";
        $telegram_message .= "⏰ <b>เวลา:</b> " . date('d/m/Y H:i:s') . "\n\n";
        $telegram_message .= "✅ เอกสารได้รับการรับทราบเรียบร้อยแล้ว";
        
        sendTelegramNotification($sender['telegram_chat_id'], $telegram_message);
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true, 
        'message' => 'รับทราบเอกสารเรียบร้อยแล้ว',
        'document_title' => $document['title'],
        'acknowledged_at' => date('d/m/Y H:i:s')
    ]);
    
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollback();
    }
    
    error_log("Error acknowledging document: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในระบบ']);
}
?>