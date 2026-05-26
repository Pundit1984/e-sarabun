<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('admin')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'จัดการฝ่าย/งาน';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// การเพิ่มฝ่ายใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_department') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($name)) {
        $error_message = 'กรุณากรอกชื่อฝ่าย';
    } else {
        $query = "INSERT INTO departments (name, description) VALUES (:name, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        
        if ($stmt->execute()) {
            $success_message = 'เพิ่มฝ่ายเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการเพิ่มฝ่าย';
        }
    }
}

// การเพิ่มงานใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_section') {
    $department_id = $_POST['department_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($department_id) || empty($name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "INSERT INTO sections (department_id, name, description) VALUES (:department_id, :name, :description)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':department_id', $department_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        
        if ($stmt->execute()) {
            $success_message = 'เพิ่มงานเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการเพิ่มงาน';
        }
    }
}

// การแก้ไขฝ่าย
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_department') {
    $id = $_POST['id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($id) || empty($name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "UPDATE departments SET name = :name, description = :description WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success_message = 'แก้ไขฝ่ายเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการแก้ไขฝ่าย';
        }
    }
}

// การแก้ไขงาน
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_section') {
    $id = $_POST['id'] ?? '';
    $department_id = $_POST['department_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    
    if (empty($id) || empty($department_id) || empty($name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "UPDATE sections SET department_id = :department_id, name = :name, description = :description WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':department_id', $department_id);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success_message = 'แก้ไขงานเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการแก้ไขงาน';
        }
    }
}

// ดึงข้อมูลฝ่าย
$query = "SELECT d.*, COUNT(s.id) as section_count 
          FROM departments d 
          LEFT JOIN sections s ON d.id = s.department_id 
          GROUP BY d.id 
          ORDER BY d.name";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลงาน
$query = "SELECT s.*, d.name as department_name 
          FROM sections s 
          LEFT JOIN departments d ON s.department_id = d.id 
          ORDER BY d.name, s.name";
