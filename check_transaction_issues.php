<?php
echo "<h2>ตรวจสอบปัญหา PDO Transaction</h2>";
echo "<hr>";

// ฟังก์ชันตรวจสอบไฟล์
function checkFile($filename) {
    if (!file_exists($filename)) {
        return ['exists' => false];
    }
    
    $content = file_get_contents($filename);
    $lines = explode("\n", $content);
    $issues = [];
    
    for ($i = 0; $i < count($lines); $i++) {
        $line = trim($lines[$i]);
        $lineNum = $i + 1;
        
        // ตรวจสอบ rollback ที่ไม่ปลอดภัย
        if (strpos($line, '$db->rollback()') !== false || strpos($line, '$db->rollBack()') !== false) {
            // ตรวจสอบว่ามี inTransaction หรือไม่
            if (strpos($line, 'inTransaction()') === false) {
                // ตรวจสอบบรรทัดก่อนหน้า
                $prevLine = $i > 0 ? trim($lines[$i - 1]) : '';
                if (strpos($prevLine, 'inTransaction()') === false) {
                    $issues[] = [
                        'line' => $lineNum,
                        'code' => $line,
                        'type' => 'unsafe_rollback'
                    ];
                }
            }
        }
        
        // ตรวจสอบ beginTransaction ที่ไม่มี try-catch
        if (strpos($line, 'beginTransaction()') !== false) {
            // ตรวจสอบว่ามี try ก่อนหน้าหรือไม่
            $hasTry = false;
            for ($j = max(0, $i - 5); $j < $i; $j++) {
                if (strpos(trim($lines[$j]), 'try {') !== false) {
                    $hasTry = true;
                    break;
                }
            }
            if (!$hasTry) {
                $issues[] = [
                    'line' => $lineNum,
                    'code' => $line,
                    'type' => 'no_try_catch'
                ];
            }
        }
    }
    
    return [
        'exists' => true,
        'issues' => $issues,
        'line_count' => count($lines)
    ];
}

// รายการไฟล์ที่ต้องตรวจสอบ
$files = [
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

$total_issues = 0;
$files_with_issues = [];

echo "<h3>ผลการตรวจสอบ</h3>";
echo "<table border='1' cellpadding='10' cellspacing='0' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
echo "<tr style='background: #f3f4f6;'>";
echo "<th>ไฟล์</th><th>สถานะ</th><th>ปัญหา</th><th>รายละเอียด</th>";
echo "</tr>";

foreach ($files as $file) {
    $result = checkFile($file);
    
    if (!$result['exists']) {
        echo "<tr>";
        echo "<td><code>$file</code></td>";
        echo "<td style='color: orange;'>ไม่พบไฟล์</td>";
        echo "<td>-</td>";
        echo "<td>-</td>";
        echo "</tr>";
        continue;
    }
    
    $issueCount = count($result['issues']);
    $total_issues += $issueCount;
    
    if ($issueCount > 0) {
        $files_with_issues[] = $file;
        echo "<tr>";
        echo "<td><code>$file</code></td>";
        echo "<td style='color: red;'>มีปัญหา</td>";
        echo "<td style='color: red;'><strong>$issueCount</strong></td>";
        echo "<td>";
        foreach ($result['issues'] as $issue) {
            $type_text = $issue['type'] === 'unsafe_rollback' ? 'rollback ไม่ปลอดภัย' : 'ไม่มี try-catch';
            echo "<div style='margin: 5px 0;'>";
            echo "<strong>บรรทัด {$issue['line']}:</strong> $type_text<br>";
            echo "<code style='background: #fee; padding: 2px 4px;'>" . htmlspecialchars($issue['code']) . "</code>";
            echo "</div>";
        }
        echo "</td>";
        echo "</tr>";
    } else {
        echo "<tr>";
        echo "<td><code>$file</code></td>";
        echo "<td style='color: green;'>ปลอดภัย</td>";
        echo "<td style='color: green;'>0</td>";
        echo "<td>ไม่มีปัญหา</td>";
        echo "</tr>";
    }
}

echo "</table>";

echo "<h3>สรุป</h3>";
if ($total_issues > 0) {
    echo "<div style='background: #fee; padding: 20px; border-radius: 8px; border-left: 4px solid #ef4444;'>";
    echo "<h4 style='color: #dc2626;'>❌ พบปัญหา $total_issues จุด ใน " . count($files_with_issues) . " ไฟล์</h4>";
    echo "<p><strong>ไฟล์ที่มีปัญหา:</strong></p>";
    echo "<ul>";
    foreach ($files_with_issues as $file) {
        echo "<li><code>$file</code></li>";
    }
    echo "</ul>";
    echo "<p><strong>วิธีแก้ไข:</strong> เปิดไฟล์ที่มีปัญหาและแก้ไขตามรายละเอียดข้างต้น</p>";
    echo "</div>";
} else {
    echo "<div style='background: #efe; padding: 20px; border-radius: 8px; border-left: 4px solid #10b981;'>";
    echo "<h4 style='color: #059669;'>✅ ไม่พบปัญหา</h4>";
    echo "<p>ไฟล์ทั้งหมดปลอดภัยแล้ว ไม่ควรเกิด PDO Transaction Error</p>";
    echo "</div>";
}

echo "<h3>คำแนะนำ</h3>";
echo "<div style='background: #f0f9ff; padding: 20px; border-radius: 8px; border-left: 4px solid #3b82f6;'>";
echo "<h4>ถ้ายังเกิด Error:</h4>";
echo "<ol>";
echo "<li><strong>ตรวจสอบ Error Message:</strong> ดูว่า error เกิดขึ้นที่ไฟล์ไหน บรรทัดไหน</li>";
echo "<li><strong>ตรวจสอบ Stack Trace:</strong> ดูการเรียกใช้ฟังก์ชันที่นำไปสู่ error</li>";
echo "<li><strong>ตรวจสอบ Log:</strong> ดู error log ของ PHP หรือ Apache</li>";
echo "<li><strong>ทดสอบทีละฟีเจอร์:</strong> ทดสอบฟีเจอร์ต่างๆ ทีละอย่างเพื่อหาจุดที่เกิดปัญหา</li>";
echo "</ol>";
echo "</div>";

echo "<div style='margin-top: 30px; text-align: center;'>";
echo "<a href='dashboard.php' style='display: inline-block; padding: 12px 24px; background: #3b82f6; color: white; text-decoration: none; border-radius: 8px; margin-right: 10px;'>กลับหน้าหลัก</a>";
echo "<a href='check_transaction_issues.php' style='display: inline-block; padding: 12px 24px; background: #10b981; color: white; text-decoration: none; border-radius: 8px;'>ตรวจสอบอีกครั้ง</a>";
echo "</div>";
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบปัญหา PDO Transaction</title>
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
        table {
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        th {
            background: #f9fafb;
            font-weight: 600;
        }
        tr:nth-child(even) {
            background: #f9fafb;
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