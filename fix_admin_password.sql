-- แก้ไขรหัสผ่าน admin
-- รหัสผ่าน: admin123

-- ลบผู้ใช้ admin เก่า
DELETE FROM users WHERE username = 'admin';

-- สร้างผู้ใช้ admin ใหม่ด้วยรหัสผ่านที่ถูกต้อง
INSERT INTO users (username, password, email, first_name, last_name, role, position_id, department_id, is_active) 
VALUES ('admin', '$2y$10$7rLSvRVyTQORapkDOqmkhetjh6H9lJHBxgRNZL.jF8OUF5/DYeGC2', 'admin@phuket.go.th', 'ผู้ดูแล', 'ระบบ', 'admin', 1, 1, 1);

-- ตรวจสอบผู้ใช้ที่สร้าง
SELECT id, username, first_name, last_name, role FROM users WHERE username = 'admin';