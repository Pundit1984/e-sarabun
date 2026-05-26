<?php
require_once __DIR__ . '/includes/auth.php';

// ถ้าล็อกอินแล้วให้ไปหน้า dashboard
if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit();
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (login($username, $password)) {
        header('Location: dashboard.php');
        exit();
    } else {
        $error_message = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - E-Sarabun</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'dodger-blue': {
                            50: '#eef8ff',
                            100: '#d9edff',
                            200: '#bce1ff',
                            300: '#8ecfff',
                            400: '#59b4ff',
                            500: '#1e90ff', // Main DodgerBlue
                            600: '#0070e0',
                            700: '#0058b3',
                            800: '#004c99',
                            900: '#003e7a',
                        },
                        'ocean-blue': { // Keeping for compatibility if needed, but mapped slightly to blue-ish
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#1e90ff',
                            600: '#0284c7',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Sarabun', sans-serif;
        }
        .bg-dodger-gradient {
            background: linear-gradient(135deg, #1e90ff 0%, #004c99 100%);
        }
        .logo-container {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            overflow: hidden;
            background: white; /* Ensure transparency shows white if needed, or remove for transparent */
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2);
            border: 4px solid rgba(255, 255, 255, 0.3);
        }
        .logo-img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* This creates the crop effect if image is not square */
            object-position: center;
        }
    </style>
</head>
<body class="bg-dodger-gradient min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8 relative overflow-hidden">
    
    <!-- Background decorations -->
    <div class="absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none">
        <div class="absolute -top-24 -left-24 w-96 h-96 bg-white opacity-5 rounded-full blur-3xl"></div>
        <div class="absolute bottom-0 right-0 w-full h-1/2 bg-gradient-to-t from-black/20 to-transparent"></div>
    </div>

    <div class="max-w-md w-full space-y-8 relative z-10">
        <div class="flex flex-col items-center">
            <div class="logo-container mb-6">
                <!-- Using assets/images/logo_new.jpg as confirmed from file system -->
                <img src="assets/images/logo_new.png" alt="Logo" class="logo-img transform scale-110" 
                     onerror="this.src='assets/images/11.png'; this.classList.remove('scale-110');"> 
            </div>
            
            <h1 class="text-4xl font-bold text-white tracking-wide text-center drop-shadow-md">
                E-Sarabun
            </h1>
            <h2 class="mt-2 text-center text-xl font-medium text-blue-100">
                ระบบจัดการเอกสารราชการออนไลน์
            </h2>
            <p class="mt-1 text-center text-sm text-blue-200 opacity-90">
                กองการประปา เทศบาลนครภูเก็ต
            </p>
        </div>
        
        <form class="mt-8 space-y-6" method="POST">
            <div class="bg-white/95 backdrop-blur-sm rounded-2xl shadow-2xl px-8 py-12 border border-white/20">
                <div class="space-y-5">
                    <?php if ($error_message): ?>
                    <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-r-md animate-pulse">
                        <div class="flex">
                            <i class="fas fa-exclamation-circle mr-3 mt-0.5 text-lg"></i>
                            <span class="font-medium"><?php echo htmlspecialchars($error_message); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <div>
                        <label for="username" class="block text-sm font-semibold text-gray-700 mb-2">
                            ชื่อผู้ใช้
                        </label>
                        <div class="relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-user text-dodger-blue-400"></i>
                            </div>
                            <input id="username" name="username" type="text" required 
                                   class="focus:ring-dodger-blue-500 focus:border-dodger-blue-500 block w-full pl-10 sm:text-sm border-gray-300 rounded-xl py-3 transition-colors duration-200 bg-gray-50 focus:bg-white"
                                   placeholder="Username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div>
                        <label for="password" class="block text-sm font-semibold text-gray-700 mb-2">
                            รหัสผ่าน
                        </label>
                        <div class="relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-lock text-dodger-blue-400"></i>
                            </div>
                            <input id="password" name="password" type="password" required 
                                   class="focus:ring-dodger-blue-500 focus:border-dodger-blue-500 block w-full pl-10 pr-10 sm:text-sm border-gray-300 rounded-xl py-3 transition-colors duration-200 bg-gray-50 focus:bg-white"
                                   placeholder="Password">
                            <button type="button" class="absolute inset-y-0 right-0 pr-3 flex items-center" onclick="togglePassword()">
                                <i id="password-icon" class="fas fa-eye text-gray-400 hover:text-dodger-blue-500 transition-colors"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-8">
                    <button type="submit" 
                            class="group relative w-full flex justify-center py-3.5 px-4 border border-transparent text-base font-medium rounded-xl text-white bg-gradient-to-r from-dodger-blue-500 to-dodger-blue-600 hover:from-dodger-blue-600 hover:to-dodger-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-dodger-blue-500 shadow-lg transform transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl">
                        <span class="absolute left-0 inset-y-0 flex items-center pl-3">
                            <i class="fas fa-sign-in-alt text-dodger-blue-200 group-hover:text-white transition-colors"></i>
                        </span>
                        เข้าสู่ระบบ
                    </button>
                </div>
            </div>
        </form>
        
        <div class="text-center">
            <p class="text-xs text-blue-200/80 font-light">
                © 2026 กองการประปา เทศบาลนครภูเก็ต<br>ระบบสารบรรณอิเล็กทรอนิกส์<br>
                ออกแบบและจัดทำโดย นายบัณฑิต ปานแก้ว นักวิชาการคอมพิวเตอร์ชำนาญการ
            </p>
        </div>
    </div>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('password-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.classList.remove('fa-eye');
                passwordIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                passwordIcon.classList.remove('fa-eye-slash');
                passwordIcon.classList.add('fa-eye');
            }
        }

        // Auto focus on username field
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('username').focus();
        });
    </script>
</body>
</html>