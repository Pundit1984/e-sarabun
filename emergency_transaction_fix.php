<?php
echo "<h2>🚨 แก้ไขปัญหา Transaction ฉุกเฉิน</h2>";
echo "<hr>";

// ฟังก์ชันแก้ไขไฟล์
function fixTransactionInFile($filename) {
    if (!file_exists($filename)) {
        return ['success' => false, 'message' => 'ไฟล์ไม่พบ'];
    }
    
    $content = file_get_contents($filename);
    $original = $content;
    
    // รูปแบบการแก้ไขต่างๆ
    $fixes = [
        // แก้ไข $db->rollback(); ที่ไม่มี inTransaction
        '/(\s+)\$db->rollback\(\);(?!\s*\})/' => '$1if ($db->inTransaction()) { $db->rollback(); }',
        
        // แก้ไข $db->rollBack(); ที่ไม่มี inTransaction  
        '/(\s+)\$db->rollBack\(\);(?!\s*\})/' => '$1if ($db->inTransaction()) { $db->rollBack(); }',
        
        // แก้ไข catch block ที่มี rollback โดยตรง
        '/(catch\s*\([^)]+\)\s*\{\s*)\$db->rollback\(\);/' => '$1if ($db->inTransaction()) { $db->rollback(); }',
        '/(catch\s*\([^)]+\)\s*\{\s*)\$db->rollBack\(\);/' => '$1if ($db->inTransaction()) { $db->rollBack(); }',
        
        // แก้ไข if (isset($db)) { $db->rollback(); }
        '/if\s*\(\s*isset\s*\(\s*\$db\s*\)\s*\)\s*\{\s*\$db->rollback\(\);\s*\}/' => 'if (isset($db) && $db->inTransaction()) { $db->rollback(); }',
        '/if\s*\(\s*isset\s*\(\s*\$db\s*\)\s*\)\s*\{\s*\$db->rollBack\(\);\s*\}/' => 'if (isset($db) && $db->inTransaction()) { $db->rollBack(); }'
    ];
    
    $changes = 0;
    foreach ($fixes as $pattern => $replacement) {
        $new_content = preg_replace($pattern, $replacement, $content);
        if ($new_content !== $content) {
            $content = $new_content;
            $changes++;
        }
    }
    
    // แก้ไขแบบ manual สำหรับกรณีที่ซับซ้อน
    $lines = explode("\n", $content);
    $modified = false;
    
    for ($i = 0; $i < count($lines); $i++) {
        $line = $lines[$i];
        $trimmed = trim($line);
        
        // หา rollback ที่ไม่มี inTransaction
        if ((strpos($trimmed, '$db->rollback()') !== false || strpos($trimmed, '$db->rollBack()') !== false) &&
            strpos($trimmed, 'inTransaction()') === false) {
            
            // ตรวจสอบบรรทัดก่อนหน้า
            $prevLine = $i > 0 ? trim($lines[$i - 1]) : '';
            if (strpos($prevLine, 'inTransaction()') === false) {
                $indent = str_repeat(' ', strlen($line) - strlen(ltrim($line)));
                
                if (strpos($trimmed, '$db->rollback()') !== false) {
                    $lines[$i] = $indent . 'if ($db->inTransaction()) { $db->rollback(); }';
                } else {
                    $lines[$i] = $indent . 'if ($db->inTransaction()) { $db->rollBack(); }';
                }
                $modified = true;
                $changes++;
            }
        }
    }
    
    if ($modified) {
        $content = implode("\n", $lines);
    }
    
    if ($content !== $original) {
        if (file_put_contents($filename, $content)) {
            return ['success' => true, 'message' => "แก้ไขแล้ว ($changes การเปลี่ยนแปลง)"];
        } else {
            return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์ได้'];
        }
    }
    
    return ['success' => true, 'message' => 'ไม่ต้องแก้ไข'];
}

// รายการไฟล์ที่ต้องแก้ไข
$critical_files = [
    'documents/create.php',
    'documents/send.php', 
    'documents/distribute.php',
    'documents/view.php',
    'api/delete-user.php',
    'profile.php',
    'includes/functions.php',
    'admin/users.php',
    'admin/edit-user.php',
    'admin/departments.php',
    'admin/positions.php',
    'admin/document-types.php',
    'settings.php',
    'fix_duplicate_documents.php',
    'update_database.php'
];

echo "<h3>🔧 กำลังแก้ไขไฟล์ทั้งหมด...</h3>";

$fixed = 0;
$errors = 0;
$skipped = 0;

