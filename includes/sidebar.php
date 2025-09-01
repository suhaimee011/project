<?php
// includes/sidebar.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

$userRole = $_SESSION['user_role'] ?? 'guest';
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$menuItems = [];
$basePath = '/massage-booking-system'; // **สำคัญ:** หากชื่อโปรเจคไม่ใช่ massage-booking-system ให้เปลี่ยนตรงนี้

// กำหนดลิงก์สำหรับโลโก้ตาม Role
$dashboardLink = '#';
switch ($userRole) {
    case 'staff':
        $dashboardLink = "{$basePath}/staff/booking_list.php";
        break;
    
    // ***** 1. เพิ่ม dashboard link สำหรับ registrar *****
    case 'registrar':
        // หน้าหลักของนายทะเบียนคือหน้าอนุมัติ
        $dashboardLink = "{$basePath}/registrar/manage_approvals.php";
        break;

    case 'doctor':
        $dashboardLink = "{$basePath}/doctor/my_bookings.php";
        break;
    case 'executive':
    case 'admin':
        $dashboardLink = "{$basePath}/{$userRole}/dashboard.php";
        break;
}

// กำหนดเมนูสำหรับแต่ละ Role
switch ($userRole) {
    case 'staff':
        // ***** 2. นำเมนู "อนุมัติการลงทะเบียน" ออกจาก Staff *****
        $menuItems = [
            'booking_list.php' => 'รายการจองทั้งหมด',
            'manage_pricing.php' => 'จัดการราคาตามสิทธิ์', // <-- เมนูใหม่
            'leave_list.php' => 'จัดการการลา'

        ];
        if ($currentPage === 'create_visit.php') $currentPage = 'booking_list.php';
        break;

    // ***** 3. เพิ่ม Case ใหม่สำหรับ Registrar *****
    case 'registrar':
        $menuItems = [
            'manage_approvals.php' => 'อนุมัติการลงทะเบียน',
            // สามารถเพิ่มเมนูอื่นๆ สำหรับนายทะเบียนได้ที่นี่ในอนาคต
        ];
        // ทำให้เมนู active ค้างไว้เมื่อเข้าหน้า approve_user.php
        if ($currentPage === 'approve_user.php') $currentPage = 'manage_approvals.php';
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
            'manage_approvals.php' => 'อนุมัติการลงทะเบียน', // Admin ยังเห็นเมนูนี้
            'manage_services.php' => 'จัดการบริการ',
            'manage_timeslots.php' => 'จัดการช่วงเวลา',
            'manage_bookings.php' => 'จัดการการจอง',
        ];
        if ($currentPage === 'edit_user.php') $currentPage = 'manage_users.php';
        if ($currentPage === 'approve_user.php') $currentPage = 'manage_approvals.php';
        if ($currentPage === 'edit_service.php') $currentPage = 'manage_services.php';
        break;
}

// ถ้าเป็นหน้า profile ไม่ต้อง active เมนูไหนเลย
if ($currentPage === 'profile.php') {
    $currentPage = ''; 
}
?>

<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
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

    <nav class="mt-4 text-gray-700">
        <?php
            foreach ($menuItems as $path => $text) {
                $isExternalPath = strpos($path, 'http') === 0 || strpos($path, '/') === 0;
                $file = $isExternalPath ? basename($path) : $path;
                
                // ***** 4. แก้ไขการสร้างลิงก์ให้รองรับ registrar *****
                // เนื่องจากไฟล์ของ registrar อยู่ในโฟลเดอร์ staff เราจึงต้องกำหนดโฟลเดอร์ให้ถูกต้อง
                $roleFolder = ($userRole === 'registrar') ? 'staff' : $userRole;
                $href = $isExternalPath ? $path : "{$basePath}/{$roleFolder}/{$file}";

                $isActive = ($currentPage === $file);
                $activeClass = $isActive 
                    ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]' 
                    : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]';
                
                echo "<a href='{$href}' class='block py-3 px-6 transition duration-200 border-l-4 {$activeClass}'>{$text}</a>";
            }
        ?>
    </nav>
</aside>
