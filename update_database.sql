-- อัปเดตฐานข้อมูลเพื่อเพิ่มฟิลด์ข้อมูลทะเบียนเอกสาร
USE e_saraban;

-- เพิ่มฟิลด์ใหม่ในตารางเอกสาร
ALTER TABLE documents 
ADD COLUMN registration_number VARCHAR(100) COMMENT 'เลขทะเบียน' AFTER receiver_section_id,
ADD COLUMN document_reference VARCHAR(100) COMMENT 'ที่' AFTER registration_number,
ADD COLUMN document_date DATE COMMENT 'ลงวันที่' AFTER document_reference;

-- อัปเดตข้อมูลเอกสารที่มีอยู่แล้ว (ถ้ามี)
UPDATE documents SET document_date = DATE(created_at) WHERE document_date IS NULL;