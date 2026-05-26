<?php
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$department_id = $_GET['department_id'] ?? '';

if (empty($department_id)) {
    echo json_encode(['sections' => []]);
    exit();
}

$database = new Database();
$db = $database->getConnection();

$query = "SELECT * FROM sections WHERE department_id = :department_id ORDER BY name";
$stmt = $db->prepare($query);
$stmt->bindParam(':department_id', $department_id);
$stmt->execute();
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['sections' => $sections]);
?>