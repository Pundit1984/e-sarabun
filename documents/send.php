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

$page_title = 'ส่งเอกสาร';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// Processing the send action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_document') {
    $document_id = $_POST['document_id'] ?? '';
    $recipients = $_POST['recipients'] ?? [];
    
    if (empty($document_id)) {
        $error_message = 'กรุณาเลือกเอกสารที่ต้องการส่ง';
    } elseif (empty($recipients)) {
        $error_message = 'กรุณาเลือกผู้รับอย่างน้อย 1 รายการ';
    } else {
        try {
            $db->beginTransaction();
            
            // Get original document info
            $query = "SELECT * FROM documents WHERE id = :id AND sender_id = :user_id AND status = 'draft'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $document_id);
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->execute();
            $doc = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$doc) {
                throw new Exception("ไม่พบเอกสารฉบับร่างนี้ หรือเอกสารถูกส่งไปแล้ว");
            }
            
            $notifications_to_send = [];
            
            // Create copies for each recipient
            foreach ($recipients as $recipient) {
                $recipient_parts = explode('_', $recipient);
                $type = $recipient_parts[0]; // 'dept' or 'section'
                $id = $recipient_parts[1];
                
                if ($type === 'dept') {
                    // Send to whole department
                    // Note: Copy documents don't have document_number to avoid duplicate key errors
                    // They reference the original document via parent_document_id
                    $copy_query = "INSERT INTO documents (title, document_type_id, sender_id, 
                                                       receiver_department_id, priority, due_date, notes, 
                                                       file_path, file_name, file_size, created_by, status, sent_date, parent_document_id) 
                                   VALUES (:title, :type_id, :sender_id, 
                                           :dept_id, :priority, :due_date, :notes, 
                                           :file_path, :file_name, :file_size, :created_by, 'sent', NOW(), :parent_id)";
                    
                    $stmt = $db->prepare($copy_query);
                    $stmt->bindParam(':title', $doc['title']);
                    $stmt->bindParam(':type_id', $doc['document_type_id']);
                    $stmt->bindParam(':sender_id', $user['id']);
                    $stmt->bindParam(':dept_id', $id);
                    $stmt->bindParam(':priority', $doc['priority']);
                    $stmt->bindParam(':due_date', $doc['due_date']);
                    $stmt->bindParam(':notes', $doc['notes']);
                    $stmt->bindParam(':file_path', $doc['file_path']);
                    $stmt->bindParam(':file_name', $doc['file_name']);
                    $stmt->bindParam(':file_size', $doc['file_size']);
                    $stmt->bindParam(':created_by', $user['id']);
                    $stmt->bindParam(':parent_id', $document_id);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    
                    // Collect Department Heads for notification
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
                            'message' => "มีเอกสารใหม่: {$doc['title']}"
                        ];
                    }
                    
                } elseif ($type === 'section') {
                    // Send to specific section
                    $sec_query = "SELECT department_id FROM sections WHERE id = :section_id";
                    $stmt_sec = $db->prepare($sec_query);
                    $stmt_sec->bindParam(':section_id', $id);
                    $stmt_sec->execute();
                    $section = $stmt_sec->fetch(PDO::FETCH_ASSOC);
                    
                    // Note: Copy documents don't have document_number to avoid duplicate key errors
                    // They reference the original document via parent_document_id
                    $copy_query = "INSERT INTO documents (title, document_type_id, sender_id, 
                                                       receiver_department_id, receiver_section_id, priority, due_date, notes, 
                                                       file_path, file_name, file_size, created_by, status, sent_date, parent_document_id) 
                                   VALUES (:title, :type_id, :sender_id, 
                                           :dept_id, :section_id, :priority, :due_date, :notes, 
                                           :file_path, :file_name, :file_size, :created_by, 'sent', NOW(), :parent_id)";
                    
                    $stmt = $db->prepare($copy_query);
                    $stmt->bindParam(':title', $doc['title']);
                    $stmt->bindParam(':type_id', $doc['document_type_id']);
                    $stmt->bindParam(':sender_id', $user['id']);
                    $stmt->bindParam(':dept_id', $section['department_id']);
                    $stmt->bindParam(':section_id', $id);
                    $stmt->bindParam(':priority', $doc['priority']);
                    $stmt->bindParam(':due_date', $doc['due_date']);
                    $stmt->bindParam(':notes', $doc['notes']);
                    $stmt->bindParam(':file_path', $doc['file_path']);
                    $stmt->bindParam(':file_name', $doc['file_name']);
                    $stmt->bindParam(':file_size', $doc['file_size']);
                    $stmt->bindParam(':created_by', $user['id']);
                    $stmt->bindParam(':parent_id', $document_id);
                    $stmt->execute();
                    
                    $copy_id = $db->lastInsertId();
                    
                    // Collect Section Heads for notification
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
                            'message' => "มีเอกสารใหม่: {$doc['title']}"
                        ];
                    }
                }
            }
            
            // Update original draft status to 'sent'
            $update_query = "UPDATE documents SET status = 'sent', sent_date = NOW() WHERE id = :id";
            $stmt = $db->prepare($update_query);
            $stmt->bindParam(':id', $document_id);
            $stmt->execute();
            
            logDocumentAction($document_id, $user['id'], 'ส่งเอกสาร', 'ส่งเอกสารสำเร็จไปยัง ' . count($recipients) . ' หน่วยงาน', $db);
            
            $db->commit();
            
            // Send notifications AFTER commit to avoid holding database locks during network requests
            foreach ($notifications_to_send as $notif) {
                sendNotification($notif['user_id'], $notif['document_id'], $notif['title'], $notif['message'], $db);
            }
            
            $success_message = 'ส่งเอกสารเรียบร้อยแล้ว';
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            $error_message = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

