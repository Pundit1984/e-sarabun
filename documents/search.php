<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();
$page_title = 'ค้นหาเอกสาร';

$database = new Database();
$db = $database->getConnection();

$search_results = [];
$search_performed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $search_performed = true;
    $search_term = $_POST['search_term'] ?? '';
    $document_type = $_POST['document_type'] ?? '';
    $status = $_POST['status'] ?? '';
    $date_from = $_POST['date_from'] ?? '';
    $date_to = $_POST['date_to'] ?? '';
    
    $query = "SELECT d.*, dt.name as document_type_name, 
                     CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                     dep.name as department_name, sec.name as section_name
              FROM documents d 
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              LEFT JOIN users u ON d.sender_id = u.id
              LEFT JOIN departments dep ON d.receiver_department_id = dep.id
              LEFT JOIN sections sec ON d.receiver_section_id = sec.id
              WHERE 1=1";
    
    $params = [];
    
    // เงื่อนไขการค้นหา
    if (!empty($search_term)) {
        $query .= " AND (d.title LIKE :search_term OR d.document_number LIKE :search_term OR d.notes LIKE :search_term)";
        $params[':search_term'] = '%' . $search_term . '%';
    }
    
    if (!empty($document_type)) {
        $query .= " AND d.document_type_id = :document_type";
        $params[':document_type'] = $document_type;
    }
    
    if (!empty($status)) {
        $query .= " AND d.status = :status";
        $params[':status'] = $status;
    }
    
    if (!empty($date_from)) {
        $query .= " AND DATE(d.created_at) >= :date_from";
        $params[':date_from'] = $date_from;
    }
    
    if (!empty($date_to)) {
        $query .= " AND DATE(d.created_at) <= :date_to";
        $params[':date_to'] = $date_to;
    }
    
    // ตรวจสอบบทบาทพิเศษสำหรับธุรการ
    $is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
    $is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');
    
    // เงื่อนไขสิทธิ์การเข้าถึง
    if ($user['level'] == 1 || $is_main_clerk) {
        // ผู้อำนวยการ หรือเจ้าหน้าที่ธุรการหลัก เห็นทั้งหมด
    } elseif ($user['level'] == 2) {
        $query .= " AND (d.receiver_department_id = :dept_id OR d.sender_id = :user_id)";
        $params[':dept_id'] = $user['department_id'];
        $params[':user_id'] = $user['id'];
    } elseif ($user['level'] == 3 || $is_section_clerk) {
        // หัวหน้างาน หรือเจ้าหน้าที่ธุรการฝ่าย/งาน เห็นเอกสารของงาน/ฝ่ายตัวเอง
        $query .= " AND (d.receiver_section_id = :section_id OR d.sender_id = :user_id)";
        $params[':section_id'] = $user['section_id'];
        $params[':user_id'] = $user['id'];
    } else {
        $query .= " AND (d.sender_id = :user_id OR d.receiver_section_id = :section_id)";
        $params[':user_id'] = $user['id'];
        $params[':section_id'] = $user['section_id'];
    }
    
    $query .= " ORDER BY d.created_at DESC LIMIT 100";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $search_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ดึงประเภทเอกสาร
