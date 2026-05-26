<?php
// ไฟล์สำหรับสร้างผู้ใช้ admin ใหม่
require_once __DIR__ . '/config/database.php';

$database = new Database();
$db = $database->getConnection();

// สร้างรหัสผ่านที่เข้ารหัสแล้ว
$password = 'admin123';
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

echo "รหัสผ่านที่เข้ารหัส: " . $hashed_password . "\n\n";

// ลบผู้ใช้ admin เก่า (ถ้ามี)
$query = "DELETE FROM users WHERE username = 'admin'";
$stmt = $db->prepare($query);
$stmt->execute();

// สร้างผู้ใช้ admin ใหม่
$query = "INSERT INTO users (username, password, email, first_name, last_name, role, position_id, department_id) 
          VALUES ('admin', :password, 'admin@phuket.go.th', 'ผู้ดูแล', 'ระบบ', 'admin', 1, 1)";

$stmt = $db->prepare($query);
$stmt->bindParam(':password', $hashed_password);

if ($stmt->execute()) {
    echo "สร้างผู้ใช้ admin เรียบร้อยแล้ว\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
} else {
    echo "เกิดข้อผิดพลาดในการสร้างผู้ใช้\n";
    print_r($stmt->errorInfo());
}
?>