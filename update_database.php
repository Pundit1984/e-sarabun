<?php
/**
 * Database Update Script
 * แก้ไขโครงสร้างตาราง documents เพื่อรองรับการส่งเอกสารไปยังหลายหน่วยงาน
 * 
 * วิธีใช้: เปิดไฟล์นี้ในเบราว์เซอร์ http://localhost/e-sarabun/update_database.php
 */

require_once __DIR__ . '/config/database.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อัปเดตฐานข้อมูล - E-Saraban</title>
    <style>
        body {
            font-family: 'Sarabun', Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        h1 {
            color: #2563eb;
            margin-bottom: 20px;
        }
        .step {
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #cbd5e1;
            background: #f8fafc;
        }
        .success {
            border-left-color: #10b981;
            background: #f0fdf4;
            color: #065f46;
        }
        .error {
            border-left-color: #ef4444;
            background: #fef2f2;
            color: #991b1b;
        }
        .info {
            border-left-color: #3b82f6;
            background: #eff6ff;
            color: #1e40af;
        }
        pre {
            background: #1e293b;
            color: #e2e8f0;
            padding: 10px;
            border-radius: 4px;
            overflow-x: auto;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #1d4ed8;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 อัปเดตโครงสร้างฐานข้อมูล</h1>
        <p>สคริปต์นี้จะแก้ไขตาราง <code>documents</code> เพื่อรองรับการส่งเอกสารไปยังหลายหน่วยงานโดยไม่เกิด duplicate key error</p>
        
        <?php
        $database = new Database();
        $db = $database->getConnection();
        $errors = [];
        $success = [];
        
        try {
            // MySQL DDL statements (ALTER TABLE) cause implicit commit, so we cannot wrap them in a single transaction.
            // unique checks are implemented in each step.
            
            // Step 1: ตรวจสอบว่ามีคอลัมน์ parent_document_id หรือยัง
            echo '<div class="step info"><strong>ขั้นตอนที่ 1:</strong> ตรวจสอบโครงสร้างตารางปัจจุบัน...</div>';
            
            $stmt = $db->query("SHOW COLUMNS FROM documents LIKE 'parent_document_id'");
            $has_parent_column = $stmt->rowCount() > 0;
            
            if ($has_parent_column) {
                echo '<div class="step info">คอลัมน์ parent_document_id มีอยู่แล้ว (ข้าม)</div>';
            } else {
                echo '<div class="step info">กำลังเพิ่มคอลัมน์ parent_document_id...</div>';
                $db->exec("ALTER TABLE documents ADD COLUMN parent_document_id INT NULL");
                echo '<div class="step success">✓ เพิ่มคอลัมน์ parent_document_id สำเร็จ</div>';
            }
            
            // Step 2: เพิ่ม foreign key constraint
            echo '<div class="step info"><strong>ขั้นตอนที่ 2:</strong> เพิ่ม foreign key constraint...</div>';
            
            // ตรวจสอบว่า foreign key มีอยู่แล้วหรือไม่
            $stmt = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS 
                               WHERE TABLE_SCHEMA = 'e_saraban' 
                               AND TABLE_NAME = 'documents' 
                               AND CONSTRAINT_NAME LIKE '%parent_document_id%'");
            $has_fk = $stmt->rowCount() > 0;
            
            if (!$has_fk && !$has_parent_column) {
                $db->exec("ALTER TABLE documents ADD FOREIGN KEY (parent_document_id) REFERENCES documents(id) ON DELETE CASCADE");
                echo '<div class="step success">✓ เพิ่ม foreign key constraint สำเร็จ</div>';
            } else {
                echo '<div class="step info">Foreign key constraint มีอยู่แล้ว (ข้าม)</div>';
            }
            
            // Step 3: แก้ไข document_number ให้เป็น NULL ได้
            echo '<div class="step info"><strong>ขั้นตอนที่ 3:</strong> แก้ไข document_number ให้รองรับ NULL...</div>';
            
            $stmt = $db->query("SHOW COLUMNS FROM documents LIKE 'document_number'");
            $column = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($column && stripos($column['Null'], 'NO') !== false) {
                $db->exec("ALTER TABLE documents MODIFY COLUMN document_number VARCHAR(100) NULL");
                echo '<div class="step success">✓ แก้ไขคอลัมน์ document_number เป็น NULL สำเร็จ</div>';
            } else {
                echo '<div class="step info">คอลัมน์ document_number รองรับ NULL อยู่แล้ว (ข้าม)</div>';
            }
            
            // Step 4: ตรวจสอบและปรับปรุง UNIQUE constraint
            echo '<div class="step info"><strong>ขั้นตอนที่ 4:</strong> ตรวจสอบ UNIQUE constraint...</div>';
            
            $stmt = $db->query("SHOW INDEXES FROM documents WHERE Column_name = 'document_number'");
            $indexes = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($indexes) > 0) {
                echo '<div class="step success">✓ UNIQUE constraint บน document_number ยังคงอยู่ (MySQL อนุญาตให้มีหลาย NULL values)</div>';
            } else {
                $db->exec("ALTER TABLE documents ADD UNIQUE INDEX idx_document_number (document_number)");
                echo '<div class="step success">✓ เพิ่ม UNIQUE constraint สำเร็จ</div>';
            }
            
            // Commit transaction removed as DDLs implicit commit
            
            echo '<div class="step success"><strong>🎉 อัปเดตฐานข้อมูลเสร็จสมบูรณ์!</strong></div>';
            echo '<div class="step info">';
            echo '<h3>สรุปการเปลี่ยนแปลง:</h3>';
            echo '<ul>';
            echo '<li>✓ เพิ่มคอลัมน์ <code>parent_document_id</code> เพื่ออ้างอิงไปยังเอกสารต้นฉบับ</li>';
            echo '<li>✓ แก้ไข <code>document_number</code> ให้สามารถเป็น NULL ได้ (สำหรับเอกสารสำเนา)</li>';
            echo '<li>✓ เอกสารต้นฉบับจะมีเลขที่เอกสาร (document_number) ที่ไม่ซ้ำกัน</li>';
            echo '<li>✓ เอกสารสำเนาจะไม่มี document_number แต่จะอ้างอิง parent_document_id</li>';
            echo '</ul>';
            echo '</div>';
            
            echo '<a href="documents/send.php" class="btn">ไปที่หน้าส่งเอกสาร</a>';
            echo '<a href="dashboard.php" class="btn" style="background: #059669; margin-left: 10px;">กลับหน้าหลัก</a>';
            
        } catch (PDOException $e) {
            // Rollback on error
            if ($db->inTransaction()) {
                $db->rollback();
            }
            
            echo '<div class="step error">';
            echo '<strong>❌ เกิดข้อผิดพลาด:</strong><br>';
            echo htmlspecialchars($e->getMessage());
            echo '</div>';
            
            echo '<div class="step info">';
            echo '<h4>วิธีแก้ไขด้วยตนเอง:</h4>';
            echo '<p>คุณสามารถรันคำสั่ง SQL ด้านล่างนี้ใน phpMyAdmin:</p>';
            echo '<pre>';
            echo "-- เพิ่มคอลัมน์ parent_document_id\n";
            echo "ALTER TABLE documents ADD COLUMN parent_document_id INT NULL;\n\n";
            echo "-- เพิ่ม foreign key\n";
            echo "ALTER TABLE documents ADD FOREIGN KEY (parent_document_id) REFERENCES documents(id) ON DELETE CASCADE;\n\n";
            echo "-- แก้ไข document_number ให้เป็น NULL ได้\n";
            echo "ALTER TABLE documents MODIFY COLUMN document_number VARCHAR(100) NULL;\n";
            echo '</pre>';
            echo '</div>';
        }
        ?>
    </div>
</body>
</html>
