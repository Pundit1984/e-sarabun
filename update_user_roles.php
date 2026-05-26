<?php
require_once 'config/database.php';

echo "<h2>อัพเดทโครงสร้างตาราง users - เพิ่มฟิลด์บทบาทใหม่</h2>\n";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<p>เชื่อมต่อฐานข้อมูลสำเร็จ</p>\n";
    
    // ตรวจสอบว่ามีคอลัมน์ user_role อยู่แล้วหรือไม่
    $check_column = "SHOW COLUMNS FROM users LIKE 'user_role'";
    $stmt = $db->prepare($check_column);
    $stmt->execute();
    $column_exists = $stmt->fetch();
    
    if ($column_exists) {
        echo "<p style='color: orange;'>⚠️ คอลัมน์ user_role มีอยู่แล้ว - ข้ามการเพิ่มคอลัมน์</p>\n";
    } else {
        echo "<p>🔄 เพิ่มคอลัมน์ user_role...</p>\n";
        
        // เพิ่มคอลัมน์ user_role
        $add_column = "ALTER TABLE users ADD COLUMN user_role ENUM(
            'ผู้บริหารสูงสุด',
            'หัวหน้าระดับฝ่าย', 
            'หัวหน้าระดับงาน',
            'เจ้าหน้าที่ธุรการหลัก',
            'เจ้าหน้าที่ธุรการฝ่าย/งาน',
            'เจ้าหน้าที่ทั่วไป'
        ) DEFAULT 'เจ้าหน้าที่ทั่วไป' AFTER role";
        
        $stmt = $db->prepare($add_column);
        $stmt->execute();
        
        echo "<p style='color: green;'>✅ เพิ่มคอลัมน์ user_role สำเร็จ</p>\n";
    }
    
    echo "<p>🔄 อัพเดทข้อมูลเดิมให้มีค่า user_role ตามตำแหน่ง...</p>\n";
    
    // อัพเดทข้อมูลเดิม
    $update_data = "UPDATE users SET user_role = CASE 
        WHEN role = 'admin' THEN 'ผู้บริหารสูงสุด'
        WHEN position_id IN (SELECT id FROM positions WHERE level = 1) THEN 'ผู้บริหารสูงสุด'
        WHEN position_id IN (SELECT id FROM positions WHERE level = 2) THEN 'หัวหน้าระดับฝ่าย'
        WHEN position_id IN (SELECT id FROM positions WHERE level = 3) THEN 'หัวหน้าระดับงาน'
        WHEN position_id IN (SELECT id FROM positions WHERE name LIKE '%สารบัญหลัก%') THEN 'เจ้าหน้าที่ธุรการหลัก'
        WHEN position_id IN (SELECT id FROM positions WHERE level = 4) THEN 'เจ้าหน้าที่ธุรการฝ่าย/งาน'
        ELSE 'เจ้าหน้าที่ทั่วไป'
    END";
    
    $stmt = $db->prepare($update_data);
    $stmt->execute();
    $affected_rows = $stmt->rowCount();
    
    echo "<p style='color: green;'>✅ อัพเดทข้อมูล $affected_rows รายการสำเร็จ</p>\n";
    
    // เพิ่ม comment
    echo "<p>🔄 เพิ่ม comment อธิบายการใช้งาน...</p>\n";
    
    $add_comments = [
        "ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'user') DEFAULT 'user' COMMENT 'ระดับสิทธิ์ระบบ: admin=ผู้ดูแลระบบ, user=ผู้ใช้ทั่วไป'",
        "ALTER TABLE users MODIFY COLUMN user_role ENUM(
            'ผู้บริหารสูงสุด',
            'หัวหน้าระดับฝ่าย', 
            'หัวหน้าระดับงาน',
            'เจ้าหน้าที่ธุรการหลัก',
            'เจ้าหน้าที่ธุรการฝ่าย/งาน',
            'เจ้าหน้าที่ทั่วไป'
        ) DEFAULT 'เจ้าหน้าที่ทั่วไป' COMMENT 'บทบาทการทำงาน'"
    ];
    
    foreach ($add_comments as $comment_sql) {
        $stmt = $db->prepare($comment_sql);
        $stmt->execute();
    }
    
    echo "<p style='color: green;'>✅ เพิ่ม comment สำเร็จ</p>\n";
    
    // แสดงข้อมูลผู้ใช้หลังอัพเดท
    echo "<h3>ข้อมูลผู้ใช้หลังอัพเดท:</h3>\n";
    $query = "SELECT id, username, first_name, last_name, role, user_role, 
              p.name as position_name, p.level as position_level
              FROM users u 
              LEFT JOIN positions p ON u.position_id = p.id 
              ORDER BY u.id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
    echo "<tr style='background-color: #f0f0f0;'>";
    echo "<th>ID</th><th>ชื่อผู้ใช้</th><th>ชื่อ-นามสกุล</th><th>ระดับ (เดิม)</th><th>บทบาท (ใหม่)</th><th>ตำแหน่ง</th>";
    echo "</tr>\n";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้ทั่วไป') . "</td>";
        echo "<td>" . htmlspecialchars($user['user_role'] ?? '-') . "</td>";
        echo "<td>" . htmlspecialchars($user['position_name'] ?? '-') . "</td>";
        echo "</tr>\n";
    }
    echo "</table>\n";
    
    echo "<h3 style='color: green;'>🎉 อัพเดทโครงสร้างฐานข้อมูลเสร็จสิ้น!</h3>\n";
    echo "<p><strong>สิ่งที่เปลี่ยนแปลง:</strong></p>\n";
    echo "<ul>\n";
    echo "<li>เพิ่มฟิลด์ 'user_role' สำหรับบทบาทการทำงาน 6 ประเภท</li>\n";
    echo "<li>ฟิลด์ 'role' เดิมยังคงใช้สำหรับระดับสิทธิ์ระบบ (admin/user)</li>\n";
    echo "<li>อัพเดทข้อมูลเดิมให้มีค่า user_role ตามตำแหน่งและสิทธิ์</li>\n";
    echo "<li>เพิ่ม comment อธิบายการใช้งานแต่ละฟิลด์</li>\n";
    echo "</ul>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ เกิดข้อผิดพลาด: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    echo "<p>กรุณาตรวจสอบการเชื่อมต่อฐานข้อมูลและลองใหม่</p>\n";
}
?>