<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

$document_id = $_GET['id'] ?? '';
if (empty($document_id)) {
    header('Location: inbox.php');
    exit();
}

// ตรวจสอบสิทธิ์การเข้าถึง
if (!checkDocumentAccess($user['id'], $document_id)) {
    header('Location: inbox.php?error=access_denied');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// ตรวจสอบว่าผู้ใช้รับทราบเอกสารแล้วหรือยัง (เฉพาะเอกสารที่ส่งมา)
$query = "SELECT d.*, dt.name as document_type_name, 
                 CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                 dep.name as receiver_department_name, sec.name as receiver_section_name,
                 (SELECT COUNT(*) FROM document_tracking dt 
                  WHERE dt.document_id = d.id AND dt.user_id = :current_user_id AND dt.action = 'รับทราบเอกสาร') as is_acknowledged
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          LEFT JOIN users u ON d.sender_id = u.id
          LEFT JOIN departments dep ON d.receiver_department_id = dep.id
          LEFT JOIN sections sec ON d.receiver_section_id = sec.id
          WHERE d.id = :document_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':document_id', $document_id);
$stmt->bindParam(':current_user_id', $user['id']);
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    header('Location: inbox.php?error=not_found');
    exit();
}

// ตรวจสอบว่าต้องรับทราบก่อนหรือไม่
$is_sender = ($document['sender_id'] == $user['id']);
$needs_acknowledgment = !$is_sender && $document['status'] == 'sent' && $document['is_acknowledged'] == 0;

if ($needs_acknowledgment) {
    // ถ้าเป็นเอกสารที่ส่งมาและยังไม่ได้รับทราบ ให้แสดงหน้ารับทราบ
    include __DIR__ . '/../includes/header.php';
    ?>
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200 bg-yellow-50">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-exclamation-triangle text-yellow-600 mr-2"></i>
                    ต้องรับทราบเอกสารก่อน
                </h1>
            </div>
            
            <div class="p-6">
                <div class="text-center py-8">
                    <div class="w-24 h-24 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-file-alt text-yellow-600 text-4xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold text-gray-800 mb-4">เอกสารใหม่</h3>
                    <p class="text-gray-600 mb-2"><strong>เรื่อง:</strong> <?php echo htmlspecialchars($document['title']); ?></p>
                    <p class="text-gray-600 mb-2"><strong>จาก:</strong> <?php echo htmlspecialchars($document['sender_name']); ?></p>
                    <p class="text-gray-600 mb-6"><strong>ประเภท:</strong> <?php echo htmlspecialchars($document['document_type_name']); ?></p>
                    
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-yellow-800">
                            <i class="fas fa-info-circle mr-2"></i>
                            คุณต้องรับทราบเอกสารนี้ก่อนจึงจะสามารถดูรายละเอียดได้
                        </p>
                    </div>
                    
                    <div class="flex justify-center space-x-4">
                        <a href="inbox.php" class="px-6 py-3 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-arrow-left mr-2"></i>กลับ
                        </a>
                        <button onclick="acknowledgeDocument(<?php echo $document['id']; ?>, '<?php echo htmlspecialchars($document['title'], ENT_QUOTES); ?>')"
                                class="px-6 py-3 bg-green-600 text-white rounded-md hover:bg-green-700">
                            <i class="fas fa-check mr-2"></i>รับทราบเอกสาร
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    function acknowledgeDocument(documentId, documentTitle) {
        if (!confirm(`คุณต้องการรับทราบเอกสาร "${documentTitle}" หรือไม่?`)) {
            return;
        }
        
        // แสดง loading
        const button = event.target.closest('button');
        const originalContent = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังรับทราบ...';
        button.disabled = true;
        
        // ส่งคำขอรับทราบ
        fetch('../api/acknowledge-document.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `document_id=${documentId}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('รับทราบเอกสารเรียบร้อยแล้ว\nเวลา: ' + data.acknowledged_at);
                location.reload(); // รีโหลดหน้า
            } else {
                alert('เกิดข้อผิดพลาด: ' + data.message);
                button.innerHTML = originalContent;
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
            button.innerHTML = originalContent;
            button.disabled = false;
        });
    }
    </script>
    
    </main>
    </div>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// ดึงข้อมูลเอกสาร
$query = "SELECT d.*, dt.name as document_type_name, 
                 CONCAT(u.first_name, ' ', u.last_name) as sender_name,
                 dep.name as receiver_department_name, sec.name as receiver_section_name
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          LEFT JOIN users u ON d.sender_id = u.id
          LEFT JOIN departments dep ON d.receiver_department_id = dep.id
          LEFT JOIN sections sec ON d.receiver_section_id = sec.id
          WHERE d.id = :document_id";

