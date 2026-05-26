-- แก้ไขปัญหา Foreign Key Constraints ในตาราง users

-- 1. ตรวจสอบข้อมูลที่มีปัญหา
SELECT 'Users with invalid section_id' as issue, COUNT(*) as count
FROM users u 
LEFT JOIN sections s ON u.section_id = s.id 
WHERE u.section_id IS NOT NULL AND s.id IS NULL

UNION ALL

SELECT 'Users with invalid department_id' as issue, COUNT(*) as count
FROM users u 
LEFT JOIN departments d ON u.department_id = d.id 
WHERE u.department_id IS NOT NULL AND d.id IS NULL

UNION ALL

SELECT 'Users with invalid position_id' as issue, COUNT(*) as count
FROM users u 
LEFT JOIN positions p ON u.position_id = p.id 
WHERE u.position_id IS NOT NULL AND p.id IS NULL;

-- 2. แก้ไขข้อมูลที่มีปัญหา - เซ็ต section_id เป็น NULL ถ้าไม่มีใน sections table
UPDATE users u 
LEFT JOIN sections s ON u.section_id = s.id 
SET u.section_id = NULL 
WHERE u.section_id IS NOT NULL AND s.id IS NULL;

-- 3. แก้ไขข้อมูลที่มีปัญหา - เซ็ต department_id เป็น NULL ถ้าไม่มีใน departments table
UPDATE users u 
LEFT JOIN departments d ON u.department_id = d.id 
SET u.department_id = NULL 
WHERE u.department_id IS NOT NULL AND d.id IS NULL;

-- 4. แก้ไขข้อมูลที่มีปัญหา - เซ็ต position_id เป็น NULL ถ้าไม่มีใน positions table
UPDATE users u 
LEFT JOIN positions p ON u.position_id = p.id 
SET u.position_id = NULL 
WHERE u.position_id IS NOT NULL AND p.id IS NULL;

-- 5. เพิ่มข้อมูลพื้นฐานถ้ายังไม่มี

-- เพิ่ม departments พื้นฐาน
INSERT IGNORE INTO departments (id, name, description) VALUES
(1, 'ฝ่ายบริหารทั่วไป', 'ฝ่ายบริหารทั่วไป'),
(2, 'ฝ่ายผลิตและจำหน่าย', 'ฝ่ายผลิตและจำหน่าย'),
(3, 'ฝ่ายวิศวกรรม', 'ฝ่ายวิศวกรรม'),
(4, 'ฝ่ายการเงินและบัญชี', 'ฝ่ายการเงินและบัญชี');

-- เพิ่ม positions พื้นฐาน
INSERT IGNORE INTO positions (id, name, level) VALUES
(1, 'ผู้อำนวยการ', 1),
(2, 'หัวหน้าฝ่าย', 2),
(3, 'หัวหน้างาน', 3),
(4, 'เจ้าหน้าที่', 4);

-- เพิ่ม sections พื้นฐาน
INSERT IGNORE INTO sections (id, name, department_id, description) VALUES
(1, 'งานสารบัญ', 1, 'งานสารบัญและธุรการ'),
(2, 'งานบุคคล', 1, 'งานบุคคล'),
(3, 'งานผลิต', 2, 'งานผลิตน้ำ'),
(4, 'งานจำหน่าย', 2, 'งานจำหน่ายน้ำ'),
(5, 'งานวิศวกรรม', 3, 'งานวิศวกรรม'),
(6, 'งานบัญชี', 4, 'งานบัญชี');

-- 6. ตรวจสอบผลลัพธ์หลังแก้ไข
SELECT 'Fixed - Users with invalid section_id' as result, COUNT(*) as count
FROM users u 
LEFT JOIN sections s ON u.section_id = s.id 
WHERE u.section_id IS NOT NULL AND s.id IS NULL

UNION ALL

SELECT 'Fixed - Users with invalid department_id' as result, COUNT(*) as count
FROM users u 
LEFT JOIN departments d ON u.department_id = d.id 
WHERE u.department_id IS NOT NULL AND d.id IS NULL

UNION ALL

SELECT 'Fixed - Users with invalid position_id' as result, COUNT(*) as count
FROM users u 
LEFT JOIN positions p ON u.position_id = p.id 
WHERE u.position_id IS NOT NULL AND p.id IS NULL;