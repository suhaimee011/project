<?php
// includes/sidebar_customer.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// 1. Get current page filename
$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="w-64 sidebar flex-shrink-0 bg-white shadow-md">
    <div class="p-6 border-b">
        <h2 class="text-2xl font-bold primary-text">เมนูบริการ</h2>
        <p class="text-sm text-gray-500">คุณ <?= htmlspecialchars($_SESSION['user_name']); ?></p>
    </div>
    <nav class="mt-4 text-gray-700">
        <?php
            // Define menu items as an array for easier management
            $menuItems = [
                'dashboard.php' => 'หน้าหลัก (จองบริการ)',
                'booking_history.php' => 'ประวัติการจอง',
                'profile.php' => 'ข้อมูลส่วนตัว'
            ];

            foreach ($menuItems as $file => $text) {
                // 2. Compare and set active class
                $isActive = ($currentPage === $file);
                $activeClass = $isActive 
                    ? 'bg-[#ea689e] text-white font-bold border-[#ea689e]' // Active state
                    : 'border-transparent hover:bg-[#f8f8f8] hover:primary-text hover:border-[#ea689e]'; // Default state
                
                // 3. Echo the menu link with dynamic classes
                echo "<a href='{$file}' class='block py-3 px-6 transition duration-200 border-l-4 {$activeClass}'>{$text}</a>";
            }
        ?>
        <a href="../logout.php" class="block py-3 px-6 transition duration-200 hover:bg-red-500 hover:text-white border-l-4 border-transparent">
            ออกจากระบบ
        </a>
    </nav>
</aside>