$stmt = $db->prepare($query);
$stmt->bindParam(':document_id', $document_id);
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    header('Location: inbox.php?error=not_found');
    exit();
}

// ดึงประวัติการติดตาม
$query = "SELECT dt.*, CONCAT(u.first_name, ' ', u.last_name) as user_name
          FROM document_tracking dt
          LEFT JOIN users u ON dt.user_id = u.id
          WHERE dt.document_id = :document_id
          ORDER BY dt.created_at DESC";

$stmt = $db->prepare($query);
$stmt->bindParam(':document_id', $document_id);
$stmt->execute();
$tracking = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงไฟล์แนบทั้งหมด
$query = "SELECT * FROM document_attachments WHERE document_id = :document_id ORDER BY created_at";
$stmt = $db->prepare($query);
$stmt->bindParam(':document_id', $document_id);
$stmt->execute();
$attachments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fallback: ถ้าไม่มีในตาราง attachments ให้ใช้ไฟล์จาก documents (สำหรับข้อมูลเก่า)
if (empty($attachments) && $document['file_path']) {
    $attachments[] = [
        'file_path' => $document['file_path'],
        'file_name' => $document['file_name'],
        'file_size' => $document['file_size']
    ];
}

$page_title = 'ดูเอกสาร - ' . $document['document_number'];

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-file-alt text-ocean-blue-600 mr-2"></i>
                    รายละเอียดเอกสาร
                </h1>
                <div class="flex space-x-2">
                    <?php if ($document['file_path']): ?>
                    <a href="../<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank"
                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ocean-blue-500">
                        <i class="fas fa-download mr-2"></i>ดาวน์โหลด
                    </a>
                    <?php endif; ?>
                    <?php if ($document['status'] == 'draft' && hasPermission('edit_draft_document')): ?>
                    <a href="edit.php?id=<?php echo $document['id']; ?>"
                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-yellow-700 bg-yellow-50 hover:bg-yellow-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                        <i class="fas fa-edit mr-2"></i>แก้ไข
                    </a>
                    <?php endif; ?>
                    <?php if ($document['status'] == 'draft' && hasPermission('delete_draft_document')): ?>
                    <button onclick="deleteDraftDocument(<?php echo $document['id']; ?>, '<?php echo htmlspecialchars($document['document_number']); ?>')"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-red-700 bg-red-50 hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
                        <i class="fas fa-trash mr-2"></i>ลบ
                    </button>
                    <?php endif; ?>
                    <a href="inbox.php"
                       class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ocean-blue-500">
                        <i class="fas fa-arrow-left mr-2"></i>กลับ
                    </a>
                </div>
            </div>
        </div>
        
        <div class="p-6">
            <!-- ข้อมูลเอกสาร -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-4">ข้อมูลเอกสาร</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">เลขที่เอกสาร</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['document_number']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">เรื่อง</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['title']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">จากหน่วยงาน</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['from_organization'] ?? '-'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ประเภทเอกสาร</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['document_type_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ความสำคัญ</dt>
                            <dd class="text-sm text-gray-900">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    <?php 
                                    switch($document['priority']) {
                                        case 'normal': echo 'bg-gray-100 text-gray-800'; break;
                                        case 'urgent': echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 'very_urgent': echo 'bg-red-100 text-red-800'; break;
                                    }
                                    ?>">
                                    <?php 
                                    $priority_text = [
                                        'normal' => 'ปกติ',
                                        'urgent' => 'ด่วน',
                                        'very_urgent' => 'ด่วนมาก'
                                    ];
                                    echo $priority_text[$document['priority']] ?? $document['priority'];
                                    ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">สถานะ</dt>
                            <dd class="text-sm text-gray-900">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    <?php 
                                    switch($document['status']) {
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
                                    echo $status_text[$document['status']] ?? $document['status'];
                                    ?>
                                </span>
                            </dd>
                        </div>
                    </dl>
                </div>
                
                <div>
                    <h3 class="text-lg font-medium text-gray-900 mb-4">ข้อมูลการส่ง</h3>
                    <dl class="space-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ผู้ส่ง</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['sender_name']); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ส่งถึงฝ่าย</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['receiver_department_name'] ?? '-'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">ส่งถึงงาน</dt>
                            <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($document['receiver_section_name'] ?? '-'); ?></dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">วันที่สร้าง</dt>
                            <dd class="text-sm text-gray-900"><?php echo formatThaiDate($document['created_at']); ?></dd>
                        </div>
                        <?php if ($document['sent_date']): ?>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">วันที่ส่ง</dt>
                            <dd class="text-sm text-gray-900"><?php echo formatThaiDate($document['sent_date']); ?></dd>
                        </div>
                        <?php endif; ?>
                        <?php if ($document['received_date']): ?>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">วันที่รับทราบ</dt>
                            <dd class="text-sm text-gray-900">
                                <?php echo date('d/m/Y H:i:s', strtotime($document['received_date'])); ?>
                                <span class="ml-2 px-2 py-1 text-xs bg-green-100 text-green-800 rounded-full">
                                    <i class="fas fa-check-circle mr-1"></i>รับทราบแล้ว
                                </span>
                            </dd>
                        </div>
                        <?php endif; ?>
                        <?php if ($document['due_date']): ?>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">กำหนดส่ง</dt>
                            <dd class="text-sm text-gray-900"><?php echo formatThaiDate($document['due_date']); ?></dd>
                        </div>
                        <?php endif; ?>
                    </dl>
                </div>
            </div>
            
            <!-- หมายเหตุ -->
            <?php if ($document['notes']): ?>
            <div class="mb-8">
                <h3 class="text-lg font-medium text-gray-900 mb-4">หมายเหตุ</h3>
                <div class="bg-gray-50 rounded-lg p-4">
                    <p class="text-sm text-gray-700"><?php echo nl2br(htmlspecialchars($document['notes'])); ?></p>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- ไฟล์แนบ -->
            <?php if (!empty($attachments)): ?>
            <div class="mb-8">
                <h3 class="text-lg font-medium text-gray-900 mb-4">ไฟล์แนบ (<?php echo count($attachments); ?> ไฟล์)</h3>
                <div class="space-y-3">
                    <?php foreach ($attachments as $att): ?>
                    <div class="border border-gray-200 rounded-lg p-4 bg-white hover:bg-gray-50 transition-colors">
                        <div class="flex items-center">
                            <i class="fas fa-file text-gray-400 text-2xl mr-3"></i>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900 truncate"><?php echo htmlspecialchars($att['file_name']); ?></p>
                                <p class="text-sm text-gray-500">ขนาด: <?php echo number_format($att['file_size'] / 1024, 2); ?> KB</p>
                            </div>
                            <a href="../<?php echo htmlspecialchars($att['file_path']); ?>" target="_blank"
                               class="ml-4 inline-flex items-center px-3 py-2 border border-blue-200 shadow-sm text-sm leading-4 font-medium rounded-md text-blue-700 bg-blue-50 hover:bg-blue-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <i class="fas fa-download mr-2"></i>ดาวน์โหลด
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- ประวัติการติดตาม -->
            <div>
                <h3 class="text-lg font-medium text-gray-900 mb-4">ประวัติการติดตาม</h3>
                <div class="flow-root">
                    <ul class="-mb-8">
                        <?php foreach ($tracking as $index => $track): ?>
                        <li>
                            <div class="relative pb-8">
                                <?php if ($index < count($tracking) - 1): ?>
                                <span class="absolute top-4 left-4 -ml-px h-full w-0.5 bg-gray-200" aria-hidden="true"></span>
                                <?php endif; ?>
                                <div class="relative flex space-x-3">
                                    <div>
                                        <span class="h-8 w-8 rounded-full bg-ocean-blue-500 flex items-center justify-center ring-8 ring-white">
                                            <i class="fas fa-file-alt text-white text-sm"></i>
                                        </span>
                                    </div>
                                    <div class="min-w-0 flex-1 pt-1.5 flex justify-between space-x-4">
                                        <div>
                                            <p class="text-sm text-gray-500">
                                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($track['user_name']); ?></span>
                                                <?php echo htmlspecialchars($track['action']); ?>
                                            </p>
                                            <?php if ($track['notes']): ?>
                                            <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($track['notes']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-right text-sm whitespace-nowrap text-gray-500">
                                            <?php echo formatThaiDate($track['created_at']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function deleteDraftDocument(documentId, documentNumber) {
    if (!confirm(`คุณต้องการลบเอกสารร่าง "${documentNumber}" หรือไม่?\n\nการดำเนินการนี้ไม่สามารถยกเลิกได้`)) {
        return;
    }
    
    // แสดง loading
    const button = event.target.closest('button');
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> กำลังลบ...';
    button.disabled = true;
    
    // ส่งคำขอลบ
    fetch('../api/delete-draft-document.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `document_id=${documentId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('ลบเอกสารร่างเรียบร้อยแล้ว');
            window.location.href = 'sent.php'; // กลับไปหน้าเอกสารที่ส่ง
        } else {
            alert('เกิดข้อผิดพลาด: ' + data.message);
            button.innerHTML = originalContent;
            button.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        button.innerHTML = originalContent;
        button.disabled = false;
    });
}
</script>

            </main>
        </div>
    </div>
</body>
</html>