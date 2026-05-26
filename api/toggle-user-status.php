<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn() || !hasPermission('admin')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'ไม่มีสิทธิ์เข้าถึง']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);
$user_id = $input['user_id'] ?? '';
$is_active = $input['is_active'] ?? false;

if (empty($user_id)) {
    echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลผู้ใช้']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$query = "UPDATE users SET is_active = :is_active WHERE id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':is_active', $is_active, PDO::PARAM_BOOL);
$stmt->bindParam(':user_id', $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'เปลี่ยนสถานะผู้ใช้เรียบร้อยแล้ว']);
} else {
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะ']);
}
?>