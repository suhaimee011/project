<?php
// customer/process_booking.php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: dashboard.php'); // หรือ services.php
    exit();
}

// 1. รับข้อมูลจากฟอร์ม
$customerId = $_SESSION['user_id'];
$serviceId = filter_input(INPUT_POST, 'service_id', FILTER_VALIDATE_INT);
$scheduleId = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);

// Basic validation
if (!$serviceId || !$scheduleId) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ข้อมูลการจองไม่ครบถ้วน กรุณาลองใหม่อีกครั้ง'];
    // ถ้า serviceId ไม่มีค่า ให้ส่งกลับไปหน้าหลัก
    $redirect_url = $serviceId ? 'booking.php?service_id=' . $serviceId : 'dashboard.php';
    header('Location: ' . $redirect_url);
    exit();
}

try {
    // ==========================================================
    // ส่วนตรวจสอบกฎการจองตามระยะเวลา (ทำซ้ำอีกครั้งเพื่อความปลอดภัย)
    // ==========================================================
    $stmtNewService = $pdo->prepare("SELECT type FROM services WHERE id = ?");
    $stmtNewService->execute([$serviceId]);
    $newServiceType = $stmtNewService->fetchColumn();

    $stmtLastBooking = $pdo->prepare("
        SELECT b.booking_datetime, s.type AS service_type
        FROM bookings b 
        JOIN services s ON b.service_id = s.id
        WHERE b.customer_id = ? AND b.status IN ('confirmed', 'completed')
        ORDER BY b.booking_datetime DESC LIMIT 1
    ");
    $stmtLastBooking->execute([$customerId]);
    $lastBooking = $stmtLastBooking->fetch(PDO::FETCH_ASSOC);

    if ($lastBooking) {
        $lastBookingTime = new DateTime($lastBooking['booking_datetime']);
        $currentTime = new DateTime();
        $interval = $currentTime->diff($lastBookingTime);
        $hoursSinceLastBooking = ($interval->days * 24) + $interval->h;
        $lastServiceType = $lastBooking['service_type'];

        if ($newServiceType === $lastServiceType && $hoursSinceLastBooking < 48) {
            $remainingHours = 48 - $hoursSinceLastBooking;
            throw new Exception("คุณสามารถจองบริการในหมวดหมู่นี้ได้อีกครั้งในอีก {$remainingHours} ชั่วโมง");
        }
        if ($newServiceType !== $lastServiceType && $hoursSinceLastBooking < 24) {
            $remainingHours = 24 - $hoursSinceLastBooking;
            throw new Exception("คุณสามารถจองบริการในหมวดหมู่อื่นได้อีกครั้งในอีก {$remainingHours} ชั่วโมง");
        }
    }
    // ==========================================================
    // จบส่วนตรวจสอบ
    // ==========================================================
    
    // ถ้าผ่านการตรวจสอบทั้งหมด ให้เริ่มกระบวนการจองด้วย Transaction
    $pdo->beginTransaction();

    // 2. ตรวจสอบว่า slot ยังว่างอยู่จริงหรือไม่ (ป้องกันการจองชนกัน)
    // ใช้ FOR UPDATE เพื่อ lock แถวนี้ ป้องกันไม่ให้คนอื่นมาจองตัดหน้า
    $stmtCheckSlot = $pdo->prepare("SELECT doctor_id, work_date, time_slot FROM doctor_schedules WHERE id = ? AND is_booked = FALSE FOR UPDATE");
    $stmtCheckSlot->execute([$scheduleId]);
    $schedule = $stmtCheckSlot->fetch(PDO::FETCH_ASSOC);

    if (!$schedule) {
        throw new Exception('ขออภัย, เวลานี้ถูกจองไปแล้ว กรุณาเลือกเวลาอื่น');
    }

    // 3. อัปเดตตารางเวลาให้เป็น is_booked = TRUE
    $stmtBookSlot = $pdo->prepare("UPDATE doctor_schedules SET is_booked = TRUE WHERE id = ?");
    $stmtBookSlot->execute([$scheduleId]);

    // 4. สร้างการจองใหม่ในตาราง bookings
    $bookingDateTime = $schedule['work_date'] . ' ' . explode('-', $schedule['time_slot'])[0] . ':00';
    $stmtInsertBooking = $pdo->prepare("
        INSERT INTO bookings (customer_id, doctor_id, service_id, schedule_id, booking_datetime, status)
        VALUES (?, ?, ?, ?, ?, 'confirmed')
    ");
    $stmtInsertBooking->execute([$customerId, $schedule['doctor_id'], $serviceId, $scheduleId, $bookingDateTime]);

    // 5. Commit Transaction เมื่อทุกอย่างสำเร็จ
    $pdo->commit();

    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'การจองของคุณสำเร็จแล้ว! สามารถตรวจสอบได้ที่ประวัติการจอง'];
    header('Location: booking_history.php');
    exit();

} catch (Exception $e) {
    // หากเกิดข้อผิดพลาดใดๆ ให้ Rollback การเปลี่ยนแปลงทั้งหมด
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => $e->getMessage()];
    // ส่งกลับไปหน้าจองบริการเดิมเพื่อให้ลูกค้าลองใหม่
    header('Location: booking.php?service_id=' . $serviceId);
    exit();
}
?>