<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// ตรวจสอบสิทธิ์ว่าเป็น staff หรือไม่
check_role('staff');
?>
<?php include '../includes/header_internal.php'; ?>

<!-- Sidebar -->
<?php include '../includes/sidebar.php'; ?>

<!-- Main content wrapper -->
<div class="flex flex-col flex-1 w-full overflow-y-auto">
    
    <!-- Navbar -->
    <?php include '../includes/navbar_internal.php'; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">รายการจองของลูกค้า</h1>
            <p class="text-gray-500 mt-1">ค้นหาและจัดการการนัดหมายที่ยืนยันแล้ว และยังไม่มีการบันทึก Visit</p>
        </header>
        
        <!-- Flash Message Display -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-6">
            <?php 
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = ($message_type === 'success') ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700';
            ?>
            <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                <p class="font-bold"><?= $message_type === 'success' ? 'สำเร็จ!' : 'เกิดข้อผิดพลาด' ?></p>
                <p><?= htmlspecialchars($message_text) ?></p>
            </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <!-- Search Box -->
        <div class="mb-6">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
                </div>
                <input type="text" id="searchInput" placeholder="ค้นหาด้วยชื่อ, นามสกุล หรือ เลขบัตรประชาชน..."
                       class="w-full md:w-2/3 lg:w-1/2 p-3 pl-10 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-[#ea689e]">
            </div>
        </div>

        <!-- Bookings Table -->
        <div class="bg-white rounded-xl shadow-lg">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลูกค้า</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">บริการ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เวลา</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ให้บริการ</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsTableBody" class="bg-white divide-y divide-gray-200">
                        <!-- Booking rows will be loaded by AJAX -->
                    </tbody>
                </table>
                 <div id="loadingIndicator" class="text-center py-10 text-gray-500">
                    <div role="status" class="flex justify-center items-center">
                        <svg aria-hidden="true" class="w-8 h-8 text-gray-200 animate-spin fill-[#ea689e]" viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z" fill="currentColor"/>
                            <path d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0492C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z" fill="currentFill"/>
                        </svg>
                        <span class="ml-3">กำลังโหลดข้อมูล...</span>
                    </div>
                 </div>
            </div>
        </div>
    </main>
</div>

<!-- JavaScript for AJAX search and dynamic content loading -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const tableBody = document.getElementById('bookingsTableBody');
    const loadingIndicator = document.getElementById('loadingIndicator');

    let searchTimeout;

    function fetchBookings(searchTerm = '') {
        loadingIndicator.style.display = 'block';
        tableBody.innerHTML = ''; // Clear previous results

        // Fetch data from the AJAX endpoint
        // This endpoint is secured and filtered by the staff's specialty on the server-side
        fetch(`../public/ajax/search_bookings.php?q=${encodeURIComponent(searchTerm)}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.text();
            })
            .then(html => {
                tableBody.innerHTML = html;
            })
            .catch(error => {
                console.error('Error fetching bookings:', error);
                tableBody.innerHTML = '<tr><td colspan="5" class="text-center py-10 text-red-500">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>';
            })
            .finally(() => {
                loadingIndicator.style.display = 'none';
            });
    }

    // Debounce search input to avoid excessive AJAX calls
    searchInput.addEventListener('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            fetchBookings(searchInput.value.trim());
        }, 300);
    });

    // Initial load of all relevant bookings
    fetchBookings();
});
</script>