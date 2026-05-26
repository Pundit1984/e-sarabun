<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('admin')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'จัดการผู้ใช้';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// การเพิ่มผู้ใช้ใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $email = $_POST['email'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $user_role = $_POST['user_role'] ?? 'เจ้าหน้าที่ทั่วไป';
    $position_id = !empty($_POST['position_id']) ? $_POST['position_id'] : null;
    $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    $section_id = !empty($_POST['section_id']) ? $_POST['section_id'] : null;
    
    if (empty($username) || empty($password) || empty($first_name) || empty($last_name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        // ตรวจสอบว่า username ซ้ำหรือไม่
        $query = "SELECT COUNT(*) as count FROM users WHERE username = :username";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result['count'] > 0) {
            $error_message = 'ชื่อผู้ใช้นี้มีอยู่แล้ว';
        } else {
            // ปรับค่าสังกัดตามตำแหน่ง
            if ($position_id) {
                $pos_query = "SELECT level FROM positions WHERE id = :position_id";
                $pos_stmt = $db->prepare($pos_query);
                $pos_stmt->bindParam(':position_id', $position_id);
                $pos_stmt->execute();
                $position = $pos_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($position) {
                    switch($position['level']) {
                        case 1: // ผู้อำนวยการกอง - ไม่มีสังกัดฝ่าย/งาน
                            $department_id = null;
                            $section_id = null;
                            break;
                        case 2: // หัวหน้าฝ่าย - มีสังกัดฝ่าย แต่ไม่มีสังกัดงาน
                            $section_id = null;
                            break;
                        case 3: // หัวหน้างาน - ต้องมีทั้งฝ่ายและงาน
                        case 4: // เจ้าหน้าที่ - ต้องมีทั้งฝ่ายและงาน
                            // ตรวจสอบว่ามีการเลือกฝ่ายและงาน
                            if (empty($department_id)) {
                                $error_message = 'กรุณาเลือกฝ่ายสำหรับตำแหน่งนี้';
                            } elseif (empty($section_id)) {
                                $error_message = 'กรุณาเลือกงานสำหรับตำแหน่งนี้';
                            }
                            break;
                    }
                }
            }
            
            if (!$error_message) {
                // ตรวจสอบว่า section_id มีอยู่จริงหรือไม่ (ถ้าไม่เป็น null)
                if ($section_id !== null) {
                    $check_section = "SELECT COUNT(*) as count FROM sections WHERE id = :section_id";
                    $stmt_check = $db->prepare($check_section);
                    $stmt_check->bindParam(':section_id', $section_id);
                    $stmt_check->execute();
                    $section_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($section_result['count'] == 0) {
                        $section_id = null; // ถ้าไม่มี section นี้ ให้เซ็ตเป็น null
                    }
                }
                
                // ตรวจสอบว่า department_id มีอยู่จริงหรือไม่ (ถ้าไม่เป็น null)
                if ($department_id !== null) {
                    $check_dept = "SELECT COUNT(*) as count FROM departments WHERE id = :department_id";
                    $stmt_check = $db->prepare($check_dept);
                    $stmt_check->bindParam(':department_id', $department_id);
                    $stmt_check->execute();
                    $dept_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($dept_result['count'] == 0) {
                        $department_id = null; // ถ้าไม่มี department นี้ ให้เซ็ตเป็น null
                    }
                }
                
                // ตรวจสอบว่า position_id มีอยู่จริงหรือไม่ (ถ้าไม่เป็น null)
                if ($position_id !== null) {
                    $check_pos = "SELECT COUNT(*) as count FROM positions WHERE id = :position_id";
                    $stmt_check = $db->prepare($check_pos);
                    $stmt_check->bindParam(':position_id', $position_id);
                    $stmt_check->execute();
                    $pos_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($pos_result['count'] == 0) {
                        $position_id = null; // ถ้าไม่มี position นี้ ให้เซ็ตเป็น null
                    }
                }
                
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $query = "INSERT INTO users (username, password, email, first_name, last_name, role, user_role, position_id, department_id, section_id) 
                          VALUES (:username, :password, :email, :first_name, :last_name, :role, :user_role, :position_id, :department_id, :section_id)";
                
                $stmt = $db->prepare($query);
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':password', $hashed_password);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':role', $role);
                $stmt->bindParam(':user_role', $user_role);
                $stmt->bindParam(':position_id', $position_id);
                $stmt->bindParam(':department_id', $department_id);
                $stmt->bindParam(':section_id', $section_id);
                
                if ($stmt->execute()) {
                    $success_message = 'เพิ่มผู้ใช้เรียบร้อยแล้ว';
                } else {
                    $error_message = 'เกิดข้อผิดพลาดในการเพิ่มผู้ใช้';
                }
            }
        }
    }
}

