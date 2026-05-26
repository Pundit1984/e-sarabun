<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();
$page_title = 'กล่องเอกสารเข้า';

$database = new Database();
$db = $database->getConnection();

// ดึงเอกสารที่เข้ามา
// สำหรับผู้ที่เห็นเอกสารทั้งหมด (ผู้อำนวยการ, เจ้าหน้าที่ธุรการหลัก) 
// ใช้ subquery เพื่อกรองเอกสารซ้ำออก (เลือกเฉพาะ 1 ฉบับต่อ parent_document_id)

// ตรวจสอบบทบาทพิเศษสำหรับธุรการ
$is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
$is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');

if ($user['level'] == 1 || $is_main_clerk) {
    // ผู้อำนวยการ หรือ เจ้าหน้าที่ธุรการหลัก เห็นเอกสารทั้งหมด แต่ไม่ซ้ำ
    // ใช้ subquery เพื่อเลือกเฉพาะ id ที่น้อยที่สุดของแต่ละกลุ่ม parent_document_id
    $query = "SELECT d.*, dt.name as document_type_name, 
                     CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                     dep.name as department_name, sec.name as section_name,
                     (SELECT COUNT(*) FROM document_tracking dt 
                      WHERE dt.document_id = d.id AND dt.user_id = :current_user_id AND dt.action = 'รับทราบเอกสาร') as is_acknowledged
              FROM documents d 
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              LEFT JOIN users u ON d.sender_id = u.id
              LEFT JOIN departments dep ON d.receiver_department_id = dep.id
              LEFT JOIN sections sec ON d.receiver_section_id = sec.id
              WHERE d.status IN ('sent', 'received') 
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE status IN ('sent', 'received')
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.sent_date DESC";
} elseif ($user['level'] == 2) {
    // หัวหน้าฝ่าย เห็นเอกสารของฝ่ายตัวเอง (ไม่ซ้ำ)
    $dept_id = $user['department_id'];
    $query = "SELECT d.*, dt.name as document_type_name, 
                     CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                     dep.name as department_name, sec.name as section_name,
                     (SELECT COUNT(*) FROM document_tracking dt 
                      WHERE dt.document_id = d.id AND dt.user_id = :current_user_id AND dt.action = 'รับทราบเอกสาร') as is_acknowledged
              FROM documents d 
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              LEFT JOIN users u ON d.sender_id = u.id
              LEFT JOIN departments dep ON d.receiver_department_id = dep.id
              LEFT JOIN sections sec ON d.receiver_section_id = sec.id
              WHERE d.status IN ('sent', 'received') 
              AND d.receiver_department_id = $dept_id
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE status IN ('sent', 'received')
                  AND receiver_department_id = $dept_id
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.sent_date DESC";
} else {
    // หัวหน้างาน หรือ เจ้าหน้าที่ เห็นเอกสารของงานตัวเอง
    $query = "SELECT d.*, dt.name as document_type_name, 
                     CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                     dep.name as department_name, sec.name as section_name,
                     (SELECT COUNT(*) FROM document_tracking dt 
                      WHERE dt.document_id = d.id AND dt.user_id = :current_user_id AND dt.action = 'รับทราบเอกสาร') as is_acknowledged
              FROM documents d 
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              LEFT JOIN users u ON d.sender_id = u.id
              LEFT JOIN departments dep ON d.receiver_department_id = dep.id
              LEFT JOIN sections sec ON d.receiver_section_id = sec.id
              WHERE d.status IN ('sent', 'received') 
              AND d.receiver_section_id = :section_id
              ORDER BY d.sent_date DESC";
}

$stmt = $db->prepare($query);
$stmt->bindParam(':current_user_id', $user['id']);

