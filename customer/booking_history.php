<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('customer');
$customerId = $_SESSION['user_id'];
$today = new DateTime();

function formatThaiDate($dateString) {
    if (!$dateString) return '';
    $thai_months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน',
        7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
    ];
    try {
        $date = new DateTime($dateString);
        $day = $date->format('j');
        $month = (int)$date->format('n');
        $year = (int)$date->format('Y') + 543;
        return "$day {$thai_months[$month]} $year";
    } catch (Exception $e) { return 'Invalid date'; }
}

// Handle Cancellation Action
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['booking_id'])) {
    $bookingIdToCancel = filter_var($_GET['booking_id'], FILTER_VALIDATE_INT);
    if ($bookingIdToCancel) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT id, schedule_id, booking_datetime, status FROM bookings WHERE id = ? AND customer_id = ?");
            $stmt->execute([$bookingIdToCancel, $customerId]);
            $booking = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$booking) throw new Exception("ไม่พบรายการจอง หรือคุณไม่มีสิทธิ์ยกเลิกรายการนี้");
            if ($booking['status'] !== 'confirmed') throw new Exception("ไม่สามารถยกเลิกรายการที่ถูกยกเลิกไปแล้วหรือเสร็จสิ้นแล้วได้");
            
            $bookingDate = new DateTime($booking['booking_datetime']);
            $bookingDateOnly = new DateTime($bookingDate->format('Y-m-d'));
            $todayOnly = new DateTime($today->format('Y-m-d'));
            $interval = $todayOnly->diff($bookingDateOnly);
            $daysDifference = (int)$interval->format('%r%a');

            if ($daysDifference < 2) throw new Exception("ไม่สามารถยกเลิกการจองได้ เนื่องจากเหลือเวลาไม่ถึง 2 วันก่อนวันนัดหมาย");

            $stmtUpdateBooking = $pdo->prepare("UPDATE bookings SET status = 'cancelled_by_customer' WHERE id = ?");
            $stmtUpdateBooking->execute([$bookingIdToCancel]);
            
            $stmtUpdateSchedule = $pdo->prepare("UPDATE doctor_schedules SET is_booked = FALSE WHERE id = ?");
            $stmtUpdateSchedule->execute([$booking['schedule_id']]);

            $pdo->commit();
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'ยกเลิกการจองสำเร็จแล้ว'];
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => $e->getMessage()];
        }
    } else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ID การจองไม่ถูกต้อง'];
    }
    header('Location: booking_history.php');
    exit();
}

// ***** จุดแก้ไข: ปรับปรุง SQL Query เพื่อดึงราคาตามสิทธิ์ *****
try {
    // 1. ดึงสิทธิ์ของลูกค้าก่อน
    $stmtPrivilege = $pdo->prepare("SELECT privilege FROM users WHERE id = ?");
    $stmtPrivilege->execute([$customerId]);
    $customer_privilege = $stmtPrivilege->fetchColumn() ?: 'ชำระเอง';

    // 2. ใช้ LEFT JOIN เพื่อหาราคาที่ถูกต้อง
    $stmt = $pdo->prepare("
        SELECT 
            b.id, b.booking_datetime, b.status, 
            s.name AS service_name, 
            CONCAT(d.first_name, ' ', d.last_name) AS doctor_name,
            -- ใช้ COALESCE เพื่อเลือกระหว่างราคาพิเศษกับราคาเต็ม
            COALESCE(pp.price, s.price) AS final_price 
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        JOIN users d ON b.doctor_id = d.id
        LEFT JOIN privilege_pricing pp ON b.service_id = pp.service_id AND pp.privilege_name = ?
        WHERE b.customer_id = ?
        ORDER BY b.booking_datetime DESC
    ");
    $stmt->execute([$customer_privilege, $customerId]);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงประวัติการจอง: " . $e->getMessage());
}

?>
<?php include '../includes/header_customer.php'; ?>
<?php include '../includes/navbar_customer.php'; ?>

<body class="bg-gray-100">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <header class="text-center mb-12">
            <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">ประวัติการจอง</h1>
            <p class="mt-2 text-lg text-gray-600">รายการนัดหมายทั้งหมดของคุณทั้งในอดีตและอนาคต</p>
        </header>

        <!-- Flash Message Display -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="max-w-4xl mx-auto mb-8">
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

        <div class="max-w-6xl mx-auto bg-white p-6 md:p-8 rounded-2xl shadow-lg">
            <div class="overflow-x-auto">
                <?php if (empty($bookings)): ?>
                    <p class="text-center text-gray-500 py-12">คุณยังไม่มีประวัติการจอง</p>
                <?php else: ?>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">วันและเวลา</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">บริการ (ราคาที่ชำระ)</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ผู้ให้บริการ</th>
                            <th scope="col" class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">สถานะ</th>
                            <th scope="col" class="relative px-6 py-3"><span class="sr-only">Action</span></th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($bookings as $booking): ?>
                            <?php
                                $status_map = [
                                    'pending' => ['text' => 'รออนุมัติ', 'class' => 'bg-yellow-100 text-yellow-800'],
                                    'confirmed' => ['text' => 'ยืนยันแล้ว', 'class' => 'bg-blue-100 text-blue-800'],
                                    'completed' => ['text' => 'เสร็จสิ้น', 'class' => 'bg-green-100 text-green-800'],
                                    'cancelled_by_customer' => ['text' => 'ยกเลิกโดยลูกค้า', 'class' => 'bg-red-100 text-red-800'],
                                    'cancelled_by_system' => ['text' => 'ยกเลิกโดยระบบ', 'class' => 'bg-gray-200 text-gray-800'],
                                ];
                                $current_status = $status_map[$booking['status']] ?? ['text' => 'ไม่ระบุ', 'class' => 'bg-gray-100 text-gray-800'];
                            ?>
                            <tr class="transition-colors hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900"><?= formatThaiDate($booking['booking_datetime']) ?></div>
                                    <div class="text-sm text-gray-500">เวลา <?= (new DateTime($booking['booking_datetime']))->format('H:i') ?> น.</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900 font-medium"><?= htmlspecialchars($booking['service_name']) ?></div>
                                    <!-- ***** จุดแก้ไข: แสดง final_price ที่ได้จาก Query ใหม่ ***** -->
                                    <div class="text-sm text-gray-500"><?= number_format($booking['final_price'], 2) ?> บาท</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                    <?= htmlspecialchars($booking['doctor_name']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $current_status['class'] ?>">
                                        <?= $current_status['text'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <?php
                                        $can_cancel = false;
                                        if ($booking['status'] === 'confirmed') {
                                            $bookingDate = new DateTime($booking['booking_datetime']);
                                            $bookingDateOnly = new DateTime($bookingDate->format('Y-m-d'));
                                            $todayOnly = new DateTime($today->format('Y-m-d'));
                                            $interval = $todayOnly->diff($bookingDateOnly);
                                            if ((int)$interval->format('%r%a') >= 2) {
                                                $can_cancel = true;
                                            }
                                        }
                                        if ($can_cancel):
                                    ?>
                                        <a href="booking_history.php?action=cancel&booking_id=<?= $booking['id'] ?>" 
                                           class="inline-block bg-red-100 text-red-700 hover:bg-red-200 font-medium py-1 px-3 rounded-full text-xs transition-colors" 
                                           onclick="return confirm('คุณต้องการยกเลิกการจองนี้ใช่หรือไม่?')">ยกเลิกนัด</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
<?php include '../includes/footer.php'; ?>