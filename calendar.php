<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = getCurrentUser();
$page_title = 'ปฏิทินเอกสาร';

$database = new Database();
$db = $database->getConnection();

// Get current month and year
$current_month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
$current_year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

// Validate month and year
if ($current_month < 1) { $current_month = 12; $current_year--; }
if ($current_month > 12) { $current_month = 1; $current_year++; }

// Get first and last day of month
$first_day = "$current_year-" . str_pad($current_month, 2, '0', STR_PAD_LEFT) . "-01";
$last_day = date('Y-m-t', strtotime($first_day));

// Get documents for this month (ไม่นับซ้ำ)
$is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
$is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');

if ($user['level'] == 1 || $is_main_clerk) {
    // ผู้อำนวยการ หรือ เจ้าหน้าที่ธุรการหลัก เห็นทั้งหมด (ไม่นับซ้ำ)
    $query = "SELECT d.*, dt.name as document_type_name, dt.id as type_id,
                     DATE(d.created_at) as doc_date
              FROM documents d
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              WHERE DATE(d.created_at) BETWEEN :first_day AND :last_day
              AND d.status != 'draft'
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE DATE(created_at) BETWEEN :first_day AND :last_day
                  AND status != 'draft'
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_day', $first_day);
    $stmt->bindParam(':last_day', $last_day);
} elseif ($user['level'] == 2) {
    // หัวหน้าฝ่าย (ไม่นับซ้ำ)
    $query = "SELECT d.*, dt.name as document_type_name, dt.id as type_id,
                     DATE(d.created_at) as doc_date
              FROM documents d
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              WHERE DATE(d.created_at) BETWEEN :first_day AND :last_day
              AND d.status != 'draft'
              AND (d.receiver_department_id = :dept_id OR d.sender_id = :user_id)
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE DATE(created_at) BETWEEN :first_day AND :last_day
                  AND status != 'draft'
                  AND (receiver_department_id = :dept_id OR sender_id = :user_id)
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_day', $first_day);
    $stmt->bindParam(':last_day', $last_day);
    $stmt->bindParam(':dept_id', $user['department_id']);
    $stmt->bindParam(':user_id', $user['id']);
} elseif ($user['level'] == 3 || $is_section_clerk) {
    // หัวหน้างาน หรือ เจ้าหน้าที่ธุรการฝ่าย/งาน (ไม่นับซ้ำ)
    $query = "SELECT d.*, dt.name as document_type_name, dt.id as type_id,
                     DATE(d.created_at) as doc_date
              FROM documents d
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              WHERE DATE(d.created_at) BETWEEN :first_day AND :last_day
              AND d.status != 'draft'
              AND (d.receiver_section_id = :section_id OR d.sender_id = :user_id)
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE DATE(created_at) BETWEEN :first_day AND :last_day
                  AND status != 'draft'
                  AND (receiver_section_id = :section_id OR sender_id = :user_id)
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_day', $first_day);
    $stmt->bindParam(':last_day', $last_day);
    $stmt->bindParam(':section_id', $user['section_id']);
    $stmt->bindParam(':user_id', $user['id']);
} else {
    // เจ้าหน้าที่ทั่วไป (ไม่นับซ้ำ)
    $query = "SELECT d.*, dt.name as document_type_name, dt.id as type_id,
                     DATE(d.created_at) as doc_date
              FROM documents d
              LEFT JOIN document_types dt ON d.document_type_id = dt.id
              WHERE DATE(d.created_at) BETWEEN :first_day AND :last_day
              AND d.status != 'draft'
              AND (d.receiver_section_id = :section_id OR d.sender_id = :user_id)
              AND d.id IN (
                  SELECT MIN(id) 
                  FROM documents 
                  WHERE DATE(created_at) BETWEEN :first_day AND :last_day
                  AND status != 'draft'
                  AND (receiver_section_id = :section_id OR sender_id = :user_id)
                  GROUP BY COALESCE(parent_document_id, id)
              )
              ORDER BY d.created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':first_day', $first_day);
    $stmt->bindParam(':last_day', $last_day);
    $stmt->bindParam(':section_id', $user['section_id']);
    $stmt->bindParam(':user_id', $user['id']);
}

