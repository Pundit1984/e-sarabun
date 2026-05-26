-- เพิ่มคอลัมน์ auto_logout_time ในตาราง users
ALTER TABLE users 
ADD COLUMN auto_logout_time INT DEFAULT 60 COMMENT 'เวลาออกจากระบบอัตโนมัติ (นาที), 0 = ปิดการใช้งาน';

-- อัพเดทค่าเริ่มต้นให้ผู้ใช้ที่มีอยู่แล้ว
UPDATE users SET auto_logout_time = 60 WHERE auto_logout_time IS NULL;
