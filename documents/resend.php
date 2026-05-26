<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// ตรวจสอบสิทธิ์การส่งเอกสาร
if (!hasPermission('send_document')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

$page_title = 'ส่งเอกสารเพิ่ม';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// ตรวจสอบ ID เอกสาร
$document_id = $_GET['id'] ?? '';
if (empty($document_id) || !is_numeric($document_id)) {
    header('Location: sent.php');
    exit();
}

// ดึงข้อมูลเอกสารต้นฉบับ
$query = "SELECT d.*, dt.name as document_type_name 
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          WHERE d.id = :id AND d.sender_id = :user_id AND d.status != 'draft'";
$stmt = $db->prepare($query);
$stmt->bindParam(':id', $document_id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    header('Location: sent.php');
    exit();
}

// ดึงรายการผู้รับที่ได้รับเอกสารนี้แล้ว
$query = "SELECT DISTINCT 
          CASE 
              WHEN d.receiver_section_id IS NOT NULL THEN CONCAT('section_', d.receiver_section_id)
              WHEN d.receiver_department_id IS NOT NULL THEN CONCAT('dept_', d.receiver_department_id)
          END as recipient_key
          FROM documents d
          WHERE (d.id = :doc_id OR d.parent_document_id = :doc_id)
          AND d.status != 'draft'";
$stmt = $db->prepare($query);
$stmt->bindParam(':doc_id', $document_id);
$stmt->execute();
$existing_recipients = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Processing the resend action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'resend_document') {
    $recipients = $_POST['recipients'] ?? [];
    
    if (empty($recipients)) {
        $error_message = 'กรุณาเลือกผู้รับอย่างน้อย 1 รายการ';
    } else {
        try {
            $db->beginTransaction();
            
            $notifications_to_send = [];
            $sent_count = 0;
            
            // สร้างสำเนาสำหรับผู้รับแต่ละราย
            foreach ($recipients as $recipient) {
                $recipient_parts = explode('_', $recipient);
                $type = $recipient_parts[0]; // 'dept' or 'section'
                $id = $recipient_parts[1];
                
                if ($type === 'dept') {
                    // ส่งไปทั้งฝ่าย
                    $copy_query = "INSERT INTO documents (title, document_type_id, sender_id, 
                                                       receiver_department_id, priority, due_date, notes, 
                                                       file_path, file_name, file_size, created_by, status, sent_date, parent_document_id,
                                                       registration_number, document_reference, document_date) 
                                   VALUES (:title, :type_id, :sender_id, 
                                           :dept_id, :priority, :due_date, :notes, 
                                           :file_path, :file_name, :file_size, :created_by, 'sent', NOW(), :parent_id,
                                           :reg_number, :doc_ref, :doc_date)";
                    
                    $stmt = $db->prepare($copy_query);
                    $stmt->bindParam(':title', $document['title']);
                    $stmt->bindParam(':type_id', $document['document_type_id']);
                    $stmt->bindParam(':sender_id', $user['id']);
                    $stmt->bindParam(':dept_id', $id);
                    $stmt->bindParam(':priority', $document['priority']);
                    $stmt->bindParam(':due_date', $document['due_date']);
                    $stmt->bindParam(':notes', $document['notes']);
                    $stmt->bindParam(':file_path', $document['file_path']);
                    $stmt->bindParam(':file_name', $document['file_name']);
                    $stmt->bindParam(':file_size', $document['file_size']);
                    $stmt->bindParam(':created_by', $user['id']);
                    $stmt->bindParam(':parent_id', $document_id);
                    $stmt->bindParam(':reg_number', $document['registration_number']);
                    $stmt->bindParam(':doc_ref', $document['document_reference']);
                    $stmt->bindParam(':doc_date', $document['document_date']);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    $sent_count++;
                    
                    // รวบรวมหัวหน้าฝ่ายสำหรับแจ้งเตือน
                    $head_query = "SELECT id FROM users WHERE department_id = :dept_id AND position_id IN (SELECT id FROM positions WHERE level = 2)";
                    $stmt_head = $db->prepare($head_query);
                    $stmt_head->bindParam(':dept_id', $id);
                    $stmt_head->execute();
                    $dept_heads = $stmt_head->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($dept_heads as $head) {
                        $notifications_to_send[] = [
                            'user_id' => $head['id'],
                            'document_id' => $copy_id,
                            'title' => 'เอกสารใหม่',
                            'message' => "มีเอกสารใหม่: {$document['title']}"
                        ];
                    }
                    
                } elseif ($type === 'section') {
                    // ส่งไปงานเฉพาะ
                    $sec_query = "SELECT department_id FROM sections WHERE id = :section_id";
                    $stmt_sec = $db->prepare($sec_query);
                    $stmt_sec->bindParam(':section_id', $id);
                    $stmt_sec->execute();
                    $section = $stmt_sec->fetch(PDO::FETCH_ASSOC);
                    
                    $copy_query = "INSERT INTO documents (title, document_type_id, sender_id, 
                                                       receiver_department_id, receiver_section_id, priority, due_date, notes, 
                                                       file_path, file_name, file_size, created_by, status, sent_date, parent_document_id,
                                                       registration_number, document_reference, document_date) 
                                   VALUES (:title, :type_id, :sender_id, 
                                           :dept_id, :section_id, :priority, :due_date, :notes, 
                                           :file_path, :file_name, :file_size, :created_by, 'sent', NOW(), :parent_id,
                                           :reg_number, :doc_ref, :doc_date)";
                    
                    $stmt = $db->prepare($copy_query);
                    $stmt->bindParam(':title', $document['title']);
                    $stmt->bindParam(':type_id', $document['document_type_id']);
                    $stmt->bindParam(':sender_id', $user['id']);
                    $stmt->bindParam(':dept_id', $section['department_id']);
                    $stmt->bindParam(':section_id', $id);
                    $stmt->bindParam(':priority', $document['priority']);
                    $stmt->bindParam(':due_date', $document['due_date']);
                    $stmt->bindParam(':notes', $document['notes']);
                    $stmt->bindParam(':file_path', $document['file_path']);
                    $stmt->bindParam(':file_name', $document['file_name']);
                    $stmt->bindParam(':file_size', $document['file_size']);
                    $stmt->bindParam(':created_by', $user['id']);
                    $stmt->bindParam(':parent_id', $document_id);
                    $stmt->bindParam(':reg_number', $document['registration_number']);
                    $stmt->bindParam(':doc_ref', $document['document_reference']);
                    $stmt->bindParam(':doc_date', $document['document_date']);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    $sent_count++;
                    
                    // รวบรวมหัวหน้างานสำหรับแจ้งเตือน
                    $head_query = "SELECT id FROM users WHERE section_id = :section_id AND position_id IN (SELECT id FROM positions WHERE level = 3)";
                    $stmt_head = $db->prepare($head_query);
                    $stmt_head->bindParam(':section_id', $id);
                    $stmt_head->execute();
                    $section_heads = $stmt_head->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($section_heads as $head) {
                        $notifications_to_send[] = [
                            'user_id' => $head['id'],
                            'document_id' => $copy_id,
                            'title' => 'เอกสารใหม่',
                            'message' => "มีเอกสารใหม่: {$document['title']}"
                        ];
                    }
                }
            }
            
            logDocumentAction($document_id, $user['id'], 'ส่งเอกสารเพิ่ม', "ส่งเอกสารเพิ่มไปยัง $sent_count หน่วยงาน", $db);
            
            $db->commit();
            
            // ส่งการแจ้งเตือนหลัง commit
            foreach ($notifications_to_send as $notif) {
                sendNotification($notif['user_id'], $notif['document_id'], $notif['title'], $notif['message'], $db);
            }
            
            $success_message = "ส่งเอกสารเพิ่มเรียบร้อยแล้ว ไปยัง $sent_count หน่วยงาน";
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            $error_message = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

// ดึงข้อมูลฝ่ายและงานสำหรับเลือกผู้รับ
$query = "SELECT * FROM departments ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT s.*, d.name as department_name FROM sections s 
          LEFT JOIN departments d ON s.department_id = d.id 
          ORDER BY d.name, s.name";
$stmt = $db->prepare($query);
$stmt->execute();
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-indigo-50 py-8">
    <div class="max-w-7xl mx-auto px-6 sm:px-8 lg:px-12">
        <!-- Header Section -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-6 lg:space-y-0 mb-10">
            <div>
                <h1 class="text-4xl lg:text-5xl font-bold bg-gradient-to-r from-green-600 to-teal-600 bg-clip-text text-transparent flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-green-500 to-teal-600 rounded-2xl flex items-center justify-center mr-6 shadow-xl">
                        <i class="fas fa-share text-white text-2xl"></i>
                    </div>
                    ส่งเอกสารเพิ่ม
                </h1>
                <p class="text-gray-600 mt-3 ml-22 text-lg">ส่งเอกสารนี้ไปยังผู้รับเพิ่มเติมที่ยังไม่ได้รับ</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="sent.php" class="px-8 py-4 text-lg font-medium text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-2xl shadow-sm hover:shadow-md hover:bg-gray-50 transition-all duration-200">
                    <i class="fas fa-arrow-left mr-3"></i>กลับ
                </a>
            </div>
        </div>

        <?php if ($success_message): ?>
        <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-l-4 border-emerald-400 p-8 rounded-r-2xl shadow-sm mb-8">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-emerald-500 text-2xl"></i>
                </div>
                <div class="ml-6">
                    <p class="text-lg font-medium text-emerald-800"><?php echo htmlspecialchars($success_message); ?></p>
                    <a href="sent.php" class="text-emerald-600 hover:text-emerald-700 font-medium mt-2 inline-block">
                        กลับไปหน้าประวัติการส่ง →
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="bg-gradient-to-r from-red-50 to-pink-50 border-l-4 border-red-400 p-8 rounded-r-2xl shadow-sm mb-8">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-2xl"></i>
                </div>
                <div class="ml-6">
                    <p class="text-lg font-medium text-red-800"><?php echo htmlspecialchars($error_message); ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <form action="" method="POST" class="grid grid-cols-1 xl:grid-cols-12 gap-10">
            <input type="hidden" name="action" value="resend_document">
            
            <!-- Left: Document Info -->
            <div class="xl:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-10 py-8 border-b border-gray-50 bg-gradient-to-r from-blue-50 to-indigo-50">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-file-alt text-blue-500 mr-4 text-2xl"></i>
                            ข้อมูลเอกสาร
                        </h3>
                    </div>
                    <div class="p-8 space-y-6">
                        <div>
                            <label class="text-sm font-medium text-gray-500">เลขที่เอกสาร</label>
                            <p class="text-lg font-semibold text-gray-900 mt-1"><?php echo htmlspecialchars($document['document_number']); ?></p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">เรื่อง</label>
                            <p class="text-lg text-gray-900 mt-1"><?php echo htmlspecialchars($document['title']); ?></p>
                        </div>
                        <div>
                            <label class="text-sm font-medium text-gray-500">ประเภทเอกสาร</label>
                            <p class="text-base text-gray-700 mt-1"><?php echo htmlspecialchars($document['document_type_name']); ?></p>
                        </div>
                        <?php if ($document['notes']): ?>
                        <div>
                            <label class="text-sm font-medium text-gray-500">หมายเหตุ</label>
                            <p class="text-base text-gray-700 mt-1"><?php echo nl2br(htmlspecialchars($document['notes'])); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Recipient Selection -->
            <div class="xl:col-span-7 space-y-6">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="px-10 py-8 border-b border-gray-50 bg-gradient-to-r from-emerald-50 to-teal-50 flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-users text-emerald-500 mr-4 text-2xl"></i>
                                เลือกผู้รับเพิ่มเติม
                            </h3>
                            <p class="text-gray-600 mt-2 text-base">เลือกหน่วยงานที่ยังไม่ได้รับเอกสารนี้</p>
                        </div>
                    </div>
                    
                    <div class="p-8 space-y-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <?php foreach ($departments as $dept): ?>
                            <div class="border border-gray-200 rounded-3xl overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-200">
                                <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-5 border-b border-gray-200 flex items-center">
                                    <?php 
                                    $dept_key = "dept_{$dept['id']}";
                                    $is_sent = in_array($dept_key, $existing_recipients);
                                    ?>
                                    <input type="checkbox" 
                                           id="dept_<?php echo $dept['id']; ?>" 
                                           name="recipients[]" 
                                           value="dept_<?php echo $dept['id']; ?>"
                                           class="w-5 h-5 rounded text-blue-600 focus:ring-blue-500 border-gray-300 recipient-checkbox dept-checkbox"
                                           data-dept="<?php echo $dept['id']; ?>"
                                           <?php echo $is_sent ? 'disabled' : ''; ?>>
                                    <label for="dept_<?php echo $dept['id']; ?>" class="ml-4 text-base font-semibold text-gray-800 cursor-pointer flex items-center flex-grow">
                                        <i class="fas fa-building text-blue-500 mr-3 text-lg"></i>
                                        <?php echo htmlspecialchars($dept['name']); ?> 
                                        <?php if ($is_sent): ?>
                                        <span class="ml-2 px-3 py-1 text-xs bg-gray-200 text-gray-600 rounded-full">ส่งแล้ว</span>
                                        <?php else: ?>
                                        <span class="ml-2 px-3 py-1 text-xs bg-blue-100 text-blue-700 rounded-full">(ทั้งหมด)</span>
                                        <?php endif; ?>
                                    </label>
                                </div>
                                <div class="p-4 space-y-3 bg-white">
                                    <?php 
                                    $dept_sections = array_filter($sections, function($s) use ($dept) {
                                        return $s['department_id'] == $dept['id'];
                                    });
                                    foreach ($dept_sections as $section): 
                                        $section_key = "section_{$section['id']}";
                                        $is_section_sent = in_array($section_key, $existing_recipients);
                                    ?>
                                    <div class="flex items-center px-4 py-3 hover:bg-emerald-50 rounded-2xl group transition-colors duration-200">
                                        <input type="checkbox" 
                                               id="section_<?php echo $section['id']; ?>" 
                                               name="recipients[]" 
                                               value="section_<?php echo $section['id']; ?>"
                                               class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300 recipient-checkbox section-checkbox"
                                               data-dept="<?php echo $dept['id']; ?>"
                                               <?php echo $is_section_sent ? 'disabled' : ''; ?>>
                                        <label for="section_<?php echo $section['id']; ?>" class="ml-4 text-base text-gray-700 cursor-pointer flex items-center flex-grow">
                                            <i class="fas fa-users text-emerald-400 mr-3 opacity-60 group-hover:opacity-100 transition-opacity"></i>
                                            <?php echo htmlspecialchars($section['name']); ?>
                                            <?php if ($is_section_sent): ?>
                                            <span class="ml-2 px-2 py-0.5 text-xs bg-gray-200 text-gray-600 rounded-full">ส่งแล้ว</span>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="p-8 bg-gradient-to-r from-gray-50 to-gray-100 border-t border-gray-200">
                        <button type="submit" class="w-full py-5 bg-gradient-to-r from-green-600 to-teal-600 text-white font-semibold text-lg rounded-2xl shadow-lg hover:shadow-xl hover:from-green-700 hover:to-teal-700 transform hover:-translate-y-0.5 transition-all duration-200 flex items-center justify-center">
                            <i class="fas fa-share mr-3 text-xl"></i>ส่งเอกสารเพิ่ม
                        </button>
                        <p class="text-sm text-center text-gray-500 mt-4">ระบบจะสร้างสำเนาและแจ้งเตือนผู้รับที่เลือกอัตโนมัติ</p>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const deptCheckboxes = document.querySelectorAll('.dept-checkbox');
    const sectionCheckboxes = document.querySelectorAll('.section-checkbox');
    
    // Department checkboxes logic
    deptCheckboxes.forEach(deptCheckbox => {
        deptCheckbox.addEventListener('change', function() {
            if (this.disabled) return;
            
            const deptId = this.dataset.dept;
            const relatedSections = document.querySelectorAll(`[data-dept="${deptId}"].section-checkbox`);
            if (this.checked) {
                relatedSections.forEach(section => {
                    if (!section.disabled) {
                        section.checked = false;
                    }
                });
            }
        });
    });
    
    // Section checkboxes logic
    sectionCheckboxes.forEach(sectionCheckbox => {
        sectionCheckbox.addEventListener('change', function() {
            if (this.disabled) return;
            
            const deptId = this.dataset.dept;
            const deptCheckbox = document.querySelector(`[data-dept="${deptId}"].dept-checkbox`);
            if (this.checked && deptCheckbox && !deptCheckbox.disabled) {
                deptCheckbox.checked = false;
            }
        });
    });
});
</script>

            </main>
        </div>
    </div>
</body>
</html>