<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('doctor');
$doctorId = $_SESSION['user_id'];

// Helper function remains the same...
function formatThaiDateTime($dateTimeString) {
    if (!$dateTimeString) return ['date' => '', 'time' => ''];
    $thai_months = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    try {
        $date = new DateTime($dateTimeString);
        $day = $date->format('j');
        $month = (int)$date->format('n');
        $year = (int)$date->format('Y') + 543;
        $time = $date->format('H:i');
        
        return [
            'date' => "$day {$thai_months[$month]} $year",
            'time' => "เวลา $time น."
        ];
    } catch (Exception $e) {
        return ['date' => 'Invalid date', 'time' => ''];
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT 
            b.id, b.booking_datetime, b.status,
            c.first_name, c.last_name, c.phone,
            s.name AS service_name
        FROM bookings b
        JOIN users c ON b.customer_id = c.id
        JOIN services s ON b.service_id = s.id
        WHERE b.doctor_id = ?
        ORDER BY b.booking_datetime DESC
    ");
    $stmt->execute([$doctorId]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage());
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Main content wrapper -->
<div class="flex flex-col flex-1 w-full overflow-y-auto">
    
    <!-- Navbar -->
    <?php include '../includes/navbar_internal.php'; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6 md:p-10 bg-gray-50">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">รายการนัดหมายของฉัน</h1>
            <p class="text-gray-500 mt-1">ภาพรวมนัดหมายทั้งหมดที่ลูกค้าทำการจองกับคุณ</p>
        </header>

        <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg">
            <h2 class="text-xl font-bold text-gray-700 mb-4">ตารางนัดหมาย</h2>
            <div class="overflow-x-auto">
                <?php if (empty($bookings)): ?>
                    <div class="text-center py-16">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <h3 class="mt-2 text-lg font-medium text-gray-900">ยังไม่มีการนัดหมาย</h3>
                        <p class="mt-1 text-sm text-gray-500">เมื่อมีลูกค้าทำการจองกับคุณ รายการจะแสดงที่นี่</p>
                    </div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">วันและเวลา</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ข้อมูลลูกค้า</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">บริการ</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">สถานะ</th>
                            <!-- ** REMOVED: Action column is no longer needed ** -->
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($bookings as $booking): ?>
                        <?php
                            $status_map = [
                                // 'pending' can be removed if you have no old data, but it's safe to leave
                                'pending' => ['text' => 'รออนุมัติ', 'class' => 'bg-yellow-100 text-yellow-800'], 
                                'confirmed' => ['text' => 'ยืนยันแล้ว', 'class' => 'bg-blue-100 text-blue-800'],
                                'completed' => ['text' => 'เสร็จสิ้น', 'class' => 'bg-green-100 text-green-800'],
                                'cancelled_by_customer' => ['text' => 'ลูกค้ายกเลิก', 'class' => 'bg-yellow-100 text-yellow-800'],
                                'cancelled_by_system' => ['text' => 'ระบบยกเลิก', 'class' => 'bg-red-100 text-red-800'],
                            ];
                            $current_status = $status_map[$booking['status']] ?? ['text' => 'ไม่ระบุ', 'class' => 'bg-gray-100 text-gray-800'];
                            $formattedDateTime = formatThaiDateTime($booking['booking_datetime']);
                        ?>
                            <tr class="transition-colors hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900"><?= $formattedDateTime['date'] ?></div>
                                    <div class="text-sm text-gray-500"><?= $formattedDateTime['time'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></div>
                                    <div class="text-sm text-gray-500"><?= htmlspecialchars($booking['phone']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?= htmlspecialchars($booking['service_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $current_status['class'] ?>">
                                        <?= $current_status['text'] ?>
                                    </span>
                                </td>
                                <!-- ** REMOVED: Action buttons cell is no longer needed ** -->
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<?php // include '../includes/footer_internal.php'; ?>