<?php
require_once __DIR__ . '/config/database.php';

echo "<h2>แก้ไขปัญหา Foreign Key Constraints (เวอร์ชัน 2)</h2>";
echo "<hr>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h3>ขั้นตอนที่ 1: ตรวจสอบข้อมูลที่มีปัญหา</h3>";
    
    // ตรวจสอบ users ที่มี section_id ไม่ถูกต้อง
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN sections s ON u.section_id = s.id 
              WHERE u.section_id IS NOT NULL AND s.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $invalid_sections = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // ตรวจสอบ users ที่มี department_id ไม่ถูกต้อง
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              WHERE u.department_id IS NOT NULL AND d.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $invalid_departments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    // ตรวจสอบ users ที่มี position_id ไม่ถูกต้อง
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN positions p ON u.position_id = p.id 
              WHERE u.position_id IS NOT NULL AND p.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $invalid_positions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<p>ผู้ใช้ที่มี section_id ไม่ถูกต้อง: <strong>$invalid_sections</strong> รายการ</p>";
    echo "<p>ผู้ใช้ที่มี department_id ไม่ถูกต้อง: <strong>$invalid_departments</strong> รายการ</p>";
    echo "<p>ผู้ใช้ที่มี position_id ไม่ถูกต้อง: <strong>$invalid_positions</strong> รายการ</p>";
    
    echo "<h3>ขั้นตอนที่ 2: เพิ่มข้อมูลพื้นฐาน</h3>";
    
    // ตรวจสอบโครงสร้างตาราง departments
    $query = "SHOW COLUMNS FROM departments";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $dept_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $has_dept_description = false;
    foreach ($dept_columns as $col) {
        if ($col['Field'] === 'description') {
            $has_dept_description = true;
            break;
        }
    }
    
    // ตรวจสอบโครงสร้างตาราง positions
    $query = "SHOW COLUMNS FROM positions";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $pos_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $has_pos_description = false;
    foreach ($pos_columns as $col) {
        if ($col['Field'] === 'description') {
            $has_pos_description = true;
            break;
        }
    }
    
    // ตรวจสอบโครงสร้างตาราง sections
    $query = "SHOW COLUMNS FROM sections";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $sec_columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $has_sec_description = false;
    foreach ($sec_columns as $col) {
        if ($col['Field'] === 'description') {
            $has_sec_description = true;
            break;
        }
    }
    
    echo "<p><strong>โครงสร้างตาราง:</strong></p>";
    echo "<ul>";
    echo "<li>departments มี description: " . ($has_dept_description ? "✓" : "✗") . "</li>";
    echo "<li>positions มี description: " . ($has_pos_description ? "✓" : "✗") . "</li>";
    echo "<li>sections มี description: " . ($has_sec_description ? "✓" : "✗") . "</li>";
    echo "</ul>";
    
    // เพิ่ม departments พื้นฐาน
    $departments = [
        [1, 'ฝ่ายบริหารทั่วไป'],
        [2, 'ฝ่ายผลิตและจำหน่าย'],
        [3, 'ฝ่ายวิศวกรรม'],
        [4, 'ฝ่ายการเงินและบัญชี']
    ];
    
    if ($has_dept_description) {
        $departments = [
            [1, 'ฝ่ายบริหารทั่วไป', 'ฝ่ายบริหารทั่วไป'],
            [2, 'ฝ่ายผลิตและจำหน่าย', 'ฝ่ายผลิตและจำหน่าย'],
            [3, 'ฝ่ายวิศวกรรม', 'ฝ่ายวิศวกรรม'],
            [4, 'ฝ่ายการเงินและบัญชี', 'ฝ่ายการเงินและบัญชี']
        ];
        foreach ($departments as $dept) {
            $query = "INSERT IGNORE INTO departments (id, name, description) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($dept);
        }
    } else {
        foreach ($departments as $dept) {
            $query = "INSERT IGNORE INTO departments (id, name) VALUES (?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($dept);
        }
    }
    echo "<p style='color: green;'>✓ เพิ่มข้อมูล departments พื้นฐาน</p>";
    
    // เพิ่ม positions พื้นฐาน
    $positions = [
        [1, 'ผู้อำนวยการ', 1],
        [2, 'หัวหน้าฝ่าย', 2],
        [3, 'หัวหน้างาน', 3],
        [4, 'เจ้าหน้าที่', 4]
    ];
    
    if ($has_pos_description) {
        $positions = [
            [1, 'ผู้อำนวยการ', 1, 'ผู้อำนวยการกองการประปา'],
            [2, 'หัวหน้าฝ่าย', 2, 'หัวหน้าฝ่าย'],
            [3, 'หัวหน้างาน', 3, 'หัวหน้างาน'],
            [4, 'เจ้าหน้าที่', 4, 'เจ้าหน้าที่ทั่วไป']
        ];
        foreach ($positions as $pos) {
            $query = "INSERT IGNORE INTO positions (id, name, level, description) VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($pos);
        }
    } else {
        foreach ($positions as $pos) {
            $query = "INSERT IGNORE INTO positions (id, name, level) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($pos);
        }
    }
    echo "<p style='color: green;'>✓ เพิ่มข้อมูล positions พื้นฐาน</p>";
    
    // เพิ่ม sections พื้นฐาน
    $sections = [
        [1, 'งานสารบัญ', 1],
        [2, 'งานบุคคล', 1],
        [3, 'งานผลิต', 2],
        [4, 'งานจำหน่าย', 2],
        [5, 'งานวิศวกรรม', 3],
        [6, 'งานบัญชี', 4]
    ];
    
    if ($has_sec_description) {
        $sections = [
            [1, 'งานสารบัญ', 1, 'งานสารบัญและธุรการ'],
            [2, 'งานบุคคล', 1, 'งานบุคคล'],
            [3, 'งานผลิต', 2, 'งานผลิตน้ำ'],
            [4, 'งานจำหน่าย', 2, 'งานจำหน่ายน้ำ'],
            [5, 'งานวิศวกรรม', 3, 'งานวิศวกรรม'],
            [6, 'งานบัญชี', 4, 'งานบัญชี']
        ];
        foreach ($sections as $sec) {
            $query = "INSERT IGNORE INTO sections (id, name, department_id, description) VALUES (?, ?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($sec);
        }
    } else {
        foreach ($sections as $sec) {
            $query = "INSERT IGNORE INTO sections (id, name, department_id) VALUES (?, ?, ?)";
            $stmt = $db->prepare($query);
            $stmt->execute($sec);
        }
    }
    echo "<p style='color: green;'>✓ เพิ่มข้อมูล sections พื้นฐาน</p>";
    
    echo "<h3>ขั้นตอนที่ 3: แก้ไขข้อมูลที่มีปัญหา</h3>";
    
    // แก้ไข section_id ที่ไม่ถูกต้อง
    if ($invalid_sections > 0) {
        $query = "UPDATE users u 
                  LEFT JOIN sections s ON u.section_id = s.id 
                  SET u.section_id = NULL 
                  WHERE u.section_id IS NOT NULL AND s.id IS NULL";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo "<p style='color: blue;'>✓ แก้ไข section_id ที่ไม่ถูกต้อง: $invalid_sections รายการ</p>";
    }
    
    // แก้ไข department_id ที่ไม่ถูกต้อง
    if ($invalid_departments > 0) {
        $query = "UPDATE users u 
                  LEFT JOIN departments d ON u.department_id = d.id 
                  SET u.department_id = NULL 
                  WHERE u.department_id IS NOT NULL AND d.id IS NULL";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo "<p style='color: blue;'>✓ แก้ไข department_id ที่ไม่ถูกต้อง: $invalid_departments รายการ</p>";
    }
    
    // แก้ไข position_id ที่ไม่ถูกต้อง
    if ($invalid_positions > 0) {
        $query = "UPDATE users u 
                  LEFT JOIN positions p ON u.position_id = p.id 
                  SET u.position_id = NULL 
                  WHERE u.position_id IS NOT NULL AND p.id IS NULL";
        $stmt = $db->prepare($query);
        $stmt->execute();
        echo "<p style='color: blue;'>✓ แก้ไข position_id ที่ไม่ถูกต้อง: $invalid_positions รายการ</p>";
    }
    
    echo "<h3>ขั้นตอนที่ 4: เพิ่มข้อมูลประเภทเอกสารพื้นฐาน</h3>";
    
    // เพิ่มประเภทเอกสารพื้นฐาน
    $document_types = [
        [1, 'หนังสือราชการทั่วไป'],
        [2, 'หนังสือสั่งการ'],
        [3, 'หนังสือแจ้ง'],
        [4, 'หนังสือเชิญ'],
        [5, 'หนังสือขอความร่วมมือ'],
        [6, 'หนังสือตอบ'],
        [7, 'หนังสือรายงาน']
    ];
    
    foreach ($document_types as $type) {
        $query = "INSERT IGNORE INTO document_types (id, name) VALUES (?, ?)";
        $stmt = $db->prepare($query);
        $stmt->execute($type);
    }
    echo "<p style='color: green;'>✓ เพิ่มข้อมูลประเภทเอกสารพื้นฐาน</p>";
    
    echo "<h3>ขั้นตอนที่ 5: ตรวจสอบผลลัพธ์</h3>";
    
    // ตรวจสอบอีกครั้งหลังแก้ไข
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN sections s ON u.section_id = s.id 
              WHERE u.section_id IS NOT NULL AND s.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $remaining_invalid_sections = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN departments d ON u.department_id = d.id 
              WHERE u.department_id IS NOT NULL AND d.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $remaining_invalid_departments = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    $query = "SELECT COUNT(*) as count FROM users u 
              LEFT JOIN positions p ON u.position_id = p.id 
              WHERE u.position_id IS NOT NULL AND p.id IS NULL";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $remaining_invalid_positions = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($remaining_invalid_sections == 0 && $remaining_invalid_departments == 0 && $remaining_invalid_positions == 0) {
        echo "<p style='color: green; font-size: 18px;'><strong>✓ แก้ไขเรียบร้อยแล้ว! ไม่มีข้อมูลที่ขัดแย้งกับ Foreign Key Constraints</strong></p>";
        echo "<p><a href='admin/users.php' style='display: inline-block; padding: 10px 20px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px;'>ไปหน้าจัดการผู้ใช้</a></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ ยังมีข้อมูลที่มีปัญหาอยู่:</strong></p>";
        echo "<ul>";
        if ($remaining_invalid_sections > 0) echo "<li>section_id ไม่ถูกต้อง: $remaining_invalid_sections รายการ</li>";
        if ($remaining_invalid_departments > 0) echo "<li>department_id ไม่ถูกต้อง: $remaining_invalid_departments รายการ</li>";
        if ($remaining_invalid_positions > 0) echo "<li>position_id ไม่ถูกต้อง: $remaining_invalid_positions รายการ</li>";
        echo "</ul>";
        echo "<p><a href='fix_foreign_keys_v2.php' style='display: inline-block; padding: 10px 20px; background: #ef4444; color: white; text-decoration: none; border-radius: 8px;'>ลองแก้ไขอีกครั้ง</a></p>";
    }
    
    echo "<hr>";
    echo "<h3>สรุปข้อมูลในระบบ</h3>";
    
    // แสดงสรุปข้อมูล
    $tables = ['departments', 'positions', 'sections', 'users', 'document_types'];
    foreach ($tables as $table) {
        $query = "SELECT COUNT(*) as count FROM $table";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "<p><strong>$table:</strong> $count รายการ</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'><strong>เกิดข้อผิดพลาด:</strong> " . $e->getMessage() . "</p>";
    echo "<p><strong>รายละเอียด:</strong> " . $e->getTraceAsString() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขปัญหา Foreign Key Constraints v2</title>
    <style>
        body {
            font-family: 'Sarabun', Arial, sans-serif;
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
            background: #f3f4f6;
        }
        h2, h3 {
            color: #1f2937;
        }
        hr {
            border: none;
            border-top: 2px solid #e5e7eb;
            margin: 20px 0;
        }
        p {
            line-height: 1.6;
        }
        ul {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        li {
            margin: 10px 0;
        }
    </style>
</head>
<body>
</body>
</html>