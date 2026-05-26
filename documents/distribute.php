<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('send_all_departments')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'แจกจ่ายเอกสาร';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// การส่งเอกสาร
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'distribute_document') {
    $title = $_POST['title'] ?? '';
    $document_type_id = $_POST['document_type_id'] ?? '';
    $priority = $_POST['priority'] ?? 'normal';
    $due_date = $_POST['due_date'] ?? null;
    $notes = $_POST['notes'] ?? '';
    $recipients = $_POST['recipients'] ?? [];
    
    if (empty($title) || empty($document_type_id) || empty($recipients)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็นและเลือกผู้รับอย่างน้อย 1 รายการ';
    } else {
        try {
            $db->beginTransaction();
            
            // สร้างเอกสารหลัก
            $document_number = generateDocumentNumber($document_type_id, $db);
            
            $query = "INSERT INTO documents (document_number, title, document_type_id, sender_id, 
                                          priority, due_date, notes, created_by, status) 
                      VALUES (:document_number, :title, :document_type_id, :sender_id, 
                              :priority, :due_date, :notes, :created_by, 'sent')";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':document_number', $document_number);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':document_type_id', $document_type_id);
            $stmt->bindParam(':sender_id', $user['id']);
            $stmt->bindParam(':priority', $priority);
            $stmt->bindParam(':due_date', $due_date);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':created_by', $user['id']);
            $stmt->execute();
            
            $document_id = $db->lastInsertId();
            
            // อัพโหลดไฟล์ (ถ้ามี)
            if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
                $upload_result = uploadFile($_FILES['document_file'], $document_id);
                if ($upload_result['success']) {
                    $query = "UPDATE documents SET file_path = :file_path, file_name = :file_name, file_size = :file_size WHERE id = :id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':file_path', $upload_result['file_path']);
                    $stmt->bindParam(':file_name', $upload_result['file_name']);
                    $stmt->bindParam(':file_size', $upload_result['file_size']);
                    $stmt->bindParam(':id', $document_id);
                    $stmt->execute();
                }
            }
            
            $notifications_to_send = [];
            
            // สร้างสำเนาเอกสารสำหรับผู้รับแต่ละรายการ
            foreach ($recipients as $recipient) {
                $recipient_parts = explode('_', $recipient);
                $type = $recipient_parts[0]; // 'dept' หรือ 'section'
                $id = $recipient_parts[1];
                
                if ($type === 'dept') {
                    // ส่งให้ทั้งฝ่าย
                    $query = "INSERT INTO documents (document_number, title, document_type_id, sender_id, 
                                                  receiver_department_id, priority, due_date, notes, 
                                                  file_path, file_name, file_size, created_by, status, sent_date) 
                              SELECT document_number, title, document_type_id, sender_id, 
                                     :dept_id, priority, due_date, notes, 
                                     file_path, file_name, file_size, created_by, 'received', NOW()
                              FROM documents WHERE id = :document_id";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':dept_id', $id);
                    $stmt->bindParam(':document_id', $document_id);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    
                    // แจ้งเตือนหัวหน้าฝ่าย
                    $query = "SELECT id FROM users WHERE department_id = :dept_id AND position_id IN (SELECT id FROM positions WHERE level = 2)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':dept_id', $id);
                    $stmt->execute();
                    $dept_heads = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($dept_heads as $head) {
                        $notifications_to_send[] = [
                            'user_id' => $head['id'],
                            'document_id' => $copy_id,
                            'title' => 'เอกสารใหม่',
                            'message' => "มีเอกสารใหม่: {$title}"
                        ];
                    }
                    
                } elseif ($type === 'section') {
                    // ส่งให้งานเฉพาะ
                    $query = "SELECT department_id FROM sections WHERE id = :section_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':section_id', $id);
                    $stmt->execute();
                    $section = $stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $query = "INSERT INTO documents (document_number, title, document_type_id, sender_id, 
                                                  receiver_department_id, receiver_section_id, priority, due_date, notes, 
                                                  file_path, file_name, file_size, created_by, status, sent_date) 
                              SELECT document_number, title, document_type_id, sender_id, 
                                     :dept_id, :section_id, priority, due_date, notes, 
                                     file_path, file_name, file_size, created_by, 'received', NOW()
                              FROM documents WHERE id = :document_id";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':dept_id', $section['department_id']);
                    $stmt->bindParam(':section_id', $id);
                    $stmt->bindParam(':document_id', $document_id);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    
                    // แจ้งเตือนหัวหน้างาน
                    $query = "SELECT id FROM users WHERE section_id = :section_id AND position_id IN (SELECT id FROM positions WHERE level = 3)";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':section_id', $id);
                    $stmt->execute();
                    $section_heads = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($section_heads as $head) {
                        $notifications_to_send[] = [
                            'user_id' => $head['id'],
                            'document_id' => $copy_id,
                            'title' => 'เอกสารใหม่',
                            'message' => "มีเอกสารใหม่: {$title}"
                        ];
                    }
                }
            }
            
            // บันทึกการติดตาม
            logDocumentAction($document_id, $user['id'], 'แจกจ่ายเอกสาร', 'แจกจ่ายเอกสารไปยัง ' . count($recipients) . ' หน่วยงาน', $db);
            
            $db->commit();
            
            // ส่งการแจ้งเตือนหลัง commit เพื่อลดระยะเวลาการล็อคฐานข้อมูลจากการรอเครือข่าย
            foreach ($notifications_to_send as $notif) {
                sendNotification($notif['user_id'], $notif['document_id'], $notif['title'], $notif['message'], $db);
            }
            
            $success_message = 'แจกจ่ายเอกสารเรียบร้อยแล้ว เลขที่เอกสาร: ' . $document_number;
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            $error_message = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

