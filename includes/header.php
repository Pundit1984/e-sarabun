<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>ระบบจัดการเอกสารราชการออนไลน์ กองการประปา</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Flatpickr Datepicker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>
    <style>
        .flatpickr-calendar {
            font-family: 'Sarabun', sans-serif;
            border-radius: 12px;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
            border: none;
        }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange, .flatpickr-day.selected.inRange, .flatpickr-day.startRange.inRange, .flatpickr-day.endRange.inRange, .flatpickr-day.selected:focus, .flatpickr-day.startRange:focus, .flatpickr-day.endRange:focus, .flatpickr-day.selected:hover, .flatpickr-day.startRange:hover, .flatpickr-day.endRange:hover, .flatpickr-day.selected.prevMonthDay, .flatpickr-day.startRange.prevMonthDay, .flatpickr-day.endRange.prevMonthDay, .flatpickr-day.selected.nextMonthDay, .flatpickr-day.startRange.nextMonthDay, .flatpickr-day.endRange.nextMonthDay {
            background: #3b82f6;
            border-color: #3b82f6;
        }
        .flatpickr-months .flatpickr-month {
            background: #3b82f6;
            color: #fff;
            fill: #fff;
            border-top-left-radius: 12px;
            border-top-right-radius: 12px;
            padding-top: 10px;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            font-weight: 500;
        }
        .flatpickr-current-month input.cur-year {
            font-weight: 500;
        }
        .flatpickr-weekdays {
            background: #3b82f6;
            padding-bottom: 5px;
        }
        .flatpickr-weekday {
            color: #fff;
        }
        span.flatpickr-weekday {
            font-weight: 400;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months .flatpickr-monthDropdown-month {
            background-color: #3b82f6;
            color: white;
        }
        /* Hide original arrow icons and use white ones if needed, but default SVGs fill with currentColor which is white now */
        
        /* Fix for Thai Date Header Layout */
        .flatpickr-current-month {
            display: flex !important;
            align-items: center;
            justify-content: center;
            padding-top: 15px !important; /* Center vertically better */
            width: 80% !important; /* More space */
            left: 10% !important;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            appearance: none;
            -webkit-appearance: none;
            border: none;
            background: transparent;
            font-size: 1.1em;
            padding-right: 10px; /* Space between month and year */
            font-weight: 600 !important;
            margin: 0 !important;
        }
        .flatpickr-current-month input.cur-year {
            font-size: 1.1em;
            font-weight: 600 !important;
        }
        .flatpickr-current-month .numInputWrapper {
            width: 7ch !important; /* Ensure enough width for 4 digits */
        }
        .flatpickr-month {
            height: 50px !important; /* Taller header */
        }
        .flatpickr-prev-month, .flatpickr-next-month {
            padding-top: 15px !important; /* Align arrows */
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Function to add 543 to the year in the calendar header and input
            const setupThaiDatepicker = () => {
                flatpickr(".datepicker", {
                    locale: "th",
                    dateFormat: "Y-m-d", // Value sent to server (AD)
                    altInput: true,
                    altFormat: "j F Y", // Format displayed to user
                    // defaultDate removed to allow empty inputs
                    
                    onReady: function(selectedDates, dateStr, instance) {
                        adjustYearToBE(instance);
                    },
                    onMonthChange: function(selectedDates, dateStr, instance) {
                        adjustYearToBE(instance);
                    },
                    onYearChange: function(selectedDates, dateStr, instance) {
                        adjustYearToBE(instance);
                    },
                    onValueUpdate: function(selectedDates, dateStr, instance) {
                        adjustYearToBE(instance);
                        if(instance.altInput) {
                            // Manual update for Alt Input to show BE Year
                            const date = selectedDates[0];
                            if(date) {
                                const day = date.getDate();
                                const month = flatpickr.l10ns.th.months.longhand[date.getMonth()];
                                const yearBE = date.getFullYear() + 543;
                                instance.altInput.value = `${day} ${month} ${yearBE}`;
                            }
                        }
                    },
                    onOpen: function(selectedDates, dateStr, instance) {
                        adjustYearToBE(instance);
                    }
                });
            };

            const adjustYearToBE = (instance) => {
                if (!instance.currentYearElement) return;
                
                // Add 543 to the year displayed in the calendar header
                const currentYear = instance.currentYear;
                const beYear = currentYear + 543;
                instance.currentYearElement.value = beYear;
                
                // If there's a static year display (depends on flatpickr version/theme)
                // We mainly rely on currentYearElement which is the input
            };

            setupThaiDatepicker();
        });
    </script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'ocean-blue': {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        'sidebar-dark': '#2d3748',
                        'sidebar-darker': '#1a202c',
                        'primary': '#3b82f6',
                        'stat-blue': '#33b0e0',
                        'stat-purple': '#9261c1',
                        'stat-green': '#50b57e',
                        'stat-indigo': '#5d78ff'
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap');
        body {
            font-family: 'Sarabun', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-size: 16px;
        }
        .sidebar-transition {
            transition: transform 0.3s ease-in-out;
        }
        .gradient-blue {
            background: linear-gradient(135deg, #33b0e0 0%, #298bb3 100%);
        }
        .gradient-purple {
            background: linear-gradient(135deg, #9261c1 0%, #754e9a 100%);
        }
        .gradient-green {
            background: linear-gradient(135deg, #50b57e 0%, #3e8c62 100%);
        }
        .gradient-indigo {
            background: linear-gradient(135deg, #5d78ff 0%, #4a60cc 100%);
        }
        .chart-container {
            position: relative;
            height: 300px;
        }
        .glass-effect {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <div id="sidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-72 bg-sidebar-dark shadow-2xl transform -translate-x-full lg:translate-x-0 sidebar-transition flex flex-col h-full overflow-y-auto border-r border-white/10">
            <!-- Sidebar Brand -->
            <div class="h-24 flex items-center px-6 bg-sidebar-darker border-b border-white/10 sticky top-0 z-10">
                <div class="flex items-center space-x-3 w-full">
                    <img src="<?php echo url('assets/images/logo_phuket.jpg'); ?>" alt="Logo" class="w-12 h-12 object-contain bg-white rounded-full p-0.5 shadow-lg">
                    <div class="flex flex-col overflow-hidden">
                        <span class="text-white font-bold text-lg tracking-wide whitespace-nowrap">E-SARABUN</span>
                        <span class="text-blue-200 text-xs font-medium whitespace-nowrap">กองการประปา เทศบาลนครภูเก็ต</span>
                    </div>
                </div>
                <button id="sidebar-close" class="ml-auto text-white hover:text-white lg:hidden">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <!-- User Profile in Sidebar -->
            <div class="p-6 border-b border-sidebar-darker bg-white/5">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-white/20 rounded-full flex items-center justify-center text-white font-bold border border-white/30 text-lg">
                        <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
                    </div>
                    <div class="ml-4">
                        <p class="text-white font-bold text-base leading-none"><?php echo $_SESSION['full_name'] ?? 'ผู้ใช้'; ?></p>
                        <p class="text-blue-100 text-sm font-medium opacity-75 uppercase mt-1"><?php echo $_SESSION['role_name'] ?? 'สมาชิก'; ?></p>
                    </div>
                </div>
            </div>
            
            <nav class="mt-6 px-3 flex-1 overflow-y-auto custom-scrollbar">
                <div class="space-y-1.5">
                    <a href="<?php echo url('dashboard.php'); ?>" class="group flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-blue-500">
                        <i class="fas fa-th-large mr-3 text-blue-400 group-hover:scale-110 transition-transform"></i>
                        หน้าหลัก
                    </a>
                    
                    <a href="<?php echo url('calendar.php'); ?>" class="group flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-purple-500">
                        <i class="fas fa-calendar-alt mr-3 text-purple-400 group-hover:scale-110 transition-transform"></i>
                        ปฏิทินเอกสาร
                    </a>
                    
                    <div class="space-y-1">
                        <button class="group w-full flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-blue-400" onclick="toggleSubmenu('documents-menu')">
                            <i class="fas fa-folder-open mr-3 text-cyan-400 group-hover:scale-110 transition-transform"></i>
                            จัดการเอกสาร
                            <i class="fas fa-chevron-down ml-auto text-[10px] opacity-40 group-hover:opacity-100 transition-transform duration-300"></i>
                        </button>
                        <div id="documents-menu" class="ml-4 pl-4 border-l border-white/10 space-y-1 hidden mt-1 animate-in slide-in-from-left-2 duration-300">
                            <?php if (hasPermission('create_document')): ?>
                            <a href="<?php echo url('documents/create.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-plus-circle mr-3 text-blue-400 opacity-50 group-hover:opacity-100"></i>สร้างเอกสารใหม่
                            </a>
                            <?php endif; ?>
                            <?php if (hasPermission('send_document')): ?>
                            <a href="<?php echo url('documents/send.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-paper-plane mr-3 text-blue-400 opacity-50 group-hover:opacity-100"></i>ส่งเอกสาร
                            </a>
                            <?php endif; ?>
                            <a href="<?php echo url('documents/inbox.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-inbox mr-3 text-blue-400 opacity-50 group-hover:opacity-100"></i>กล่องเอกสารเข้า
                            </a>
                            <a href="<?php echo url('documents/sent.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-history mr-3 text-blue-400 opacity-50 group-hover:opacity-100"></i>ประวัติการส่ง
                            </a>
                            <a href="<?php echo url('documents/search.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-search mr-3 text-blue-400 opacity-50 group-hover:opacity-100"></i>ค้นหาเอกสาร
                            </a>
                        </div>
                    </div>
                    
                    <?php if (hasPermission('send_all_departments')): ?>
                    <a href="<?php echo url('documents/distribute.php'); ?>" class="group flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-indigo-400">
                        <i class="fas fa-share-nodes mr-3 text-indigo-400 group-hover:scale-110 transition-transform"></i>
                        แจกจ่ายเอกสาร
                    </a>
                    <?php endif; ?>
                    
                    <a href="<?php echo url('reports/index.php'); ?>" class="group flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-amber-400">
                        <i class="fas fa-chart-pie mr-3 text-amber-400 group-hover:scale-110 transition-transform"></i>
                        รายงาน
                    </a>
                    
                    <?php if (hasPermission('admin')): ?>
                    <div class="space-y-1">
                        <button class="group w-full flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-white/10 hover:text-white transition-all duration-300 border-l-4 border-transparent hover:border-emerald-400" onclick="toggleSubmenu('admin-menu')">
                            <i class="fas fa-sliders mr-3 text-emerald-400 group-hover:scale-110 transition-transform"></i>
                            จัดการระบบ
                            <i class="fas fa-chevron-down ml-auto text-[10px] opacity-40 group-hover:opacity-100 transition-transform duration-300"></i>
                        </button>
                        <div id="admin-menu" class="ml-4 pl-4 border-l border-white/10 space-y-1 hidden mt-1 animate-in slide-in-from-left-2 duration-300">
                            <a href="<?php echo url('admin/users.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-user-gear mr-3 text-emerald-400 opacity-50 group-hover:opacity-100"></i>จัดการผู้ใช้
                            </a>
                            <a href="<?php echo url('admin/departments.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-building mr-3 text-emerald-400 opacity-50 group-hover:opacity-100"></i>จัดการฝ่าย/งาน
                            </a>
                            <a href="<?php echo url('admin/positions.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-user-tie mr-3 text-emerald-400 opacity-50 group-hover:opacity-100"></i>จัดการตำแหน่ง
                            </a>
                            <a href="<?php echo url('admin/document-types.php'); ?>" class="group flex items-center px-4 py-2.5 text-[14px] font-medium rounded-lg text-white/70 hover:bg-white/5 hover:text-white transition-colors">
                                <i class="fas fa-tags mr-3 text-emerald-400 opacity-50 group-hover:opacity-100"></i>ประเภทเอกสาร
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </nav>

            <!-- Logout Button -->
            <div class="px-3 py-3 border-t border-white/10">
                <a href="<?php echo url('logout.php'); ?>" 
                   class="group flex items-center px-4 py-3.5 text-[15px] font-semibold rounded-xl text-white/90 hover:bg-red-500/20 hover:text-red-400 transition-all duration-300 border-l-4 border-transparent hover:border-red-500">
                    <i class="fas fa-sign-out-alt mr-3 text-red-400 group-hover:scale-110 transition-transform"></i>
                    ออกจากระบบ
                </a>
            </div>
            
            <div class="p-4 bg-white/5 border-t border-white/10">
                <p class="text-[10px] text-white/40 font-bold uppercase tracking-widest text-center">Version 1.0.0</p>
            </div>
        </div>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col h-full overflow-hidden">
            <!-- Navigation Bar -->
            <nav class="bg-blue-600 shadow-xl border-b border-blue-500/30 z-40">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16">
                        <div class="flex items-center">
                            <button id="sidebar-toggle" class="lg:hidden text-white hover:bg-white/10 p-2 rounded-md focus:outline-none mr-4 transition-colors">
                                <i class="fas fa-bars text-xl"></i>
                            </button>
                            <div class="flex items-center">
                                <img src="assets/images/logo.png" alt="Logo" class="h-10 w-10 mr-3 brightness-0 invert" onerror="this.style.display='none'">
                                <div>
                                    <h1 class="text-white text-lg font-bold tracking-tight leading-tight">ระบบจัดการเอกสารราชการ ออนไลน์ กองการประปา</h1>
                                    <p class="text-blue-100 text-xs font-medium opacity-90 uppercase tracking-widest">เทศบาลนครภูเก็ต</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-6">
                            <!-- Search Bar -->
                            <div class="hidden md:block">
                                <div class="relative">
                                    <input type="text" placeholder="ค้นหาเอกสาร..." 
                                           class="w-72 bg-white/10 text-white placeholder-blue-200 px-4 py-2 pl-10 pr-4 text-sm border-0 rounded-lg focus:outline-none focus:ring-2 focus:ring-white/30 transition-all duration-300">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-search text-blue-200"></i>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Notifications -->
                            <div class="relative">
                                <button class="text-white hover:text-blue-100 bg-white/10 p-2 rounded-full focus:outline-none relative transition-all hover:scale-110" onclick="toggleNotifications()">
                                    <i class="fas fa-bell text-lg"></i>
                                    <span id="notification-badge" class="absolute top-0 right-0 bg-red-500 text-white text-[10px] font-bold rounded-full h-4 w-4 flex items-center justify-center border-2 border-blue-600 hidden">0</span>
                                </button>
                                <div id="notifications-dropdown" class="absolute right-0 mt-3 w-80 bg-white rounded-xl shadow-2xl py-1 z-50 hidden border border-gray-100 animate-in fade-in slide-in-from-top-2 duration-200">
                                    <div class="px-4 py-3 border-b border-gray-100">
                                        <h3 class="text-sm font-bold text-gray-800">การแจ้งเตือน</h3>
                                    </div>
                                    <div id="notifications-list" class="max-h-80 overflow-y-auto">
                                        <!-- Notifications -->
                                    </div>
                                </div>
                            </div>
                            
                            <!-- User Menu -->
                            <div class="relative">
                                <button class="flex items-center space-x-3 text-white focus:outline-none group px-2 py-1 rounded-lg hover:bg-white/10 transition-colors" onclick="toggleUserMenu()">
                                    <div class="w-9 h-9 bg-white text-blue-600 rounded-full flex items-center justify-center font-bold shadow-sm ring-2 ring-white/20">
                                        <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'U', 0, 1)); ?>
                                    </div>
                                    <div class="hidden md:block text-left">
                                        <p class="text-sm font-bold leading-none"><?php echo $_SESSION['full_name'] ?? 'ผู้ใช้'; ?></p>
                                        <p class="text-[10px] text-blue-100 font-medium opacity-75"><?php echo $_SESSION['role_name'] ?? 'สมาชิก'; ?></p>
                                    </div>
                                    <i class="fas fa-chevron-down text-xs text-blue-200 group-hover:text-white transition-transform duration-200 group-hover:translate-y-0.5"></i>
                                </button>
                                <div id="user-menu" class="absolute right-0 mt-3 w-56 bg-white rounded-xl shadow-2xl py-2 z-50 hidden border border-gray-100 animate-in fade-in slide-in-from-top-2 duration-200">
                                    <div class="px-4 py-2 border-b border-gray-100 mb-1">
                                        <p class="text-xs text-gray-400 font-semibold uppercase tracking-wider">เมนูบัญชีผู้ใช้</p>
                                    </div>
                                    <a href="<?php echo url('profile.php'); ?>" class="flex items-center px-4 py-2.5 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center mr-3">
                                            <i class="fas fa-user-circle"></i>
                                        </div>
                                        <span>โปรไฟล์ของฉัน</span>
                                    </a>
                                    <a href="<?php echo url('settings.php'); ?>" class="flex items-center px-4 py-2.5 text-sm text-gray-700 hover:bg-blue-50 hover:text-blue-600 transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center mr-3">
                                            <i class="fas fa-cog"></i>
                                        </div>
                                        <span>ตั้งค่าระบบ</span>
                                    </a>
                                    <div class="my-1 border-t border-gray-100"></div>
                                    <a href="<?php echo url('logout.php'); ?>" class="flex items-center px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 transition-colors">
                                        <div class="w-8 h-8 rounded-lg bg-red-50 flex items-center justify-center mr-3">
                                            <i class="fas fa-sign-out-alt"></i>
                                        </div>
                                        <span class="font-bold">ออกจากระบบ</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </nav>

            <div class="flex-1 overflow-y-auto">
                <main class="py-6 px-4 sm:px-6 lg:px-8 bg-gray-50 min-h-full">


<script>
// Toggle sidebar on mobile
document.getElementById('sidebar-toggle').addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
});

document.getElementById('sidebar-close').addEventListener('click', function() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
});

// Toggle submenus
function toggleSubmenu(menuId) {
    const menu = document.getElementById(menuId);
    menu.classList.toggle('hidden');
}

// Toggle user menu
function toggleUserMenu() {
    const menu = document.getElementById('user-menu');
    menu.classList.toggle('hidden');
}

// Toggle notifications
function toggleNotifications() {
    const dropdown = document.getElementById('notifications-dropdown');
    dropdown.classList.toggle('hidden');
    if (!dropdown.classList.contains('hidden')) {
        loadNotifications();
    }
}

// Load notifications
function loadNotifications() {
    fetch('<?php echo url("api/notifications.php"); ?>')
        .then(response => response.json())
        .then(data => {
            const list = document.getElementById('notifications-list');
            const badge = document.getElementById('notification-badge');
            
            if (data.notifications && data.notifications.length > 0) {
                badge.textContent = data.unread_count;
                badge.classList.remove('hidden');
                
                list.innerHTML = data.notifications.map(notification => `
                    <div class="px-4 py-3 hover:bg-gray-50 ${!notification.is_read ? 'bg-blue-50' : ''}">
                        <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                        <p class="text-sm text-gray-500">${notification.message}</p>
                        <p class="text-xs text-gray-400 mt-1">${notification.created_at}</p>
                    </div>
                `).join('');
            } else {
                badge.classList.add('hidden');
                list.innerHTML = '<div class="px-4 py-3 text-sm text-gray-500">ไม่มีการแจ้งเตือน</div>';
            }
        });
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
    const userMenu = document.getElementById('user-menu');
    const notificationsDropdown = document.getElementById('notifications-dropdown');
    
    if (!event.target.closest('.relative')) {
        userMenu.classList.add('hidden');
        notificationsDropdown.classList.add('hidden');
    }
});

