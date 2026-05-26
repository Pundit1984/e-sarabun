<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

// ตรวจสอบสิทธิ์การสร้างเอกสาร
if (!hasPermission('create_document')) {
    header('Location: ../dashboard.php?error=no_permission');
    exit();
}

$page_title = 'สร้างเอกสารใหม่';

$database = new Database();
$db = $database->getConnection();

// Ensure attachments table exists
$db->exec("CREATE TABLE IF NOT EXISTS document_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (document_id),
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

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

$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $from_organization = $_POST['from_organization'] ?? '';
    $document_type_id = $_POST['document_type_id'] ?? '';
    $registration_number = $_POST['registration_number'] ?? '';
    $document_reference = $_POST['document_reference'] ?? '';
    $document_date = $_POST['document_date'] ?? '';
    $priority = $_POST['priority'] ?? 'normal';
    $due_date = $_POST['due_date'] ?? null;
    $notes = $_POST['notes'] ?? '';
    
    if (empty($title) || empty($from_organization) || empty($document_type_id) || empty($registration_number) || empty($document_reference) || empty($document_date)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน (เรื่อง, จากหน่วยงาน, ประเภทเอกสาร, เลขทะเบียน, ที่, และลงวันที่)';
    } else {
        try {
            $db->beginTransaction();
            
            // สร้างเลขที่เอกสาร (ลองสูงสุด 5 ครั้ง)
            $max_attempts = 5;
            $document_number = null;
            $document_id = null;
            
            for ($attempt = 1; $attempt <= $max_attempts; $attempt++) {
                try {
                    $document_number = generateDocumentNumber($document_type_id, $db);
                    
                    // บันทึกเอกสาร (สถานะเป็น draft เสมอ)
                    $query = "INSERT INTO documents (document_number, title, from_organization, document_type_id, sender_id, 
                                                  registration_number, document_reference, document_date,
                                                  priority, due_date, notes, created_by, status) 
                              VALUES (:document_number, :title, :from_organization, :document_type_id, :sender_id, 
                                      :registration_number, :document_reference, :document_date,
                                      :priority, :due_date, :notes, :created_by, 'draft')";
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':document_number', $document_number);
                    $stmt->bindParam(':from_organization', $from_organization);
                    $stmt->bindParam(':title', $title);
                    $stmt->bindParam(':document_type_id', $document_type_id);
                    $stmt->bindParam(':sender_id', $user['id']);
                    $stmt->bindParam(':registration_number', $registration_number);
                    $stmt->bindParam(':document_reference', $document_reference);
                    $stmt->bindParam(':document_date', $document_date);
                    $stmt->bindParam(':priority', $priority);
                    $stmt->bindParam(':due_date', $due_date);
                    $stmt->bindParam(':notes', $notes);
                    $stmt->bindParam(':created_by', $user['id']);
                    $stmt->execute();
                    
                    $document_id = $db->lastInsertId();
                    break; // สำเร็จ ออกจาก loop
                    
                } catch (PDOException $e) {
                    if (strpos($e->getMessage(), 'Duplicate entry') !== false && $attempt < $max_attempts) {
                        // ถ้าเป็น duplicate entry และยังลองไม่ครบ ให้ลองใหม่
                        usleep(100000); // รอ 0.1 วินาที
                        continue;
                    } else {
                        // ถ้าไม่ใช่ duplicate หรือลองครบแล้ว ให้ throw error
                        throw $e;
                    }
                }
            }
            
            if (!$document_id) {
                throw new Exception('ไม่สามารถสร้างเอกสารได้ กรุณาลองใหม่อีกครั้ง');
            }
            
            // อัพโหลดไฟล์ (ถ้ามี)
            if (isset($_FILES['document_files']) && !empty($_FILES['document_files']['name'][0])) {
                $files = $_FILES['document_files'];
                $file_count = count($files['name']);
                
                for ($i = 0; $i < $file_count; $i++) {
                    if ($files['error'][$i] === UPLOAD_ERR_OK) {
                        // Construct single file array for helper function
                        $single_file = [
                            'name' => $files['name'][$i],
                            'type' => $files['type'][$i],
                            'tmp_name' => $files['tmp_name'][$i],
                            'error' => $files['error'][$i],
                            'size' => $files['size'][$i]
                        ];
                        
                        $upload_result = uploadFile($single_file, $document_id);
                        if ($upload_result['success']) {
                            // Insert into document_attachments
                            $query = "INSERT INTO document_attachments (document_id, file_path, file_name, file_size) 
                                      VALUES (:document_id, :file_path, :file_name, :file_size)";
                            $stmt = $db->prepare($query);
                            $stmt->bindParam(':document_id', $document_id);
                            $stmt->bindParam(':file_path', $upload_result['file_path']);
                            $stmt->bindParam(':file_name', $upload_result['file_name']);
                            $stmt->bindParam(':file_size', $upload_result['file_size']);
                            $stmt->execute();

                            // For backward compatibility: update main document record with the first file
                            if ($i === 0) {
                                $query = "UPDATE documents SET file_path = :file_path, file_name = :file_name, file_size = :file_size WHERE id = :id";
                                $stmt = $db->prepare($query);
                                $stmt->bindParam(':file_path', $upload_result['file_path']);
                                $stmt->bindParam(':file_name', $upload_result['file_name']);
                                $stmt->bindParam(':file_size', $upload_result['file_size']);
                                $stmt->bindParam(':id', $document_id);
                                $stmt->execute();
                            }
                        }
                    }
                }
            }
            
            // บันทึกการติดตาม
            logDocumentAction($document_id, $user['id'], 'สร้างเอกสาร', 'บันทึกร่างเอกสารใหม่', $db);
            
            $db->commit();
            $success_message = 'บันทึกร่างเอกสารเรียบร้อยแล้ว เลขที่เอกสาร: ' . $document_number;
            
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

<div class="h-screen bg-gradient-to-br from-indigo-50 via-white to-cyan-50 overflow-hidden flex flex-col">
    <div class="max-w-[1600px] w-full mx-auto px-4 lg:px-6 flex-1 flex flex-col py-2">
        <!-- Compact Header -->
        <div class="flex items-center justify-between mb-2 flex-shrink-0">
            <div class="flex items-center">
                <div class="w-10 h-10 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-lg flex items-center justify-center mr-3 shadow-md">
                    <i class="fas fa-plus text-white text-lg"></i>
                </div>
                <div>
                    <h1 class="text-xl font-bold text-gray-800 leading-tight">เพิ่มเอกสารใหม่</h1>
                    <p class="text-xs text-gray-500">สร้างเอกสารแบบรวดเร็ว</p>
                </div>
            </div>
            
            <div class="flex items-center space-x-3">
                <button type="submit" form="create-doc-form" class="inline-flex items-center px-6 py-1.5 text-sm font-bold text-white bg-gradient-to-r from-ocean-blue-600 to-ocean-blue-700 rounded-lg shadow-md hover:shadow-lg hover:from-ocean-blue-700 hover:to-ocean-blue-800 transform hover:-translate-y-0.5 transition-all">
                    <i class="fas fa-save mr-2"></i>บันทึกเอกสาร
                </button>
                <a href="<?php echo url('dashboard.php'); ?>" class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-600 hover:text-gray-800 bg-white border border-gray-200 rounded-lg shadow-sm hover:bg-gray-50 transition-all">
                    <i class="fas fa-times mr-1"></i> ปิด
                </a>
            </div>
        </div>

        <form id="create-doc-form" method="POST" enctype="multipart/form-data" class="flex-1 flex flex-col overflow-hidden bg-white rounded-2xl shadow-xl border border-gray-100">
            
            <?php if ($success_message): ?>
            <div class="bg-emerald-50 border-b border-emerald-100 px-4 py-2 flex items-center justify-between flex-shrink-0">
                <div class="flex items-center text-emerald-700 text-sm font-medium">
                    <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success_message); ?>
                </div>
                <a href="<?php echo url('documents/sent.php'); ?>" class="text-xs text-emerald-600 hover:text-emerald-800 underline">ดูเอกสาร</a>
            </div>
            <?php endif; ?>
            
            <?php if ($error_message): ?>
            <div class="bg-red-50 border-b border-red-100 px-4 py-2 text-red-700 text-sm font-medium flex-shrink-0">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <!-- Main Scrollable Content Area -->
            <div class="flex-1 overflow-y-auto p-6 md:p-8">
                <div class="grid grid-cols-12 gap-6 h-full">
                    
                    <!-- Left Column: Core Info (65%) -->
                    <div class="col-span-12 lg:col-span-8 flex flex-col gap-5">
                        
                        <!-- Row 1: Reg, Ref, Date -->
                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">เลขทะเบียน <span class="text-red-500">*</span></label>
                                <input type="text" name="registration_number" required
                                       class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                       value="<?php echo htmlspecialchars($_POST['registration_number'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">ที่ <span class="text-red-500">*</span></label>
                                <input type="text" name="document_reference" required
                                       class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                       value="<?php echo htmlspecialchars($_POST['document_reference'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">ลงวันที่ <span class="text-red-500">*</span></label>
                                <input type="text" name="document_date" required id="document_date"
                                       class="datepicker w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                       value="<?php echo htmlspecialchars($_POST['document_date'] ?? date('Y-m-d')); ?>">
                            </div>
                        </div>

                        <!-- Row 2: Title -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">เรื่อง <span class="text-red-500">*</span></label>
                            <input type="text" name="title" required
                                   class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                   placeholder="ระบุเรื่อง..."
                                   value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                        </div>

                        <!-- Row 2.5: From Organization -->
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 mb-2">จากหน่วยงาน <span class="text-red-500">*</span></label>
                            <input type="text" name="from_organization" required
                                   class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                   placeholder="ระบุชื่อหน่วยงานที่ส่งเอกสาร..."
                                   value="<?php echo htmlspecialchars($_POST['from_organization'] ?? ''); ?>">
                        </div>

                        <!-- Row 3: Type, Priority, Due Date -->
                        <div class="grid grid-cols-3 gap-5">
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">ประเภท <span class="text-red-500">*</span></label>
                                <select name="document_type_id" required
                                        class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm">
                                    <option value="">เลือกประเภท</option>
                                    <?php foreach ($document_types as $type): ?>
                                    <option value="<?php echo $type['id']; ?>" 
                                            <?php echo (($_POST['document_type_id'] ?? '') == $type['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">ความสำคัญ</label>
                                <select name="priority"
                                        class="w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm">
                                    <option value="normal" <?php echo (($_POST['priority'] ?? 'normal') == 'normal') ? 'selected' : ''; ?>>ปกติ</option>
                                    <option value="urgent" <?php echo (($_POST['priority'] ?? '') == 'urgent') ? 'selected' : ''; ?>>ด่วน</option>
                                    <option value="very_urgent" <?php echo (($_POST['priority'] ?? '') == 'very_urgent') ? 'selected' : ''; ?>>ด่วนมาก</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 mb-2">กำหนดส่ง</label>
                                <input type="text" name="due_date" id="due_date"
                                       class="datepicker w-full px-4 py-3 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 transition-all shadow-sm"
                                       value="<?php echo htmlspecialchars($_POST['due_date'] ?? ''); ?>">
                            </div>
                        </div>

                        <!-- Notes Area (Compressed) -->
                        <div class="flex-1 min-h-[80px] flex flex-col">
                            <label class="block text-sm font-semibold text-gray-700 mb-2">หมายเหตุ</label>
                            <textarea name="notes" 
                                      class="w-full h-28 p-4 text-base bg-gray-50 border border-gray-200 rounded-xl focus:ring-2 focus:ring-indigo-500/30 focus:border-indigo-500 resize-none transition-all shadow-sm"
                                      placeholder="ระบุรายละเอียดเพิ่มเติม..."
                            ><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
                        </div>
                    </div>

                    <!-- Right Column: Attachment (35%) -->
                    <div class="col-span-12 lg:col-span-4 h-full">
                        <div class="h-full flex flex-col border-2 border-dashed border-indigo-100 rounded-xl bg-indigo-50/30 overflow-hidden group hover:border-indigo-300 transition-colors">
                            <label for="document_files" class="flex-1 flex flex-col items-center justify-center p-6 cursor-pointer text-center">
                                <div class="w-14 h-14 bg-white rounded-full flex items-center justify-center shadow-sm mb-3 group-hover:scale-110 transition-transform">
                                    <i class="fas fa-cloud-upload-alt text-indigo-500 text-2xl"></i>
                                </div>
                                <span class="text-sm font-semibold text-gray-700">คลิกอัพโหลดไฟล์ (เลือกได้หลายไฟล์)</span>
                                <span class="text-xs text-gray-500 mt-1">PDF, DOCX, Images (Max 50MB)</span>
                            </label>
                            <input type="file" id="document_files" name="document_files[]" class="hidden" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.rar,.7z">
                            
                            <!-- File Preview Area -->
                            <div id="file-list-display" class="hidden bg-white border-t border-indigo-100 max-h-40 overflow-y-auto">
                                <!-- Files will be listed here -->
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Compact Footer Removed -->
        </form>
    </div>
</div>

<script>
// Basic File Upload Preview
document.getElementById('document_files').addEventListener('change', function(e) {
    const fileListDisplay = document.getElementById('file-list-display');
    fileListDisplay.innerHTML = '';
    
    if (this.files && this.files.length > 0) {
        fileListDisplay.classList.remove('hidden');
        
        Array.from(this.files).forEach((file, index) => {
            const item = document.createElement('div');
            item.className = 'p-3 border-b border-gray-100 flex items-center justify-between last:border-0';
            item.innerHTML = `
                <div class="flex items-center overflow-hidden">
                    <i class="fas fa-file-alt text-indigo-500 mr-2"></i>
                    <span class="text-xs font-medium text-gray-700 truncate">${file.name}</span>
                </div>
                <span class="text-xs text-gray-400">${(file.size / 1024 / 1024).toFixed(2)} MB</span>
            `;
            fileListDisplay.appendChild(item);
        });
    } else {
        fileListDisplay.classList.add('hidden');
    }
});
</script>

            </main>
        </div>
    </div>
</body>
</html>