$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group documents by date and type
$calendar_data = [];
foreach ($documents as $doc) {
    $date = $doc['doc_date'];
    $type_id = $doc['type_id'] ?? 0;
    $type_name = $doc['document_type_name'] ?? 'ไม่ระบุ';
    
    if (!isset($calendar_data[$date])) {
        $calendar_data[$date] = [
            'total' => 0,
            'types' => []
        ];
    }
    
    if (!isset($calendar_data[$date]['types'][$type_id])) {
        $calendar_data[$date]['types'][$type_id] = [
            'name' => $type_name,
            'count' => 0,
            'docs' => []
        ];
    }
    
    $calendar_data[$date]['total']++;
    $calendar_data[$date]['types'][$type_id]['count']++;
    $calendar_data[$date]['types'][$type_id]['docs'][] = $doc;
}

// Get document types for legend
$query = "SELECT * FROM document_types ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$document_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thai month names
$thai_months = [
    1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
    5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
    9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
];

// Calculate calendar
$first_day_of_month = date('N', strtotime($first_day)); // 1 (Monday) to 7 (Sunday)
$days_in_month = date('t', strtotime($first_day));

// Previous and next month
$prev_month = $current_month - 1;
$prev_year = $current_year;
if ($prev_month < 1) { $prev_month = 12; $prev_year--; }

$next_month = $current_month + 1;
$next_year = $current_year;
if ($next_month > 12) { $next_month = 1; $next_year++; }

include __DIR__ . '/includes/header.php';
?>

