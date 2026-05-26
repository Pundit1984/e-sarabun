-- อัพเดทโครงสร้างตาราง users เพื่อเพิ่มฟิลด์บทบาทใหม่
-- เปลี่ยน role เดิมเป็น level และเพิ่ม user_role ใหม่

USE e_saraban;

-- เพิ่มคอลัมน์ user_role ใหม่
ALTER TABLE users ADD COLUMN user_role ENUM(
    'ผู้บริหารสูงสุด',
    'หัวหน้าระดับฝ่าย', 
    'หัวหน้าระดับงาน',
    'เจ้าหน้าที่ธุรการหลัก',
    'เจ้าหน้าที่ธุรการฝ่าย/งาน',
    'เจ้าหน้าที่ทั่วไป'
) DEFAULT 'เจ้าหน้าที่ทั่วไป' AFTER role;

-- อัพเดทข้อมูลเดิมให้มีค่า user_role ตามตำแหน่งและ role เดิม
UPDATE users SET user_role = CASE 
    WHEN role = 'admin' THEN 'ผู้บริหารสูงสุด'
    WHEN position_id IN (SELECT id FROM positions WHERE level = 1) THEN 'ผู้บริหารสูงสุด'
    WHEN position_id IN (SELECT id FROM positions WHERE level = 2) THEN 'หัวหน้าระดับฝ่าย'
    WHEN position_id IN (SELECT id FROM positions WHERE level = 3) THEN 'หัวหน้าระดับงาน'
    WHEN position_id IN (SELECT id FROM positions WHERE name LIKE '%สารบัญหลัก%') THEN 'เจ้าหน้าที่ธุรการหลัก'
    WHEN position_id IN (SELECT id FROM positions WHERE level = 4) THEN 'เจ้าหน้าที่ธุรการฝ่าย/งาน'
    ELSE 'เจ้าหน้าที่ทั่วไป'
END;

-- เพิ่ม comment เพื่ออธิบายการใช้งาน
ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'user') DEFAULT 'user' COMMENT 'ระดับสิทธิ์ระบบ: admin=ผู้ดูแลระบบ, user=ผู้ใช้ทั่วไป';
ALTER TABLE users MODIFY COLUMN user_role ENUM(
    'ผู้บริหารสูงสุด',
    'หัวหน้าระดับฝ่าย', 
    'หัวหน้าระดับงาน',
    'เจ้าหน้าที่ธุรการหลัก',
    'เจ้าหน้าที่ธุรการฝ่าย/งาน',
    'เจ้าหน้าที่ทั่วไป'
) DEFAULT 'เจ้าหน้าที่ทั่วไป' COMMENT 'บทบาทการทำงาน';