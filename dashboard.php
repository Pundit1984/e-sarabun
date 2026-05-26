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

// เอกสารทั้งหมดที่ผู้ใช้เข้าถึงได้ (ไม่นับซ้ำ)
// ตรวจสอบบทบาทพิเศษสำหรับธุรการ
$is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
$is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');

$params = [];

if ((isset($user['level']) && $user['level'] == 1) || $is_main_clerk) {
    // ผู้อำนวยการ หรือเจ้าหน้าที่ธุรการหลัก เห็นทั้งหมด (ไม่นับซ้ำ)
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d WHERE 1=1";
} elseif (isset($user['level']) && $user['level'] == 2) {
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
              WHERE (d.receiver_department_id = :dept_id OR d.sender_id = :user_id)";
    $params[':dept_id'] = $user['department_id'];
    $params[':user_id'] = $user['id'];
} elseif ((isset($user['level']) && $user['level'] == 3) || $is_section_clerk) {
    // หัวหน้างาน หรือเจ้าหน้าที่ธุรการฝ่าย/งาน เห็นเอกสารของงาน/ฝ่ายตัวเอง
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
              WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id)";
    $params[':section_id'] = $user['section_id'];
    $params[':user_id'] = $user['id'];
} else {
    $query = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
              WHERE (d.sender_id = :user_id OR d.receiver_section_id = :section_id)";
    $params[':user_id'] = $user['id'];
    $params[':section_id'] = $user['section_id'] ?? null;
}

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['total_documents'] = $result ? $result['total'] : 0;

// เอกสารใหม่วันนี้ (ไม่นับซ้ำ)
if ((isset($user['level']) && $user['level'] == 1) || $is_main_clerk) {
    $query_today = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                    WHERE DATE(d.created_at) = CURDATE()";
    $params_today = [];
} elseif (isset($user['level']) && $user['level'] == 2) {
    $query_today = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                    WHERE (d.receiver_department_id = :dept_id OR d.sender_id = :user_id) 
                    AND DATE(d.created_at) = CURDATE()";
    $params_today = [':dept_id' => $user['department_id'], ':user_id' => $user['id']];
} elseif ((isset($user['level']) && $user['level'] == 3) || $is_section_clerk) {
    $query_today = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                    WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id) 
                    AND DATE(d.created_at) = CURDATE()";
    $params_today = [':section_id' => $user['section_id'], ':user_id' => $user['id']];
} else {
    $query_today = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                    WHERE (d.sender_id = :user_id OR d.receiver_section_id = :section_id) 
                    AND DATE(d.created_at) = CURDATE()";
    $params_today = [':user_id' => $user['id'], ':section_id' => $user['section_id'] ?? null];
}

