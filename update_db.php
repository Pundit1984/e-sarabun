<?php
require_once __DIR__ . '/config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "กำลังอัปเดตฐานข้อมูล...<br>";
    
    // เพิ่มฟิลด์ใหม่
    $queries = [
        "ALTER TABLE documents ADD COLUMN registration_number VARCHAR(100) COMMENT 'เลขทะเบียน' AFTER receiver_section_id",
        "ALTER TABLE documents ADD COLUMN document_reference VARCHAR(100) COMMENT 'ที่' AFTER registration_number", 
        "ALTER TABLE documents ADD COLUMN document_date DATE COMMENT 'ลงวันที่' AFTER document_reference"
    ];
    
    foreach ($queries as $query) {
        try {
            $db->exec($query);
            echo "✅ รันคำสั่งสำเร็จ: " . substr($query, 0, 50) . "...<br>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
                echo "⚠️ ฟิลด์มีอยู่แล้ว: " . substr($query, 0, 50) . "...<br>";
            } else {
                echo "❌ ข้อผิดพลาด: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    // อัปเดตข้อมูลเดิม
    try {
        $db->exec("UPDATE documents SET document_date = DATE(created_at) WHERE document_date IS NULL");
        echo "✅ อัปเดตข้อมูลเดิมสำเร็จ<br>";
    } catch (PDOException $e) {
        echo "❌ ข้อผิดพลาดในการอัปเดตข้อมูล: " . $e->getMessage() . "<br>";
    }
    
    echo "<br>🎉 อัปเดตฐานข้อมูลเสร็จสิ้น!<br>";
    echo "<a href='documents/create.php'>ทดสอบสร้างเอกสารใหม่</a>";
    
} catch (Exception $e) {
    echo "❌ เกิดข้อผิดพลาด: " . $e->getMessage();
}
?>