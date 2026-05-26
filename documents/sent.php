<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();
$page_title = 'เอกสารที่ส่ง';

$database = new Database();
$db = $database->getConnection();

// ดึงเอกสารที่ผู้ใช้ส่ง
$query = "SELECT d.*, dt.name as document_type_name, 
                 dep.name as receiver_department_name, sec.name as receiver_section_name
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          LEFT JOIN departments dep ON d.receiver_department_id = dep.id
          LEFT JOIN sections sec ON d.receiver_section_id = sec.id
          WHERE d.sender_id = :user_id
          ORDER BY d.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h1 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-paper-plane text-ocean-blue-600 mr-2"></i>
                เอกสารที่ส่ง
            </h1>
        </div>
        
        <div class="p-6">
            <?php if (empty($documents)): ?>
            <div class="text-center py-12">
                <i class="fas fa-paper-plane text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">ไม่มีเอกสารที่ส่ง</h3>
                <p class="text-gray-500">คุณยังไม่ได้ส่งเอกสารใดๆ</p>
                <a href="create.php" class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                    <i class="fas fa-plus mr-2"></i>สร้างเอกสารใหม่
                </a>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">เลขที่</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">เรื่อง</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ประเภท</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ส่งถึง</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">วันที่</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($documents as $doc): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($doc['document_number']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900">
                                <div class="max-w-xs truncate" title="<?php echo htmlspecialchars($doc['title']); ?>">
                                    <?php echo htmlspecialchars($doc['title']); ?>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <?php echo htmlspecialchars($doc['document_type_name']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?php 
                                if ($doc['receiver_department_name']) {
                                    echo '<div>' . htmlspecialchars($doc['receiver_department_name']) . '</div>';
                                    if ($doc['receiver_section_name']) {
                                        echo '<div class="text-xs text-gray-500">' . htmlspecialchars($doc['receiver_section_name']) . '</div>';
                                    }
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full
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
                                        'processed' => 'ดำเนินการ',
                                        'archived' => 'เก็บถาวร'
                                    ];
                                    echo $status_text[$doc['status']] ?? $doc['status'];
                                    ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?php echo formatThaiDate($doc['created_at']); ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <a href="view.php?id=<?php echo $doc['id']; ?>" 
                                       class="text-ocean-blue-600 hover:text-ocean-blue-900 p-1" title="ดู">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($doc['status'] == 'draft' && hasPermission('edit_draft_document')): ?>
                                    <a href="edit.php?id=<?php echo $doc['id']; ?>" 
                                       class="text-yellow-600 hover:text-yellow-900 p-1" title="แก้ไข">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php endif; ?>
                                    <?php if ($doc['status'] == 'draft' && hasPermission('delete_draft_document')): ?>
                                    <button onclick="deleteDraftDocument(<?php echo $doc['id']; ?>, '<?php echo htmlspecialchars($doc['document_number'], ENT_QUOTES); ?>')" 
                                            class="text-red-600 hover:text-red-900 p-1" title="ลบ">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                    <?php if ($doc['status'] != 'draft' && hasPermission('send_document')): ?>
                                    <a href="resend.php?id=<?php echo $doc['id']; ?>" 
                                       class="text-green-600 hover:text-green-900 p-1" title="ส่งเพิ่ม">
                                        <i class="fas fa-share"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function deleteDraftDocument(documentId, documentNumber) {
    showDeleteConfirm(
        'ยืนยันการลบเอกสารร่าง',
        `คุณต้องการลบเอกสารร่าง<br><strong>"${documentNumber}"</strong><br>หรือไม่?<br><br><span class="text-red-500 text-sm">⚠️ การดำเนินการนี้ไม่สามารถยกเลิกได้</span>`,
        () => {
            showLoading('กำลังลบเอกสาร...');
            
            fetch('../api/delete-draft-document.php', {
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
                    showSuccess('ลบเรียบร้อย', 'ลบเอกสารร่างเรียบร้อยแล้ว');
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