// Load notifications on page load
document.addEventListener('DOMContentLoaded', function() {
    loadNotifications();
    // Refresh notifications every 30 seconds
    setInterval(loadNotifications, 30000);
});

// ========================================
// Modern Popup/Modal Utility (Swal-like)
// ========================================

// Create popup container if not exists
function getPopupContainer() {
    let container = document.getElementById('popup-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'popup-container';
        container.className = 'fixed inset-0 z-[9999] flex items-center justify-center p-4 hidden';
        container.innerHTML = `
            <div class="popup-backdrop absolute inset-0 bg-black/50 backdrop-blur-sm transition-opacity duration-300 opacity-0"></div>
            <div class="popup-content relative bg-white rounded-2xl shadow-2xl max-w-md w-full transform transition-all duration-300 scale-95 opacity-0 overflow-hidden">
                <div class="popup-body p-6 text-center">
                    <div class="popup-icon mb-4"></div>
                    <h3 class="popup-title text-xl font-bold text-gray-900 mb-2"></h3>
                    <p class="popup-message text-gray-600 mb-6"></p>
                    <div class="popup-buttons flex gap-3 justify-center"></div>
                </div>
            </div>
        `;
        document.body.appendChild(container);
    }
    return container;
}

// Show popup with options
function showPopup(options) {
    const container = getPopupContainer();
    const backdrop = container.querySelector('.popup-backdrop');
    const content = container.querySelector('.popup-content');
    const iconEl = container.querySelector('.popup-icon');
    const titleEl = container.querySelector('.popup-title');
    const messageEl = container.querySelector('.popup-message');
    const buttonsEl = container.querySelector('.popup-buttons');
    
    // Set icon based on type
    const icons = {
        success: `<div class="w-16 h-16 mx-auto rounded-full bg-green-100 flex items-center justify-center">
                    <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                  </div>`,
        error: `<div class="w-16 h-16 mx-auto rounded-full bg-red-100 flex items-center justify-center">
                  <svg class="w-10 h-10 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                  </svg>
                </div>`,
        warning: `<div class="w-16 h-16 mx-auto rounded-full bg-yellow-100 flex items-center justify-center">
                    <svg class="w-10 h-10 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                    </svg>
                  </div>`,
        info: `<div class="w-16 h-16 mx-auto rounded-full bg-blue-100 flex items-center justify-center">
                 <svg class="w-10 h-10 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                     <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                 </svg>
               </div>`,
        loading: `<div class="w-16 h-16 mx-auto flex items-center justify-center">
                    <svg class="animate-spin w-12 h-12 text-blue-500" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                  </div>`,
        question: `<div class="w-16 h-16 mx-auto rounded-full bg-purple-100 flex items-center justify-center">
                     <svg class="w-10 h-10 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                         <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                     </svg>
                   </div>`
    };
    
    iconEl.innerHTML = icons[options.type] || icons.info;
    titleEl.textContent = options.title || '';
    messageEl.innerHTML = options.message || '';
    
    // Build buttons (ปุ่มยืนยัน/ลบ อยู่ซ้าย, ยกเลิก อยู่ขวา)
    buttonsEl.innerHTML = '';
    
    if (options.showConfirmButton !== false) {
        const confirmBtn = document.createElement('button');
        const btnColors = {
            success: 'bg-green-500 hover:bg-green-600',
            error: 'bg-red-500 hover:bg-red-600',
            warning: 'bg-yellow-500 hover:bg-yellow-600',
            info: 'bg-blue-500 hover:bg-blue-600',
            question: 'bg-purple-500 hover:bg-purple-600'
        };
        confirmBtn.className = `px-6 py-2.5 rounded-xl text-white font-semibold transition-colors shadow-lg ${btnColors[options.type] || btnColors.info}`;
        confirmBtn.textContent = options.confirmButtonText || 'ตกลง';
        confirmBtn.onclick = () => {
            hidePopup();
            if (options.onConfirm) options.onConfirm();
        };
        buttonsEl.appendChild(confirmBtn);
    }
    
    if (options.showCancelButton) {
        const cancelBtn = document.createElement('button');
        cancelBtn.className = 'px-6 py-2.5 rounded-xl border-2 border-gray-300 text-gray-700 font-semibold hover:bg-gray-100 transition-colors';
        cancelBtn.textContent = options.cancelButtonText || 'ยกเลิก';
        cancelBtn.onclick = () => {
            hidePopup();
            if (options.onCancel) options.onCancel();
        };
        buttonsEl.appendChild(cancelBtn);
    }
    
    // Show popup with animation
    container.classList.remove('hidden');
    requestAnimationFrame(() => {
        backdrop.classList.remove('opacity-0');
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    });
    
    // Auto close if specified
    if (options.timer) {
        setTimeout(() => hidePopup(), options.timer);
    }
    
    // Close on backdrop click if allowed
    if (options.closeOnBackdrop !== false) {
        backdrop.onclick = () => {
            hidePopup();
            if (options.onCancel) options.onCancel();
        };
    }
}