$stmt = $db->prepare($query);
$stmt->execute();
$sections = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            <i class="fas fa-building text-ocean-blue-600 mr-2"></i>
            จัดการฝ่าย/งาน
        </h1>
    </div>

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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- จัดการฝ่าย -->
        <div class="bg-white rounded-lg shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">จัดการฝ่าย</h2>
                    <button onclick="toggleForm('add-department-form')" 
                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                        <i class="fas fa-plus mr-2"></i>เพิ่มฝ่าย
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <!-- ฟอร์มเพิ่มฝ่าย -->
                <div id="add-department-form" class="hidden mb-6 bg-gray-50 rounded-lg p-4">
                    <h3 class="text-md font-medium text-gray-900 mb-3">เพิ่มฝ่ายใหม่</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_department">
                        <div class="space-y-3">
                            <div>
                                <label for="dept_name" class="block text-sm font-medium text-gray-700 mb-1">
                                    ชื่อฝ่าย <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="dept_name" name="name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            </div>
                            <div>
                                <label for="dept_description" class="block text-sm font-medium text-gray-700 mb-1">
                                    คำอธิบาย
                                </label>
                                <textarea id="dept_description" name="description" rows="2"
                                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"></textarea>
                            </div>
                            <div class="flex justify-end space-x-2">
                                <button type="button" onclick="toggleForm('add-department-form')"
                                        class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ยกเลิก
                                </button>
                                <button type="submit"
                                        class="px-3 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                                    บันทึก
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- รายการฝ่าย -->
                <div class="space-y-3">
                    <?php foreach ($departments as $dept): ?>
                    <div class="border border-gray-200 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <h4 class="font-medium text-gray-900"><?php echo htmlspecialchars($dept['name']); ?></h4>
                                <?php if ($dept['description']): ?>
                                <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($dept['description']); ?></p>
                                <?php endif; ?>
                                <p class="text-xs text-gray-400 mt-1">จำนวนงาน: <?php echo $dept['section_count']; ?> งาน</p>
                            </div>
                            <div class="flex space-x-2">
                                <button onclick="editDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($dept['description'], ENT_QUOTES); ?>')"
                                        class="text-ocean-blue-600 hover:text-ocean-blue-900">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if ($dept['section_count'] == 0): ?>
                                <button onclick="deleteDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name'], ENT_QUOTES); ?>')"
                                        class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php else: ?>
                                <span class="text-gray-400" title="ไม่สามารถลบได้เนื่องจากมีงานอยู่ในฝ่าย">
                                    <i class="fas fa-lock"></i>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- จัดการงาน -->
        <div class="bg-white rounded-lg shadow-sm">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-gray-900">จัดการงาน</h2>
                    <button onclick="toggleForm('add-section-form')" 
                            class="inline-flex items-center px-3 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700">
                        <i class="fas fa-plus mr-2"></i>เพิ่มงาน
                    </button>
                </div>
            </div>
            
            <div class="p-6">
                <!-- ฟอร์มเพิ่มงาน -->
                <div id="add-section-form" class="hidden mb-6 bg-gray-50 rounded-lg p-4">
                    <h3 class="text-md font-medium text-gray-900 mb-3">เพิ่มงานใหม่</h3>
                    <form method="POST">
                        <input type="hidden" name="action" value="add_section">
                        <div class="space-y-3">
                            <div>
                                <label for="section_department_id" class="block text-sm font-medium text-gray-700 mb-1">
                                    ฝ่าย <span class="text-red-500">*</span>
                                </label>
                                <select id="section_department_id" name="department_id" required
                                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                    <option value="">เลือกฝ่าย</option>
                                    <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo $dept['id']; ?>">
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="section_name" class="block text-sm font-medium text-gray-700 mb-1">
                                    ชื่องาน <span class="text-red-500">*</span>
                                </label>
                                <input type="text" id="section_name" name="name" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            </div>
                            <div>
                                <label for="section_description" class="block text-sm font-medium text-gray-700 mb-1">
                                    คำอธิบาย
                                </label>
                                <textarea id="section_description" name="description" rows="2"
                                          class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"></textarea>
                            </div>
                            <div class="flex justify-end space-x-2">
                                <button type="button" onclick="toggleForm('add-section-form')"
                                        class="px-3 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                                    ยกเลิก
                                </button>
                                <button type="submit"
                                        class="px-3 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                                    บันทึก
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- รายการงาน -->
                <div class="space-y-3">
                    <?php 
                    $current_dept = '';
                    foreach ($sections as $section): 
                        if ($current_dept !== $section['department_name']):
                            if ($current_dept !== '') echo '</div>';
                            $current_dept = $section['department_name'];
                    ?>
                    <div class="mb-4">
                        <h4 class="font-medium text-gray-700 mb-2 border-b pb-1"><?php echo htmlspecialchars($current_dept); ?></h4>
                    <?php endif; ?>
                        <div class="ml-4 border border-gray-200 rounded-lg p-3 mb-2">
                            <div class="flex items-center justify-between">
                                <div class="flex-1">
                                    <h5 class="font-medium text-gray-900"><?php echo htmlspecialchars($section['name']); ?></h5>
                                    <?php if ($section['description']): ?>
                                    <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($section['description']); ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="flex space-x-2">
                                    <button onclick="editSection(<?php echo $section['id']; ?>, <?php echo $section['department_id']; ?>, '<?php echo htmlspecialchars($section['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($section['description'], ENT_QUOTES); ?>')"
                                            class="text-green-600 hover:text-green-900">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button onclick="deleteSection(<?php echo $section['id']; ?>, '<?php echo htmlspecialchars($section['name'], ENT_QUOTES); ?>')"
                                            class="text-red-600 hover:text-red-900">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php if ($current_dept !== '') echo '</div>'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal แก้ไขฝ่าย -->
<div id="edit-department-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">แก้ไขฝ่าย</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_department">
            <input type="hidden" id="edit_dept_id" name="id">
            <div class="space-y-3">
                <div>
                    <label for="edit_dept_name" class="block text-sm font-medium text-gray-700 mb-1">
                        ชื่อฝ่าย <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="edit_dept_name" name="name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                </div>
                <div>
                    <label for="edit_dept_description" class="block text-sm font-medium text-gray-700 mb-1">
                        คำอธิบาย
                    </label>
                    <textarea id="edit_dept_description" name="description" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-3">
                    <button type="button" onclick="closeModal('edit-department-modal')"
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