// ดึงรายการผู้ใช้
$query = "SELECT u.*, p.name as position_name, d.name as department_name, s.name as section_name
          FROM users u 
          LEFT JOIN positions p ON u.position_id = p.id
          LEFT JOIN departments d ON u.department_id = d.id
          LEFT JOIN sections s ON u.section_id = s.id
          ORDER BY u.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูลสำหรับ dropdown
$query = "SELECT * FROM positions ORDER BY level, name";
$stmt = $db->prepare($query);
$stmt->execute();
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT * FROM departments ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-users text-ocean-blue-600 mr-2"></i>
                    จัดการผู้ใช้
                </h1>
                <button onclick="toggleAddUserForm()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                    <i class="fas fa-plus mr-2"></i>เพิ่มผู้ใช้ใหม่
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
            
            <!-- ฟอร์มเพิ่มผู้ใช้ -->
            <div id="add-user-form" class="hidden mb-6 bg-gray-50 rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">เพิ่มผู้ใช้ใหม่</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="add_user">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                                ชื่อผู้ใช้ <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="username" name="username" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        </div>
                        
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700 mb-2">
                                รหัสผ่าน <span class="text-red-500">*</span>
                            </label>
                            <input type="password" id="password" name="password" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        </div>
                        
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                                ชื่อ <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="first_name" name="first_name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        </div>
                        
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                                นามสกุล <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="last_name" name="last_name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        </div>
                        
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                                อีเมล
                            </label>
                            <input type="email" id="email" name="email"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                        </div>
                        
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-700 mb-2">
                                ระดับ
                            </label>
                            <select id="role" name="role"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                <option value="user">ผู้ใช้ทั่วไป</option>
                                <option value="admin">ผู้ดูแลระบบ</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="user_role" class="block text-sm font-medium text-gray-700 mb-2">
                                บทบาท
                            </label>
                            <select id="user_role" name="user_role"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                <option value="ผู้บริหารสูงสุด">ผู้บริหารสูงสุด</option>
                                <option value="หัวหน้าระดับฝ่าย">หัวหน้าระดับฝ่าย</option>
                                <option value="หัวหน้าระดับงาน">หัวหน้าระดับงาน</option>
                                <option value="เจ้าหน้าที่ธุรการหลัก">เจ้าหน้าที่ธุรการหลัก</option>
                                <option value="เจ้าหน้าที่ธุรการฝ่าย/งาน">เจ้าหน้าที่ธุรการฝ่าย/งาน</option>
                                <option value="เจ้าหน้าที่ทั่วไป" selected>เจ้าหน้าที่ทั่วไป</option>
                            </select>
                        </div>
                        
                        <div>
                            <label for="position_id" class="block text-sm font-medium text-gray-700 mb-2">
                                ตำแหน่ง
                            </label>
                            <select id="position_id" name="position_id" onchange="handlePositionChange()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                <option value="">เลือกตำแหน่ง</option>
                                <?php foreach ($positions as $position): ?>
                                <option value="<?php echo $position['id']; ?>" data-level="<?php echo $position['level']; ?>">
                                    <?php echo htmlspecialchars($position['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div id="position-info" class="mt-2 text-sm text-gray-600 hidden">
                                <i class="fas fa-info-circle mr-1"></i>
                                <span id="position-info-text"></span>
                            </div>
                        </div>
                        
                        <div id="department_field">
                            <label for="department_id" class="block text-sm font-medium text-gray-700 mb-2">
                                ฝ่าย <span id="dept-required" class="text-red-500 hidden">*</span>
                            </label>
                            <select id="department_id" name="department_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500"
                                    onchange="loadSectionsForUser(this.value)">
                                <option value="">เลือกฝ่าย</option>
                                <?php foreach ($departments as $dept): ?>
                                <option value="<?php echo $dept['id']; ?>">
                                    <?php echo htmlspecialchars($dept['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div id="section_field">
                            <label for="section_id" class="block text-sm font-medium text-gray-700 mb-2">
                                งาน <span id="section-required" class="text-red-500 hidden">*</span>
                            </label>
                            <select id="section_id" name="section_id"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                                <option value="">เลือกงาน</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-6 flex justify-end space-x-3">
                        <button type="button" onclick="toggleAddUserForm()"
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
            
            <!-- รายการผู้ใช้ -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อผู้ใช้</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ชื่อ-นามสกุล</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">ตำแหน่ง</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">สังกัด</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">ระดับ</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">สถานะ</th>
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($users as $u): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($u['username']); ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-900">
                                <div><?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name']); ?></div>
                                <?php if ($u['user_role']): ?>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    <i class="fas fa-user-tag mr-1"></i><?php echo htmlspecialchars($u['user_role']); ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-700">
                                <?php echo htmlspecialchars($u['position_name'] ?? '-'); ?>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">
                                <?php 
                                if ($u['department_name']) {
                                    echo '<div>' . htmlspecialchars($u['department_name']) . '</div>';
                                    if ($u['section_name']) {
                                        echo '<div class="text-xs text-gray-500">' . htmlspecialchars($u['section_name']) . '</div>';
                                    }
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full
                                    <?php echo $u['role'] === 'admin' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'; ?>">
                                    <?php echo $u['role'] === 'admin' ? 'Admin' : 'User'; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-block px-2 py-1 text-xs font-medium rounded-full
                                    <?php echo $u['is_active'] ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'; ?>">
                                    <?php echo $u['is_active'] ? 'ใช้งาน' : 'ปิด'; ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <a href="edit-user.php?id=<?php echo $u['id']; ?>" 
                                       class="text-ocean-blue-600 hover:text-ocean-blue-900 p-1"
                                       title="แก้ไข">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($u['id'] != $user['id']): ?>
                                    <button onclick="toggleUserStatus(<?php echo $u['id']; ?>, <?php echo $u['is_active'] ? 'false' : 'true'; ?>)"
                                            class="<?php echo $u['is_active'] ? 'text-yellow-600 hover:text-yellow-900' : 'text-green-600 hover:text-green-900'; ?> p-1"
                                            title="<?php echo $u['is_active'] ? 'ปิดใช้งาน' : 'เปิดใช้งาน'; ?>">
                                        <i class="fas fa-<?php echo $u['is_active'] ? 'ban' : 'check-circle'; ?>"></i>
                                    </button>
                                    <button onclick="deleteUser(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['first_name'] . ' ' . $u['last_name'], ENT_QUOTES); ?>')"
                                            class="text-red-600 hover:text-red-900 p-1"
                                            title="ลบ">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function toggleAddUserForm() {
    const form = document.getElementById('add-user-form');
    form.classList.toggle('hidden');
    
    // รีเซ็ตฟอร์มเมื่อเปิด
    if (!form.classList.contains('hidden')) {
        form.querySelector('form').reset();
        handlePositionChange(); // เรียกใช้เพื่อซ่อน/แสดงฟิลด์ที่เหมาะสม
    }
}

function handlePositionChange() {
    const positionSelect = document.getElementById('position_id');
    const departmentField = document.getElementById('department_field');
    const sectionField = document.getElementById('section_field');
    const departmentSelect = document.getElementById('department_id');
    const sectionSelect = document.getElementById('section_id');
    const positionInfo = document.getElementById('position-info');
    const positionInfoText = document.getElementById('position-info-text');
    const deptRequired = document.getElementById('dept-required');
    const sectionRequired = document.getElementById('section-required');
    
    // รีเซ็ตค่า
    departmentSelect.value = '';
    sectionSelect.value = '';
    sectionSelect.innerHTML = '<option value="">เลือกงาน</option>';
    
    // ซ่อนเครื่องหมาย * ทั้งหมดก่อน
    deptRequired.classList.add('hidden');
    sectionRequired.classList.add('hidden');
    
    if (positionSelect.value) {
        const selectedOption = positionSelect.options[positionSelect.selectedIndex];
        const level = parseInt(selectedOption.getAttribute('data-level'));
        
        // แสดงข้อมูลตำแหน่ง
        positionInfo.classList.remove('hidden');
        
        switch(level) {
            case 1: // ผู้อำนวยการกอง - ไม่ต้องเลือกฝ่าย/งาน
                departmentField.style.display = 'none';
                sectionField.style.display = 'none';
                departmentSelect.removeAttribute('required');
                sectionSelect.removeAttribute('required');
                positionInfoText.textContent = 'ตำแหน่งระดับผู้บริหารสูงสุด - ไม่ต้องระบุการสังกัดฝ่าย/งาน';
                positionInfo.className = 'mt-2 text-sm text-blue-600';
                break;
                
            case 2: // หัวหน้าฝ่าย - เลือกเฉพาะฝ่าย ไม่ต้องเลือกงาน
                departmentField.style.display = 'block';
                sectionField.style.display = 'none';
                departmentSelect.setAttribute('required', 'required');
                sectionSelect.removeAttribute('required');
                deptRequired.classList.remove('hidden');
                positionInfoText.textContent = 'ตำแหน่งระดับหัวหน้าฝ่าย - ต้องระบุการสังกัดฝ่าย';
                positionInfo.className = 'mt-2 text-sm text-orange-600';
                break;
                
            case 3: // หัวหน้างาน - ต้องเลือกทั้งฝ่ายและงาน
            case 4: // เจ้าหน้าที่ - ต้องเลือกทั้งฝ่ายและงาน
                departmentField.style.display = 'block';
                sectionField.style.display = 'block';
                departmentSelect.setAttribute('required', 'required');
                sectionSelect.setAttribute('required', 'required');
                deptRequired.classList.remove('hidden');
                sectionRequired.classList.remove('hidden');
                positionInfoText.textContent = level === 3 ? 
                    'ตำแหน่งระดับหัวหน้างาน - ต้องระบุการสังกัดทั้งฝ่ายและงาน' : 
                    'ตำแหน่งระดับเจ้าหน้าที่ - ต้องระบุการสังกัดทั้งฝ่ายและงาน';
                positionInfo.className = 'mt-2 text-sm text-green-600';
                break;
                
            default:
                departmentField.style.display = 'block';
                sectionField.style.display = 'block';
                departmentSelect.removeAttribute('required');
                sectionSelect.removeAttribute('required');
                positionInfoText.textContent = 'ตำแหน่งทั่วไป - สามารถระบุการสังกัดได้ตามต้องการ';
                positionInfo.className = 'mt-2 text-sm text-gray-600';
        }
    } else {
        // ถ้าไม่ได้เลือกตำแหน่ง ให้แสดงทุกฟิลด์และซ่อนข้อมูล
        departmentField.style.display = 'block';
        sectionField.style.display = 'block';
        departmentSelect.removeAttribute('required');
        sectionSelect.removeAttribute('required');
        positionInfo.classList.add('hidden');
    }
}

function loadSectionsForUser(departmentId) {
    const sectionSelect = document.getElementById('section_id');
    sectionSelect.innerHTML = '<option value="">เลือกงาน</option>';
    
    if (departmentId) {
        fetch(`<?php echo url("api/get-sections.php"); ?>?department_id=${departmentId}`)
            .then(response => response.json())
            .then(data => {
                data.sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name;
                    sectionSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Error:', error));
    }
}

function toggleUserStatus(userId, newStatus) {
    if (confirm('คุณต้องการเปลี่ยนสถานะผู้ใช้นี้หรือไม่?')) {
        // ส่งคำขอเปลี่ยนสถานะ (ต้องสร้าง API endpoint)
        fetch('<?php echo url("api/toggle-user-status.php"); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId,
                is_active: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('เกิดข้อผิดพลาด: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        });
    }
}

function deleteUser(userId, userName) {
    if (confirm(`คุณต้องการลบผู้ใช้ "${userName}" หรือไม่?\n\nการดำเนินการนี้ไม่สามารถยกเลิกได้`)) {
        fetch('<?php echo url("api/delete-user.php"); ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                user_id: userId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('ลบผู้ใช้เรียบร้อยแล้ว');
                location.reload();
            } else {
                alert('เกิดข้อผิดพลาด: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('เกิดข้อผิดพลาดในการเชื่อมต่อ');
        });
    }
}

// เรียกใช้เมื่อโหลดหน้าเสร็จ
document.addEventListener('DOMContentLoaded', function() {
    handlePositionChange();
});
</script>

            </main>
        </div>
    </div>
</body>
</html>