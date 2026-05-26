<?php
// Debug script to see actual HTML output
require_once 'includes/auth.php';
require_once 'includes/functions.php';

requireLogin();
$user = getCurrentUser();

$database = new Database();
$db = $database->getConnection();

// Get one document
$query = "SELECT d.*, dt.name as document_type_name, 
                 CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                 dep.name as department_name, sec.name as section_name
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          LEFT JOIN users u ON d.sender_id = u.id
          LEFT JOIN departments dep ON d.receiver_department_id = dep.id
          LEFT JOIN sections sec ON d.receiver_section_id = sec.id
          WHERE d.status IN ('sent', 'received')
          ORDER BY d.created_at DESC
          LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$doc = $stmt->fetch(PDO::FETCH_ASSOC);

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug Inbox Output</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-6xl mx-auto bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">🔍 Debug: Inbox HTML Output</h1>
        
        <?php if ($doc): ?>
        
        <div class="mb-6 p-4 bg-blue-50 rounded">
            <h2 class="text-xl font-semibold text-blue-900 mb-3">ข้อมูลเอกสาร</h2>
            <p><strong>เลขที่:</strong> <?php echo htmlspecialchars($doc['document_number'] ?? 'ไม่มี'); ?></p>
            <p><strong>เรื่อง:</strong> <?php echo htmlspecialchars($doc['title']); ?></p>
            <p><strong>วันที่ส่ง (DB):</strong> <?php echo $doc['sent_date'] ?? $doc['created_at']; ?></p>
            <p><strong>กำหนดส่ง (DB):</strong> <?php echo $doc['due_date'] ?? 'ไม่มี'; ?></p>
        </div>
        
        <div class="mb-6 p-4 bg-green-50 rounded">
            <h2 class="text-xl font-semibold text-green-900 mb-3">ผลจาก formatThaiDate()</h2>
            <?php
            $sent_date_formatted = '';
            $due_date_formatted = '';
            
            if ($doc['sent_date']) {
                $sent_date_formatted = formatThaiDate($doc['sent_date']);
            } else {
                $sent_date_formatted = formatThaiDate($doc['created_at']);
            }
            
            if ($doc['due_date']) {
                $due_date_formatted = formatThaiDate($doc['due_date']);
            }
            ?>
            <p><strong>วันที่ส่ง (แปลงแล้ว):</strong> <span class="text-2xl font-bold text-blue-600"><?php echo $sent_date_formatted; ?></span></p>
            <p><strong>กำหนดส่ง (แปลงแล้ว):</strong> <span class="text-2xl font-bold text-red-600"><?php echo $due_date_formatted ?: '-'; ?></span></p>
        </div>
        
        <div class="mb-6">
            <h2 class="text-xl font-semibold text-gray-900 mb-3">HTML Output (จำลองตาราง Inbox)</h2>
            
            <table class="w-full table-fixed divide-y divide-gray-200 border border-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="w-[13%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase border border-gray-300">วันที่ส่ง</th>
                        <th class="w-[13%] px-2 py-2 text-left text-xs font-medium text-red-600 uppercase border border-gray-300">กำหนดส่ง</th>
                        <th class="w-[74%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase border border-gray-300">หมายเหตุ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <tr>
                        <td class="px-2 py-2 text-sm text-gray-500 whitespace-nowrap border border-gray-300">
                            <?php echo $sent_date_formatted; ?>
                        </td>
                        <td class="px-2 py-2 text-sm font-semibold text-red-600 whitespace-nowrap border border-gray-300">
                            <?php echo $due_date_formatted ?: '<span class="text-gray-400">-</span>'; ?>
                        </td>
                        <td class="px-2 py-2 text-sm text-gray-500 border border-gray-300">
                            นี่คือการแสดงผลจริงจากโค้ด inbox.php
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        
        <div class="mb-6 p-4 bg-yellow-50 rounded">
            <h2 class="text-xl font-semibold text-yellow-900 mb-3">ตรวจสอบ HTML Source</h2>
            <p class="text-yellow-800 mb-2">กด <strong>Ctrl+U</strong> เพื่อดู Page Source แล้วค้นหา "พฤศจิกายน"</p>
            <p class="text-yellow-800">ดูว่าใน HTML แสดง "2567" หรือ "542"</p>
        </div>
        
        <div class="p-4 bg-gray-100 rounded">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">Raw HTML Output:</h3>
            <pre class="text-xs bg-white p-4 rounded overflow-auto"><?php
echo htmlspecialchars('<td class="px-2 py-2 text-sm text-gray-500 whitespace-nowrap">' . "\n");
echo htmlspecialchars('    ' . $sent_date_formatted . "\n");
echo htmlspecialchars('</td>' . "\n");
echo htmlspecialchars('<td class="px-2 py-2 text-sm font-semibold text-red-600 whitespace-nowrap">' . "\n");
echo htmlspecialchars('    ' . ($due_date_formatted ?: '-') . "\n");
echo htmlspecialchars('</td>');
            ?></pre>
        </div>
        
        <?php else: ?>
        <div class="p-4 bg-red-50 rounded">
            <p class="text-red-800">ไม่พบเอกสารในระบบ</p>
        </div>
        <?php endif; ?>
        
        <div class="mt-6 flex gap-4">
            <a href="documents/inbox.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700">
                ไปที่ Inbox จริง
            </a>
            <button onclick="window.location.reload()" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700">
                Refresh หน้านี้
            </button>
        </div>
    </div>
    
    <script>
        console.log('=== Debug Inbox Output ===');
        console.log('Sent Date:', '<?php echo $sent_date_formatted ?? ''; ?>');
        console.log('Due Date:', '<?php echo $due_date_formatted ?? ''; ?>');
        console.log('');
        console.log('📝 ถ้าหน้านี้แสดง "2567" แต่ inbox จริงแสดง "542"');
        console.log('   แสดงว่าปัญหาอยู่ที่ Browser Cache หรือ JavaScript');
    </script>
</body>
</html>
