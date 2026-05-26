<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <title>บังคับ Refresh</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        h1 {
            color: #dc2626;
            font-size: 28px;
        }
        .btn {
            display: inline-block;
            background: #3b82f6;
            color: white;
            padding: 15px 30px;
            text-decoration: none;
            border-radius: 8px;
            margin: 10px 10px 10px 0;
            font-weight: bold;
            font-size: 16px;
        }
        .btn:hover {
            background: #2563eb;
        }
        .btn-red {
            background: #dc2626;
        }
        .btn-red:hover {
            background: #b91c1c;
        }
        .step {
            background: #f3f4f6;
            padding: 15px;
            margin: 10px 0;
            border-left: 4px solid #3b82f6;
            border-radius: 5px;
        }
        code {
            background: #1f2937;
            color: #10b981;
            padding: 2px 8px;
            border-radius: 3px;
            font-family: monospace;
        }
    </style>
</head>
<body>
    <div class="card">
        <h1>🔄 บังคับ Refresh และลบ Cache</h1>
        
        <p style="font-size: 18px; color: #dc2626; font-weight: bold;">
            ปัญหา: แสดง "30 พฤศจิกายน 542" แทนที่จะเป็น "2567"
        </p>
        
        <p style="font-size: 16px; color: #059669; font-weight: bold;">
            ✅ ฟังก์ชัน formatThaiDate() ทำงานถูกต้อง แสดง "2567" ครบ 4 หลัก
        </p>
        
        <p style="font-size: 16px; color: #dc2626;">
            ❌ แต่ Browser ยังแสดง "542" เพราะ Cache ไฟล์เก่า
        </p>
        
        <hr style="margin: 30px 0;">
        
        <h2 style="color: #1f2937;">📋 ทำตามขั้นตอนนี้ทีละขั้น</h2>
        
        <div class="step">
            <strong>ขั้นตอนที่ 1: ลบ Browser Cache</strong>
            <ol style="margin-left: 20px; margin-top: 10px;">
                <li>กด <code>Ctrl + Shift + Delete</code></li>
                <li>เลือก "All time" หรือ "ตั้งแต่เริ่มต้น"</li>
                <li>เลือก "Cached images and files"</li>
                <li>เลือก "Cookies and other site data"</li>
                <li>กด "Clear data"</li>
            </ol>
        </div>
        
        <div class="step">
            <strong>ขั้นตอนที่ 2: ปิดเบราว์เซอร์ทั้งหมด</strong>
            <p style="margin-top: 10px;">ปิดเบราว์เซอร์ทุก Tab และทุก Window</p>
        </div>
        
        <div class="step">
            <strong>ขั้นตอนที่ 3: เปิดเบราว์เซอร์ใหม่</strong>
            <p style="margin-top: 10px;">เปิดเบราว์เซอร์ใหม่แล้วคลิกปุ่มด้านล่าง</p>
        </div>
        
        <div style="margin: 30px 0;">
            <a href="documents/inbox.php?nocache=<?php echo time(); ?>" class="btn btn-red">
                📥 เปิดกล่องเอกสารเข้า (บังคับโหลดใหม่)
            </a>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <h2 style="color: #1f2937;">🧪 หรือทดสอบด้วย Incognito Mode</h2>
        
        <div class="step">
            <strong>Chrome / Edge:</strong>
            <p style="margin-top: 10px;">กด <code>Ctrl + Shift + N</code></p>
        </div>
        
        <div class="step">
            <strong>Firefox:</strong>
            <p style="margin-top: 10px;">กด <code>Ctrl + Shift + P</code></p>
        </div>
        
        <p style="margin-top: 20px;">แล้วเปิด URL นี้:</p>
        <code style="font-size: 14px; display: block; padding: 10px; background: #1f2937; color: #10b981; border-radius: 5px;">
            http://localhost/e-sarabun/documents/inbox.php
        </code>
        
        <hr style="margin: 30px 0;">
        
        <h2 style="color: #1f2937;">🔍 ตรวจสอบว่าแก้ไขแล้วหรือยัง</h2>
        
        <div style="margin: 20px 0;">
            <a href="check_actual_dates.php?nocache=<?php echo time(); ?>" class="btn">
                📊 ตรวจสอบวันที่จริงในฐานข้อมูล
            </a>
            
            <a href="test_date_display_real.php?nocache=<?php echo time(); ?>" class="btn">
                🧪 ทดสอบการแสดงผล
            </a>
        </div>
        
        <hr style="margin: 30px 0;">
        
        <h2 style="color: #1f2937;">💡 ถ้ายังไม่ได้</h2>
        
        <div class="step">
            <strong>ลองเปิดด้วย Browser อื่น:</strong>
            <ul style="margin-left: 20px; margin-top: 10px;">
                <li>ถ้าใช้ Chrome → ลอง Firefox</li>
                <li>ถ้าใช้ Firefox → ลอง Edge</li>
                <li>ถ้าใช้ Edge → ลอง Chrome</li>
            </ul>
        </div>
        
        <div class="step">
            <strong>ตรวจสอบ HTML Source:</strong>
            <ol style="margin-left: 20px; margin-top: 10px;">
                <li>เปิดหน้า inbox</li>
                <li>กด <code>Ctrl + U</code> (View Page Source)</li>
                <li>กด <code>Ctrl + F</code> แล้วค้นหา "พฤศจิกายน"</li>
                <li>ดูว่าใน HTML แสดง "2567" หรือ "542"</li>
            </ol>
            <p style="margin-top: 10px; color: #059669;">
                ✅ ถ้าแสดง "2567" = ปัญหาอยู่ที่ CSS หรือ JavaScript
            </p>
            <p style="color: #dc2626;">
                ❌ ถ้าแสดง "542" = ปัญหาอยู่ที่ PHP หรือฐานข้อมูล
            </p>
        </div>
    </div>
    
    <script>
        // Disable cache
        window.onload = function() {
            console.log('=== Force Refresh Page ===');
            console.log('Timestamp:', <?php echo time(); ?>);
            console.log('');
            console.log('📝 ถ้ายังแสดง "542":');
            console.log('1. ลบ Cache (Ctrl+Shift+Delete)');
            console.log('2. ปิดเบราว์เซอร์ทั้งหมด');
            console.log('3. เปิดใหม่');
            console.log('4. ลองเปิดด้วย Incognito Mode');
            console.log('5. ลองเปิดด้วย Browser อื่น');
        };
    </script>
</body>
</html>
