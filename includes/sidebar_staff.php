<?php
// includes/sidebar_staff.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);

// A special case for create_visit.php to highlight booking_list.php
if ($currentPage === 'create_visit.php') {
    $currentPage = 'booking_list.php';
}
// ** NEW: Add a case for the new shared profile page **
// This will remove the active state from all sidebar links when on the profile page.
if ($currentPage === 'profile.php') {
    $currentPage = ''; // Set to a value that matches no menu items
}
?>

<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
    <div class="p-6 border-b">
        <h2 class="text-2xl font-bold primary-text">พนักงาน</h2>
        <p class="text-sm text-gray-500 mt-1">ผู้ใช้: <?= htmlspecialchars($_SESSION['user_name'] ?? 'Staff'); ?></p>
    </div>
    <nav class="mt-4 text-gray-700">
        <?php
            $menuItems = [
                'booking_list.php' => 'รายการจองทั้งหมด',
                'leave_list.php' => 'ข้อมูลการลาของหมอ'
            ];

            // A special case for create_visit.php to highlight booking_list.php
            if ($currentPage === 'create_visit.php') {
                $currentPage = 'booking_list.php';
            }

            foreach ($menuItems as $file => $text) {
                $isActive = ($currentPage === $file);
                $activeClass = $isActive 
                    ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]'
                    : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]';
                
                echo "<a href='{$file}' class='block py-3 px-6 transition duration-200 border-l-4 {$activeClass}'>{$text}</a>";
            }
        ?>
        <a href="../logout.php" class="block py-3 px-6 transition duration-200 hover:bg-red-500 hover:text-white border-l-4 border-transparent">
            ออกจากระบบ
        </a>
    </nav>
</aside>