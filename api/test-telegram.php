<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

requireLogin();

// รับข้อมูลจาก request
$input = json_decode(file_get_contents('php://input'), true);
$chat_id = $input['chat_id'] ?? '';

if (empty($chat_id)) {
    echo json_encode([
        'success' => false,
        'message' => 'กรุณาระบุ Chat ID'
    ]);
    exit;
}

// ตรวจสอบว่ามีการตั้งค่า Bot Token หรือไม่
if (empty(TELEGRAM_BOT_TOKEN) || TELEGRAM_BOT_TOKEN === 'YOUR_BOT_TOKEN_HERE') {
    echo json_encode([
        'success' => false,
        'message' => 'ยังไม่ได้ตั้งค่า Telegram Bot Token กรุณาติดต่อผู้ดูแลระบบ'
    ]);
    exit;
}

// สร้างข้อความทดสอบ
$user = getCurrentUser();
$test_message = "🔔 <b>ทดสอบการแจ้งเตือน</b>\n\n";
$test_message .= "สวัสดี คุณ{$user['first_name']} {$user['last_name']}\n\n";
$test_message .= "นี่คือข้อความทดสอบจากระบบ E-Saraban\n";
$test_message .= "หาก Chat ID ถูกต้อง คุณจะได้รับการแจ้งเตือนเมื่อมีเอกสารใหม่\n\n";
$test_message .= "⏰ เวลา: " . date('d/m/Y H:i:s') . "\n";
$test_message .= "✅ การตั้งค่าเรียบร้อยแล้ว";

// ส่งข้อความทดสอบ
$result = sendTelegramNotification($chat_id, $test_message);

if ($result && isset($result['ok']) && $result['ok'] === true) {
    echo json_encode([
        'success' => true,
        'message' => 'ส่งข้อความทดสอบสำเร็จ กรุณาตรวจสอบ Telegram ของคุณ'
    ]);
} else {
    $error_message = 'ไม่สามารถส่งข้อความได้';
    if (isset($result['description'])) {
        $error_message .= ': ' . $result['description'];
    }
    echo json_encode([
        'success' => false,
        'message' => $error_message
    ]);
}
?>
