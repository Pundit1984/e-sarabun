<?php
require_once __DIR__ . '/config/database.php';

echo "<h2>แก้ไขปัญหา Duplicate Document Number</h2>";
echo "<hr>";

try {
    $database = new Database();
    $db = $database->getConnection();
    
    echo "<h3>ขั้นตอนที่ 1: ตรวจสอบข้อมูลที่ซ้ำกัน</h3>";
    
    // ตรวจสอบข้อมูลที่ซ้ำกัน
    $query = "SELECT document_number, COUNT(*) as count, GROUP_CONCAT(id) as ids
              FROM documents 
              GROUP BY document_number 
              HAVING count > 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($duplicates)) {
        echo "<p style='color: green;'>✓ ไม่พบข้อมูลที่ซ้ำกัน</p>";
    } else {
        echo "<p style='color: orange;'>⚠ พบข้อมูลที่ซ้ำกัน " . count($duplicates) . " รายการ:</p>";
        echo "<ul>";
        foreach ($duplicates as $dup) {
            echo "<li>เลขที่: {$dup['document_number']} (ซ้ำ {$dup['count']} ครั้ง, IDs: {$dup['ids']})</li>";
        }
        echo "</ul>";
        
        echo "<h3>ขั้นตอนที่ 2: ลบข้อมูลที่ซ้ำกัน (เก็บเฉพาะรายการแรก)</h3>";
        
        try {
            $db->beginTransaction();
            
            foreach ($duplicates as $dup) {
                $ids = explode(',', $dup['ids']);
                // เก็บ ID แรก ลบที่เหลือ
                $keep_id = array_shift($ids);
                
                if (!empty($ids)) {
                    $ids_to_delete = implode(',', $ids);
                    
                    // ลบ tracking records ที่เกี่ยวข้อง
                    $delete_tracking = "DELETE FROM document_tracking WHERE document_id IN ($ids_to_delete)";
                $db->exec($delete_tracking);
                
                // ลบ notifications ที่เกี่ยวข้อง
                $delete_notifications = "DELETE FROM notifications WHERE document_id IN ($ids_to_delete)";
                $db->exec($delete_notifications);
                
                // ลบเอกสารที่ซ้ำ
                $delete_docs = "DELETE FROM documents WHERE id IN ($ids_to_delete)";
                $db->exec($delete_docs);
                
                echo "<p style='color: blue;'>✓ ลบเอกสารที่ซ้ำกัน: {$dup['document_number']} (เก็บ ID: $keep_id, ลบ IDs: $ids_to_delete)</p>";
            }
        }
        
        $db->commit();
        echo "<p style='color: green;'><strong>✓ ลบข้อมูลที่ซ้ำกันเรียบร้อยแล้ว</strong></p>";
    }
    
    echo "<h3>ขั้นตอนที่ 3: เพิ่ม Unique Index</h3>";
    
    // ตรวจสอบว่ามี unique index อยู่แล้วหรือไม่
    $check_index = "SHOW INDEX FROM documents WHERE Key_name = 'idx_document_number_unique'";
    $stmt = $db->prepare($check_index);
    $stmt->execute();
    $index_exists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($index_exists) {
        echo "<p style='color: green;'>✓ Unique Index มีอยู่แล้ว</p>";
    } else {
        try {
            $add_index = "ALTER TABLE documents ADD UNIQUE INDEX idx_document_number_unique (document_number)";
            $db->exec($add_index);
            echo "<p style='color: green;'>✓ เพิ่ม Unique Index เรียบร้อยแล้ว</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                echo "<p style='color: red;'>✗ ยังมีข้อมูลซ้ำอยู่ กรุณารีเฟรชหน้านี้อีกครั้ง</p>";
            } else {
                echo "<p style='color: red;'>✗ เกิดข้อผิดพลาด: " . $e->getMessage() . "</p>";
            }
        }
    }
    
    echo "<h3>ขั้นตอนที่ 4: เพิ่ม Index เพิ่มเติมเพื่อเพิ่มประสิทธิภาพ</h3>";
    
    // ตรวจสอบและเพิ่ม index สำหรับการค้นหา
    $check_index2 = "SHOW INDEX FROM documents WHERE Key_name = 'idx_document_type_created'";
    $stmt = $db->prepare($check_index2);
    $stmt->execute();
    $index2_exists = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($index2_exists) {
        echo "<p style='color: green;'>✓ Performance Index มีอยู่แล้ว</p>";
    } else {
        try {
            $add_index2 = "ALTER TABLE documents ADD INDEX idx_document_type_created (document_type_id, created_at)";
            $db->exec($add_index2);
            echo "<p style='color: green;'>✓ เพิ่ม Performance Index เรียบร้อยแล้ว</p>";
        } catch (PDOException $e) {
            echo "<p style='color: orange;'>⚠ ไม่สามารถเพิ่ม Performance Index: " . $e->getMessage() . "</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>สรุปผลการแก้ไข</h3>";
    
    // นับจำนวนเอกสารทั้งหมด
    $count_query = "SELECT COUNT(*) as total FROM documents";
    $stmt = $db->prepare($count_query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo "<p><strong>จำนวนเอกสารทั้งหมด:</strong> " . $result['total'] . " รายการ</p>";
    
    // ตรวจสอบอีกครั้งว่ายังมีข้อมูลซ้ำหรือไม่
    $query = "SELECT document_number, COUNT(*) as count 
              FROM documents 
              GROUP BY document_number 
              HAVING count > 1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $remaining_duplicates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($remaining_duplicates)) {
        echo "<p style='color: green; font-size: 18px;'><strong>✓ แก้ไขเรียบร้อยแล้ว! ไม่มีข้อมูลซ้ำกันในระบบ</strong></p>";
        echo "<p><a href='dashboard.php' style='display: inline-block; padding: 10px 20px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px;'>กลับสู่หน้าหลัก</a></p>";
    } else {
        echo "<p style='color: red;'><strong>✗ ยังมีข้อมูลซ้ำอยู่ " . count($remaining_duplicates) . " รายการ</strong></p>";
        echo "<p><a href='fix_duplicate_documents.php' style='display: inline-block; padding: 10px 20px; background: #ef4444; color: white; text-decoration: none; border-radius: 8px;'>รีเฟรชและแก้ไขอีกครั้ง</a></p>";
    }
    
} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollback();
    }
    echo "<p style='color: red;'><strong>เกิดข้อผิดพลาด:</strong> " . $e->getMessage() . "</p>";
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขปัญหา Duplicate Document Number</title>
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