<div class="w-full px-4 py-6">
    <div class="max-w-7xl mx-auto">
        <!-- Header -->
        <div class="bg-white rounded-lg shadow-sm mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 class="text-2xl font-semibold text-gray-900">
                            <i class="fas fa-calendar-alt text-ocean-blue-600 mr-2"></i>
                            ปฏิทินเอกสาร
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">แสดงเอกสารแยกตามวันและประเภท</p>
                    </div>
                    
                    <!-- Month Navigation -->
                    <div class="flex items-center space-x-4 mt-4 md:mt-0">
                        <a href="?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" 
                           class="p-2 text-gray-600 hover:text-ocean-blue-600 hover:bg-gray-100 rounded-lg transition-colors">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                        
                        <div class="text-center">
                            <h2 class="text-xl font-semibold text-gray-900">
                                <?php echo $thai_months[$current_month]; ?> <?php echo $current_year + 543; ?>
                            </h2>
                        </div>
                        
                        <a href="?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" 
                           class="p-2 text-gray-600 hover:text-ocean-blue-600 hover:bg-gray-100 rounded-lg transition-colors">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                        
                        <a href="calendar.php" 
                           class="px-4 py-2 bg-ocean-blue-600 text-white rounded-lg hover:bg-ocean-blue-700 transition-colors text-sm">
                            <i class="fas fa-calendar-day mr-2"></i>วันนี้
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Legend -->
        <div class="bg-white rounded-lg shadow-sm mb-6 p-4">
            <h3 class="text-sm font-semibold text-gray-700 mb-3">
                <i class="fas fa-info-circle mr-2"></i>ประเภทเอกสาร
            </h3>
            <div class="flex flex-wrap gap-3">
                <?php 
                $colors = ['blue', 'green', 'yellow', 'purple', 'pink', 'indigo', 'red', 'orange'];
                foreach ($document_types as $index => $type): 
                    $color = $colors[$index % count($colors)];
                ?>
                <div class="flex items-center">
                    <span class="w-3 h-3 rounded-full bg-<?php echo $color; ?>-500 mr-2"></span>
                    <span class="text-sm text-gray-700"><?php echo htmlspecialchars($type['name']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Calendar -->
        <div class="bg-white rounded-lg shadow-sm overflow-hidden">
            <!-- Desktop Calendar -->
            <div class="hidden md:block">
                <div class="grid grid-cols-7 bg-gray-50 border-b">
                    <?php 
                    $days = ['จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์', 'อาทิตย์'];
                    foreach ($days as $day): 
                    ?>
                    <div class="px-2 py-3 text-center text-sm font-semibold text-gray-700 border-r last:border-r-0">
                        <?php echo $day; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="grid grid-cols-7">
                    <?php
                    // Empty cells before first day
                    for ($i = 1; $i < $first_day_of_month; $i++) {
                        echo '<div class="h-32 bg-gray-50 border-r border-b"></div>';
                    }
                    
                    // Days of month
                    for ($day = 1; $day <= $days_in_month; $day++) {
                        $date = "$current_year-" . str_pad($current_month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                        $is_today = ($date === date('Y-m-d'));
                        $has_docs = isset($calendar_data[$date]);
                        
                        echo '<div class="h-32 border-r border-b last:border-r-0 p-2 ' . ($is_today ? 'bg-blue-50' : 'bg-white') . ' hover:bg-gray-50 transition-colors">';
                        echo '<div class="flex justify-between items-start mb-2">';
                        echo '<span class="text-sm font-semibold ' . ($is_today ? 'text-ocean-blue-600' : 'text-gray-700') . '">' . $day . '</span>';
                        
                        if ($has_docs) {
                            echo '<span class="px-2 py-0.5 bg-ocean-blue-600 text-white text-xs rounded-full">' . $calendar_data[$date]['total'] . '</span>';
                        }
                        
                        echo '</div>';
                        
                        if ($has_docs) {
                            echo '<div class="space-y-1 overflow-y-auto max-h-20">';
                            foreach ($calendar_data[$date]['types'] as $type_id => $type_data) {
                                $color_index = array_search($type_id, array_column($document_types, 'id'));
                                if ($color_index === false) $color_index = 0;
                                $color = $colors[$color_index % count($colors)];
                                
                                echo '<button onclick="showDocuments(\'' . $date . '\', ' . $type_id . ')" ';
                                echo 'class="w-full text-left px-2 py-1 bg-' . $color . '-100 hover:bg-' . $color . '-200 rounded text-xs transition-colors">';
                                echo '<span class="font-medium text-' . $color . '-800">' . htmlspecialchars($type_data['name']) . '</span>';
                                echo '<span class="ml-1 text-' . $color . '-600">(' . $type_data['count'] . ')</span>';
                                echo '</button>';
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    
                    // Empty cells after last day
                    $remaining = 7 - (($first_day_of_month + $days_in_month - 1) % 7);
                    if ($remaining < 7) {
                        for ($i = 0; $i < $remaining; $i++) {
                            echo '<div class="h-32 bg-gray-50 border-r border-b last:border-r-0"></div>';
                        }
                    }
                    ?>
                </div>
            </div>
            
            <!-- Mobile List -->
            <div class="md:hidden divide-y">
                <?php for ($day = 1; $day <= $days_in_month; $day++): 
                    $date = "$current_year-" . str_pad($current_month, 2, '0', STR_PAD_LEFT) . "-" . str_pad($day, 2, '0', STR_PAD_LEFT);
                    $is_today = ($date === date('Y-m-d'));
                    $has_docs = isset($calendar_data[$date]);
                    
                    if (!$has_docs) continue;
                ?>
                <div class="p-4 <?php echo $is_today ? 'bg-blue-50' : ''; ?>">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-lg font-semibold <?php echo $is_today ? 'text-ocean-blue-600' : 'text-gray-900'; ?>">
                            <?php echo $day . ' ' . $thai_months[$current_month]; ?>
                        </h3>
                        <span class="px-3 py-1 bg-ocean-blue-600 text-white text-sm rounded-full">
                            <?php echo $calendar_data[$date]['total']; ?> เอกสาร
                        </span>
                    </div>
                    <div class="space-y-2">
                        <?php foreach ($calendar_data[$date]['types'] as $type_id => $type_data): 
                            $color_index = array_search($type_id, array_column($document_types, 'id'));
                            if ($color_index === false) $color_index = 0;
                            $color = $colors[$color_index % count($colors)];
                        ?>
                        <button onclick="showDocuments('<?php echo $date; ?>', <?php echo $type_id; ?>)"
                                class="w-full text-left px-4 py-3 bg-<?php echo $color; ?>-100 hover:bg-<?php echo $color; ?>-200 rounded-lg transition-colors">
                            <div class="flex items-center justify-between">
                                <span class="font-medium text-<?php echo $color; ?>-800">
                                    <?php echo htmlspecialchars($type_data['name']); ?>
                                </span>
                                <span class="text-<?php echo $color; ?>-600 font-semibold">
                                    <?php echo $type_data['count']; ?> เอกสาร
                                </span>
                            </div>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal for document list -->
<div id="documentModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
        <div class="px-6 py-4 border-b flex items-center justify-between">
            <h3 id="modalTitle" class="text-lg font-semibold text-gray-900"></h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="modalContent" class="p-6 overflow-y-auto max-h-[calc(90vh-80px)]">
            <!-- Content will be loaded here -->
        </div>
    </div>
</div>

<script>
const calendarData = <?php echo json_encode($calendar_data); ?>;
const documentTypes = <?php echo json_encode($document_types); ?>;

function showDocuments(date, typeId) {
    const modal = document.getElementById('documentModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalContent = document.getElementById('modalContent');
    
    if (!calendarData[date] || !calendarData[date].types[typeId]) {
        return;
    }
    
    const typeData = calendarData[date].types[typeId];
    const dateObj = new Date(date);
    const thaiDate = formatThaiDate(dateObj);
    
    modalTitle.textContent = `${typeData.name} - ${thaiDate} (${typeData.count} เอกสาร)`;
    
    let html = '<div class="space-y-3">';
    typeData.docs.forEach(doc => {
        html += `
            <div class="border rounded-lg p-4 hover:bg-gray-50 transition-colors">
                <div class="flex items-start justify-between">
                    <div class="flex-1">
                        <h4 class="font-semibold text-gray-900 mb-1">${escapeHtml(doc.document_number || 'ไม่มีเลขที่')}</h4>
                        <p class="text-sm text-gray-700 mb-2">${escapeHtml(doc.title)}</p>
                        <div class="flex flex-wrap gap-2 text-xs text-gray-500">
                            <span><i class="fas fa-clock mr-1"></i>${doc.created_at}</span>
                            <span><i class="fas fa-tag mr-1"></i>${escapeHtml(doc.document_type_name)}</span>
                        </div>
                    </div>
                    <a href="documents/view.php?id=${doc.id}" 
                       class="ml-4 px-4 py-2 bg-ocean-blue-600 text-white rounded-lg hover:bg-ocean-blue-700 text-sm whitespace-nowrap">
                        <i class="fas fa-eye mr-1"></i>ดู
                    </a>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    modalContent.innerHTML = html;
    modal.classList.remove('hidden');
}

function closeModal() {
    document.getElementById('documentModal').classList.add('hidden');
}

function formatThaiDate(date) {
    const thaiMonths = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
                        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    const day = date.getDate();
    const month = thaiMonths[date.getMonth()];
    const year = date.getFullYear() + 543;
    return `${day} ${month} ${year}`;
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});

// Close modal on background click
document.getElementById('documentModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});
</script>

            </main>
        </div>
    </div>
</body>
</html>
