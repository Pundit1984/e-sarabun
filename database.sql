-- สร้างฐานข้อมูล E-Saraban
CREATE DATABASE IF NOT EXISTS e_saraban CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE e_saraban;

-- ตารางฝ่าย
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางงาน
CREATE TABLE sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- ตารางตำแหน่ง
CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    level INT NOT NULL, -- 1=ผู้อำนวยการ, 2=หัวหน้าฝ่าย, 3=หัวหน้างาน, 4=เจ้าหน้าที่
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางผู้ใช้
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user' COMMENT 'ระดับสิทธิ์ระบบ: admin=ผู้ดูแลระบบ, user=ผู้ใช้ทั่วไป',
    user_role ENUM(
        'ผู้บริหารสูงสุด',
        'หัวหน้าระดับฝ่าย', 
        'หัวหน้าระดับงาน',
        'เจ้าหน้าที่ธุรการหลัก',
        'เจ้าหน้าที่ธุรการฝ่าย/งาน',
        'เจ้าหน้าที่ทั่วไป'
    ) DEFAULT 'เจ้าหน้าที่ทั่วไป' COMMENT 'บทบาทการทำงาน',
    position_id INT,
    department_id INT,
    section_id INT,
    telegram_chat_id VARCHAR(50),
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (position_id) REFERENCES positions(id),
    FOREIGN KEY (department_id) REFERENCES departments(id),
    FOREIGN KEY (section_id) REFERENCES sections(id)
);

-- ตารางประเภทเอกสาร
CREATE TABLE document_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ตารางเอกสาร
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_number VARCHAR(100) UNIQUE NOT NULL,
    title VARCHAR(500) NOT NULL,
    document_type_id INT,
    sender_id INT,
    receiver_department_id INT,
    receiver_section_id INT,
    registration_number VARCHAR(100), -- เลขทะเบียน
    document_reference VARCHAR(100), -- ที่
    document_date DATE, -- ลงวันที่
    file_path VARCHAR(500),
    file_name VARCHAR(255),
    file_size INT,
    priority ENUM('normal', 'urgent', 'very_urgent') DEFAULT 'normal',
    status ENUM('draft', 'sent', 'received', 'processed', 'archived') DEFAULT 'draft',
    sent_date DATETIME,
    received_date DATETIME,
    due_date DATE,
    notes TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    FOREIGN KEY (sender_id) REFERENCES users(id),
    FOREIGN KEY (receiver_department_id) REFERENCES departments(id),
    FOREIGN KEY (receiver_section_id) REFERENCES sections(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- ตารางการติดตามเอกสาร
CREATE TABLE document_tracking (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ตารางการแจ้งเตือน
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    document_id INT,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
);

-- ข้อมูลเริ่มต้น
INSERT INTO departments (name, description) VALUES
('ฝ่ายบริหาร', 'ฝ่ายบริหารงานทั่วไป'),
('ฝ่ายผลิตและจำหน่ายน้ำ', 'ฝ่ายผลิตและจำหน่ายน้ำประปา');

INSERT INTO sections (department_id, name, description) VALUES
(1, 'งานทั่วไป', 'งานทั่วไป'),
(1, 'งานธุรการ', 'งานธุรการ'),
(1, 'งานระบบคอมพิวเตอร์', 'งานระบบคอมพิวเตอร์'),
(2, 'งานจำหน่ายและบริการ', 'งานจำหน่ายและบริการ'),
(2, 'งานผลิต', 'งานผลิต'),
(2, 'งานมาตรวัดน้ำ', 'งานมาตรวัดน้ำ');

INSERT INTO positions (name, level) VALUES
('ผู้อำนวยการกองการประปา', 1),
('หัวหน้าฝ่ายบริหาร', 2),
('หัวหน้าฝ่ายผลิตและจำหน่ายน้ำ', 2),
('หัวหน้างานทั่วไป', 3),
('หัวหน้างานธุรการ', 3),
('หัวหน้างานระบบคอมพิวเตอร์', 3),
('หัวหน้างานจำหน่ายและบริการ', 3),
('หัวหน้างานผลิต', 3),
('หัวหน้างานมาตรวัดน้ำ', 3),
('เจ้าหน้าที่งานสารบัญหลัก', 4),
('เจ้าหน้าที่', 4);

INSERT INTO document_types (name, description) VALUES
('หนังสือภายนอก', 'ติดต่อระหว่างส่วนราชการหรือบุคคลภายนอก ใช้กระดาษตราครุฑ'),
('หนังสือภายใน', 'ติดต่อภายในกระทรวง/กรมเดียวกัน ใช้กระดาษบันทึกข้อความ'),
('หนังสือประทับตรา', 'ใช้ประทับตราแทนการลงชื่อโดยหัวหน้าส่วนราชการ'),
('หนังสือสั่งการ', 'คำสั่ง, ระเบียบ, ข้อบังคับ'),
('หนังสือประชาสัมพันธ์', 'ประกาศ, แถลงการณ์, ข่าว หนังสือเวียน'),
('หนังสือที่เจ้าหน้าที่ทำขึ้น/รับไว้', 'รายงานการประชุม, บันทึกข้อความ, หนังสือรับรอง'),
('หนังสืออื่นๆ', 'เอกสารอื่นๆ ที่ไม่อยู่ในประเภทข้างต้น');

-- สร้างผู้ใช้ admin เริ่มต้น (password: admin123)
-- รหัสผ่านจะถูกสร้างใหม่ด้วยไฟล์ create_admin.php