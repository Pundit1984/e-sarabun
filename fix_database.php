<?php
require_once __DIR__ . '/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h2>🔧 แก้ไขฐานข้อมูล</h2>";
    
    // ตรวจสอบว่ามีฟิลด์อยู่แล้วหรือไม่
    $checkQuery = "SHOW COLUMNS FROM documents LIKE 'registration_number'";
    $result = $db->query($checkQuery);
    
    if ($result->rowCount() > 0) {
        echo "✅ ฟิลด์ registration_number มีอยู่แล้ว<br>";
    } else {
        echo "❌ ไม่พบฟิลด์ registration_number<br>";
        echo "🔄 กำลังเพิ่มฟิลด์...<br>";
        
        // เพิ่มฟิลด์ทีละอัน
        $queries = [
            "registration_number" => "ALTER TABLE documents ADD COLUMN registration_number VARCHAR(100) NULL",
            "document_reference" => "ALTER TABLE documents ADD COLUMN document_reference VARCHAR(100) NULL", 
            "document_date" => "ALTER TABLE documents ADD COLUMN document_date DATE NULL"
        ];
        
        foreach ($queries as $field => $query) {
            try {
                // ตรวจสอบก่อนว่ามีฟิลด์นี้หรือไม่
                $checkField = "SHOW COLUMNS FROM documents LIKE '$field'";
                $fieldResult = $db->query($checkField);
                
                if ($fieldResult->rowCount() == 0) {
                    $db->exec($query);
                    echo "✅ เพิ่มฟิลด์ $field สำเร็จ<br>";
                } else {
                    echo "⚠️ ฟิลด์ $field มีอยู่แล้ว<br>";
                }
                
                // หน่วงเวลาเล็กน้อย
                usleep(100000); // 0.1 วินาที
                
            } catch (PDOException $e) {
                echo "❌ ข้อผิดพลาดในการเพิ่มฟิลด์ $field: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    // ตรวจสอบโครงสร้างตารางปัจจุบัน
    echo "<br><h3>📋 โครงสร้างตาราง documents:</h3>";
    $columns = $db->query("SHOW COLUMNS FROM documents");
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    while ($column = $columns->fetch(PDO::FETCH_ASSOC)) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br>🎉 <strong>เสร็จสิ้น!</strong><br>";
    echo "<a href='documents/create.php' style='background: #3b82f6; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>ทดสอบสร้างเอกสาร</a>";
    
} catch (Exception $e) {
    echo "❌ เกิดข้อผิดพลาด: " . $e->getMessage() . "<br>";
    echo "<br><strong>💡 คำแนะนำ:</strong><br>";
    echo "1. รีสตาร์ท MySQL ใน XAMPP Control Panel<br>";
    echo "2. รอสักครู่แล้วลองใหม่<br>";
    echo "3. หรือเพิ่มฟิลด์ผ่าน phpMyAdmin แทน<br>";
}
?>

<style>
body { font-family: 'Sarabun', sans-serif; margin: 20px; }
table { width: 100%; }
th, td { padding: 8px; text-align: left; }
th { background-color: #f3f4f6; }
</style>