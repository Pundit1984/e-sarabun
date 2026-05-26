<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('admin')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'จัดการตำแหน่ง';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// การเพิ่มตำแหน่งใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_position') {
    $name = $_POST['name'] ?? '';
    $level = $_POST['level'] ?? '';
    
    if (empty($name) || empty($level)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "INSERT INTO positions (name, level) VALUES (:name, :level)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':level', $level);
        
        if ($stmt->execute()) {
            $success_message = 'เพิ่มตำแหน่งเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการเพิ่มตำแหน่ง';
        }
    }
}

// การแก้ไขตำแหน่ง
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_position') {
    $id = $_POST['id'] ?? '';
    $name = $_POST['name'] ?? '';
    $level = $_POST['level'] ?? '';
    
    if (empty($id) || empty($name) || empty($level)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        $query = "UPDATE positions SET name = :name, level = :level WHERE id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':level', $level);
        $stmt->bindParam(':id', $id);
        
        if ($stmt->execute()) {
            $success_message = 'แก้ไขตำแหน่งเรียบร้อยแล้ว';
        } else {
            $error_message = 'เกิดข้อผิดพลาดในการแก้ไขตำแหน่ง';
        }
    }
}

// การลบตำแหน่ง
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_position') {
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        $error_message = 'ไม่พบข้อมูลตำแหน่ง';
    } else {
        // ตรวจสอบว่ามีผู้ใช้ในตำแหน่งนี้หรือไม่
        $query = "SELECT COUNT(*) as count FROM users WHERE position_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $error_message = 'ไม่สามารถลบตำแหน่งนี้ได้ เนื่องจากมีผู้ใช้อยู่ในตำแหน่งนี้';
        } else {
            $query = "DELETE FROM positions WHERE id = :id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                $success_message = 'ลบตำแหน่งเรียบร้อยแล้ว';
            } else {
                $error_message = 'เกิดข้อผิดพลาดในการลบตำแหน่ง';
            }
        }
    }
}

// ดึงข้อมูลตำแหน่ง
$query = "SELECT p.*, COUNT(u.id) as user_count 
          FROM positions p 
          LEFT JOIN users u ON p.id = u.position_id 
          GROUP BY p.id 
          ORDER BY p.level, p.name";
