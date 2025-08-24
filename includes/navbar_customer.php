<?php
// includes/navbar_customer.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// --- ส่วนที่เพิ่มเข้ามา ---
// 1. แปลง role จากอังกฤษเป็นไทยเพื่อการแสดงผล
$role_map = [
    'customer' => 'ลูกค้า',
    'staff' => 'เจ้าหน้าที่',
    'doctor' => 'แพทย์',
    'executive' => 'ผู้บริหาร',
    'admin' => 'ผู้ดูแลระบบ',
];
$userRole = $_SESSION['role'] ?? 'customer'; // ดึง role จาก session หรือตั้งค่าเริ่มต้น
$thaiRoleName = $role_map[$userRole] ?? 'ไม่ระบุ'; // แปลงเป็นชื่อไทย

// --- สิ้นสุดส่วนที่เพิ่มเข้ามา ---


$currentPage = basename($_SERVER['SCRIPT_NAME']);
if ($currentPage === 'booking.php') {
    $activePage = 'services.php';
} else {
    $activePage = $currentPage;
}
?>
<nav class="bg-white shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">
            <!-- Logo -->
            <div class="flex-shrink-0">
                <a href="services.php" class="flex items-center space-x-3">
                    <img class="h-14 w-auto" src="https://dormet-edu.yru.ac.th/e-dormet/images/Emblem_of_Rajabhat_Yala.png" alt="YRU Logo">
                    <span class="font-bold text-lg text-gray-700 hidden sm:block">ระบบจองบริการ ศูนย์การเรียนด้านการแพทย์วิถีไทย</span>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="hidden md:block">
                <div class="ml-10 flex items-baseline space-x-4">
                    <a href="services.php" class="<?= $activePage == 'services.php' ? 'primary-bg text-white' : 'text-gray-700 hover:bg-gray-100' ?> px-3 py-2 rounded-md text-sm font-medium">บริการของเรา</a>
                    <a href="booking_history.php" class="<?= $activePage == 'booking_history.php' ? 'primary-bg text-white' : 'text-gray-700 hover:bg-gray-100' ?> px-3 py-2 rounded-md text-sm font-medium">ประวัติการจอง</a>
                </div>
            </div>

            <!-- Right side -->
            <div class="flex items-center">
                <!-- Profile dropdown (Desktop) -->
                <div class="ml-4 relative hidden md:block">
                    <div class="flex items-center space-x-3">

                        <!-- User's Name and Role -->
                        <div class="hidden lg:flex flex-col items-end">
                            <span class="text-sm font-medium text-gray-800" title="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>">
                                <?= htmlspecialchars($_SESSION['user_name'] ?? 'Guest') ?>
                            </span>
                             <!-- 2. แสดง Role ข้างชื่อผู้ใช้ -->
                            <span class="text-xs text-gray-500"><?= $thaiRoleName ?></span>
                        </div>

                        <!-- Profile Button -->
                        <div>
                            <button type="button" id="user-menu-button" class="max-w-xs bg-white rounded-full flex items-center text-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ea689e]">
                                <span class="sr-only">Open user menu</span>
                                <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                                    <svg class="h-8 w-8 text-gray-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                                    </svg>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Dropdown menu -->
                    <div id="user-menu" class="origin-top-right absolute right-0 mt-2 w-56 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 focus:outline-none hidden" role="menu" aria-orientation="vertical" aria-labelledby="user-menu-button" tabindex="-1">
                        <div class="px-4 py-3 border-b">
                            <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Guest') ?></p>
                            <!-- 3. แสดง Role ใน Dropdown -->
                            <p class="text-xs text-gray-600 truncate">ตำแหน่ง: <?= $thaiRoleName ?></p>
                        </div>
                        <a href="profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 <?= $activePage == 'profile.php' ? 'bg-gray-100' : '' ?>" role="menuitem" tabindex="-1">ข้อมูลส่วนตัว</a>
                        <a href="../logout.php" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50" role="menuitem" tabindex="-1">ออกจากระบบ</a>
                    </div>
                </div>

                <!-- Mobile menu button -->
                <div class="-mr-2 flex md:hidden">
                    <button id="mobile-menu-button" type="button" class="bg-gray-100 inline-flex items-center justify-center p-2 rounded-md text-gray-600 hover:bg-gray-200 focus:outline-none">
                        <span class="sr-only">Open main menu</span>
                        <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Menu -->
    <div class="md:hidden hidden" id="mobile-menu">
        <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
            <a href="services.php" class="<?= $activePage == 'services.php' ? 'bg-gray-200' : '' ?> text-gray-700 hover:bg-gray-100 block px-3 py-2 rounded-md text-base font-medium">บริการของเรา</a>
            <a href="booking_history.php" class="<?= $activePage == 'booking_history.php' ? 'bg-gray-200' : '' ?> text-gray-700 hover:bg-gray-100 block px-3 py-2 rounded-md text-base font-medium">ประวัติการจอง</a>
        </div>
        <div class="pt-4 pb-3 border-t border-gray-200">
            <div class="flex items-center px-5">
                <div class="flex-shrink-0">
                    <div class="h-10 w-10 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden">
                        <svg class="h-8 w-8 text-gray-500" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg">
                            <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-3">
                    <div class="text-base font-medium text-gray-900"><?= htmlspecialchars($_SESSION['user_name'] ?? 'Guest') ?></div>
                    <!-- 4. แสดง Role ใน Mobile Menu -->
                    <div class="text-sm font-medium text-gray-500">ตำแหน่ง: <?= $thaiRoleName ?></div>
                </div>
            </div>
            <div class="mt-3 px-2 space-y-1">
                <a href="profile.php" class="block rounded-md px-3 py-2 text-base font-medium text-gray-700 hover:bg-gray-100 <?= $activePage == 'profile.php' ? 'bg-gray-200' : '' ?>">ข้อมูลส่วนตัว</a>
                <a href="../logout.php" class="block rounded-md px-3 py-2 text-base font-medium text-red-600 hover:bg-red-50">ออกจากระบบ</a>
            </div>
        </div>
    </div>
</nav>

<!-- JavaScript for Dropdown Menus (No changes here) -->
<script>
    if (typeof navbarScriptsInitialized === 'undefined') {
        const mobileMenuButton = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        const userMenuButton = document.getElementById('user-menu-button');
        const userMenu = document.getElementById('user-menu');

        if (mobileMenuButton) {
            mobileMenuButton.addEventListener('click', function(event) {
                event.stopPropagation();
                mobileMenu.classList.toggle('hidden');
                if (userMenu && !userMenu.classList.contains('hidden')) {
                    userMenu.classList.add('hidden');
                }
            });
        }

        if (userMenuButton) {
            userMenuButton.addEventListener('click', function(event) {
                event.stopPropagation();
                userMenu.classList.toggle('hidden');
                if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                    mobileMenu.classList.add('hidden');
                }
            });
        }

        window.addEventListener('click', function(e) {
            if (mobileMenu && !mobileMenu.classList.contains('hidden')) {
                if (!mobileMenu.contains(e.target) && !mobileMenuButton.contains(e.target)) {
                    mobileMenu.classList.add('hidden');
                }
            }
            if (userMenu && !userMenu.classList.contains('hidden')) {
                if (!userMenu.contains(e.target) && !userMenuButton.contains(e.target)) {
                    userMenu.classList.add('hidden');
                }
            }
        });

        var navbarScriptsInitialized = true;
    }
</script>