<!-- Modal แก้ไขงาน -->
<div id="edit-section-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">แก้ไขงาน</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_section">
            <input type="hidden" id="edit_section_id" name="id">
            <div class="space-y-3">
                <div>
                    <label for="edit_section_department_id" class="block text-sm font-medium text-gray-700 mb-1">
                        ฝ่าย <span class="text-red-500">*</span>
                    </label>
                    <select id="edit_section_department_id" name="department_id" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        <option value="">เลือกฝ่าย</option>
                        <?php foreach ($departments as $dept): ?>
                        <option value="<?php echo $dept['id']; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="edit_section_name" class="block text-sm font-medium text-gray-700 mb-1">
                        ชื่องาน <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="edit_section_name" name="name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                </div>
                <div>
                    <label for="edit_section_description" class="block text-sm font-medium text-gray-700 mb-1">
                        คำอธิบาย
                    </label>
                    <textarea id="edit_section_description" name="description" rows="2"
                              class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"></textarea>
                </div>
                <div class="flex justify-end space-x-2 pt-3">
                    <button type="button" onclick="closeModal('edit-section-modal')"
                            class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700">
                        บันทึก
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal ยืนยันการลบฝ่าย -->
<div id="delete-department-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">ยืนยันการลบฝ่าย</h3>
        <p class="text-sm text-gray-600 mb-4">คุณต้องการลบฝ่าย "<span id="delete_department_name" class="font-medium"></span>" หรือไม่?</p>
        <p class="text-xs text-red-600 mb-4">⚠️ การลบนี้ไม่สามารถยกเลิกได้</p>
        <div class="flex justify-end space-x-3">
            <button type="button" onclick="closeModal('delete-department-modal')"
                    class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                ยกเลิก
            </button>
            <button type="button" id="confirm-delete-department"
                    class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                ลบ
            </button>
        </div>
    </div>
</div>

<!-- Modal ยืนยันการลบงาน -->
<div id="delete-section-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">ยืนยันการลบงาน</h3>
        <p class="text-sm text-gray-600 mb-4">คุณต้องการลบงาน "<span id="delete_section_name" class="font-medium"></span>" หรือไม่?</p>
        <p class="text-xs text-red-600 mb-4">⚠️ การลบนี้ไม่สามารถยกเลิกได้</p>
        <div class="flex justify-end space-x-3">
            <button type="button" onclick="closeModal('delete-section-modal')"
                    class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                ยกเลิก
            </button>
            <button type="button" id="confirm-delete-section"
                    class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-red-600 hover:bg-red-700">
                ลบ
            </button>
        </div>
    </div>
</div>

<script>
function toggleForm(formId) {
    const form = document.getElementById(formId);
    form.classList.toggle('hidden');
}

function editDepartment(id, name, description) {
    document.getElementById('edit_dept_id').value = id;
    document.getElementById('edit_dept_name').value = name;
    document.getElementById('edit_dept_description').value = description;
    document.getElementById('edit-department-modal').classList.remove('hidden');
}

function editSection(id, departmentId, name, description) {
    document.getElementById('edit_section_id').value = id;
    document.getElementById('edit_section_department_id').value = departmentId;
    document.getElementById('edit_section_name').value = name;
    document.getElementById('edit_section_description').value = description;
    document.getElementById('edit-section-modal').classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

function deleteDepartment(id, name) {
    document.getElementById('delete_department_name').textContent = name;
    document.getElementById('delete-department-modal').classList.remove('hidden');
    
    document.getElementById('confirm-delete-department').onclick = function() {
        performDeleteDepartment(id, name);
    };
}

function deleteSection(id, name) {
    document.getElementById('delete_section_name').textContent = name;
    document.getElementById('delete-section-modal').classList.remove('hidden');
    
    document.getElementById('confirm-delete-section').onclick = function() {
        performDeleteSection(id, name);
    };
}

function performDeleteDepartment(departmentId, departmentName) {
    const button = document.getElementById('confirm-delete-department');
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังลบ...';
    button.disabled = true;
    
    fetch('../api/delete-department.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `department_id=${departmentId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('ลบฝ่าย "' + departmentName + '" เรียบร้อยแล้ว');
            location.reload();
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

function performDeleteSection(sectionId, sectionName) {
    const button = document.getElementById('confirm-delete-section');
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังลบ...';
    button.disabled = true;
    
    fetch('../api/delete-section.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `section_id=${sectionId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('ลบงาน "' + sectionName + '" เรียบร้อยแล้ว');
            location.reload();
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

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = ['edit-department-modal', 'edit-section-modal', 'delete-department-modal', 'delete-section-modal'];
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