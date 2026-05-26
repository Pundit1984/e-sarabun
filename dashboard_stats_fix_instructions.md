# คำแนะนำแก้ไขสถิติใน Dashboard

## ปัญหา
จำนวนเอกสารที่แสดงในหน้า Dashboard ไม่ตรงกับจำนวนที่แสดงในกล่องเอกสารเข้า เพราะยังนับเอกสารซ้ำ

## วิธีแก้ไข

### ขั้นตอนที่ 1: สำรองไฟล์เดิม
```bash
copy dashboard.php dashboard_backup.php
```

### ขั้นตอนที่ 2: แก้ไขไฟล์ dashboard.php

เปิดไฟล์ `dashboard.php` และหาบรรทัดที่ 31-73 (ส่วนสถิติเอกสาร)

**แทนที่โค้ดเดิม:**
```php
// สถิติเอกสาร
$stats = [];

// เอกสารทั้งหมดที่ผู้ใช้เข้าถึงได้
$query = "SELECT COUNT(*) as total FROM documents d WHERE ";
$params = [];

// ตรวจสอบบทบาทพิเศษสำหรับธุรการ
$is_main_clerk = ($user['position_name'] ?? '') === 'เจ้าหน้าที่งานสารบัญหลัก';
$is_section_clerk = (($user['user_role'] ?? '') === 'เจ้าหน้าที่ธุรการฝ่าย/งาน');

if ((isset($user['level']) && $user['level'] == 1) || $is_main_clerk) {
    $query .= "1=1"; // ผู้อำนวยการ หรือเจ้าหน้าที่ธุรการหลัก เห็นทั้งหมด
} elseif (isset($user['level']) && $user['level'] == 2) {
    $query .= "(d.receiver_department_id = :dept_id OR d.sender_id = :user_id)";
    $params[':dept_id'] = $user['department_id'];
    $params[':user_id'] = $user['id'];
} elseif ((isset($user['level']) && $user['level'] == 3) || $is_section_clerk) {
    // หัวหน้างาน หรือ เจ้าหน้าที่ธุรการฝ่าย/งาน เห็นเอกสารของงาน/ฝ่ายตัวเอง
    $query .= "(d.receiver_section_id = :section_id OR d.sender_id = :user_id)";
    $params[':section_id'] = $user['section_id'];
    $params[':user_id'] = $user['id'];
} else {
    $query .= "(d.sender_id = :user_id OR d.receiver_section_id = :section_id)";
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

// เอกสารใหม่วันนี้
$query_today = $query . " AND DATE(d.created_at) = CURDATE()";
$stmt = $db->prepare($query_today);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['today_documents'] = $result ? $result['total'] : 0;

// เอกสารรอดำเนินการ
$query_pending = $query . " AND d.status IN ('sent', 'received')";
$stmt = $db->prepare($query_pending);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);
$stats['pending_documents'] = $result ? $result['total'] : 0;
```

**ด้วยโค้ดใหม่:**
```php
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
```

## สิ่งที่เปลี่ยนแปลง

### สำหรับผู้อำนวยการและเจ้าหน้าที่ธุรการหลัก:
- เปลี่ยนจาก `COUNT(*)` เป็น `COUNT(DISTINCT COALESCE(d.parent_document_id, d.id))`
- จะนับเฉพาะเอกสารที่ไม่ซ้ำกัน (ใช้ parent_document_id เป็นตัวจัดกลุ่ม)

### สำหรับหัวหน้าฝ่าย:
- เปลี่ยนจาก `COUNT(*)` เป็น `COUNT(DISTINCT COALESCE(d.parent_document_id, d.id))`
- จะนับเฉพาะเอกสารของฝ่ายตัวเองที่ไม่ซ้ำกัน

### สำหรับหัวหน้างานและเจ้าหน้าที่:
- ไม่เปลี่ยนแปลง (ใช้ `COUNT(*)` ตามเดิม)
- เพราะไม่มีปัญหาเอกสารซ้ำในระดับนี้

## ผลลัพธ์

หลังจากแก้ไข:
- จำนวนเอกสารใน Dashboard จะตรงกับจำนวนในกล่องเอกสารเข้า
- ผู้อำนวยการจะเห็นจำนวนเอกสารที่ถูกต้อง (ไม่ซ้ำ)
- หัวหน้าฝ่ายจะเห็นจำนวนเอกสารที่ถูกต้อง (ไม่ซ้ำ)
- เจ้าหน้าที่ธุรการหลักจะเห็นจำนวนเอกสารที่ถูกต้อง (ไม่ซ้ำ)

## หมายเหตุ

- ไฟล์สำรองอยู่ที่ `dashboard_backup.php`
- หากมีปัญหา สามารถคืนค่าได้โดย: `copy dashboard_backup.php dashboard.php`
- ควรทดสอบด้วย user ที่มีตำแหน่งต่างๆ เพื่อยืนยันว่าจำนวนถูกต้อง