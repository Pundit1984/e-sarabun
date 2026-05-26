-- แก้ไขปัญหา duplicate document_number และเพิ่ม unique constraint

-- 1. ลบข้อมูลที่ซ้ำกัน (เก็บเฉพาะรายการแรก)
DELETE d1 FROM documents d1
INNER JOIN documents d2 
WHERE d1.id > d2.id 
AND d1.document_number = d2.document_number;

-- 2. เพิ่ม unique index สำหรับ document_number
ALTER TABLE documents 
ADD UNIQUE INDEX idx_document_number_unique (document_number);

-- 3. เพิ่ม index สำหรับการค้นหาที่เร็วขึ้น
ALTER TABLE documents 
ADD INDEX idx_document_type_created (document_type_id, created_at);

-- 4. ตรวจสอบข้อมูลที่ซ้ำกันที่เหลืออยู่
SELECT document_number, COUNT(*) as count 
FROM documents 
GROUP BY document_number 
HAVING count > 1;