// Fetch user's drafts
$query = "SELECT d.*, dt.name as document_type_name FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id 
          WHERE d.sender_id = :user_id AND d.status = 'draft' 
          ORDER BY d.created_at DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$drafts = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch departments and sections for recipient selection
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
    <div class="max-w-full mx-auto px-6 sm:px-8 lg:px-12">
        <!-- Header Section -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-6 lg:space-y-0 mb-10">
            <div>
                <h1 class="text-4xl lg:text-5xl font-bold bg-gradient-to-r from-blue-600 to-indigo-600 bg-clip-text text-transparent flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-2xl flex items-center justify-center mr-6 shadow-xl">
                        <i class="fas fa-rocket text-white text-2xl"></i>
                    </div>
                    ส่งเอกสาร
                </h1>
                <p class="text-gray-600 mt-3 ml-22 text-lg">เลือกเอกสารที่ร่างไว้และจัดส่งไปยังหน่วยงานที่เกี่ยวข้อง</p>
            </div>
            <div class="flex items-center space-x-4">
                <a href="<?php echo url('dashboard.php'); ?>" class="px-8 py-4 text-lg font-medium text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-2xl shadow-sm hover:shadow-md hover:bg-gray-50 transition-all duration-200">
                    <i class="fas fa-arrow-left mr-3"></i>กลับหน้าหลัก
                </a>
                <a href="<?php echo url('documents/create.php'); ?>" class="px-8 py-4 text-lg font-medium text-white bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl shadow-lg hover:shadow-xl hover:from-emerald-600 hover:to-teal-700 transform hover:-translate-y-0.5 transition-all duration-200">
                    <i class="fas fa-plus mr-3"></i>สร้างเอกสารใหม่
                </a>
            </div>
        </div>

        <?php if ($success_message): ?>
        <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-l-4 border-emerald-400 p-8 rounded-r-2xl shadow-sm mb-8 animate-in fade-in slide-in-from-top-2 duration-300">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-check-circle text-emerald-500 text-2xl"></i>
                </div>
                <div class="ml-6">
                    <p class="text-lg font-medium text-emerald-800"><?php echo htmlspecialchars($success_message); ?></p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
        <div class="bg-gradient-to-r from-red-50 to-pink-50 border-l-4 border-red-400 p-8 rounded-r-2xl shadow-sm mb-8 animate-in fade-in slide-in-from-top-2 duration-300">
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

        <?php if (empty($drafts) && !$success_message): ?>
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 p-16 text-center">
            <div class="w-32 h-32 bg-gradient-to-r from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-8 border border-gray-200">
                <i class="fas fa-file-plus text-gray-400 text-5xl"></i>
            </div>
            <h3 class="text-2xl font-bold text-gray-800 mb-4">ยังไม่มีเอกสารฉบับร่าง</h3>
            <p class="text-gray-500 mb-8 text-lg">คุณจำเป็นต้องสร้างเอกสารใหม่ก่อนเพื่อบันทึกเป็นร่าง</p>
            <a href="create.php" class="inline-flex items-center px-10 py-4 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-medium text-lg rounded-2xl shadow-lg hover:shadow-xl hover:from-blue-700 hover:to-indigo-700 transform hover:-translate-y-0.5 transition-all duration-200">
                <i class="fas fa-plus mr-3"></i>สร้างเอกสารใหม่
            </a>
        </div>
        <?php else: ?>
        <form action="" method="POST" class="grid grid-cols-1 xl:grid-cols-12 gap-10">
            <input type="hidden" name="action" value="send_document">
            
            <!-- Left: Draft List -->
            <div class="xl:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                    <div class="px-10 py-8 border-b border-gray-50 bg-gradient-to-r from-blue-50 to-indigo-50">
                        <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-clipboard-list text-blue-500 mr-4 text-2xl"></i>
                            เลือกเอกสารฉบับร่าง
                        </h3>
                        <p class="text-gray-600 mt-2 text-base">เลือกเอกสารที่ต้องการส่ง</p>
                    </div>
                    <div class="p-8 overflow-y-auto max-h-[700px] flex-grow space-y-4">
                        <?php 
                        $selected_id = $_GET['id'] ?? '';
                        foreach ($drafts as $draft): 
                        ?>
                        <label class="block relative group cursor-pointer">
                            <input type="radio" name="document_id" value="<?php echo $draft['id']; ?>" class="peer hidden" <?php echo ($selected_id == $draft['id']) ? 'checked' : ''; ?> required>
                            <div class="p-6 rounded-2xl border-2 border-gray-100 bg-white hover:border-blue-200 peer-checked:border-blue-500 peer-checked:bg-gradient-to-r peer-checked:from-blue-50 peer-checked:to-indigo-50 transition-all duration-200 shadow-sm hover:shadow-md">
                                <div class="flex items-start justify-between">
                                    <div class="flex-grow min-w-0 pr-6">
                                        <h4 class="text-lg font-semibold text-gray-800 line-clamp-2 mb-3"><?php echo htmlspecialchars($draft['title']); ?></h4>
                                        <div class="flex items-center space-x-4 text-sm text-gray-500">
                                            <span class="flex items-center bg-gray-100 px-3 py-1 rounded-full">
                                                <i class="fas fa-hashtag mr-2 text-blue-500"></i><?php echo htmlspecialchars($draft['document_number']); ?>
                                            </span>
                                            <span class="flex items-center bg-gray-100 px-3 py-1 rounded-full">
                                                <i class="fas fa-calendar mr-2 text-emerald-500"></i><?php echo formatThaiDate($draft['created_at']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex-shrink-0">
                                        <span class="px-4 py-2 text-sm font-medium rounded-full bg-gradient-to-r from-purple-100 to-pink-100 text-purple-700">
                                            <?php echo htmlspecialchars($draft['document_type_name']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="absolute top-4 right-4 opacity-0 peer-checked:opacity-100 transition-opacity">
                                <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                                    <i class="fas fa-check text-white"></i>
                                </div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Right: Recipient Selection -->
            <div class="xl:col-span-7 space-y-6">
                <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden flex flex-col h-full">
                    <div class="px-10 py-8 border-b border-gray-50 bg-gradient-to-r from-emerald-50 to-teal-50 flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-users text-emerald-500 mr-4 text-2xl"></i>
                                เลือกผู้รับปลายทาง
                            </h3>
                            <p class="text-gray-600 mt-2 text-base">เลือกหน่วยงานที่ต้องการส่งเอกสาร</p>
                        </div>
                        <div class="flex items-center space-x-3">
                             <input type="checkbox" id="select_all" class="w-5 h-5 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300">
                             <label for="select_all" class="text-base font-medium text-gray-700 cursor-pointer">เลือกทั้งหมด</label>
                        </div>
                    </div>
                    
                    <div class="p-8 space-y-6">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <?php foreach ($departments as $dept): ?>
                            <div class="border border-gray-200 rounded-3xl overflow-hidden shadow-sm hover:shadow-md transition-shadow duration-200">
                                <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-5 border-b border-gray-200 flex items-center">
                                    <input type="checkbox" id="dept_<?php echo $dept['id']; ?>" name="recipients[]" value="dept_<?php echo $dept['id']; ?>"
                                           class="w-5 h-5 rounded text-blue-600 focus:ring-blue-500 border-gray-300 recipient-checkbox dept-checkbox"
                                           data-dept="<?php echo $dept['id']; ?>">
                                    <label for="dept_<?php echo $dept['id']; ?>" class="ml-4 text-base font-semibold text-gray-800 cursor-pointer flex items-center">
                                        <i class="fas fa-building text-blue-500 mr-3 text-lg"></i><?php echo htmlspecialchars($dept['name']); ?> 
                                        <span class="ml-2 px-3 py-1 text-xs bg-blue-100 text-blue-700 rounded-full">(ทั้งหมด)</span>
                                    </label>
                                </div>
                                <div class="p-4 space-y-3 bg-white">
                                    <?php 
                                    $dept_sections = array_filter($sections, function($s) use ($dept) {
                                        return $s['department_id'] == $dept['id'];
                                    });
                                    foreach ($dept_sections as $section): 
                                    ?>
                                    <div class="flex items-center px-4 py-3 hover:bg-emerald-50 rounded-2xl group transition-colors duration-200">
                                        <input type="checkbox" id="section_<?php echo $section['id']; ?>" name="recipients[]" value="section_<?php echo $section['id']; ?>"
                                               class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 border-gray-300 recipient-checkbox section-checkbox"
                                               data-dept="<?php echo $dept['id']; ?>">
                                        <label for="section_<?php echo $section['id']; ?>" class="ml-4 text-base text-gray-700 cursor-pointer flex items-center flex-grow">
                                            <i class="fas fa-users text-emerald-400 mr-3 opacity-60 group-hover:opacity-100 transition-opacity"></i><?php echo htmlspecialchars($section['name']); ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="p-8 bg-gradient-to-r from-gray-50 to-gray-100 border-t border-gray-200 mt-auto">
                        <button type="submit" class="w-full py-5 bg-gradient-to-r from-blue-600 to-indigo-600 text-white font-semibold text-lg rounded-2xl shadow-lg hover:shadow-xl hover:from-blue-700 hover:to-indigo-700 transform hover:-translate-y-0.5 transition-all duration-200 flex items-center justify-center">
                            <i class="fas fa-rocket mr-3 text-xl"></i>จัดส่งเอกสาร
                        </button>
                        <p class="text-sm text-center text-gray-500 mt-4">ระบบจะทำการคัดลอกไฟล์และแจ้งเตือนผู้รับที่เลือกอัตโนมัติ</p>
                    </div>
                </div>
            </div>
        </form>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectAllCheckbox = document.getElementById('select_all');
    const recipientCheckboxes = document.querySelectorAll('.recipient-checkbox');
    const deptCheckboxes = document.querySelectorAll('.dept-checkbox');
    const sectionCheckboxes = document.querySelectorAll('.section-checkbox');
    
    // Select all handler
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            recipientCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
    }
    
    // Department checkboxes logic (unselect sub-sections if whole dept is selected to prevent duplicates)
    deptCheckboxes.forEach(deptCheckbox => {
        deptCheckbox.addEventListener('change', function() {
            const deptId = this.dataset.dept;
            const relatedSections = document.querySelectorAll(`[data-dept="${deptId}"].section-checkbox`);
            if (this.checked) {
                relatedSections.forEach(section => {
                    section.checked = false;
                });
            }
        });
    });
    
    // Section checkboxes logic (unselect parent dept if specific section is selected)
    sectionCheckboxes.forEach(sectionCheckbox => {
        sectionCheckbox.addEventListener('change', function() {
            const deptId = this.dataset.dept;
            const deptCheckbox = document.querySelector(`[data-dept="${deptId}"].dept-checkbox`);
            if (this.checked && deptCheckbox) {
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
