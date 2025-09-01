<?php
// includes/navbar_internal.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$userRole = $_SESSION['user_role'] ?? 'Guest';
$userName = $_SESSION['user_name'] ?? 'User';
$userSpecialty = $_SESSION['user_specialty'] ?? ''; // ดึงค่า specialty จาก session

// ***** จุดแก้ไขหลัก: สร้างตรรกะการแสดงชื่อตำแหน่งภาษาไทย *****
$thaiRoleName = '';

if ($userRole === 'staff' && !empty($userSpecialty)) {
    // กรณีพิเศษสำหรับ Staff: แสดงตามความเชี่ยวชาญ
    $thaiRoleName = 'หัวหน้า' . $userSpecialty; // จะได้ผลลัพธ์เช่น "หัวหน้าแพทย์แผนไทย"
} else {
    // กรณีอื่นๆ: ใช้ Array map เหมือนเดิม
    $role_map = [
        'customer' => 'ลูกค้า',
        'registrar' => 'เวชระเบียน', // เพิ่ม registrar ที่นี่
        'doctor' => 'แพทย์', // เปลี่ยนจาก 'หมอนวด' เป็น 'แพทย์' เพื่อความสอดคล้อง
        'executive' => 'ผู้บริหาร',
        'admin' => 'ผู้ดูแลระบบ',
        'Guest' => 'ผู้เยี่ยมชม'
    ];
    // หาชื่อภาษาไทยจาก map, ถ้าไม่เจอให้ใช้ชื่อภาษาอังกฤษ
    $thaiRoleName = $role_map[$userRole] ?? ucfirst($userRole);
}

$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<!-- เพิ่มคลาส sticky top-0 z-50 เพื่อให้ Navbar ค้างอยู่ด้านบนเสมอ -->
<header class="w-full flex items-center justify-between h-[89px] px-6 bg-white border-b border-gray-200 sticky top-0 z-50">
    
    <!-- ส่วนนี้เว้นว่างไว้ หรือจะใส่ Breadcrumb ในอนาคตก็ได้ -->
    <div class="text-lg font-semibold text-gray-700"></div>

    <!-- Profile Dropdown -->
    <div class="relative">
        <button type="button" id="internal-user-menu-button" class="flex items-center space-x-2 focus:outline-none">
            
            <div class="text-right hidden sm:flex flex-col">
                <span class="text-sm font-medium text-gray-800">
                    <?= htmlspecialchars($userName) ?>
                </span>
                <span class="text-xs text-gray-500">
                    <?= htmlspecialchars($thaiRoleName) ?>
                </span>
            </div>

            <div class="h-9 w-9 rounded-full bg-gray-200 flex items-center justify-center overflow-hidden ring-2 ring-offset-1 ring-transparent hover:ring-[#ea689e] transition">
                <svg class="h-7 w-7 text-gray-500" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"></path></svg>
            </div>
        </button>

        <div id="internal-user-menu" class="origin-top-right absolute right-0 mt-2 w-56 rounded-md shadow-lg py-1 bg-white ring-1 ring-black ring-opacity-5 hidden">
            <div class="px-4 py-3 border-b border-gray-200">
                <p class="text-sm font-medium text-gray-900 truncate"><?= htmlspecialchars($userName) ?></p>
                <p class="text-xs text-gray-600">ตำแหน่ง: <?= htmlspecialchars($thaiRoleName) ?></p>
            </div>
             
             <a href="/massage-booking-system/profile.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 <?= $currentPage == 'profile.php' ? 'bg-gray-100' : '' ?>" role="menuitem">
                ข้อมูลส่วนตัว
             </a>
             <a href="/massage-booking-system/logout.php" class="block w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50" role="menuitem">
                ออกจากระบบ
            </a>
        </div>
    </div>
</header>
<script>
    if (typeof internalUserMenuInitialized === 'undefined') {
        const userMenuButton = document.getElementById('internal-user-menu-button');
        const userMenu = document.getElementById('internal-user-menu');

        if (userMenuButton) {
            userMenuButton.addEventListener('click', function (event) {
                event.stopPropagation();
                userMenu.classList.toggle('hidden');
            });
        }

        window.addEventListener('click', function(e) {
            if (userMenu && !userMenu.classList.contains('hidden')) {
                if (!userMenu.contains(e.target) && !userMenuButton.contains(e.target)) {
                    userMenu.classList.add('hidden');
                }
            }
        });
        var internalUserMenuInitialized = true;
    }
</script>