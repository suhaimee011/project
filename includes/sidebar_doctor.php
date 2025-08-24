<?php
// includes/sidebar_doctor.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
    <div class="p-6 border-b">
        <h2 class="text-2xl font-bold primary-text">แพทย์</h2>
        <p class="text-sm text-gray-500 mt-1">ผู้ใช้: <?= htmlspecialchars($_SESSION['user_name'] ?? 'Doctor'); ?></p>
    </div>
    <nav class="mt-4 text-gray-700">
        <?php
            $menuItems = [
                'my_bookings.php' => 'รายการจองของฉัน',
                'schedule.php' => 'จัดการตารางเวร',
                'leave_request.php' => 'แจ้งลางาน'
            ];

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