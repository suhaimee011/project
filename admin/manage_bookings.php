<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

// ** NEW: Helper function for formatting date and time to Thai format **
function formatThaiDateTime($dateTimeString) {
    if (!$dateTimeString) return ['date' => '', 'time' => ''];
    $thai_months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน',
        7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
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

// Cancellation logic (remains the same)
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $bookingIdToCancel = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($bookingIdToCancel) {
        $pdo->beginTransaction();
        try {
            $stmtBooking = $pdo->prepare("SELECT schedule_id, status FROM bookings WHERE id = ?");
            $stmtBooking->execute([$bookingIdToCancel]);
            $booking = $stmtBooking->fetch(PDO::FETCH_ASSOC);
            if ($booking && $booking['status'] === 'confirmed') {
                $stmtUpdateBooking = $pdo->prepare("UPDATE bookings SET status = 'cancelled_by_system' WHERE id = ?");
                $stmtUpdateBooking->execute([$bookingIdToCancel]);
                $stmtUpdateSchedule = $pdo->prepare("UPDATE doctor_schedules SET is_booked = FALSE WHERE id = ?");
                $stmtUpdateSchedule->execute([$booking['schedule_id']]);
                $pdo->commit();
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'ยกเลิกการจองสำเร็จ'];
            } else {
                throw new Exception('ไม่สามารถยกเลิกการจองนี้ได้ (อาจถูกยกเลิกไปแล้วหรือไม่อยู่ในสถานะที่ยกเลิกได้)');
            }
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
    }
    header('Location: manage_bookings.php');
    exit();
}

// Data fetching (remains the same)
$bookings = $pdo->query("
    SELECT b.id, b.booking_datetime, b.status, 
           c.first_name AS customer_fname, c.last_name AS customer_lname, 
           d.first_name AS doctor_fname, d.last_name AS doctor_lname
    FROM bookings b 
    JOIN users c ON b.customer_id = c.id 
    JOIN users d ON b.doctor_id = d.id 
    ORDER BY b.booking_datetime DESC
")->fetchAll(PDO::FETCH_ASSOC);

?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="flex flex-col flex-1 w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10 bg-gray-50">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการการจองทั้งหมด</h1>
            <p class="text-gray-500 mt-1">ดูภาพรวมและยกเลิกการจองในกรณีฉุกเฉิน</p>
        </header>
        
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-6">
            <?php 
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = ($message_type === 'success') ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 'bg-red-100 border-l-4 border-red-500 text-red-700';
            ?>
            <div class="p-4 rounded-r-lg shadow-sm <?= $alert_class ?>" role="alert">
                <p class="font-bold"><?= $message_type === 'success' ? 'สำเร็จ!' : 'เกิดข้อผิดพลาด' ?></p>
                <p class="text-sm"><?= htmlspecialchars($message_text) ?></p>
            </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg">
            <h2 class="text-xl font-bold text-gray-700 mb-4">รายการจองล่าสุด</h2>
            <div class="overflow-x-auto">
                <?php if (empty($bookings)): ?>
                    <!-- ** NEW: Empty state display ** -->
                    <div class="text-center py-16">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                        <h3 class="mt-2 text-lg font-medium text-gray-900">ไม่พบข้อมูลการจอง</h3>
                        <p class="mt-1 text-sm text-gray-500">ยังไม่มีการจองใดๆ ในระบบ</p>
                    </div>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">วัน-เวลา นัดหมาย</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ลูกค้า</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ผู้ให้บริการ</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">สถานะ</th>
                            <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($bookings as $booking): ?>
                        <?php
                            // ** NEW: Prepare status and date data for cleaner HTML **
                            $status_map = [
                                'confirmed' => ['text' => 'ยืนยันแล้ว', 'class' => 'bg-blue-100 text-blue-800'],
                                'completed' => ['text' => 'เสร็จสิ้น', 'class' => 'bg-green-100 text-green-800'],
                                'cancelled_by_customer' => ['text' => 'ลูกค้ายกเลิก', 'class' => 'bg-yellow-100 text-yellow-800'],
                                'cancelled_by_system' => ['text' => 'ระบบยกเลิก', 'class' => 'bg-red-100 text-red-800'],
                            ];
                            $current_status = $status_map[$booking['status']] ?? ['text' => 'ไม่ระบุ', 'class' => 'bg-gray-100 text-gray-800'];
                            $formattedDateTime = formatThaiDateTime($booking['booking_datetime']);
                        ?>
                        <!-- ** REDESIGNED: Added hover effect to table row ** -->
                        <tr class="transition-colors hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold text-gray-900"><?= $formattedDateTime['date'] ?></div>
                                <div class="text-sm text-gray-500"><?= $formattedDateTime['time'] ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                <?= htmlspecialchars($booking['customer_fname'] . ' ' . $booking['customer_lname']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                <?= htmlspecialchars($booking['doctor_fname'] . ' ' . $booking['doctor_lname']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $current_status['class'] ?>">
                                    <?= $current_status['text'] ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <?php if ($booking['status'] === 'confirmed'): ?>
                                    <!-- ** REDESIGNED: Cancel link is now a styled button ** -->
                                    <a href="manage_bookings.php?action=cancel&id=<?= $booking['id'] ?>" 
                                       class="inline-block bg-red-100 text-red-700 hover:bg-red-200 font-medium py-1 px-3 rounded-full text-xs transition-colors"
                                       onclick="return confirm('คุณแน่ใจหรือไม่ที่จะยกเลิกการจองนี้?')">
                                       ยกเลิก
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 text-xs">N/A</span>
                                <?php endif; ?>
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

<?php // include '../includes/footer_internal.php'; ?>