$stmt = $db->prepare($query);
$stmt->execute();
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-6xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-user-tie text-ocean-blue-600 mr-2"></i>
                    จัดการตำแหน่ง
                </h1>
                <button onclick="toggleForm('add-position-form')" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่มตำแหน่งใหม่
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
            
            <!-- ฟอร์มเพิ่มตำแหน่ง -->
            <div id="add-position-form" class="hidden mb-6 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">เพิ่มตำแหน่งใหม่</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_position">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-2">
                                ชื่อตำแหน่ง <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="name" name="name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                                   placeholder="เช่น หัวหน้าฝ่ายการเงิน">
                        </div>
                        
                        <div>
                            <label for="level" class="block text-sm font-medium text-gray-700 mb-2">
                                ระดับตำแหน่ง <span class="text-red-500">*</span>
                            </label>
                            <select id="level" name="level" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                <option value="">เลือกระดับตำแหน่ง</option>
                                <option value="1">1 - ผู้อำนวยการ</option>
                                <option value="2">2 - หัวหน้าฝ่าย</option>
                                <option value="3">3 - หัวหน้างาน</option>
                                <option value="4">4 - เจ้าหน้าที่</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleForm('add-position-form')"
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
            
            <!-- คำอธิบายระดับตำแหน่ง -->
            <div class="mb-6 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="text-sm font-medium text-blue-900 mb-2">คำอธิบายระดับตำแหน่ง:</h4>
                <ul class="text-sm text-blue-800 space-y-1">
                    <li><strong>ระดับ 1:</strong> ผู้อำนวยการ - เข้าถึงเอกสารทั้งหมดในองค์กร</li>
                    <li><strong>ระดับ 2:</strong> หัวหน้าฝ่าย - เข้าถึงเอกสารในฝ่ายตัวเอง</li>
                    <li><strong>ระดับ 3:</strong> หัวหน้างาน - เข้าถึงเอกสารในงานตัวเอง</li>
                    <li><strong>ระดับ 4:</strong> เจ้าหน้าที่ - เข้าถึงเอกสารที่เกี่ยวข้องกับตัวเอง</li>
                </ul>
            </div>
            
            <!-- รายการตำแหน่ง -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ระดับ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อตำแหน่ง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">จำนวนผู้ใช้</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สิทธิ์การเข้าถึง</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($positions as $position): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs font-medium rounded-full
                                    <?php 
                                    switch($position['level']) {
                                        case 1: echo 'bg-red-100 text-red-800'; break;
                                        case 2: echo 'bg-orange-100 text-orange-800'; break;
                                        case 3: echo 'bg-yellow-100 text-yellow-800'; break;
                                        case 4: echo 'bg-blue-100 text-blue-800'; break;
                                        default: echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                                    ระดับ <?php echo $position['level']; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($position['name']); ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php echo number_format($position['user_count']); ?> คน
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                <?php 
                                $access_text = [
                                    1 => 'เอกสารทั้งหมด',
                                    2 => 'เอกสารในฝ่าย',
                                    3 => 'เอกสารในงาน',
                                    4 => 'เอกสารที่เกี่ยวข้อง'
                                ];
                                echo $access_text[$position['level']] ?? 'ไม่ระบุ';
                                ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <button onclick="editPosition(<?php echo $position['id']; ?>, '<?php echo htmlspecialchars($position['name'], ENT_QUOTES); ?>', <?php echo $position['level']; ?>)"
                                        class="text-ocean-blue-600 hover:text-ocean-blue-900 mr-3">
                                    <i class="fas fa-edit"></i> แก้ไข
                                </button>
                                <?php if ($position['user_count'] == 0): ?>
                                <button onclick="deletePosition(<?php echo $position['id']; ?>, '<?php echo htmlspecialchars($position['name'], ENT_QUOTES); ?>')"
                                        class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i> ลบ
                                </button>
                                <?php else: ?>
                                <span class="text-gray-400">
                                    <i class="fas fa-lock"></i> ไม่สามารถลบได้
                                </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal แก้ไขตำแหน่ง -->
<div id="edit-position-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">แก้ไขตำแหน่ง</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit_position">
            <input type="hidden" id="edit_position_id" name="id">
            <div class="space-y-4">
                <div>
                    <label for="edit_position_name" class="block text-sm font-medium text-gray-700 mb-2">
                        ชื่อตำแหน่ง <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="edit_position_name" name="name" required
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                </div>
                <div>
                    <label for="edit_position_level" class="block text-sm font-medium text-gray-700 mb-2">
                        ระดับตำแหน่ง <span class="text-red-500">*</span>
                    </label>
                    <select id="edit_position_level" name="level" required
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        <option value="">เลือกระดับตำแหน่ง</option>
                        <option value="1">1 - ผู้อำนวยการ</option>
                        <option value="2">2 - หัวหน้าฝ่าย</option>
                        <option value="3">3 - หัวหน้างาน</option>
                        <option value="4">4 - เจ้าหน้าที่</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-3 pt-4">
                    <button type="button" onclick="closeModal('edit-position-modal')"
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
<div id="delete-position-modal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden">
    <div class="relative top-20 mx-auto p-5 border w-96 shadow-lg rounded-md bg-white">
        <h3 class="text-lg font-bold text-gray-900 mb-4">ยืนยันการลบตำแหน่ง</h3>
        <p class="text-sm text-gray-600 mb-4">คุณต้องการลบตำแหน่ง "<span id="delete_position_name" class="font-medium"></span>" หรือไม่?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete_position">
            <input type="hidden" id="delete_position_id" name="id">
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeModal('delete-position-modal')"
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

function editPosition(id, name, level) {
    document.getElementById('edit_position_id').value = id;
    document.getElementById('edit_position_name').value = name;
    document.getElementById('edit_position_level').value = level;
    document.getElementById('edit-position-modal').classList.remove('hidden');
}

function deletePosition(id, name) {
    document.getElementById('delete_position_id').value = id;
    document.getElementById('delete_position_name').textContent = name;
    document.getElementById('delete-position-modal').classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modals = ['edit-position-modal', 'delete-position-modal'];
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