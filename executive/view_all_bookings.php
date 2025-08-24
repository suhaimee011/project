<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role(['executive', 'admin']); 

try {
    $stmt = $pdo->query("
        SELECT 
            b.id, b.booking_datetime, b.status,
            s.name AS service_name, s.price,
            c.first_name AS customer_fname, c.last_name AS customer_lname,
            d.first_name AS doctor_fname, d.last_name AS doctor_lname
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        JOIN users c ON b.customer_id = c.id
        JOIN users d ON b.doctor_id = d.id
        ORDER BY b.booking_datetime DESC
    ");
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Error: " . $e->getMessage()); }
?>
<?php include '../includes/header_internal.php'; ?>

<?php
    // Dynamically include sidebar based on role
    if ($_SESSION['user_role'] === 'executive') {
        include '../includes/sidebar.php'; 
    }
?>

<!-- Main content wrapper -->
<div class="flex flex-col flex-1 w-full overflow-y-auto">
    
    <!-- Navbar -->
    <?php include '../includes/navbar_internal.php'; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">ภาพรวมการจองทั้งหมด</h1>
            <p class="text-gray-500 mt-1">แสดงข้อมูลการจองทุกรายการในระบบ (Read-only)</p>
        </header>

        <div class="bg-white p-6 rounded-xl shadow-lg">
            <div class="overflow-x-auto">
                <?php if (empty($bookings)): ?>
                    <div class="text-center py-16">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                        <h3 class="mt-2 text-lg font-medium text-gray-900">ยังไม่มีข้อมูลการจอง</h3>
                        <p class="mt-1 text-sm text-gray-500">เมื่อมีลูกค้าทำการจอง รายการจะแสดงที่นี่</p>
                    </div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วัน-เวลา</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลูกค้า</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">บริการ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">แพทย์</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800 font-medium"><?= (new DateTime($booking['booking_datetime']))->format('d M Y, H:i') ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800"><?= htmlspecialchars($booking['customer_fname'] . ' ' . $booking['customer_lname']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800"><?= htmlspecialchars($booking['service_name']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800"><?= htmlspecialchars($booking['doctor_fname'] . ' ' . $booking['doctor_lname']) ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                        $status = $booking['status'];
                                        $status_text = ''; $status_class = '';
                                        switch ($status) {
                                            case 'confirmed': $status_class = 'bg-blue-100 text-blue-800'; $status_text = 'ยืนยันแล้ว'; break;
                                            case 'completed': $status_class = 'bg-green-100 text-green-800'; $status_text = 'เสร็จสิ้น'; break;
                                            case 'cancelled_by_customer': $status_class = 'bg-red-100 text-red-800'; $status_text = 'ลูกค้ายกเลิก'; break;
                                            case 'cancelled_by_system': $status_class = 'bg-gray-100 text-gray-800'; $status_text = 'ยกเลิกโดยระบบ'; break;
                                        }
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_class ?>">
                                        <?= $status_text ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>