$query = "SELECT * FROM document_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$document_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h1 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-search text-ocean-blue-600 mr-2"></i>
                ค้นหาเอกสาร
            </h1>
        </div>
        
        <div class="p-6">
            <!-- ฟอร์มค้นหา -->
            <form method="POST" class="mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div>
                        <label for="search_term" class="block text-sm font-medium text-gray-700 mb-2">
                            คำค้นหา
                        </label>
                        <input type="text" id="search_term" name="search_term"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                               placeholder="ค้นหาจากเรื่อง, เลขที่เอกสาร, หมายเหตุ"
                               value="<?php echo htmlspecialchars($_POST['search_term'] ?? ''); ?>">
                    </div>
                    
                    <div>
                        <label for="document_type" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทเอกสาร
                        </label>
                        <select id="document_type" name="document_type"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="">ทุกประเภท</option>
                            <?php foreach ($document_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>" 
                                    <?php echo (($_POST['document_type'] ?? '') == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-2">
                            สถานะ
                        </label>
                        <select id="status" name="status"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="">ทุกสถานะ</option>
                            <option value="draft" <?php echo (($_POST['status'] ?? '') == 'draft') ? 'selected' : ''; ?>>ร่าง</option>
                            <option value="sent" <?php echo (($_POST['status'] ?? '') == 'sent') ? 'selected' : ''; ?>>ส่งแล้ว</option>
                            <option value="received" <?php echo (($_POST['status'] ?? '') == 'received') ? 'selected' : ''; ?>>รับแล้ว</option>
                            <option value="processed" <?php echo (($_POST['status'] ?? '') == 'processed') ? 'selected' : ''; ?>>ดำเนินการแล้ว</option>
                            <option value="archived" <?php echo (($_POST['status'] ?? '') == 'archived') ? 'selected' : ''; ?>>เก็บถาวร</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="date_from" class="block text-sm font-medium text-gray-700 mb-2">
                            วันที่เริ่มต้น
                        </label>
                        <input type="text" id="date_from" name="date_from"
                               class="datepicker w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                               value="<?php echo htmlspecialchars($_POST['date_from'] ?? ''); ?>">
                    </div>
                    
                    <div>
                        <label for="date_to" class="block text-sm font-medium text-gray-700 mb-2">
                            วันที่สิ้นสุด
                        </label>
                        <input type="text" id="date_to" name="date_to"
                               class="datepicker w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                               value="<?php echo htmlspecialchars($_POST['date_to'] ?? ''); ?>">
                    </div>
                    
                    <div class="flex items-end">
                        <button type="submit"
                                class="w-full px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ocean-blue-500">
                            <i class="fas fa-search mr-2"></i>ค้นหา
                        </button>
                    </div>
                </div>
            </form>
            
            <!-- ผลการค้นหา -->
            <?php if ($search_performed): ?>
            <div class="border-t border-gray-200 pt-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">
                    ผลการค้นหา (<?php echo count($search_results); ?> รายการ)
                </h3>
                
                <?php if (empty($search_results)): ?>
                <div class="text-center py-12">
                    <i class="fas fa-search text-gray-300 text-6xl mb-4"></i>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">ไม่พบเอกสาร</h3>
                    <p class="text-gray-500">ลองเปลี่ยนเงื่อนไขการค้นหา</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เลขที่เอกสาร</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เรื่อง</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภท</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ส่ง</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($search_results as $doc): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($doc['document_number']); ?>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    <div class="max-w-xs truncate"><?php echo htmlspecialchars($doc['title']); ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($doc['document_type_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo htmlspecialchars($doc['sender_name']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-medium rounded-full
                                        <?php 
                                        switch($doc['status']) {
                                            case 'draft': echo 'bg-gray-100 text-gray-800'; break;
                                            case 'sent': echo 'bg-blue-100 text-blue-800'; break;
                                            case 'received': echo 'bg-yellow-100 text-yellow-800'; break;
                                            case 'processed': echo 'bg-green-100 text-green-800'; break;
                                            case 'archived': echo 'bg-purple-100 text-purple-800'; break;
                                        }
                                        ?>">
                                        <?php 
                                        $status_text = [
                                            'draft' => 'ร่าง',
                                            'sent' => 'ส่งแล้ว',
                                            'received' => 'รับแล้ว',
                                            'processed' => 'ดำเนินการแล้ว',
                                            'archived' => 'เก็บถาวร'
                                        ];
                                        echo $status_text[$doc['status']] ?? $doc['status'];
                                        ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?php echo formatThaiDate($doc['created_at']); ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="view.php?id=<?php echo $doc['id']; ?>" class="text-ocean-blue-600 hover:text-ocean-blue-900">
                                        <i class="fas fa-eye"></i> ดู
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

            </main>
        </div>
    </div>
</body>
</html>