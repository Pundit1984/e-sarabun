<?php
require_once 'config/database.php';

echo "<h2>🔧 แก้ไขปัญหา user_role column</h2>\n";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<p>✅ เชื่อมต่อฐานข้อมูลสำเร็จ</p>\n";
    
    // ตรวจสอบว่ามีคอลัมน์ user_role หรือไม่
    echo "<p>🔍 ตรวจสอบคอลัมน์ user_role...</p>\n";
    
    $check_column = "SHOW COLUMNS FROM users LIKE 'user_role'";
    $stmt = $db->prepare($check_column);
    $stmt->execute();
    $column_exists = $stmt->fetch();
    
    if ($column_exists) {
        echo "<p style='color: green;'>✅ คอลัมน์ user_role มีอยู่แล้ว</p>\n";
        
        // แสดงข้อมูลคอลัมน์
        echo "<p><strong>ข้อมูลคอลัมน์:</strong></p>\n";
        echo "<ul>\n";
        echo "<li>Field: " . htmlspecialchars($column_exists['Field']) . "</li>\n";
        echo "<li>Type: " . htmlspecialchars($column_exists['Type']) . "</li>\n";
        echo "<li>Default: " . htmlspecialchars($column_exists['Default'] ?? 'NULL') . "</li>\n";
        echo "</ul>\n";
        
    } else {
        echo "<p style='color: orange;'>⚠️ คอลัมน์ user_role ไม่มี - กำลังเพิ่ม...</p>\n";
        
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
        
        // อัพเดทข้อมูลเดิม
        echo "<p>🔄 อัพเดทข้อมูลเดิม...</p>\n";
        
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
    }
    
    // ตรวจสอบข้อมูลผู้ใช้หลังแก้ไข
    echo "<h3>📊 ข้อมูลผู้ใช้ปัจจุบัน</h3>\n";
    $query = "SELECT id, username, first_name, last_name, role, user_role FROM users ORDER BY id";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($users)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>\n";
        echo "<tr style='background-color: #f0f0f0;'>";
        echo "<th>ID</th><th>ชื่อผู้ใช้</th><th>ชื่อ-นามสกุล</th><th>ระดับ</th><th>บทบาท</th>";
        echo "</tr>\n";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ใช้ทั่วไป') . "</td>";
            echo "<td>" . htmlspecialchars($user['user_role'] ?? 'เจ้าหน้าที่ทั่วไป') . "</td>";
            echo "</tr>\n";
        }
        echo "</table>\n";
    }
    
    echo "<h3 style='color: green;'>🎉 แก้ไขเสร็จสิ้น!</h3>\n";
    echo "<p>ตอนนี้คุณสามารถใช้งานหน้าจัดการผู้ใช้ได้แล้ว</p>\n";
    echo "<p><a href='admin/users.php' style='background: #3B82F6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>ไปที่หน้าจัดการผู้ใช้</a></p>\n";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ เกิดข้อผิดพลาด: " . htmlspecialchars($e->getMessage()) . "</p>\n";
    
    // แสดงข้อมูลเพิ่มเติมสำหรับการแก้ไข
    echo "<h3>🔧 วิธีแก้ไขด้วยตนเอง</h3>\n";
    echo "<p>หากเกิดข้อผิดพลาด คุณสามารถรัน SQL นี้ใน phpMyAdmin:</p>\n";
    echo "<pre style='background: #f5f5f5; padding: 10px; border-radius: 5px;'>";
    echo "ALTER TABLE users ADD COLUMN user_role ENUM(\n";
    echo "    'ผู้บริหารสูงสุด',\n";
    echo "    'หัวหน้าระดับฝ่าย',\n";
    echo "    'หัวหน้าระดับงาน',\n";
    echo "    'เจ้าหน้าที่ธุรการหลัก',\n";
    echo "    'เจ้าหน้าที่ธุรการฝ่าย/งาน',\n";
    echo "    'เจ้าหน้าที่ทั่วไป'\n";
    echo ") DEFAULT 'เจ้าหน้าที่ทั่วไป' AFTER role;\n";
    echo "</pre>\n";
}
?>