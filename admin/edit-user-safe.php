<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();

if (!hasPermission('admin')) {
    header('Location: ../dashboard.php');
    exit();
}

$page_title = 'แก้ไขผู้ใช้';

$database = new Database();
$db = $database->getConnection();

$success_message = '';
$error_message = '';

// ตรวจสอบว่ามีคอลัมน์ user_role หรือไม่
$check_column = "SHOW COLUMNS FROM users LIKE 'user_role'";
$stmt = $db->prepare($check_column);
$stmt->execute();
$has_user_role = $stmt->fetch() ? true : false;

// ตรวจสอบ ID ผู้ใช้
$user_id = $_GET['id'] ?? '';
if (empty($user_id) || !is_numeric($user_id)) {
    header('Location: users.php');
    exit();
}

// ดึงข้อมูลผู้ใช้ที่ต้องการแก้ไข
$query = "SELECT u.*, p.level as position_level 
          FROM users u 
          LEFT JOIN positions p ON u.position_id = p.id 
          WHERE u.id = :user_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$edit_user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$edit_user) {
    header('Location: users.php');
    exit();
}

// การอัพเดทผู้ใช้
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_user') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $role = $_POST['role'] ?? 'user';
    $user_role = $has_user_role ? ($_POST['user_role'] ?? 'เจ้าหน้าที่ทั่วไป') : null;
    $position_id = !empty($_POST['position_id']) ? $_POST['position_id'] : null;
    $department_id = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
    $section_id = !empty($_POST['section_id']) ? $_POST['section_id'] : null;
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $new_password = $_POST['new_password'] ?? '';
    
    if (empty($username) || empty($first_name) || empty($last_name)) {
        $error_message = 'กรุณากรอกข้อมูลที่จำเป็น';
    } else {
        // ตรวจสอบว่า username ซ้ำหรือไม่ (ยกเว้นตัวเอง)
        $query = "SELECT COUNT(*) as count FROM users WHERE username = :username AND id != :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $username);
        $stmt->bindParam(':user_id', $user_id);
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
                // ตรวจสอบว่า foreign key มีอยู่จริงหรือไม่
                if ($section_id !== null) {
                    $check_section = "SELECT COUNT(*) as count FROM sections WHERE id = :section_id";
                    $stmt_check = $db->prepare($check_section);
                    $stmt_check->bindParam(':section_id', $section_id);
                    $stmt_check->execute();
                    $section_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($section_result['count'] == 0) {
                        $section_id = null;
                    }
                }
                
                if ($department_id !== null) {
                    $check_dept = "SELECT COUNT(*) as count FROM departments WHERE id = :department_id";
                    $stmt_check = $db->prepare($check_dept);
                    $stmt_check->bindParam(':department_id', $department_id);
                    $stmt_check->execute();
                    $dept_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($dept_result['count'] == 0) {
                        $department_id = null;
                    }
                }
                
                if ($position_id !== null) {
                    $check_pos = "SELECT COUNT(*) as count FROM positions WHERE id = :position_id";
                    $stmt_check = $db->prepare($check_pos);
                    $stmt_check->bindParam(':position_id', $position_id);
                    $stmt_check->execute();
                    $pos_result = $stmt_check->fetch(PDO::FETCH_ASSOC);
                    
                    if ($pos_result['count'] == 0) {
                        $position_id = null;
                    }
                }
                
                // เตรียม query สำหรับอัพเดท
                if (!empty($new_password)) {
                    // อัพเดทพร้อมรหัสผ่านใหม่
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    if ($has_user_role) {
                        $query = "UPDATE users SET 
                                  username = :username, 
                                  password = :password,
                                  email = :email, 
                                  first_name = :first_name, 
                                  last_name = :last_name, 
                                  role = :role, 
                                  user_role = :user_role,
                                  position_id = :position_id, 
                                  department_id = :department_id, 
                                  section_id = :section_id,
                                  is_active = :is_active
                                  WHERE id = :user_id";
                    } else {
                        $query = "UPDATE users SET 
                                  username = :username, 
                                  password = :password,
                                  email = :email, 
                                  first_name = :first_name, 
                                  last_name = :last_name, 
                                  role = :role, 
                                  position_id = :position_id, 
                                  department_id = :department_id, 
                                  section_id = :section_id,
                                  is_active = :is_active
                                  WHERE id = :user_id";
                    }
                    
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':password', $hashed_password);
                } else {
                    // อัพเดทโดยไม่เปลี่ยนรหัสผ่าน
                    if ($has_user_role) {
                        $query = "UPDATE users SET 
                                  username = :username, 
                                  email = :email, 
                                  first_name = :first_name, 
                                  last_name = :last_name, 
                                  role = :role, 
                                  user_role = :user_role,
                                  position_id = :position_id, 
                                  department_id = :department_id, 
                                  section_id = :section_id,
                                  is_active = :is_active
                                  WHERE id = :user_id";
                    } else {
                        $query = "UPDATE users SET 
                                  username = :username, 
                                  email = :email, 
                                  first_name = :first_name, 
                                  last_name = :last_name, 
                                  role = :role, 
                                  position_id = :position_id, 
                                  department_id = :department_id, 
                                  section_id = :section_id,
                                  is_active = :is_active
                                  WHERE id = :user_id";
                    }
                    
                    $stmt = $db->prepare($query);
                }
                
                $stmt->bindParam(':username', $username);
                $stmt->bindParam(':email', $email);
                $stmt->bindParam(':first_name', $first_name);
                $stmt->bindParam(':last_name', $last_name);
                $stmt->bindParam(':role', $role);
                if ($has_user_role) {
                    $stmt->bindParam(':user_role', $user_role);
                }
                $stmt->bindParam(':position_id', $position_id);
                $stmt->bindParam(':department_id', $department_id);
                $stmt->bindParam(':section_id', $section_id);
                $stmt->bindParam(':is_active', $is_active);
                $stmt->bindParam(':user_id', $user_id);
                
                if ($stmt->execute()) {
                    $success_message = 'อัพเดทข้อมูลผู้ใช้เรียบร้อยแล้ว';
                    
                    // ดึงข้อมูลใหม่หลังอัพเดท
                    $query = "SELECT u.*, p.level as position_level 
                              FROM users u 
                              LEFT JOIN positions p ON u.position_id = p.id 
                              WHERE u.id = :user_id";
                    $stmt = $db->prepare($query);
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->execute();
                    $edit_user = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $error_message = 'เกิดข้อผิดพลาดในการอัพเดทข้อมูล';
                }
            }
        }
    }
}

