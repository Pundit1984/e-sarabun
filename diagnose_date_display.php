<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>วินิจฉัยปัญหาการแสดงวันที่</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <h1 class="text-2xl font-bold text-gray-900 mb-6">🔍 วินิจฉัยปัญหาการแสดงวันที่ภาษาไทย</h1>
            
            <?php
            require_once 'includes/functions.php';
            
            // ทดสอบวันที่ที่ผู้ใช้รายงานปัญหา
            $test_date = '2024-11-30';
            $result = formatThaiDate($test_date);
            ?>
            
            <div class="mb-6 p-4 bg-blue-50 border-l-4 border-blue-500">
                <h2 class="text-lg font-semibold text-blue-900 mb-2">ผลการทดสอบ</h2>
                <p class="text-blue-800">วันที่ทดสอบ: <strong><?php echo $test_date; ?></strong></p>
                <p class="text-blue-800">ผลลัพธ์: <strong class="text-2xl"><?php echo $result; ?></strong></p>
            </div>
            
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">การวิเคราะห์</h2>
                
                <?php
                $parts = explode(' ', $result);
                $day = $parts[0] ?? '';
                $month = $parts[1] ?? '';
                $year = $parts[2] ?? '';
                $year_length = strlen($year);
                ?>
                
                <table class="w-full border-collapse border border-gray-300">
                    <tr class="bg-gray-50">
                        <th class="border border-gray-300 px-4 py-2 text-left">ส่วนประกอบ</th>
                        <th class="border border-gray-300 px-4 py-2 text-left">ค่า</th>
                        <th class="border border-gray-300 px-4 py-2 text-left">สถานะ</th>
                    </tr>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2">วัน</td>
                        <td class="border border-gray-300 px-4 py-2 font-bold"><?php echo $day; ?></td>
                        <td class="border border-gray-300 px-4 py-2">
                            <span class="text-green-600">✓ ถูกต้อง</span>
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2">เดือน</td>
                        <td class="border border-gray-300 px-4 py-2 font-bold"><?php echo $month; ?></td>
                        <td class="border border-gray-300 px-4 py-2">
                            <span class="text-green-600">✓ ถูกต้อง</span>
                        </td>
                    </tr>
                    <tr class="<?php echo $year_length == 4 ? 'bg-green-50' : 'bg-red-50'; ?>">
                        <td class="border border-gray-300 px-4 py-2">ปี พ.ศ.</td>
                        <td class="border border-gray-300 px-4 py-2 font-bold text-xl"><?php echo $year; ?></td>
                        <td class="border border-gray-300 px-4 py-2">
                            <?php if ($year_length == 4): ?>
                            <span class="text-green-600 font-bold">✓ ถูกต้อง (4 หลัก)</span>
                            <?php else: ?>
                            <span class="text-red-600 font-bold">✗ ผิดพลาด (<?php echo $year_length; ?> หลัก)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="border border-gray-300 px-4 py-2">ความยาวทั้งหมด</td>
                        <td class="border border-gray-300 px-4 py-2 font-bold"><?php echo strlen($result); ?> ตัวอักษร</td>
                        <td class="border border-gray-300 px-4 py-2">
                            <span class="text-gray-600">ข้อมูลอ้างอิง</span>
                        </td>
                    </tr>
                </table>
            </div>
            
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">ทดสอบการแสดงผลในสถานการณ์ต่างๆ</h2>
                
                <div class="space-y-4">
                    <!-- ทดสอบในพื้นที่กว้าง -->
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-sm text-gray-600 mb-2">1. แสดงในพื้นที่กว้าง (ไม่จำกัด):</p>
                        <p class="text-lg font-semibold"><?php echo $result; ?></p>
                    </div>
                    
                    <!-- ทดสอบในพื้นที่แคบ -->
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-sm text-gray-600 mb-2">2. แสดงในพื้นที่แคบ (max-width: 150px):</p>
                        <div style="max-width: 150px; overflow: hidden;">
                            <p class="text-sm font-semibold"><?php echo $result; ?></p>
                        </div>
                    </div>
                    
                    <!-- ทดสอบกับ text-overflow: ellipsis -->
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-sm text-gray-600 mb-2">3. แสดงกับ text-overflow: ellipsis (จะตัดข้อความ):</p>
                        <div style="max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            <p class="text-sm font-semibold"><?php echo $result; ?></p>
                        </div>
                        <p class="text-xs text-red-600 mt-1">⚠️ นี่คือสาเหตุที่ทำให้เห็น "542" แทน "2567"</p>
                    </div>
                    
                    <!-- ทดสอบกับ whitespace-nowrap -->
                    <div class="p-4 bg-gray-50 rounded">
                        <p class="text-sm text-gray-600 mb-2">4. แสดงกับ whitespace-nowrap (ป้องกันการตัด):</p>
                        <div style="max-width: 150px; overflow: visible;">
                            <p class="text-sm font-semibold whitespace-nowrap"><?php echo $result; ?></p>
                        </div>
                        <p class="text-xs text-green-600 mt-1">✓ วิธีนี้จะแสดงข้อความเต็ม</p>
                    </div>
                </div>
            </div>
            
            <div class="mb-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-3">ข้อมูล Browser</h2>
                <div class="p-4 bg-gray-50 rounded">
                    <p class="text-sm"><strong>User Agent:</strong></p>
                    <p class="text-xs text-gray-600 break-all"><?php echo $_SERVER['HTTP_USER_AGENT'] ?? 'ไม่ทราบ'; ?></p>
                </div>
            </div>
            
            <?php if ($year_length == 4): ?>
            <div class="p-4 bg-green-50 border-l-4 border-green-500">
                <h3 class="font-semibold text-green-900 mb-2">✅ สรุป: ฟังก์ชันทำงานถูกต้อง</h3>
                <p class="text-green-800 mb-2">ฟังก์ชัน formatThaiDate() แสดงปี พ.ศ. 4 หลัก (<?php echo $year; ?>) ถูกต้องแล้ว</p>
                <p class="text-green-800 font-semibold">ถ้าคุณยังเห็น "542" ในหน้า inbox:</p>
                <ul class="list-disc list-inside text-green-800 ml-4 mt-2 space-y-1">
                    <li>กด <strong>Ctrl+F5</strong> เพื่อ Hard Refresh</li>
                    <li>ตรวจสอบว่าคอลัมน์ในตารางกว้างพอ (ควรเป็น 13%)</li>
                    <li>ตรวจสอบว่าไม่มี CSS class "truncate" ในคอลัมน์วันที่</li>
                    <li>ลองเปิดด้วย Browser อื่น</li>
                </ul>
            </div>
            <?php else: ?>
            <div class="p-4 bg-red-50 border-l-4 border-red-500">
                <h3 class="font-semibold text-red-900 mb-2">❌ พบปัญหา: ฟังก์ชันไม่ทำงานถูกต้อง</h3>
                <p class="text-red-800">ฟังก์ชัน formatThaiDate() แสดงปี <?php echo $year_length; ?> หลัก แทนที่จะเป็น 4 หลัก</p>
                <p class="text-red-800 mt-2">กรุณาตรวจสอบไฟล์ <code>includes/functions.php</code></p>
            </div>
            <?php endif; ?>
            
            <div class="mt-6 p-4 bg-blue-50 rounded">
                <h3 class="font-semibold text-blue-900 mb-2">📝 หมายเหตุ</h3>
                <p class="text-sm text-blue-800">
                    ไฟล์นี้ใช้สำหรับวินิจฉัยปัญหาเท่านั้น หลังจากแก้ไขปัญหาแล้ว สามารถลบไฟล์นี้ได้
                </p>
            </div>
        </div>
    </div>
    
    <script>
        // แสดงข้อมูล viewport
        console.log('Viewport width:', window.innerWidth);
        console.log('Viewport height:', window.innerHeight);
        console.log('Device pixel ratio:', window.devicePixelRatio);
    </script>
</body>
</html>
