<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();
$user = getCurrentUser();
$page_title = 'รายงาน';

$database = new Database();
$db = $database->getConnection();

// สถิติรายเดือน
$monthly_stats = [];
for ($i = 11; $i >= 0; $i--) {
    $month = date('Y-m', strtotime("-$i months"));
    $month_name = date('M Y', strtotime("-$i months"));
    
    $query = "SELECT COUNT(*) as count FROM documents WHERE DATE_FORMAT(created_at, '%Y-%m') = :month";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':month', $month);
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $monthly_stats[] = [
        'month' => $month_name,
        'count' => $result['count']
    ];
}

// สถิติตามประเภทเอกสาร
$query = "SELECT dt.name, COUNT(d.id) as count 
          FROM document_types dt 
          LEFT JOIN documents d ON dt.id = d.document_type_id 
          GROUP BY dt.id, dt.name 
          ORDER BY count DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$type_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// สถิติตามสถานะ
$query = "SELECT status, COUNT(*) as count FROM documents GROUP BY status";
$stmt = $db->prepare($query);
$stmt->execute();
$status_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// สถิติตามฝ่าย
$query = "SELECT d.name, COUNT(doc.id) as count 
          FROM departments d 
          LEFT JOIN documents doc ON d.id = doc.receiver_department_id 
          GROUP BY d.id, d.name 
          ORDER BY count DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$dept_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-7xl mx-auto">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900">
            <i class="fas fa-chart-bar text-ocean-blue-600 mr-2"></i>
            รายงานสถิติ
        </h1>
    </div>
    
    <!-- สถิติรวม -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <?php
        // คำนวณสถิติรวม
        $total_docs = array_sum(array_column($monthly_stats, 'count'));
        $this_month = date('Y-m');
        $query = "SELECT COUNT(*) as count FROM documents WHERE DATE_FORMAT(created_at, '%Y-%m') = :month";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':month', $this_month);
        $stmt->execute();
        $this_month_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $today = date('Y-m-d');
        $query = "SELECT COUNT(*) as count FROM documents WHERE DATE(created_at) = :today";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':today', $today);
        $stmt->execute();
        $today_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        
        $query = "SELECT COUNT(*) as count FROM documents WHERE status IN ('sent', 'received')";
        $stmt = $db->prepare($query);
        $stmt->execute();
        $pending_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        ?>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100">
                    <i class="fas fa-file-alt text-blue-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">เอกสารทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($total_docs); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100">
                    <i class="fas fa-calendar-alt text-green-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">เดือนนี้</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($this_month_count); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100">
                    <i class="fas fa-calendar-day text-yellow-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">วันนี้</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($today_count); ?></p>
                </div>
            </div>
        </div>
        
        <div class="bg-white rounded-lg shadow-sm p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100">
                    <i class="fas fa-clock text-red-600 text-xl"></i>
                </div>
                <div class="ml-4">
                    <p class="text-sm font-medium text-gray-500">รอดำเนินการ</p>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($pending_count); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- กราฟและตาราง -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- สถิติรายเดือน -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">สถิติรายเดือน</h3>
            <div class="space-y-3">
                <?php foreach (array_slice($monthly_stats, -6) as $stat): ?>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600"><?php echo $stat['month']; ?></span>
                    <div class="flex items-center">
                        <div class="w-32 bg-gray-200 rounded-full h-2 mr-3">
                            <div class="bg-ocean-blue-600 h-2 rounded-full" 
                                 style="width: <?php echo $total_docs > 0 ? ($stat['count'] / max(array_column($monthly_stats, 'count')) * 100) : 0; ?>%"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-900 w-8 text-right"><?php echo $stat['count']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- สถิติตามประเภทเอกสาร -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">สถิติตามประเภทเอกสาร</h3>
            <div class="space-y-3">
                <?php foreach ($type_stats as $stat): ?>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600 flex-1 truncate"><?php echo htmlspecialchars($stat['name']); ?></span>
                    <div class="flex items-center ml-4">
                        <div class="w-24 bg-gray-200 rounded-full h-2 mr-3">
                            <div class="bg-green-600 h-2 rounded-full" 
                                 style="width: <?php echo $total_docs > 0 ? ($stat['count'] / $total_docs * 100) : 0; ?>%"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-900 w-8 text-right"><?php echo $stat['count']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- สถิติตามสถานะ -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">สถิติตามสถานะ</h3>
            <div class="space-y-3">
                <?php 
                $status_colors = [
                    'draft' => 'bg-gray-600',
                    'sent' => 'bg-blue-600',
                    'received' => 'bg-yellow-600',
                    'processed' => 'bg-green-600',
                    'archived' => 'bg-purple-600'
                ];
                $status_names = [
                    'draft' => 'ร่าง',
                    'sent' => 'ส่งแล้ว',
                    'received' => 'รับแล้ว',
                    'processed' => 'ดำเนินการแล้ว',
                    'archived' => 'เก็บถาวร'
                ];
                foreach ($status_stats as $stat): 
                ?>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600"><?php echo $status_names[$stat['status']] ?? $stat['status']; ?></span>
                    <div class="flex items-center">
                        <div class="w-24 bg-gray-200 rounded-full h-2 mr-3">
                            <div class="<?php echo $status_colors[$stat['status']] ?? 'bg-gray-600'; ?> h-2 rounded-full" 
                                 style="width: <?php echo $total_docs > 0 ? ($stat['count'] / $total_docs * 100) : 0; ?>%"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-900 w-8 text-right"><?php echo $stat['count']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- สถิติตามฝ่าย -->
        <div class="bg-white rounded-lg shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">สถิติตามฝ่าย</h3>
            <div class="space-y-3">
                <?php foreach ($dept_stats as $stat): ?>
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-600 flex-1 truncate"><?php echo htmlspecialchars($stat['name']); ?></span>
                    <div class="flex items-center ml-4">
                        <div class="w-24 bg-gray-200 rounded-full h-2 mr-3">
                            <div class="bg-purple-600 h-2 rounded-full" 
                                 style="width: <?php echo $total_docs > 0 ? ($stat['count'] / max(array_column($dept_stats, 'count')) * 100) : 0; ?>%"></div>
                        </div>
                        <span class="text-sm font-medium text-gray-900 w-8 text-right"><?php echo $stat['count']; ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

            </main>
        </div>
    </div>
</body>
</html>