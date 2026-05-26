<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบวันที่จริงในฐานข้อมูล</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-8">
    <?php
    require_once 'includes/auth.php';
    require_once 'includes/functions.php';
    
    requireLogin();
    $user = getCurrentUser();
    
    $database = new Database();
    $db = $database->getConnection();
    
    // ดึงเอกสาร 5 รายการล่าสุด
    $query = "SELECT id, document_number, title, sent_date, due_date, created_at 
              FROM documents 
              ORDER BY created_at DESC 
              LIMIT 5";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <div class="max-w-6xl mx-auto bg-white rounded-lg shadow-lg p-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-6">ตรวจสอบวันที่จริงในฐานข้อมูล</h1>
        
        <div class="mb-6 p-4 bg-blue-50 rounded">
            <p class="text-blue-800"><strong>ผู้ใช้:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
            <p class="text-blue-800"><strong>ตำแหน่ง:</strong> <?php echo htmlspecialchars($user['position_name'] ?? 'ไม่ระบุ'); ?></p>
        </div>
        
        <h2 class="text-xl font-semibold text-gray-900 mb-4">เอกสาร 5 รายการล่าสุด</h2>
        
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border border-gray-300">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">เลขที่</th>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">เรื่อง</th>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">วันที่ส่ง (DB)</th>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">วันที่ส่ง (แปลงแล้ว)</th>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">กำหนดส่ง (DB)</th>
                        <th class="border border-gray-300 px-4 py-2 text-left text-sm">กำหนดส่ง (แปลงแล้ว)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($documents)): ?>
                    <tr>
                        <td colspan="6" class="border border-gray-300 px-4 py-4 text-center text-gray-500">
                            ไม่มีเอกสาร
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($documents as $doc): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="border border-gray-300 px-4 py-2 text-sm">
                            <?php echo htmlspecialchars($doc['document_number'] ?? 'ไม่มี'); ?>
                        </td>
                        <td class="border border-gray-300 px-4 py-2 text-sm">
                            <?php echo htmlspecialchars(mb_substr($doc['title'], 0, 30)) . (mb_strlen($doc['title']) > 30 ? '...' : ''); ?>
                        </td>
                        <td class="border border-gray-300 px-4 py-2 text-sm font-mono text-gray-600">
                            <?php echo $doc['sent_date'] ?? $doc['created_at']; ?>
                        </td>
                        <td class="border border-gray-300 px-4 py-2 text-sm font-semibold text-blue-600">
                            <?php 
                            if ($doc['sent_date']) {
                                echo formatThaiDate($doc['sent_date']);
                            } else {
                                echo formatThaiDate($doc['created_at']);
                            }
                            ?>
                        </td>
                        <td class="border border-gray-300 px-4 py-2 text-sm font-mono text-gray-600">
                            <?php echo $doc['due_date'] ?? '-'; ?>
                        </td>
                        <td class="border border-gray-300 px-4 py-2 text-sm font-semibold text-red-600">
                            <?php 
                            if ($doc['due_date']) {
                                echo formatThaiDate($doc['due_date']);
                            } else {
                                echo '<span class="text-gray-400">-</span>';
                            }
                            ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="mt-8 p-6 bg-yellow-50 rounded-lg">
            <h3 class="text-lg font-semibold text-yellow-900 mb-3">การทดสอบ</h3>
            <div class="space-y-2 text-yellow-800">
                <p><strong>1. ตรวจสอบคอลัมน์ "กำหนดส่ง (แปลงแล้ว)"</strong></p>
                <p class="ml-4">- ถ้าแสดง "30 พฤศจิกายน 2567" = ✅ ถูกต้อง</p>
                <p class="ml-4">- ถ้าแสดง "30 พฤศจิกายน 542" = ❌ มีปัญหา</p>
                
                <p class="mt-4"><strong>2. ถ้ายังแสดง "542"</strong></p>
                <p class="ml-4">- ปัญหาอยู่ที่ Browser Cache หรือ CSS</p>
                <p class="ml-4">- ลอง Hard Refresh (Ctrl+F5)</p>
                <p class="ml-4">- ลองเปิดด้วย Incognito Mode</p>
            </div>
        </div>
        
        <div class="mt-6 p-4 bg-gray-100 rounded">
            <h3 class="text-sm font-semibold text-gray-700 mb-2">ข้อมูล Debug:</h3>
            <pre class="text-xs text-gray-600"><?php
            echo "Current Date: " . date('Y-m-d H:i:s') . "\n";
            echo "formatThaiDate('" . date('Y-m-d') . "'): " . formatThaiDate(date('Y-m-d')) . "\n";
            echo "formatThaiDate('2024-11-30'): " . formatThaiDate('2024-11-30') . "\n";
            ?></pre>
        </div>
        
        <div class="mt-6 flex gap-4">
            <a href="documents/inbox.php" class="bg-blue-600 text-white px-6 py-3 rounded-lg hover:bg-blue-700 transition">
                ไปที่กล่องเอกสารเข้า
            </a>
            <a href="test_date_display_real.php" class="bg-green-600 text-white px-6 py-3 rounded-lg hover:bg-green-700 transition">
                ทดสอบการแสดงผล
            </a>
        </div>
    </div>
</body>
</html>
