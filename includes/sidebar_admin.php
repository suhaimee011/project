<?php
// includes/sidebar_admin.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
    <div class="p-6 border-b">
        <h2 class="text-2xl font-bold primary-text">ผู้ดูแลระบบ</h2>
        <p class="text-sm text-gray-500 mt-1">ผู้ใช้: <?= htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></p>
    </div>
    <nav class="mt-4 text-gray-700">
        <?php
            // --- START OF CHANGE ---
            // 1. Added 'manage_timeslots.php' to the menu array
            $menuItems = [
                'dashboard.php'         => 'Dashboard',
                'manage_users.php'      => 'จัดการผู้ใช้งาน',
                'manage_services.php'   => 'จัดการบริการ',
                'manage_timeslots.php'  => 'จัดการตารางเวร', // <-- ADDED THIS LINE
                'manage_bookings.php'   => 'จัดการการจอง'
            ];
            
            // 2. Updated logic to highlight the parent menu for edit pages
            if ($currentPage === 'edit_user.php') $currentPage = 'manage_users.php';
            if ($currentPage === 'edit_service.php') $currentPage = 'manage_services.php';
            // Note: manage_timeslots.php doesn't have an 'edit' page yet, but this is the pattern.
            // --- END OF CHANGE ---

            foreach ($menuItems as $file => $text) {
                $isActive = ($currentPage === $file);
                $activeClass = $isActive 
                    ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]'
                    : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]';
                
                echo "<a href='{$file}' class='block py-3 px-6 transition duration-200 border-l-4 {$activeClass}'>{$text}</a>";
            }
        ?>
        <!-- Example of adding shared views to admin sidebar -->
        <!-- <a href="../executive/view_leave_requests.php" class="block py-3 px-6 transition duration-200 border-l-4 <?= (basename($_SERVER['SCRIPT_NAME']) === 'view_leave_requests.php') ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]' : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]' ?>">
            อนุมัติการลา
        </a> -->
        <!-- <a href="../logout.php" class="block py-3 px-6 transition duration-200 hover:bg-red-500 hover:text-white border-l-4 border-transparent">
            ออกจากระบบ
        </a> -->
    </nav>
</aside>