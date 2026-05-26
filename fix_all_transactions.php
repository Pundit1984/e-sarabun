<?php
echo "<h2>แก้ไขปัญหา PDO Transaction ทั้งหมด</h2>";
echo "<hr>";

// รายการไฟล์ที่ต้องตรวจสอบและแก้ไข
$files_to_check = [
    'documents/create.php',
    'documents/send.php',
    'documents/distribute.php',
    'documents/view.php',
    'api/delete-user.php',
    'profile.php',
    'includes/functions.php',
    'fix_duplicate_documents.php',
    'update_database.php',
    'admin/users.php',
    'admin/departments.php',
    'admin/positions.php',
    'admin/document-types.php',
    'settings.php'
];

$fixed_files = [];
$error_files = [];

foreach ($files_to_check as $file) {
    if (!file_exists($file)) {
        echo "<p style='color: orange;'>⚠️ ไฟล์ไม่พบ: <code>$file</code></p>";
        continue;
    }
    
    $content = file_get_contents($file);
    $original_content = $content;
    
    // แก้ไขรูปแบบต่างๆ ของ rollback ที่ไม่ปลอดภัย
    $patterns = [
        // รูปแบบ: $db->rollback(); โดยไม่ตรวจสอบ
        '/(\s+)\$db->rollback\(\);/' => '$1if ($db->inTransaction()) { $db->rollback(); }',
        
        // รูปแบบ: $db->rollBack(); โดยไม่ตรวจสอบ
        '/(\s+)\$db->rollBack\(\);/' => '$1if ($db->inTransaction()) { $db->rollBack(); }',
        
        // รูปแบบ: if (isset($db)) { $db->rollback(); }
        '/if \(isset\(\$db\)\) \{\s*\$db->rollback\(\);\s*\}/' => 'if (isset($db) && $db->inTransaction()) { $db->rollback(); }',
        
        // รูปแบบ: if (isset($db)) { $db->rollBack(); }
        '/if \(isset\(\$db\)\) \{\s*\$db->rollBack\(\);\s*\}/' => 'if (isset($db) && $db->inTransaction()) { $db->rollBack(); }'
    ];
    
    $changes_made = false;
    foreach ($patterns as $pattern => $replacement) {
        $new_content = preg_replace($pattern, $replacement, $content);
        if ($new_content !== $content) {
            $content = $new_content;
            $changes_made = true;
        }
    }
    
    // ตรวจสอบรูปแบบที่ซับซ้อนกว่า
    if (strpos($content, '$db->rollback()') !== false || strpos($content, '$db->rollBack()') !== false) {
        // ตรวจสอบว่ามีการเรียก rollback โดยไม่มี inTransaction หรือไม่
        $lines = explode("\n", $content);
        $modified_lines = [];
        
        for ($i = 0; $i < count($lines); $i++) {
            $line = $lines[$i];
            
            // ถ้าพบ rollback ที่ไม่มี inTransaction
            if ((strpos($line, '$db->rollback()') !== false || strpos($line, '$db->rollBack()') !== false) &&
                strpos($line, 'inTransaction()') === false) {
                
                // ตรวจสอบบรรทัดก่อนหน้าว่ามี if (inTransaction) หรือไม่
                $prev_line = $i > 0 ? trim($lines[$i - 1]) : '';
                if (strpos($prev_line, 'inTransaction()') === false) {
                    // แทนที่ด้วยการตรวจสอบ
                    $indent = str_repeat(' ', strlen($line) - strlen(ltrim($line)));
                    if (strpos($line, '$db->rollback()') !== false) {
                        $modified_lines[] = $indent . 'if ($db->inTransaction()) { $db->rollback(); }';
                    } else {
                        $modified_lines[] = $indent . 'if ($db->inTransaction()) { $db->rollBack(); }';
                    }
                    $changes_made = true;
                } else {
                    $modified_lines[] = $line;
                }
            } else {
                $modified_lines[] = $line;
            }
        }
        
        if ($changes_made) {
            $content = implode("\n", $modified_lines);
        }
    }
    
    if ($changes_made) {
        if (file_put_contents($file, $content)) {
            $fixed_files[] = $file;
            echo "<p style='color: green;'>✅ แก้ไขแล้ว: <code>$file</code></p>";
        } else {
            $error_files[] = $file;
            echo "<p style='color: red;'>❌ ไม่สามารถแก้ไขได้: <code>$file</code></p>";
        }
    } else {
        echo "<p style='color: blue;'>ℹ️ ไม่ต้องแก้ไข: <code>$file</code></p>";
    }
}

echo "<hr>";
echo "<h3>สรุปผลการแก้ไข</h3>";

if (count($fixed_files) > 0) {
    echo "<h4 style='color: green;'>ไฟล์ที่แก้ไขเรียบร้อย (" . count($fixed_files) . " ไฟล์):</h4>";
    echo "<ul>";
    foreach ($fixed_files as $file) {
        echo "<li><code>$file</code></li>";
    }
    echo "</ul>";
}

if (count($error_files) > 0) {
    echo "<h4 style='color: red;'>ไฟล์ที่ไม่สามารถแก้ไขได้ (" . count($error_files) . " ไฟล์):</h4>";
    echo "<ul>";
    foreach ($error_files as $file) {
        echo "<li><code>$file</code></li>";
    }
    echo "</ul>";
}

echo "<h3>การทดสอบ</h3>";
echo "<div style='background: #f0f9ff; padding: 20px; border-radius: 8px; border-left: 4px solid #3b82f6;'>";
echo "<p><strong>ขั้นตอนการทดสอบ:</strong></p>";
echo "<ol>";
echo "<li>ทดสอบสร้างเอกสาร: <a href='documents/create.php' style='color: #3b82f6;'>documents/create.php</a></li>";
echo "<li>ทดสอบส่งเอกสาร: <a href='documents/send.php' style='color: #3b82f6;'>documents/send.php</a></li>";
echo "<li>ทดสอบแจกจ่ายเอกสาร: <a href='documents/distribute.php' style='color: #3b82f6;'>documents/distribute.php</a></li>";
echo "<li>ทดสอบจัดการผู้ใช้: <a href='admin/users.php' style='color: #3b82f6;'>admin/users.php</a></li>";
echo "<li>ทดสอบโปรไฟล์: <a href='profile.php' style='color: #3b82f6;'>profile.php</a></li>";
echo "</ol>";
echo "<p><strong>หมายเหตุ:</strong> ถ้ายังเกิด error 'There is no active transaction' ให้ตรวจสอบไฟล์ที่เกิด error และแจ้งให้ทราบ</p>";
echo "</div>";

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<a href='dashboard.php' style='display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; margin-right: 10px;'>กลับหน้าหลัก</a>";
echo "<a href='test_transaction_fix.php' style='display: inline-block; padding: 12px 24px; background: #10b981; color: white; text-decoration: none; border-radius: 8px;'>ทดสอบ Transaction</a>";
echo "</div>";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แก้ไขปัญหา PDO Transaction ทั้งหมด</title>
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
        ul {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
</body>
</html>