// ดึงข้อมูลประเภทเอกสาร
$query = "SELECT * FROM document_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$document_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลฝ่าย
$query = "SELECT * FROM departments ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลงาน
$query = "SELECT s.*, d.name as department_name FROM sections s 
          LEFT JOIN departments d ON s.department_id = d.id 
          ORDER BY d.name, s.name";
$stmt = $db->prepare($query);
$stmt->execute();
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <h1 class="text-xl font-semibold text-gray-900">
                <i class="fas fa-share-alt text-ocean-blue-600 mr-2"></i>
                แจกจ่ายเอกสาร
            </h1>
            <p class="text-sm text-gray-600 mt-1">สำหรับเจ้าหน้าที่งานสารบัญหลัก - ส่งเอกสารไปยังหลายหน่วยงานพร้อมกัน</p>
        </div>
        
        <form method="POST" enctype="multipart/form-data" class="p-6">
            <input type="hidden" name="action" value="distribute_document">
            
            <?php if ($success_message): ?>
            <div class="mb-4 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-md">
                <div class="flex">
                    <i class="fas fa-check-circle mr-2 mt-0.5"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
            <div class="mb-4 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
                <div class="flex">
                    <i class="fas fa-exclamation-circle mr-2 mt-0.5"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- ข้อมูลเอกสาร -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">ข้อมูลเอกสาร</h3>
                    
                    <div>
                        <label for="title" class="block text-sm font-medium text-gray-700 mb-2">
                            เรื่อง <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="title" name="title" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                               placeholder="กรุณาระบุเรื่องของเอกสาร"
                               value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                    </div>
                    
                    <div>
                        <label for="document_type_id" class="block text-sm font-medium text-gray-700 mb-2">
                            ประเภทเอกสาร <span class="text-red-500">*</span>
                        </label>
                        <select id="document_type_id" name="document_type_id" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="">เลือกประเภทเอกสาร</option>
                            <?php foreach ($document_types as $type): ?>
                            <option value="<?php echo $type['id']; ?>" 
                                    <?php echo (($_POST['document_type_id'] ?? '') == $type['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($type['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label for="priority" class="block text-sm font-medium text-gray-700 mb-2">
                            ความสำคัญ
                        </label>
                        <select id="priority" name="priority"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="normal" <?php echo (($_POST['priority'] ?? 'normal') == 'normal') ? 'selected' : ''; ?>>ปกติ</option>
                            <option value="urgent" <?php echo (($_POST['priority'] ?? '') == 'urgent') ? 'selected' : ''; ?>>ด่วน</option>
                            <option value="very_urgent" <?php echo (($_POST['priority'] ?? '') == 'very_urgent') ? 'selected' : ''; ?>>ด่วนมาก</option>
                        </select>
                    </div>
                    
                    <div>
                        <label for="due_date" class="block text-sm font-medium text-gray-700 mb-2">
                            กำหนดส่ง
                        </label>
                        <input type="text" id="due_date" name="due_date"
                               class="datepicker w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                               value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>">
                    </div>
                </div>
                
                <!-- ผู้รับเอกสาร -->
                <div class="space-y-4">
                    <h3 class="text-lg font-medium text-gray-900 border-b pb-2">ผู้รับเอกสาร <span class="text-red-500">*</span></h3>
                    
                    <div class="space-y-2">
                        <div class="flex items-center mb-3">
                            <input type="checkbox" id="select_all" class="h-4 w-4 text-ocean-blue-600 focus:ring-ocean-blue-500 border-gray-300 rounded">
                            <label for="select_all" class="ml-2 text-sm font-medium text-gray-700">เลือกทั้งหมด</label>
                        </div>
                        
                        <?php foreach ($departments as $dept): ?>
                        <div class="border border-gray-200 rounded-lg p-3">
                            <div class="flex items-center mb-2">
                                <input type="checkbox" id="dept_<?php echo $dept['id']; ?>" name="recipients[]" value="dept_<?php echo $dept['id']; ?>"
                                       class="h-4 w-4 text-ocean-blue-600 focus:ring-ocean-blue-500 border-gray-300 rounded recipient-checkbox dept-checkbox"
                                       data-dept="<?php echo $dept['id']; ?>">
                                <label for="dept_<?php echo $dept['id']; ?>" class="ml-2 text-sm font-medium text-gray-900">
                                    <i class="fas fa-building mr-1"></i><?php echo htmlspecialchars($dept['name']); ?> (ทั้งฝ่าย)
                                </label>
                            </div>
                            
                            <div class="ml-6 space-y-1">
                                <?php 
                                $dept_sections = array_filter($sections, function($s) use ($dept) {
                                    return $s['department_id'] == $dept['id'];
                                });
                                foreach ($dept_sections as $section): 
                                ?>
                                <div class="flex items-center">
                                    <input type="checkbox" id="section_<?php echo $section['id']; ?>" name="recipients[]" value="section_<?php echo $section['id']; ?>"
                                           class="h-4 w-4 text-green-600 focus:ring-green-500 border-gray-300 rounded recipient-checkbox section-checkbox"
                                           data-dept="<?php echo $dept['id']; ?>">
                                    <label for="section_<?php echo $section['id']; ?>" class="ml-2 text-sm text-gray-700">
                                        <i class="fas fa-users mr-1"></i><?php echo htmlspecialchars($section['name']); ?>
                                    </label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <!-- ไฟล์แนบ -->
            <div class="mt-6">
                <h3 class="text-lg font-medium text-gray-900 border-b pb-2 mb-4">ไฟล์แนบ</h3>
                <div>
                    <label for="document_file" class="block text-sm font-medium text-gray-700 mb-2">
                        เลือกไฟล์เอกสาร
                    </label>
                    <input type="file" id="document_file" name="document_file"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.rar,.7z">
                    <p class="text-sm text-gray-500 mt-1">รองรับไฟล์: PDF, DOC, DOCX, JPG, PNG, ZIP, RAR, 7Z (ขนาดไม่เกิน 50MB)</p>
                </div>
            </div>
            
            <!-- หมายเหตุ -->
            <div class="mt-6">
                <label for="notes" class="block text-sm font-medium text-gray-700 mb-2">
                    หมายเหตุ
                </label>
                <textarea id="notes" name="notes" rows="4"
                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                          placeholder="หมายเหตุเพิ่มเติม"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
            </div>
            
            <!-- ปุ่มดำเนินการ -->
            <div class="mt-6 flex justify-end space-x-3">
                <a href="<?php echo url('dashboard.php'); ?>" 
                   class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ocean-blue-500">
                    ยกเลิก
                </a>
                <button type="submit"
                        class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-ocean-blue-500">
                    <i class="fas fa-share-alt mr-2"></i>แจกจ่ายเอกสาร
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// จัดการการเลือกผู้รับ
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select_all');
    const recipientCheckboxes = document.querySelectorAll('.recipient-checkbox');
    const deptCheckboxes = document.querySelectorAll('.dept-checkbox');
    const sectionCheckboxes = document.querySelectorAll('.section-checkbox');
    
    // เลือกทั้งหมด
    selectAllCheckbox.addEventListener('change', function() {
        recipientCheckboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });
    
    // จัดการการเลือกฝ่าย
    deptCheckboxes.forEach(deptCheckbox => {
        deptCheckbox.addEventListener('change', function() {
            const deptId = this.dataset.dept;
            const relatedSections = document.querySelectorAll(`[data-dept="${deptId}"].section-checkbox`);
            
            if (this.checked) {
                // ถ้าเลือกฝ่าย ให้ยกเลิกการเลือกงานในฝ่ายนั้น
                relatedSections.forEach(section => {
                    section.checked = false;
                });
            }
        });
    });
    
    // จัดการการเลือกงาน
    sectionCheckboxes.forEach(sectionCheckbox => {
        sectionCheckbox.addEventListener('change', function() {
            const deptId = this.dataset.dept;
            const deptCheckbox = document.querySelector(`[data-dept="${deptId}"].dept-checkbox`);
            
            if (this.checked && deptCheckbox.checked) {
                // ถ้าเลือกงาน ให้ยกเลิกการเลือกฝ่าย
                deptCheckbox.checked = false;
            }
        });
    });
    
    // ตรวจสอบสถานะ "เลือกทั้งหมด"
    recipientCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const allChecked = Array.from(recipientCheckboxes).every(cb => cb.checked);
            const someChecked = Array.from(recipientCheckboxes).some(cb => cb.checked);
            
            selectAllCheckbox.checked = allChecked;
            selectAllCheckbox.indeterminate = someChecked && !allChecked;
        });
    });
});
</script>

            </main>
        </div>
    </div>
</body>
</html>