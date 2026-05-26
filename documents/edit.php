<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// ตรวจสอบสิทธิ์การแก้ไขเอกสารร่าง
if (!hasPermission('edit_draft_document')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

$document_id = $_GET['id'] ?? '';
if (empty($document_id)) {
    header('Location: sent.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// ดึงข้อมูลเอกสาร
$query = "SELECT * FROM documents WHERE id = :document_id AND sender_id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':document_id', $document_id);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$document = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$document) {
    header('Location: sent.php?error=not_found');
    exit();
}

// ตรวจสอบว่าเป็นเอกสารร่างหรือไม่
if ($document['status'] !== 'draft') {
    header('Location: sent.php?error=not_draft');
    exit();
}

$page_title = 'แก้ไขเอกสาร';

// ดึงข้อมูลประเภทเอกสาร
$query = "SELECT * FROM document_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$document_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $document_type_id = $_POST['document_type_id'] ?? '';
    $registration_number = $_POST['registration_number'] ?? '';
    $document_reference = $_POST['document_reference'] ?? '';
    $document_date = $_POST['document_date'] ?? '';
    $priority = $_POST['priority'] ?? 'normal';
    $due_date = $_POST['due_date'] ?? null;
    $notes = $_POST['notes'] ?? '';
    
    if (empty($title) || empty($document_type_id) || empty($registration_number) || empty($document_reference) || empty($document_date)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน';
    } else {
        try {
            $db->beginTransaction();
            
            // อัพเดทข้อมูลเอกสาร
            $query = "UPDATE documents SET 
                      title = :title,
                      document_type_id = :document_type_id,
                      registration_number = :registration_number,
                      document_reference = :document_reference,
                      document_date = :document_date,
                      priority = :priority,
                      due_date = :due_date,
                      notes = :notes,
                      updated_at = NOW()
                      WHERE id = :document_id AND sender_id = :user_id AND status = 'draft'";
            
            $stmt = $db->prepare($query);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':document_type_id', $document_type_id);
            $stmt->bindParam(':registration_number', $registration_number);
            $stmt->bindParam(':document_reference', $document_reference);
            $stmt->bindParam(':document_date', $document_date);
            $stmt->bindParam(':priority', $priority);
            $stmt->bindParam(':due_date', $due_date);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':document_id', $document_id);
            $stmt->bindParam(':user_id', $user['id']);
            $stmt->execute();
            
            // อัพโหลดไฟล์ใหม่ (ถ้ามี)
            if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
                // ลบไฟล์เก่า (ถ้ามี)
                if (!empty($document['file_path']) && file_exists('../' . $document['file_path'])) {
                    unlink('../' . $document['file_path']);
                }
                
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
            
            // บันทึกการติดตาม
            logDocumentAction($document_id, $user['id'], 'แก้ไขเอกสาร', 'แก้ไขข้อมูลเอกสารร่าง', $db);
            
            $db->commit();
            $success_message = 'แก้ไขเอกสารเรียบร้อยแล้ว';
            
            // รีโหลดข้อมูลเอกสาร
            $query = "SELECT * FROM documents WHERE id = :document_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':document_id', $document_id);
            $stmt->execute();
            $document = $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            if ($db->inTransaction()) {
                $db->rollback();
            }
            $error_message = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-cyan-50 py-8">
    <div class="max-w-full mx-auto px-6 sm:px-8 lg:px-12">
        <!-- Header Section -->
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between space-y-6 lg:space-y-0 mb-10">
            <div>
                <h1 class="text-4xl lg:text-5xl font-bold bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent flex items-center">
                    <div class="w-16 h-16 bg-gradient-to-r from-yellow-500 to-orange-600 rounded-2xl flex items-center justify-center mr-6 shadow-xl">
                        <i class="fas fa-edit text-white text-2xl"></i>
                    </div>
                    แก้ไขเอกสาร
                </h1>
                <p class="text-gray-600 mt-3 ml-22 text-lg">แก้ไขข้อมูลเอกสารร่าง - <?php echo htmlspecialchars($document['document_number']); ?></p>
            </div>
        </div>

        <form id="edit-doc-form" method="POST" enctype="multipart/form-data">
            <?php if ($success_message): ?>
            <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border-l-4 border-emerald-400 p-8 rounded-r-2xl shadow-sm mb-8 animate-in fade-in slide-in-from-top-2 duration-300">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle text-emerald-500 text-2xl"></i>
                        </div>
                        <div class="ml-6">
                            <p class="text-lg font-medium text-emerald-800"><?php echo htmlspecialchars($success_message); ?></p>
                        </div>
                    </div>
                    <a href="<?php echo url('documents/sent.php'); ?>" class="text-lg font-medium text-emerald-700 hover:text-emerald-800 flex items-center">
                        ดูเอกสารที่สร้าง <i class="fas fa-arrow-right ml-3"></i>
                    </a>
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

            <div class="grid grid-cols-1 xl:grid-cols-4 gap-10">
                <!-- Main Content -->
                <div class="xl:col-span-3 space-y-10">
                    <!-- ข้อมูลทะเบียนเอกสาร -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-10 py-8 bg-gradient-to-r from-cyan-50 to-blue-50 border-b border-gray-100">
                            <h3 class="text-2xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-clipboard-list text-cyan-500 mr-4 text-2xl"></i>
                                ข้อมูลทะเบียนเอกสาร
                            </h3>
                        </div>
                        <div class="p-10 space-y-8">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                                <div>
                                    <label for="registration_number" class="block text-lg font-medium text-gray-700 mb-4">
                                        เลขทะเบียน <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="registration_number" name="registration_number" required
                                           class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 focus:bg-white transition-all duration-200"
                                           placeholder="เลขทะเบียนเอกสาร"
                                           value="<?php echo htmlspecialchars($_POST['registration_number'] ?? $document['registration_number']); ?>">
                                </div>
                                
                                <div>
                                    <label for="document_reference" class="block text-lg font-medium text-gray-700 mb-4">
                                        ที่ <span class="text-red-500">*</span>
                                    </label>
                                    <input type="text" id="document_reference" name="document_reference" required
                                           class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 focus:bg-white transition-all duration-200"
                                           placeholder="หมายเลขอ้างอิง"
                                           value="<?php echo htmlspecialchars($_POST['document_reference'] ?? $document['document_reference']); ?>">
                                </div>
                                
                                <div>
                                    <label for="document_date" class="block text-lg font-medium text-gray-700 mb-4">
                                        ลงวันที่ <span class="text-red-500">*</span>
                                    </label>
                                    <input type="date" id="document_date" name="document_date" required
                                           class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-cyan-500/20 focus:border-cyan-500 focus:bg-white transition-all duration-200"
                                           value="<?php echo htmlspecialchars($_POST['document_date'] ?? $document['document_date']); ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ข้อมูลเอกสาร -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-10 py-8 bg-gradient-to-r from-indigo-50 to-purple-50 border-b border-gray-100">
                            <h3 class="text-2xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-file-alt text-indigo-500 mr-4 text-2xl"></i>
                                ข้อมูลเอกสาร
                            </h3>
                        </div>
                        <div class="p-10 space-y-8">
                            <div>
                                <label for="title" class="block text-lg font-medium text-gray-700 mb-4">
                                    เรื่อง <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="title" name="title" required
                                       class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white transition-all duration-200"
                                       placeholder="ระบุเรื่องของเอกสาร..."
                                       value="<?php echo htmlspecialchars($_POST['title'] ?? $document['title']); ?>">
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <div>
                                    <label for="document_type_id" class="block text-lg font-medium text-gray-700 mb-4">
                                        ประเภทเอกสาร <span class="text-red-500">*</span>
                                    </label>
                                    <select id="document_type_id" name="document_type_id" required
                                            class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white transition-all duration-200">
                                        <option value="">เลือกประเภทเอกสาร</option>
                                        <?php foreach ($document_types as $type): ?>
                                        <option value="<?php echo $type['id']; ?>" 
                                                <?php echo (($_POST['document_type_id'] ?? $document['document_type_id']) == $type['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($type['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div>
                                    <label for="priority" class="block text-lg font-medium text-gray-700 mb-4">
                                        ระดับความสำคัญ
                                    </label>
                                    <select id="priority" name="priority"
                                            class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white transition-all duration-200">
                                        <option value="normal" <?php echo (($_POST['priority'] ?? $document['priority']) == 'normal') ? 'selected' : ''; ?>>ปกติ</option>
                                        <option value="urgent" <?php echo (($_POST['priority'] ?? $document['priority']) == 'urgent') ? 'selected' : ''; ?>>ด่วน</option>
                                        <option value="very_urgent" <?php echo (($_POST['priority'] ?? $document['priority']) == 'very_urgent') ? 'selected' : ''; ?>>ด่วนมาก</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="notes" class="block text-lg font-medium text-gray-700 mb-4">
                                    รายละเอียด / หมายเหตุ
                                </label>
                                <textarea id="notes" name="notes" rows="5"
                                          class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 focus:bg-white transition-all duration-200"
                                          placeholder="ระบุรายละเอียดเพิ่มเติม..."
                                ><?php echo htmlspecialchars($_POST['notes'] ?? $document['notes']); ?></textarea>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="px-10 pb-10">
                            <div class="flex items-center justify-center space-x-4 pt-8 border-t border-gray-100">
                                <a href="<?php echo url('documents/sent.php'); ?>" class="px-8 py-4 text-lg font-medium text-gray-600 hover:text-gray-800 bg-white border-2 border-gray-200 rounded-2xl shadow-sm hover:shadow-md hover:bg-gray-50 transition-all duration-200">
                                    <i class="fas fa-times mr-3"></i>ยกเลิก
                                </a>
                                <button type="submit" form="edit-doc-form" class="px-10 py-4 text-lg font-medium text-white bg-gradient-to-r from-yellow-500 to-orange-600 rounded-2xl shadow-lg hover:shadow-xl hover:from-yellow-600 hover:to-orange-700 transform hover:-translate-y-0.5 transition-all duration-200">
                                    <i class="fas fa-save mr-3"></i>บันทึกการแก้ไข
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Sidebar -->
                <div class="space-y-10">
                    <!-- ข้อมูลเพิ่มเติม -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-8 py-6 bg-gradient-to-r from-emerald-50 to-teal-50 border-b border-gray-100">
                            <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-calendar-alt text-emerald-500 mr-4 text-xl"></i>
                                ข้อมูลเพิ่มเติม
                            </h3>
                        </div>
                        <div class="p-8 space-y-6">
                            <div>
                                <label for="due_date" class="block text-lg font-medium text-gray-700 mb-4">
                                    กำหนดส่ง
                                </label>
                                <input type="date" id="due_date" name="due_date"
                                       class="w-full px-6 py-4 text-lg bg-gray-50 border border-gray-200 rounded-2xl focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 focus:bg-white transition-all duration-200"
                                       value="<?php echo htmlspecialchars($_POST['due_date'] ?? $document['due_date']); ?>">
                            </div>
                        </div>
                    </div>

                    <!-- ไฟล์แนบ -->
                    <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
                        <div class="px-8 py-6 bg-gradient-to-r from-orange-50 to-amber-50 border-b border-gray-100">
                            <h3 class="text-xl font-semibold text-gray-800 flex items-center">
                                <i class="fas fa-paperclip text-orange-500 mr-4 text-xl"></i>
                                ไฟล์แนบ
                            </h3>
                        </div>
                        <div class="p-8">
                            <?php if ($document['file_path']): ?>
                            <div class="mb-6 p-4 bg-gray-50 rounded-2xl">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center">
                                        <i class="fas fa-file text-gray-400 text-xl mr-3"></i>
                                        <div>
                                            <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($document['file_name']); ?></p>
                                            <p class="text-xs text-gray-500">ขนาด: <?php echo number_format($document['file_size'] / 1024, 2); ?> KB</p>
                                        </div>
                                    </div>
                                    <a href="../<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank"
                                       class="text-blue-600 hover:text-blue-800">
                                        <i class="fas fa-download"></i>
                                    </a>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="relative group">
                                <label for="document_file" class="flex flex-col items-center justify-center w-full min-h-[200px] p-8 border-2 border-dashed border-gray-300 rounded-3xl bg-gray-50 hover:bg-orange-50 hover:border-orange-300 transition-all duration-200 cursor-pointer">
                                    <div class="flex flex-col items-center justify-center">
                                        <div class="w-20 h-20 bg-gradient-to-r from-orange-400 to-amber-500 text-white rounded-3xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform duration-200">
                                            <i class="fas fa-cloud-upload-alt text-3xl"></i>
                                        </div>
                                        <p class="mb-3 text-lg font-medium text-gray-700 text-center">
                                            <?php echo $document['file_path'] ? 'เปลี่ยนไฟล์แนบ' : 'คลิกเพื่ออัพโหลดไฟล์'; ?>
                                        </p>
                                        <p class="text-base text-gray-500 text-center">รองรับ PDF, DOC, DOCX, JPG, ZIP, RAR, 7Z<br>(ขนาดไม่เกิน 50MB)</p>
                                    </div>
                                    <input type="file" id="document_file" name="document_file" class="hidden" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.rar,.7z">
                                </label>
                                <div id="file-name-display" class="mt-6 text-center hidden">
                                    <div class="bg-gradient-to-r from-orange-100 to-amber-100 text-orange-700 text-lg font-medium px-6 py-3 rounded-2xl flex items-center justify-center">
                                        <i class="fas fa-file-alt mr-3"></i>
                                        <span id="selected-file-name" class="truncate max-w-[250px]"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('document_file').addEventListener('change', function(e) {
    const fileName = e.target.files[0] ? e.target.files[0].name : '';
    const display = document.getElementById('file-name-display');
    const nameSpan = document.getElementById('selected-file-name');
    
    if (fileName) {
        nameSpan.textContent = fileName;
        display.classList.remove('hidden');
    } else {
        display.classList.add('hidden');
    }
});
</script>

            </main>
        </div>
    </div>
</body>
</html>