// Hide popup
function hidePopup() {
    const container = document.getElementById('popup-container');
    if (!container) return;
    
    const backdrop = container.querySelector('.popup-backdrop');
    const content = container.querySelector('.popup-content');
    
    backdrop.classList.add('opacity-0');
    content.classList.add('scale-95', 'opacity-0');
    content.classList.remove('scale-100', 'opacity-100');
    
    setTimeout(() => {
        container.classList.add('hidden');
    }, 300);
}

// Convenience functions
function showSuccess(title, message, timer = 2000) {
    showPopup({ type: 'success', title, message, timer, showConfirmButton: false });
}

function showError(title, message) {
    showPopup({ type: 'error', title, message });
}

function showWarning(title, message) {
    showPopup({ type: 'warning', title, message });
}

function showInfo(title, message) {
    showPopup({ type: 'info', title, message });
}

function showConfirm(title, message, onConfirm, onCancel) {
    showPopup({
        type: 'question',
        title,
        message,
        showCancelButton: true,
        confirmButtonText: 'ยืนยัน',
        cancelButtonText: 'ยกเลิก',
        onConfirm,
        onCancel,
        closeOnBackdrop: false
    });
}

function showDeleteConfirm(title, message, onConfirm) {
    showPopup({
        type: 'warning',
        title: title || 'ยืนยันการลบ',
        message: message || 'คุณแน่ใจหรือไม่ว่าต้องการลบ? การดำเนินการนี้ไม่สามารถยกเลิกได้',
        showCancelButton: true,
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก',
        onConfirm,
        closeOnBackdrop: false
    });
}