foreach ($critical_files as $file) {
    $result = fixTransactionInFile($file);
    
    if (!file_exists($file)) {
        echo "<p style='color: orange;'>⚠️ <code>$file</code> - ไฟล์ไม่พบ</p>";
        $skipped++;
    } elseif ($result['success']) {
        if (strpos($result['message'], 'แก้ไขแล้ว') !== false) {
            echo "<p style='color: green;'>✅ <code>$file</code> - {$result['message']}</p>";
            $fixed++;
        } else {
            echo "<p style='color: blue;'>ℹ️ <code>$file</code> - {$result['message']}</p>";
        }
    } else {
        echo "<p style='color: red;'>❌ <code>$file</code> - {$result['message']}</p>";
        $errors++;
    }
}

echo "<hr>";
echo "<h3>📊 สรุปผลการแก้ไข</h3>";
echo "<div style='display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0;'>";

echo "<div style='background: #dcfce7; padding: 20px; border-radius: 8px; text-align: center; border-left: 4px solid #16a34a;'>";
echo "<div style='font-size: 2em; font-weight: bold; color: #16a34a;'>$fixed</div>";
echo "<div style='color: #15803d;'>ไฟล์ที่แก้ไข</div>";
echo "</div>";

echo "<div style='background: #fef3c7; padding: 20px; border-radius: 8px; text-align: center; border-left: 4px solid #d97706;'>";
echo "<div style='font-size: 2em; font-weight: bold; color: #d97706;'>$skipped</div>";
echo "<div style='color: #92400e;'>ไฟล์ที่ข้าม</div>";
echo "</div>";

echo "<div style='background: #fee2e2; padding: 20px; border-radius: 8px; text-align: center; border-left: 4px solid #dc2626;'>";
echo "<div style='font-size: 2em; font-weight: bold; color: #dc2626;'>$errors</div>";
echo "<div style='color: #991b1b;'>ข้อผิดพลาด</div>";
echo "</div>";

echo "</div>";

if ($fixed > 0) {
    echo "<div style='background: #dcfce7; padding: 20px; border-radius: 8px; border-left: 4px solid #16a34a; margin: 20px 0;'>";
    echo "<h4 style='color: #15803d;'>✅ แก้ไขเรียบร้อยแล้ว!</h4>";
    echo "<p>แก้ไขไฟล์แล้ว <strong>$fixed</strong> ไฟล์ ตอนนี้ควรจะไม่เกิด PDO Transaction Error แล้ว</p>";
    echo "</div>";
}

echo "<h3>🧪 การทดสอบ</h3>";
echo "<div style='background: #f0f9ff; padding: 20px; border-radius: 8px; border-left: 4px solid #3b82f6;'>";
echo "<p><strong>ทดสอบฟีเจอร์ต่างๆ:</strong></p>";
echo "<ul>";
echo "<li><a href='documents/create.php' style='color: #3b82f6;'>สร้างเอกสาร</a></li>";
echo "<li><a href='documents/send.php' style='color: #3b82f6;'>ส่งเอกสาร</a></li>";
echo "<li><a href='documents/distribute.php' style='color: #3b82f6;'>แจกจ่ายเอกสาร</a></li>";
echo "<li><a href='admin/users.php' style='color: #3b82f6;'>จัดการผู้ใช้</a></li>";
echo "<li><a href='profile.php' style='color: #3b82f6;'>แก้ไขโปรไฟล์</a></li>";
echo "</ul>";
echo "<p><strong>หมายเหตุ:</strong> ถ้ายังเกิด error กรุณาแจ้งไฟล์และบรรทัดที่เกิดปัญหา</p>";
echo "</div>";

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<a href='dashboard.php' style='display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; margin-right: 10px;'>กลับหน้าหลัก</a>";
echo "<a href='check_transaction_issues.php' style='display: inline-block; padding: 12px 24px; background: #10b981; color: white; text-decoration: none; border-radius: 8px;'>ตรวจสอบปัญหา</a>";
echo "</div>";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขปัญหา Transaction ฉุกเฉิน</title>
    <style>
        body {
            font-family: 'Sarabun', Arial, sans-serif;
            max-width: 1200px;
            margin: 50px auto;
            padding: 20px;
            background: #f3f4f6;
            line-height: 1.6;
        }
        h2, h3, h4 {
            color: #1f2937;
        }
        hr {
            border: none;
            border-top: 2px solid #e5e7eb;
            margin: 20px 0;
        }
        a {
            color: #3b82f6;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
        code {
            background: #f3f4f6;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
    </style>
</head>
<body>
</body>
</html>