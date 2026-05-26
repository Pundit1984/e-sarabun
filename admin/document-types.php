<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('admin')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'จัดการประเภทเอกสาร';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// การเพิ่มประเภทเอกสารใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_document_type') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($name)) {
        $error_message = 'กรุณากรอกชื่อประเภทเอกสาร';
    } else {
        $query = "INSERT INTO document_types (name, description) VALUES (:name, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        
        if ($stmt->execute()) {
            $success_message = 'เพิ่มประเภทเอกสารเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการเพิ่มประเภทเอกสาร';
        }
    }
}

// การแก้ไขประเภทเอกสาร
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_document_type') {
    $id = $_POST['id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($id) || empty($name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "UPDATE document_types SET name = :name, description = :description WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success_message = 'แก้ไขประเภทเอกสารเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการแก้ไขประเภทเอกสาร';
        }
    }
}

// การลบประเภทเอกสาร
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_document_type') {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        $error_message = 'ไม่พบข้อมูลประเภทเอกสาร';
    } else {
        // ตรวจสอบว่ามีเอกสารในประเภทนี้หรือไม่
        $query = "SELECT COUNT(*) as count FROM documents WHERE document_type_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $error_message = 'ไม่สามารถลบประเภทเอกสารนี้ได้ เนื่องจากมีเอกสารในประเภทนี้อยู่';
        } else {
            $query = "DELETE FROM document_types WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $success_message = 'ลบประเภทเอกสารเรียบร้อยแล้ว';
            } else {
                $error_message = 'เกิดข้อผิดพลาดในการลบประเภทเอกสาร';
            }
        }
    }
}

// ดึงข้อมูลประเภทเอกสาร
$query = "SELECT dt.*, COUNT(d.id) as document_count 
          FROM document_types dt 
          LEFT JOIN documents d ON dt.id = d.document_type_id 
          GROUP BY dt.id 
          ORDER BY dt.name";