function showLoading(message = 'กำลังดำเนินการ...') {
    showPopup({
        type: 'loading',
        title: message,
        showConfirmButton: false,
        closeOnBackdrop: false
    });
}

function hideLoading() {
    hidePopup();
}

// ========================================
// Auto Logout on Inactivity
// ========================================
(function() {
    const autoLogoutTime = <?php echo isset($_SESSION['auto_logout_time']) ? (int)$_SESSION['auto_logout_time'] : 60; ?>; // minutes
    
    if (autoLogoutTime === 0) {
        return; // Auto logout disabled
    }
    
    let inactivityTimer;
    let warningTimer;
    const timeoutMs = autoLogoutTime * 60 * 1000; // Convert to milliseconds
    const warningMs = timeoutMs - (2 * 60 * 1000); // Show warning 2 minutes before logout
    
    function resetTimer() {
        clearTimeout(inactivityTimer);
        clearTimeout(warningTimer);
        
        // Show warning before logout
        warningTimer = setTimeout(() => {
            showWarning(
                'แจ้งเตือน: ใกล้หมดเวลาใช้งาน',
                'ระบบจะออกจากระบบอัตโนมัติใน 2 นาที เนื่องจากไม่มีการใช้งาน<br>กรุณาขยับเมาส์หรือกดแป้นพิมพ์เพื่อยืนยันการใช้งาน'
            );
        }, warningMs);
        
        // Auto logout
        inactivityTimer = setTimeout(() => {
            showInfo(
                'ออกจากระบบอัตโนมัติ',
                'ระบบออกจากระบบอัตโนมัติเนื่องจากไม่มีการใช้งานเป็นเวลานาน'
            );
            setTimeout(() => {
                window.location.href = '<?php echo url("logout.php?reason=timeout"); ?>';
            }, 2000);
        }, timeoutMs);
    }
    
    // Events that reset the timer
    const events = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];
    events.forEach(event => {
        document.addEventListener(event, resetTimer, true);
    });
    
    // Initialize timer
    resetTimer();
})();

</script>