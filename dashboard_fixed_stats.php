<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = getCurrentUser();

// ตรวจสอบว่าได้ข้อมูลผู้ใช้หรือไม่
if (!$user) {
    header('Location: login.php');
    exit();
}

$page_title = 'หน้าหลัก';

// ตรวจสอบข้อความแจ้งเตือน
$error_message = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'no_permission':
            $error_message = 'คุณไม่มีสิทธิ์ในการเข้าถึงหน้านี้ เฉพาะผู้ดูแลระบบและเจ้าหน้าที่งานสารบัญหลักเท่านั้นที่สามารถสร้างและส่งเอกสารได้';
            break;
    }
}

// ดึงสถิติต่างๆ
$database = new Database();
$db = $database->getConnection();

// สถิติเอกสาร
$stats = [];

// ตรวจสอบบทบาทพิเศษสำหรับธุรการ
$is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
$is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');

// เอกสารทั้งหมดที่ผู้ใช้เข้าถึงได้ (ไม่นับซ้ำ)
if ((isset($user['level']) && $user['level'] == 1) || $is_main_clerk) {
    // ผู้อำนวยการ หรือเจ้าหน้าที่ธุรการหลัก เห็นทั้งหมด (ไม่ซ้ำ)
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d WHERE 1=1";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารใหม่วันนี้
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d WHERE DATE(d.created_at) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['today_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารรอดำเนินการ (ไม่ซ้ำ)
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d WHERE d.status IN ('sent', 'received')";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['pending_documents'] = $result ? $result['total'] : 0;
    
} elseif (isset($user['level']) && $user['level'] == 2) {
    // หัวหน้าฝ่าย เห็นเอกสารของฝ่ายตัวเอง (ไม่ซ้ำ)
    $dept_id = $user['department_id'];
    
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d 
              WHERE (d.receiver_department_id = $dept_id OR d.sender_id = {$user['id']})";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารใหม่วันนี้
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d 
              WHERE (d.receiver_department_id = $dept_id OR d.sender_id = {$user['id']})
              AND DATE(d.created_at) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['today_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารรอดำเนินการ (ไม่ซ้ำ)
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total 
              FROM documents d 
              WHERE (d.receiver_department_id = $dept_id OR d.sender_id = {$user['id']})
              AND d.status IN ('sent', 'received')";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['pending_documents'] = $result ? $result['total'] : 0;
    
} else {
    // หัวหน้างาน หรือ เจ้าหน้าที่ เห็นเอกสารของงานตัวเอง
    $section_id = $user['section_id'] ?? null;
    
    $query = "SELECT COUNT(*) as total FROM documents d 
              WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['total_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารใหม่วันนี้
    $query = "SELECT COUNT(*) as total FROM documents d 
              WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id)
              AND DATE(d.created_at) = CURDATE()";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['today_documents'] = $result ? $result['total'] : 0;
    
    // เอกสารรอดำเนินการ
    $query = "SELECT COUNT(*) as total FROM documents d 
              WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id)
              AND d.status IN ('sent', 'received')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':section_id', $section_id);
    $stmt->bindParam(':user_id', $user['id']);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['pending_documents'] = $result ? $result['total'] : 0;
}

// การแจ้งเตือนที่ยังไม่อ่าน
$query = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = :user_id AND is_read = 0";
$stmt = $db->prepare($query);
$stmt->bindParam(':user_id', $user['id']);
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['unread_notifications'] = $result ? $result['unread'] : 0;

// เอกสารล่าสุด
$query = "SELECT d.*, dt.name as document_type_name, 
                 CONCAT(u.first_name, ' ', u.last_name) as sender_name
          FROM documents d 
          LEFT JOIN document_types dt ON d.document_type_id = dt.id
          LEFT JOIN users u ON d.sender_id = u.id
          WHERE ";

$params = [];
if (isset($user['level']) && $user['level'] == 1) {
    $query .= "1=1";
} elseif (isset($user['level']) && $user['level'] == 2) {
    $query .= "(d.receiver_department_id = :dept_id OR d.sender_id = :user_id)";
    $params[':dept_id'] = $user['department_id'];
    $params[':user_id'] = $user['id'];
} elseif (isset($user['level']) && $user['level'] == 3) {
    $query .= "(d.receiver_section_id = :section_id OR d.sender_id = :user_id)";
    $params[':section_id'] = $user['section_id'];
    $params[':user_id'] = $user['id'];
} else {
    $query .= "(d.sender_id = :user_id OR d.receiver_section_id = :section_id)";
    $params[':user_id'] = $user['id'];
    $params[':section_id'] = $user['section_id'] ?? null;
}
$query .= " ORDER BY d.created_at DESC LIMIT 10";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$recent_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ข้อมูลสำหรับกราฟ (สถิติ 6 เดือนล่าสุด)
$monthly_data = [];
for ($i = 5; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M', strtotime("-$i months"));
    
    $query = "SELECT COUNT(*) as count FROM documents WHERE DATE_FORMAT(created_at, '%Y-%m') = :month";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':month', $month);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $monthly_data[] = [
        'month' => $month_name,
        'count' => $result['count']
    ];
}

// ใช้ไฟล์ dashboard.php ส่วนที่เหลือ
include __DIR__ . '/includes/header.php';
?>

<!-- คัดลอกส่วน HTML จาก dashboard.php ตั้งแต่บรรทัด 200 เป็นต้นไป -->
<?php
// อ่านไฟล์ dashboard.php และแสดงส่วน HTML
$dashboard_content = file_get_contents('dashboard.php');
// หาตำแหน่งเริ่มต้นของ HTML (หลังจาก include header)
$html_start = strpos($dashboard_content, '<div class="min-h-screen');
if ($html_start !== false) {
    echo substr($dashboard_content, $html_start);
}
?>