$stmt = $db->prepare($query_today);
foreach ($params_today as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['today_documents'] = $result ? $result['total'] : 0;

// เอกสารรอดำเนินการ (ไม่นับซ้ำ)
if ((isset($user['level']) && $user['level'] == 1) || $is_main_clerk) {
    $query_pending = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                      WHERE d.status IN ('sent', 'received')";
    $params_pending = [];
} elseif (isset($user['level']) && $user['level'] == 2) {
    $query_pending = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                      WHERE (d.receiver_department_id = :dept_id OR d.sender_id = :user_id) 
                      AND d.status IN ('sent', 'received')";
    $params_pending = [':dept_id' => $user['department_id'], ':user_id' => $user['id']];
} elseif ((isset($user['level']) && $user['level'] == 3) || $is_section_clerk) {
    $query_pending = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                      WHERE (d.receiver_section_id = :section_id OR d.sender_id = :user_id) 
                      AND d.status IN ('sent', 'received')";
    $params_pending = [':section_id' => $user['section_id'], ':user_id' => $user['id']];
} else {
    $query_pending = "SELECT COUNT(DISTINCT COALESCE(d.parent_document_id, d.id)) as total FROM documents d 
                      WHERE (d.sender_id = :user_id OR d.receiver_section_id = :section_id) 
                      AND d.status IN ('sent', 'received')";
    $params_pending = [':user_id' => $user['id'], ':section_id' => $user['section_id'] ?? null];
}

$stmt = $db->prepare($query_pending);
foreach ($params_pending as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['pending_documents'] = $result ? $result['total'] : 0;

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

include __DIR__ . '/includes/header.php';
?>

<div class="min-h-screen bg-gradient-to-br from-blue-50 via-white to-purple-50">
    
    <?php if ($error_message): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-md">
        <div class="flex">
            <i class="fas fa-exclamation-triangle mr-2 mt-0.5"></i>
            <span><?php echo htmlspecialchars($error_message); ?></span>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Welcome Header -->
    <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border border-gray-100">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold bg-gradient-to-r from-blue-600 to-purple-600 bg-clip-text text-transparent">
                    สวัสดี, <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>! 👋
                </h1>
                <p class="text-gray-600 mt-2 flex items-center">
                    <i class="fas fa-user-tag mr-2 text-blue-500"></i>
                    <?php echo htmlspecialchars($user['position_name'] ?? 'ไม่ระบุตำแหน่ง'); ?>
                    <?php if ($user['department_name']): ?>
                        <span class="mx-2">•</span>
                        <i class="fas fa-building mr-1 text-green-500"></i>
                        <?php echo htmlspecialchars($user['department_name']); ?>
                    <?php endif; ?>
                    <?php if ($user['section_name']): ?>
                        <span class="mx-2">•</span>
                        <i class="fas fa-users mr-1 text-purple-500"></i>
                        <?php echo htmlspecialchars($user['section_name']); ?>
                    <?php endif; ?>
                </p>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-500">วันนี้</p>
                <p class="text-xl font-bold text-gray-800"><?php echo formatThaiDate(date('Y-m-d')); ?></p>
                <p class="text-sm text-green-600 flex items-center justify-end mt-1">
                    <i class="fas fa-circle text-xs mr-1"></i>ออนไลน์
                </p>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Documents -->
        <div class="relative overflow-hidden rounded-xl shadow-lg">
            <div class="bg-gradient-to-r from-blue-500 to-cyan-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100 text-sm font-medium">เอกสารทั้งหมด</p>
                        <p class="text-3xl font-bold mt-2"><?php echo number_format($stats['total_documents']); ?></p>
                        <p class="text-blue-100 text-xs mt-1">TOTAL DOCUMENTS</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-file-alt text-2xl"></i>
                    </div>
                </div>
                <div class="absolute top-0 right-0 w-20 h-20 bg-white bg-opacity-10 rounded-full -mr-10 -mt-10"></div>
            </div>
        </div>

        <!-- Today's Documents -->
        <div class="relative overflow-hidden rounded-xl shadow-lg">
            <div class="bg-gradient-to-r from-purple-500 to-pink-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-purple-100 text-sm font-medium">เอกสารวันนี้</p>
                        <p class="text-3xl font-bold mt-2"><?php echo number_format($stats['today_documents']); ?></p>
                        <p class="text-purple-100 text-xs mt-1">TODAY'S DOCUMENTS</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-calendar-day text-2xl"></i>
                    </div>
                </div>
                <div class="absolute top-0 right-0 w-20 h-20 bg-white bg-opacity-10 rounded-full -mr-10 -mt-10"></div>
            </div>
        </div>

        <!-- Pending Documents -->
        <div class="relative overflow-hidden rounded-xl shadow-lg">
            <div class="bg-gradient-to-r from-green-500 to-teal-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100 text-sm font-medium">รอดำเนินการ</p>
                        <p class="text-3xl font-bold mt-2"><?php echo number_format($stats['pending_documents']); ?></p>
                        <p class="text-green-100 text-xs mt-1">PENDING DOCUMENTS</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-clock text-2xl"></i>
                    </div>
                </div>
                <div class="absolute top-0 right-0 w-20 h-20 bg-white bg-opacity-10 rounded-full -mr-10 -mt-10"></div>
            </div>
        </div>

        <!-- Notifications -->
        <div class="relative overflow-hidden rounded-xl shadow-lg">
            <div class="bg-gradient-to-r from-orange-500 to-red-500 p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm font-medium">การแจ้งเตือน</p>
                        <p class="text-3xl font-bold mt-2"><?php echo number_format($stats['unread_notifications']); ?></p>
                        <p class="text-orange-100 text-xs mt-1">NOTIFICATIONS</p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-3">
                        <i class="fas fa-bell text-2xl"></i>
                    </div>
                </div>
                <div class="absolute top-0 right-0 w-20 h-20 bg-white bg-opacity-10 rounded-full -mr-10 -mt-10"></div>
            </div>
        </div>
    </div>

    <!-- Charts and Content -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Website Stats Chart -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800">สถิติเอกสารรายเดือน</h3>
                <div class="flex space-x-2">
                    <button class="px-3 py-1 text-xs bg-blue-100 text-blue-600 rounded-full">6 เดือน</button>
                    <button class="px-3 py-1 text-xs bg-gray-100 text-gray-600 rounded-full">1 ปี</button>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="documentsChart"></canvas>
            </div>
        </div>

        <!-- Billing Stats -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-6">สถิติตามสถานะ</h3>
            <div class="chart-container">
                <canvas id="statusChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Activity and Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Quick Actions -->
        <div class="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-bolt text-yellow-500 mr-2"></i>
                การดำเนินการด่วน
            </h3>
            <div class="space-y-3">
                <a href="<?php echo url('documents/create.php'); ?>" class="flex items-center p-4 bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg hover:from-blue-100 hover:to-blue-200 transition-all duration-200 group">
                    <div class="bg-blue-500 rounded-lg p-2 mr-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-plus text-white"></i>
                    </div>
                    <span class="text-blue-700 font-medium">สร้างเอกสารใหม่</span>
                </a>
                <a href="<?php echo url('documents/inbox.php'); ?>" class="flex items-center p-4 bg-gradient-to-r from-green-50 to-green-100 rounded-lg hover:from-green-100 hover:to-green-200 transition-all duration-200 group">
                    <div class="bg-green-500 rounded-lg p-2 mr-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-inbox text-white"></i>
                    </div>
                    <span class="text-green-700 font-medium">กล่องเอกสารเข้า</span>
                </a>
                <a href="<?php echo url('documents/search.php'); ?>" class="flex items-center p-4 bg-gradient-to-r from-purple-50 to-purple-100 rounded-lg hover:from-purple-100 hover:to-purple-200 transition-all duration-200 group">
                    <div class="bg-purple-500 rounded-lg p-2 mr-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-search text-white"></i>
                    </div>
                    <span class="text-purple-700 font-medium">ค้นหาเอกสาร</span>
                </a>
                <?php if (hasPermission('send_all_departments')): ?>
                <a href="<?php echo url('documents/distribute.php'); ?>" class="flex items-center p-4 bg-gradient-to-r from-orange-50 to-orange-100 rounded-lg hover:from-orange-100 hover:to-orange-200 transition-all duration-200 group">
                    <div class="bg-orange-500 rounded-lg p-2 mr-3 group-hover:scale-110 transition-transform">
                        <i class="fas fa-share-alt text-white"></i>
                    </div>
                    <span class="text-orange-700 font-medium">แจกจ่ายเอกสาร</span>
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Recent Documents -->
        <div class="lg:col-span-2 bg-white rounded-xl shadow-sm p-6 border border-gray-100">
            <div class="flex items-center justify-between mb-6">
                <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                    <i class="fas fa-history text-blue-500 mr-2"></i>
                    เอกสารล่าสุด
                </h3>
                <a href="<?php echo url('documents/inbox.php'); ?>" class="text-blue-600 hover:text-blue-700 text-sm font-medium flex items-center">
                    ดูทั้งหมด <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
            
            <?php if (empty($recent_documents)): ?>
            <div class="text-center py-12">
                <div class="bg-gray-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-file-alt text-gray-400 text-2xl"></i>
                </div>
                <p class="text-gray-500 text-lg font-medium">ยังไม่มีเอกสาร</p>
                <p class="text-gray-400 text-sm mt-1">เอกสารที่คุณสร้างหรือได้รับจะแสดงที่นี่</p>
            </div>
            <?php else: ?>
            <div class="space-y-3">
                <?php foreach (array_slice($recent_documents, 0, 5) as $doc): ?>
                <div class="flex items-center justify-between p-4 border border-gray-100 rounded-lg hover:bg-gray-50 transition-colors">
                    <div class="flex items-center flex-1">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center mr-3
                            <?php 
                            switch($doc['status']) {
                                case 'draft': echo 'bg-gray-100 text-gray-600'; break;
                                case 'sent': echo 'bg-blue-100 text-blue-600'; break;
                                case 'received': echo 'bg-yellow-100 text-yellow-600'; break;
                                case 'processed': echo 'bg-green-100 text-green-600'; break;
                                case 'archived': echo 'bg-purple-100 text-purple-600'; break;
                            }
                            ?>">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-medium text-gray-900 truncate"><?php echo htmlspecialchars($doc['title']); ?></h4>
                            <div class="flex items-center text-sm text-gray-500 mt-1">
                                <span class="mr-3"><?php echo htmlspecialchars($doc['document_number']); ?></span>
                                <span class="mr-3">•</span>
                                <span><?php echo htmlspecialchars($doc['sender_name'] ?? 'ไม่ระบุ'); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="flex items-center space-x-3">
                        <span class="px-3 py-1 text-xs font-medium rounded-full
                            <?php 
                            switch($doc['status']) {
                                case 'draft': echo 'bg-gray-100 text-gray-700'; break;
                                case 'sent': echo 'bg-blue-100 text-blue-700'; break;
                                case 'received': echo 'bg-yellow-100 text-yellow-700'; break;
                                case 'processed': echo 'bg-green-100 text-green-700'; break;
                                case 'archived': echo 'bg-purple-100 text-purple-700'; break;
                            }
                            ?>">
                            <?php 
                            $status_text = [
                                'draft' => 'ร่าง',
                                'sent' => 'ส่งแล้ว',
                                'received' => 'รับแล้ว',
                                'processed' => 'ดำเนินการแล้ว',
                                'archived' => 'เก็บถาวร'
                            ];
                            echo $status_text[$doc['status']] ?? $doc['status'];
                            ?>
                        </span>
                        <a href="<?php echo url('documents/view.php?id=' . $doc['id']); ?>" 
                           class="text-blue-600 hover:text-blue-700 p-2 rounded-lg hover:bg-blue-50">
                            <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Chart.js configurations
document.addEventListener('DOMContentLoaded', function() {
    // Documents Chart
    const documentsCtx = document.getElementById('documentsChart').getContext('2d');
    new Chart(documentsCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($monthly_data, 'month')); ?>,
            datasets: [{
                label: 'เอกสาร',
                data: <?php echo json_encode(array_column($monthly_data, 'count')); ?>,
                borderColor: 'rgb(59, 130, 246)',
                backgroundColor: 'rgba(59, 130, 246, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    grid: {
                        color: 'rgba(0, 0, 0, 0.1)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });

    // Status Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['ส่งแล้ว', 'รับแล้ว', 'ดำเนินการแล้ว', 'เก็บถาวร'],
            datasets: [{
                data: [<?php echo $stats['total_documents']; ?>, <?php echo $stats['pending_documents']; ?>, 10, 5],
                backgroundColor: [
                    'rgb(59, 130, 246)',
                    'rgb(16, 185, 129)',
                    'rgb(245, 158, 11)',
                    'rgb(139, 92, 246)'
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
</script>

            </main>
        </div>
    </div>
</body>
</html>