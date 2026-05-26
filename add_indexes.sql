-- เพิ่ม Index เพื่อเพิ่มความเร็วในการค้นหาและลดการล็อคตาราง
USE e_saraban;

-- Index สำหรับการนับจำนวนเอกสารแยกตามประเภทและวันเวลา
CREATE INDEX idx_documents_type_created ON documents(document_type_id, created_at);

-- Index สำหรับการนับจำนวนเอกสารในแต่ละเดือน/ปี
CREATE INDEX idx_documents_created_at ON documents(created_at);

-- Index สำหรับการติดตามเอกสาร
CREATE INDEX idx_tracking_document_id ON document_tracking(document_id);

-- Index สำหรับการแจ้งเตือน
CREATE INDEX idx_notifications_user_read ON notifications(user_id, is_read);
