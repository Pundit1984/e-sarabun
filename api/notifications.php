<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$user = getCurrentUser();
$database = new Database();
$db = $database->getConnection();

// ดึงการแจ้งเตือน
$query = "SELECT n.*, d.document_number, d.title as document_title
          FROM notifications n
          LEFT JOIN documents d ON n.document_id = d.id
          WHERE n.user_id = :user_id
          ORDER BY n.created_at DESC
          LIMIT 20";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// นับการแจ้งเตือนที่ยังไม่อ่าน
$query = "SELECT COUNT(*) as unread_count FROM notifications WHERE user_id = :user_id AND is_read = 0";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$unread_count = $stmt->fetch(PDO::FETCH_ASSOC)['unread_count'];

// แปลงวันที่เป็นรูปแบบที่อ่านง่าย
foreach ($notifications as &$notification) {
    $notification['created_at'] = formatThaiDate($notification['created_at']);
}

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $unread_count
]);
?>