$stmt = $db->prepare($query);
$stmt->execute();
$document_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-tags text-ocean-blue-600 mr-2"></i>
                    จัดการประเภทเอกสาร
                </h1>
                <button onclick="toggleForm('add-document-type-form')" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่มประเภทเอกสารใหม่
                </button>
            </div>
        </div>
        
        <div class="p-6">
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
            
            <!-- ฟอร์มเพิ่มประเภทเอกสาร -->
            <div id="add-document-type-form" class="hidden mb-6 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">เพิ่มประเภทเอกสารใหม่</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_document_type">
                    <div class="space-y-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                ชื่อประเภทเอกสาร <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                                   placeholder="เช่น หนังสือภายนอก">
                        </div>
                        
                        <div>
                            <label for="description" class="block text-sm font-medium text-gray-700 mb-2">
                                คำอธิบาย
                            </label>
                            <textarea id="description" name="description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                                      placeholder="อธิบายลักษณะและการใช้งานของประเภทเอกสารนี้"></textarea>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleForm('add-document-type-form')"
                                class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                            ยกเลิก
                        </button>
                        <button type="submit"
                                class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                            <i class="fas fa-save mr-2"></i>บันทึก
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- คำอธิบายประเภทเอกสารราชการ -->
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="text-sm font-medium text-blue-900 mb-2">ประเภทหนังสือราชการตามระเบียบ:</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm text-blue-800">
                    <div>
                        <p><strong>หนังสือภายนอก:</strong> ติดต่อระหว่างส่วนราชการหรือบุคคลภายนอก</p>
                        <p><strong>หนังสือภายใน:</strong> ติดต่อภายในกระทรวง/กรมเดียวกัน</p>
                        <p><strong>หนังสือประทับตรา:</strong> ใช้ประทับตราแทนการลงชื่อ</p>
                        <p><strong>หนังสือสั่งการ:</strong> คำสั่ง, ระเบียบ, ข้อบังคับ</p>
                    </div>
                    <div>
                        <p><strong>หนังสือประชาสัมพันธ์:</strong> ประกาศ, แถลงการณ์, ข่าว</p>
                        <p><strong>หนังสือที่เจ้าหน้าที่ทำขึ้น:</strong> รายงาน, บันทึกข้อความ</p>
                        <p><strong>หนังสืออื่นๆ:</strong> เอกสารอื่นที่ไม่อยู่ในประเภทข้างต้น</p>
                    </div>
                </div>
            </div>
            
            <!-- รายการประเภทเอกสาร -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($document_types as $type): ?>
                <div class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex-1">
                            <h4 class="font-medium text-gray-900 mb-2"><?php echo htmlspecialchars($type['name']); ?></h4>
                            <?php if ($type['description']): ?>
                            <p class="text-sm text-gray-600 mb-3"><?php echo htmlspecialchars($type['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between">
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-file-alt mr-1"></i>
                            <?php echo number_format($type['document_count']); ?> เอกสาร
                        </div>
                        <div class="flex space-x-2">
                            <button onclick="editDocumentType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($type['description'], ENT_QUOTES); ?>')"
                                    class="text-ocean-blue-600 hover:text-ocean-blue-900">
                                <i class="fas fa-edit"></i>
                            </button>
                            <?php if ($type['document_count'] == 0): ?>
                            <button onclick="deleteDocumentType(<?php echo $type['id']; ?>, '<?php echo htmlspecialchars($type['name'], ENT_QUOTES); ?>')"
                                    class="text-red-600 hover:text-red-900">
                                <i class="fas fa-trash"></i>
                            </button>
                            <?php else: ?>
                            <span class="text-gray-400" title="ไม่สามารถลบได้เนื่องจากมีเอกสารในประเภทนี้">
                                <i class="fas fa-lock"></i>
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <?php if (empty($document_types)): ?>
            <div class="text-center py-12">
                <i class="fas fa-tags text-gray-300 text-6xl mb-4"></i>
                <h3 class="text-lg font-medium text-gray-900 mb-2">ยังไม่มีประเภทเอกสาร</h3>
                <p class="text-gray-500 mb-4">เริ่มต้นด้วยการเพิ่มประเภทเอกสารแรก</p>
                <button onclick="toggleForm('add-document-type-form')" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่มประเภทเอกสาร
                </button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal แก้ไขประเภทเอกสาร -->
<div id="edit-document-type-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">แก้ไขประเภทเอกสาร</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_document_type">
            <input type="hidden" id="edit_document_type_id" name="id">
            <div class="space-y-4">
                <div>
                    <label for="edit_document_type_name" class="block text-sm font-medium text-gray-700 mb-2">
                        ชื่อประเภทเอกสาร <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="edit_document_type_name" name="name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                </div>
                <div>
                    <label for="edit_document_type_description" class="block text-sm font-medium text-gray-700 mb-2">
                        คำอธิบาย
                    </label>
                    <textarea id="edit_document_type_description" name="description" rows="3"
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"></textarea>
                </div>
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="closeModal('edit-document-type-modal')"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                        บันทึก
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal ยืนยันการลบ -->
<div id="delete-document-type-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">ยืนยันการลบประเภทเอกสาร</h3>
        <p class="text-sm text-gray-600 mb-4">คุณต้องการลบประเภทเอกสาร "<span id="delete_document_type_name" class="font-medium"></span>" หรือไม่?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete_document_type">
            <input type="hidden" id="delete_document_type_id" name="id">
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeModal('delete-document-type-modal')"
                        class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </button>
                <button type="submit"
                        class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                    ลบ
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleForm(formId) {
    const form = document.getElementById(formId);
    form.classList.toggle('hidden');
}

function editDocumentType(id, name, description) {
    document.getElementById('edit_document_type_id').value = id;
    document.getElementById('edit_document_type_name').value = name;
    document.getElementById('edit_document_type_description').value = description;
    document.getElementById('edit-document-type-modal').classList.remove('hidden');
}

function deleteDocumentType(id, name) {
    document.getElementById('delete_document_type_id').value = id;
    document.getElementById('delete_document_type_name').textContent = name;
    document.getElementById('delete-document-type-modal').classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = ['edit-document-type-modal', 'delete-document-type-modal'];
    modals.forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (event.target === modal) {
            modal.classList.add('hidden');
        }
    });
}
</script>

            </main>
        </div>
    </div>
</body>
</html>