<?php
// includes/sidebar.php - The one sidebar to rule them all.
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Basic user info
$userRole = $_SESSION['user_role'] ?? 'guest';
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// Define menu items for each role
$menuItems = [];
$basePath = '/massage-booking-system'; // IMPORTANT: Change this if your project folder name is different.

// --- ส่วนที่เพิ่มเข้ามา: กำหนดลิงก์สำหรับโลโก้ ---
$dashboardLink = '#'; // Default link
switch ($userRole) {
    case 'staff':
        $dashboardLink = "{$basePath}/staff/booking_list.php";
        break;
    case 'doctor':
        $dashboardLink = "{$basePath}/doctor/my_bookings.php";
        break;
    case 'executive':
    case 'admin':
        $dashboardLink = "{$basePath}/{$userRole}/dashboard.php";
        break;
}
// --- สิ้นสุดส่วนที่เพิ่มเข้ามา ---


switch ($userRole) {
    case 'staff':
        $menuItems = [
            'booking_list.php' => 'รายการจองทั้งหมด',
            'leave_list.php' => 'จัดการการลา'
        ];
        if ($currentPage === 'create_visit.php') $currentPage = 'booking_list.php';
        break;
        
    case 'doctor':
        $menuItems = [
            'my_bookings.php' => 'รายการจองของฉัน',
            'schedule.php' => 'จัดการตารางเวร',
            'leave_request.php' => 'แจ้งลางาน'
        ];
        break;

    case 'executive':
        $menuItems = [
            'dashboard.php' => 'หน้าหลัก',
            'view_all_bookings.php' => 'ดูการจองทั้งหมด',
            'view_users.php' => 'ดูข้อมูลผู้ใช้',
            'view_leave_requests.php' => 'ดูข้อมูลการลา'
        ];
        break;

    case 'admin':
         $menuItems = [
            'dashboard.php' => 'หน้าหลัก',
            'manage_users.php' => 'จัดการผู้ใช้งาน',
            'manage_services.php' => 'จัดการบริการ',
            'manage_timeslots.php' => 'จัดการช่วงเวลา', // <-- เพิ่มลิงก์ตรงนี้
            'manage_bookings.php' => 'จัดการการจอง',
        ];
        if ($currentPage === 'edit_user.php') $currentPage = 'manage_users.php';
        if ($currentPage === 'edit_service.php') $currentPage = 'manage_services.php';
        break;
}

if ($currentPage === 'profile.php') {
    $currentPage = ''; 
}
?>

<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
    <!-- ===== ส่วนหัวของ Sidebar ที่แก้ไขใหม่ ===== -->
    <div class="p-4 border-b">
        <a href="<?= $dashboardLink ?>" class="flex items-center space-x-3 group">
            <img src="https://dormet-edu.yru.ac.th/e-dormet/images/Emblem_of_Rajabhat_Yala.png" 
                 alt="YRU Logo" 
                 class="h-14 w-auto flex-shrink-0 transition-transform duration-300 group-hover:scale-105">
            <div class="text-gray-800">
                <span class="block font-bold leading-tight">ระบบจองบริการ</span>
                <span class="block text-xs text-gray-600 leading-tight">
                    ศูนย์การเรียนรู้ด้านการแพทย์วิถีไทย
                </span>
            </div>
        </a>
    </div>
    <!-- ===== สิ้นสุดส่วนที่แก้ไข ===== -->

    <nav class="mt-4 text-gray-700">
        <?php
            foreach ($menuItems as $path => $text) {
                $isExternalPath = strpos($path, 'http') === 0 || strpos($path, '/') === 0;
                $file = $isExternalPath ? basename($path) : $path;
                
                $href = $isExternalPath ? $path : "{$basePath}/{$userRole}/{$file}";

                $isActive = ($currentPage === $file);
                $activeClass = $isActive 
                    ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]' 
                    : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]';
                
                echo "<a href='{$href}' class='block py-3 px-6 transition duration-200 border-l-4 {$activeClass}'>{$text}</a>";
            }
        ?>
    </nav>
</aside>