// Bind parameters based on role
if ($user['level'] == 1 || $is_main_clerk) {
    // No additional binding needed for "see all"
} elseif ($user['level'] == 2) {
    // No additional binding needed - already embedded in query
} else {
    // Level 3, 4, or section clerk
    $stmt->bindParam(':section_id', $user['section_id']);
}
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="w-full px-4">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-4 py-3 border-b border-gray-200">
            <h1 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-inbox text-ocean-blue-600 mr-2"></i>
                กล่องเอกสารเข้า
            </h1>
        </div>
        
        <div class="p-4">
            <?php if (empty($documents)): ?>
            <div class="text-center py-12">
                <i class="fas fa-inbox text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">ไม่มีเอกสาร</h3>
                <p class="text-gray-500">ยังไม่มีเอกสารในกล่องเอกสารเข้า</p>
            </div>
            <?php else: ?>
            
            <!-- Desktop View: Table -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full table-fixed divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="w-[4%] px-2 py-2 text-center text-xs font-medium text-gray-500 uppercase">ลำดับ</th>
                            <th class="w-[12%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">เลขที่</th>
                            <th class="w-[18%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">เรื่อง</th>
                            <th class="w-[8%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">ประเภท</th>
                            <th class="w-[9%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">ผู้ส่ง</th>
                            <th class="w-[8%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                            <th class="w-[13%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">วันที่ส่ง</th>
                            <th class="w-[13%] px-2 py-2 text-left text-xs font-medium text-red-600 uppercase">กำหนดส่ง</th>
                            <th class="w-[15%] px-2 py-2 text-left text-xs font-medium text-gray-500 uppercase">ดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php $rowIndex = 0; foreach ($documents as $doc): $rowIndex++; ?>
                        <tr class="hover:bg-gray-50 <?php echo ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent') ? 'bg-yellow-50' : ''; ?>">
                            <td class="px-2 py-2 text-sm text-center text-gray-500"><?php echo $rowIndex; ?></td>
                            <td class="px-2 py-2 text-sm font-medium text-gray-900">
                                <div class="truncate"><?php echo htmlspecialchars($doc['document_number'] ?? 'ไม่มีเลขที่'); ?></div>
                                <?php if ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent'): ?>
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                    <i class="fas fa-exclamation-circle mr-1"></i>ใหม่
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-2 py-2 text-sm text-gray-900">
                                <div class="truncate"><?php echo htmlspecialchars($doc['title']); ?></div>
                            </td>
                            <td class="px-2 py-2 text-sm text-gray-500">
                                <div class="truncate"><?php echo htmlspecialchars($doc['document_type_name']); ?></div>
                            </td>
                            <td class="px-2 py-2 text-sm text-gray-500">
                                <div class="truncate"><?php echo htmlspecialchars($doc['sender_name']); ?></div>
                            </td>
                            <td class="px-2 py-2">
                                <?php if ($doc['is_acknowledged'] > 0): ?>
                                <span class="px-1.5 py-0.5 text-xs font-medium rounded-full bg-green-100 text-green-800">
                                    <i class="fas fa-check-circle"></i> รับทราบ
                                </span>
                                <?php else: ?>
                                <span class="px-1.5 py-0.5 text-xs font-medium rounded-full
                                    <?php 
                                    switch($doc['status']) {
                                        case 'sent': echo 'bg-orange-100 text-orange-800'; break;
                                        case 'received': echo 'bg-green-100 text-green-800'; break;
                                        case 'processed': echo 'bg-blue-100 text-blue-800'; break;
                                        case 'archived': echo 'bg-purple-100 text-purple-800'; break;
                                        default: echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                                    <?php 
                                    $status_text = [
                                        'sent' => 'รอรับทราบ',
                                        'received' => 'รับทราบแล้ว',
                                        'processed' => 'ดำเนินการแล้ว',
                                        'archived' => 'เก็บถาวร'
                                    ];
                                    echo $status_text[$doc['status']] ?? $doc['status'];
                                    ?>
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-2 py-2 text-sm text-gray-500 whitespace-nowrap">
                                <?php 
                                if ($doc['sent_date']) {
                                    echo formatThaiDate($doc['sent_date']);
                                } else {
                                    echo formatThaiDate($doc['created_at']);
                                }
                                ?>
                            </td>
                            <td class="px-2 py-2 text-sm font-semibold text-red-600 whitespace-nowrap">
                                <?php 
                                if ($doc['due_date']) {
                                    echo formatThaiDate($doc['due_date']);
                                } else {
                                    echo '<span class="text-gray-400">-</span>';
                                }
                                ?>
                            </td>
                            <td class="px-2 py-2 text-sm font-medium">
                                <div class="flex flex-wrap gap-1">
                                <?php if ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent'): ?>
                                <button onclick="acknowledgeDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['title'], ENT_QUOTES); ?>')"
                                        class="text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100 px-2 py-1 rounded text-xs transition-colors">
                                    <i class="fas fa-check"></i> รับทราบ
                                </button>
                                <?php else: ?>
                                <a href="view.php?id=<?php echo $doc['id']; ?>" class="text-ocean-blue-600 hover:text-ocean-blue-900 px-2 py-1 rounded text-xs bg-blue-50 hover:bg-blue-100">
                                    <i class="fas fa-eye"></i> ดู
                                </a>
                                <?php endif; ?>
                                <?php if ($doc['file_path']): ?>
                                <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="text-purple-600 hover:text-purple-900 px-2 py-1 rounded text-xs bg-purple-50 hover:bg-purple-100">
                                    <i class="fas fa-download"></i>
                                </a>
                                <?php endif; ?>
                                <?php if (hasPermission('delete_inbox_document')): ?>
                                <button onclick="deleteInboxDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['title'], ENT_QUOTES); ?>')"
                                        class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-2 py-1 rounded text-xs transition-colors">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Mobile View: Cards -->
            <div class="md:hidden space-y-4">
                <?php $rowIndex = 0; foreach ($documents as $doc): $rowIndex++; ?>
                <div class="bg-white border rounded-lg shadow-sm <?php echo ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent') ? 'border-yellow-400 bg-yellow-50' : 'border-gray-200'; ?>">
                    <!-- Header -->
                    <div class="px-4 py-3 border-b border-gray-200 bg-gray-50">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-medium text-gray-500">#{<?php echo $rowIndex; ?>}</span>
                            <?php if ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent'): ?>
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">
                                <i class="fas fa-exclamation-circle mr-1"></i>ใหม่
                            </span>
                            <?php else: ?>
                            <span class="px-2 py-1 text-xs font-medium rounded-full
                                <?php 
                                switch($doc['status']) {
                                    case 'sent': echo 'bg-orange-100 text-orange-800'; break;
                                    case 'received': echo 'bg-green-100 text-green-800'; break;
                                    case 'processed': echo 'bg-blue-100 text-blue-800'; break;
                                    case 'archived': echo 'bg-purple-100 text-purple-800'; break;
                                    default: echo 'bg-gray-100 text-gray-800';
                                }
                                ?>">
                                <?php 
                                $status_text = [
                                    'sent' => 'รอรับทราบ',
                                    'received' => 'รับทราบแล้ว',
                                    'processed' => 'ดำเนินการแล้ว',
                                    'archived' => 'เก็บถาวร'
                                ];
                                echo $status_text[$doc['status']] ?? $doc['status'];
                                ?>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Content -->
                    <div class="px-4 py-3 space-y-3">
                        <!-- เลขที่ -->
                        <div>
                            <p class="text-xs text-gray-500 mb-1">เลขที่</p>
                            <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($doc['document_number'] ?? 'ไม่มีเลขที่'); ?></p>
                        </div>
                        
                        <!-- เรื่อง -->
                        <div>
                            <p class="text-xs text-gray-500 mb-1">เรื่อง</p>
                            <p class="text-sm text-gray-900"><?php echo htmlspecialchars($doc['title']); ?></p>
                        </div>
                        
                        <!-- ประเภท & ผู้ส่ง -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-gray-500 mb-1">ประเภท</p>
                                <p class="text-sm text-gray-700"><?php echo htmlspecialchars($doc['document_type_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500 mb-1">ผู้ส่ง</p>
                                <p class="text-sm text-gray-700"><?php echo htmlspecialchars($doc['sender_name']); ?></p>
                            </div>
                        </div>
                        
                        <!-- วันที่ส่ง & กำหนดส่ง -->
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <p class="text-xs text-gray-500 mb-1">วันที่ส่ง</p>
                                <p class="text-sm text-gray-700">
                                    <?php 
                                    if ($doc['sent_date']) {
                                        echo formatThaiDate($doc['sent_date']);
                                    } else {
                                        echo formatThaiDate($doc['created_at']);
                                    }
                                    ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-red-600 font-medium mb-1">กำหนดส่ง</p>
                                <p class="text-sm font-semibold text-red-600">
                                    <?php 
                                    if ($doc['due_date']) {
                                        echo formatThaiDate($doc['due_date']);
                                    } else {
                                        echo '<span class="text-gray-400">-</span>';
                                    }
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 flex flex-wrap gap-2">
                        <?php if ($doc['is_acknowledged'] == 0 && $doc['status'] == 'sent'): ?>
                        <button onclick="acknowledgeDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['title'], ENT_QUOTES); ?>')"
                                class="flex-1 text-green-600 hover:text-green-900 bg-green-50 hover:bg-green-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-green-200">
                            <i class="fas fa-check mr-1"></i> รับทราบ
                        </button>
                        <?php else: ?>
                        <a href="view.php?id=<?php echo $doc['id']; ?>" 
                           class="flex-1 text-center text-ocean-blue-600 hover:text-ocean-blue-900 bg-blue-50 hover:bg-blue-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-blue-200">
                            <i class="fas fa-eye mr-1"></i> ดู
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($doc['file_path']): ?>
                        <a href="../<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank"
                           class="text-purple-600 hover:text-purple-900 bg-purple-50 hover:bg-purple-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-purple-200">
                            <i class="fas fa-download"></i>
                        </a>
                        <?php endif; ?>
                        
                        <?php if (hasPermission('delete_inbox_document')): ?>
                        <button onclick="deleteInboxDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['title'], ENT_QUOTES); ?>')"
                                class="text-red-600 hover:text-red-900 bg-red-50 hover:bg-red-100 px-4 py-2 rounded-lg text-sm font-medium transition-colors border border-red-200">
                            <i class="fas fa-trash"></i>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function acknowledgeDocument(documentId, documentTitle) {
    showConfirm(
        'ยืนยันรับทราบเอกสาร',
        `คุณต้องการรับทราบเอกสาร<br><strong>"${documentTitle}"</strong><br>หรือไม่?`,
        () => {
            showLoading('กำลังรับทราบเอกสาร...');
            
            fetch('../api/acknowledge-document.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `document_id=${documentId}`
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showSuccess('รับทราบเรียบร้อย', `รับทราบเอกสารเรียบร้อยแล้ว<br>เวลา: ${data.acknowledged_at}`);
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showError('เกิดข้อผิดพลาด', data.message);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showError('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อ');
            });
        }
    );
}

function deleteInboxDocument(documentId, documentTitle) {
    showDeleteConfirm(
        'ยืนยันการลบเอกสาร',
        `คุณต้องการลบเอกสาร<br><strong>"${documentTitle}"</strong><br>หรือไม่?<br><br><span class="text-red-500 text-sm">⚠️ การลบจะไม่สามารถกู้คืนได้!</span>`,
        () => {
            showLoading('กำลังลบเอกสาร...');
            
            fetch('../api/delete-inbox-document.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `document_id=${documentId}`
            })
            .then(response => response.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showSuccess('ลบเรียบร้อย', 'ลบเอกสารเรียบร้อยแล้ว');
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showError('เกิดข้อผิดพลาด', data.message);
                }
            })
            .catch(error => {
                hideLoading();
                console.error('Error:', error);
                showError('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อ');
            });
        }
    );
}
</script>

            </main>
        </div>
    </div>
</body>
</html>