<?php
// /staff/update_booking_status.php

require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('staff');

// 1. รับและตรวจสอบ Input
$bookingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$newStatus = filter_input(INPUT_GET, 'status', FILTER_SANITIZE_STRING);

// 2. ตรวจสอบความถูกต้องของข้อมูลที่รับมา
if (!$bookingId || !in_array($newStatus, ['completed', 'cancelled_by_system'])) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ข้อมูลที่ส่งมาไม่ถูกต้อง'];
    header('Location: booking_list.php');
    exit();
}

// ***** จุดที่เพิ่มเติม: โค้ดตรวจสอบสิทธิ์ *****
$staff_specialty = $_SESSION['user_specialty'] ?? null;
if (!$staff_specialty) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่พบการกำหนดขอบเขตหน้าที่ของคุณ'];
    header('Location: booking_list.php');
    exit();
}

try {
    // ตรวจสอบว่า bookingId ที่ส่งมา ตรงกับประเภทที่ staff รับผิดชอบหรือไม่
    $stmtCheckAuth = $pdo->prepare("SELECT s.type FROM bookings b JOIN services s ON b.service_id = s.id WHERE b.id = ?");
    $stmtCheckAuth->execute([$bookingId]);
    $booking_service_type = $stmtCheckAuth->fetchColumn();

    if (!$booking_service_type || $booking_service_type !== $staff_specialty) {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'คุณไม่มีสิทธิ์จัดการการจองนี้'];
        header('Location: booking_list.php');
        exit();
    }
    // ***** จบส่วนที่เพิ่มเติม *****


    // 3. เริ่ม Transaction เพื่อความปลอดภัย
    $pdo->beginTransaction();

    // ดึงข้อมูลการจองเพื่อเอา schedule_id มาใช้ในกรณีที่ยกเลิก
    $stmtCheck = $pdo->prepare("SELECT schedule_id, status FROM bookings WHERE id = ?");
    $stmtCheck->execute([$bookingId]);
    $booking = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    // ตรวจสอบว่าการจองนี้ยังอยู่ในสถานะที่จัดการได้
    if (!$booking || $booking['status'] !== 'confirmed') {
        throw new Exception('ไม่สามารถอัปเดตสถานะของการจองนี้ได้ (อาจถูกจัดการไปแล้ว)');
    }

    // 4. อัปเดตสถานะการจอง
    $stmtUpdateBooking = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
    $stmtUpdateBooking->execute([$newStatus, $bookingId]);

    // 5. ถ้าเป็นการยกเลิก ให้คืน Slot เวลาให้ว่างด้วย
    if ($newStatus === 'cancelled_by_system') {
        $stmtUpdateSchedule = $pdo->prepare("UPDATE doctor_schedules SET is_booked = FALSE WHERE id = ?");
        $stmtUpdateSchedule->execute([$booking['schedule_id']]);
    }

    // 6. Commit Transaction
    $pdo->commit();

    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตสถานะการจองสำเร็จ!'];

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
}

// 7. กลับไปยังหน้ารายการจอง
header('Location: booking_list.php');
exit();