// ดึงข้อมูลสำหรับ dropdown
$query = "SELECT * FROM positions ORDER BY level, name";
$stmt = $db->prepare($query);
$stmt->execute();
$positions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$query = "SELECT * FROM departments ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ดึงข้อมูล sections ของ department ปัจจุบัน
$current_sections = [];
if ($edit_user['department_id']) {
    $query = "SELECT * FROM sections WHERE department_id = :department_id ORDER BY name";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':department_id', $edit_user['department_id']);
    $stmt->execute();
    $current_sections = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <?php if (!$has_user_role): ?>
    <div class="mb-4 bg-yellow-50 border border-yellow-200 text-yellow-700 px-4 py-3 rounded-md">
        <div class="flex">
            <i class="fas fa-exclamation-triangle mr-2 mt-0.5"></i>
            <div>
                <strong>ต้องอัพเดทฐานข้อมูล:</strong> ระบบยังไม่มีฟิลด์ user_role 
                <a href="../fix_user_role_column.php" class="underline font-medium">คลิกที่นี่เพื่อแก้ไข</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="bg-white rounded-lg shadow-sm">
        <div class="px-6 py-4 border-b border-gray-200">
            <div class="flex items-center justify-between">
                <h1 class="text-xl font-semibold text-gray-900">
                    <i class="fas fa-user-edit text-ocean-blue-600 mr-2"></i>
                    แก้ไขผู้ใช้: <?php echo htmlspecialchars($edit_user['first_name'] . ' ' . $edit_user['last_name']); ?>
                </h1>
                <a href="users.php" 
                   class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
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
            
            <form method="POST">
                <input type="hidden" name="action" value="update_user">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- ข้อมูลพื้นฐาน -->
                    <div class="md:col-span-2">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">ข้อมูลพื้นฐาน</h3>
                    </div>
                    
                    <div>
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-2">
                            ชื่อผู้ใช้ <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="username" name="username" required
                               value="<?php echo htmlspecialchars($edit_user['username']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                    </div>
                    
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">
                            อีเมล
                        </label>
                        <input type="email" id="email" name="email"
                               value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                    </div>
                    
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700 mb-2">
                            ชื่อ <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="first_name" name="first_name" required
                               value="<?php echo htmlspecialchars($edit_user['first_name']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                    </div>
                    
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700 mb-2">
                            นามสกุล <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="last_name" name="last_name" required
                               value="<?php echo htmlspecialchars($edit_user['last_name']); ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                    </div>
                    
                    <!-- รหัสผ่าน -->
                    <div class="md:col-span-2">
                        <h3 class="text-lg font-medium text-gray-900 mb-4 mt-6">รหัสผ่าน</h3>
                    </div>
                    
                    <div class="md:col-span-2">
                        <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">
                            รหัสผ่านใหม่ <span class="text-sm text-gray-500">(เว้นว่างไว้หากไม่ต้องการเปลี่ยน)</span>
                        </label>
                        <input type="password" id="new_password" name="new_password"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                    </div>
                    
                    <!-- สิทธิ์และตำแหน่ง -->
                    <div class="md:col-span-2">
                        <h3 class="text-lg font-medium text-gray-900 mb-4 mt-6">สิทธิ์และตำแหน่ง</h3>
                    </div>
                    
                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700 mb-2">
                            ระดับ
                        </label>
                        <select id="role" name="role"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="user" <?php echo $edit_user['role'] === 'user' ? 'selected' : ''; ?>>ผู้ใช้ทั่วไป</option>
                            <option value="admin" <?php echo $edit_user['role'] === 'admin' ? 'selected' : ''; ?>>ผู้ดูแลระบบ</option>
                        </select>
                    </div>
                    
                    <?php if ($has_user_role): ?>
                    <div>
                        <label for="user_role" class="block text-sm font-medium text-gray-700 mb-2">
                            บทบาท
                        </label>
                        <select id="user_role" name="user_role"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="ผู้บริหารสูงสุด" <?php echo ($edit_user['user_role'] ?? '') === 'ผู้บริหารสูงสุด' ? 'selected' : ''; ?>>ผู้บริหารสูงสุด</option>
                            <option value="หัวหน้าระดับฝ่าย" <?php echo ($edit_user['user_role'] ?? '') === 'หัวหน้าระดับฝ่าย' ? 'selected' : ''; ?>>หัวหน้าระดับฝ่าย</option>
                            <option value="หัวหน้าระดับงาน" <?php echo ($edit_user['user_role'] ?? '') === 'หัวหน้าระดับงาน' ? 'selected' : ''; ?>>หัวหน้าระดับงาน</option>
                            <option value="เจ้าหน้าที่ธุรการหลัก" <?php echo ($edit_user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการหลัก' ? 'selected' : ''; ?>>เจ้าหน้าที่ธุรการหลัก</option>
                            <option value="เจ้าหน้าที่ธุรการฝ่าย/งาน" <?php echo ($edit_user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน' ? 'selected' : ''; ?>>เจ้าหน้าที่ธุรการฝ่าย/งาน</option>
                            <option value="เจ้าหน้าที่ทั่วไป" <?php echo ($edit_user['user_role'] ?? 'เจ้าหน้าที่ทั่วไป') === 'เจ้าหน้าที่ทั่วไป' ? 'selected' : ''; ?>>เจ้าหน้าที่ทั่วไป</option>
                        </select>
                    </div>
                    <?php else: ?>
                    <div>
                        <div class="bg-gray-50 border border-gray-200 rounded-md p-3">
                            <p class="text-sm text-gray-600">
                                <i class="fas fa-info-circle mr-1"></i>
                                ฟิลด์บทบาทจะแสดงหลังจากอัพเดทฐานข้อมูล
                            </p>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <div class="flex items-center">
                            <input type="checkbox" id="is_active" name="is_active" 
                                   <?php echo $edit_user['is_active'] ? 'checked' : ''; ?>
                                   class="h-4 w-4 text-ocean-blue-600 focus:ring-ocean-blue-500 border-gray-300 rounded">
                            <label for="is_active" class="ml-2 block text-sm text-gray-900">
                                เปิดใช้งานบัญชี
                            </label>
                        </div>
                    </div>
                    
                    <div>
                        <label for="position_id" class="block text-sm font-medium text-gray-700 mb-2">
                            ตำแหน่ง
                        </label>
                        <select id="position_id" name="position_id" onchange="handlePositionChange()"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-ocean-blue-500 focus:border-ocean-blue-500">
                            <option value="">เลือกตำแหน่ง</option>
                            <?php foreach ($positions as $position): ?>
                            <option value="<?php echo $position['id']; ?>" 
                                    data-level="<?php echo $position['level']; ?>"
                                    <?php echo $edit_user['position_id'] == $position['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($position['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div id="position-info" class="mt-2 text-sm text-gray-600 hidden">
                            <i class="fas fa-info-circle mr-1"></i>
                            <span id="position-info-text"></span>
                        </div>
                    </div>
                    
                    <!-- การสังกัด -->
                    <div class="md:col-span-2">
                        <h3 class="text-lg font-medium text-gray-900 mb-4 mt-6">การสังกัด</h3>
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
                            <option value="<?php echo $dept['id']; ?>"
                                    <?php echo $edit_user['department_id'] == $dept['id'] ? 'selected' : ''; ?>>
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
                            <?php foreach ($current_sections as $section): ?>
                            <option value="<?php echo $section['id']; ?>"
                                    <?php echo $edit_user['section_id'] == $section['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($section['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                
                <div class="mt-8 flex justify-end space-x-3">
                    <a href="users.php"
                       class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50">
                        ยกเลิก
                    </a>
                    <button type="submit"
                            class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-ocean-blue-600 hover:bg-ocean-blue-700">
                        <i class="fas fa-save mr-2"></i>บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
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
    const currentSectionId = '<?php echo $edit_user['section_id'] ?? ''; ?>';
    
    sectionSelect.innerHTML = '<option value="">เลือกงาน</option>';
    
    if (departmentId) {
        fetch(`<?php echo url("api/get-sections.php"); ?>?department_id=${departmentId}`)
            .then(response => response.json())
            .then(data => {
                data.sections.forEach(section => {
                    const option = document.createElement('option');
                    option.value = section.id;
                    option.textContent = section.name;
                    
                    // เลือกงานปัจจุบันถ้ามี
                    if (section.id == currentSectionId) {
                        option.selected = true;
                    }
                    
                    sectionSelect.appendChild(option);
                });
            })
            .catch(error => console.error('Error:', error));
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