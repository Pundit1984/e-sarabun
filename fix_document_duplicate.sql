-- แก้ไขตาราง documents เพื่อรองรับการส่งเอกสารไปยังหลายหน่วยงาน
-- เปลี่ยน document_number จาก UNIQUE NOT NULL เป็น UNIQUE NULL
-- เพื่อให้เอกสารสำเนาไม่จำเป็นต้องมีเลขที่เอกสาร (หลีกเลี่ยง duplicate key error)

-- เพิ่มคอลัมน์ parent_document_id เพื่ออ้างอิงไปยังเอกสารต้นฉบับ
ALTER TABLE documents 
ADD COLUMN parent_document_id INT NULL,
ADD FOREIGN KEY (parent_document_id) REFERENCES documents(id) ON DELETE CASCADE;

-- แก้ไข document_number ให้สามารถเป็น NULL ได้
ALTER TABLE documents 
MODIFY COLUMN document_number VARCHAR(100) NULL;

-- ลบ UNIQUE constraint เดิมของ document_number
ALTER TABLE documents 
DROP INDEX document_number;

-- เพิ่ม UNIQUE constraint ใหม่ที่อนุญาตให้เป็น NULL ได้
-- (MySQL อนุญาตให้มีหลาย NULL values ในคอลัมน์ที่เป็น UNIQUE)
ALTER TABLE documents 
ADD UNIQUE INDEX idx_document_number (document_number);
