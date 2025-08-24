<?php
// customer/process_booking.php

require_once '../includes/auth_check.php';
require_once '../config/database.php';

// 1. AUTHENTICATION & INPUT VALIDATION
// =======================================
check_role('customer');

// Must be a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // ** FIXED: Redirect to the new services page **
    header('Location: services.php');
    exit();
}

$customerId = $_SESSION['user_id'];
$scheduleId = $_POST['schedule_id'] ?? null;
$serviceId = $_POST['service_id'] ?? null;

// If required data is missing, redirect back with a generic error
if (empty($scheduleId) || empty($serviceId)) {
    $_SESSION['flash_message'] = [
        'type' => 'error',
        'message' => 'ข้อมูลการจองไม่สมบูรณ์ กรุณาเริ่มต้นใหม่อีกครั้ง'
    ];
    // ** FIXED: Redirect to the new services page **
    header('Location: services.php');
    exit();
}

// 2. DATABASE TRANSACTION
// =======================================
try {
    $pdo->beginTransaction();

    // 2.1) Fetch and lock the selected schedule slot
    $stmt = $pdo->prepare("SELECT doctor_id, work_date, time_slot FROM doctor_schedules WHERE id = ? AND is_booked = FALSE FOR UPDATE");
    $stmt->execute([$scheduleId]);
    $schedule = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$schedule) {
        throw new Exception('ขออภัย, ช่วงเวลานี้ถูกจองไปแล้ว กรุณาเลือกเวลาอื่น');
    }

    $doctorId = $schedule['doctor_id'];
    $bookingDateTimeStr = $schedule['work_date'] . ' ' . explode('-', $schedule['time_slot'])[0] . ':00';
    $newBookingTime = new DateTime($bookingDateTimeStr);

    // 2.2) Check 24/48 hour booking rule
    $stmtService = $pdo->prepare("SELECT type FROM services WHERE id = ?");
    $stmtService->execute([$serviceId]);
    $newServiceType = $stmtService->fetchColumn();

    $stmtLastBooking = $pdo->prepare(
        "SELECT b.booking_datetime, s.type as last_service_type
         FROM bookings b JOIN services s ON b.service_id = s.id
         WHERE b.customer_id = ? AND b.status IN ('confirmed', 'completed')
         ORDER BY b.booking_datetime DESC LIMIT 1"
    );
    $stmtLastBooking->execute([$customerId]);
    $lastBooking = $stmtLastBooking->fetch(PDO::FETCH_ASSOC);

    if ($lastBooking) {
        $lastBookingTime = new DateTime($lastBooking['booking_datetime']);
        $intervalHours = ($newBookingTime->getTimestamp() - $lastBookingTime->getTimestamp()) / 3600;
        $requiredHours = ($newServiceType === $lastBooking['last_service_type']) ? 48 : 24;
        
        if ($intervalHours >= 0 && $intervalHours < $requiredHours) {
            throw new Exception("ไม่สามารถจองได้! คุณต้องรอ {$requiredHours} ชั่วโมงเพื่อจองบริการประเภท" . (($requiredHours == 48) ? "เดียวกัน" : "อื่น"));
        }
    }

    // 2.3) Update schedule to be booked
    $stmtUpdate = $pdo->prepare("UPDATE doctor_schedules SET is_booked = TRUE WHERE id = ?");
    $stmtUpdate->execute([$scheduleId]);

    // 2.4) Create new booking record
    $stmtInsert = $pdo->prepare(
        "INSERT INTO bookings (customer_id, doctor_id, service_id, schedule_id, booking_datetime, status) 
         VALUES (?, ?, ?, ?, ?, 'confirmed')"
    );
    $stmtInsert->execute([$customerId, $doctorId, $serviceId, $scheduleId, $bookingDateTimeStr]);
    
    // 2.5) Commit the transaction if successful
    $pdo->commit();

    // Set success flash message
    $_SESSION['flash_message'] = [
        'type' => 'success',
        'message' => 'การจองของท่านสำเร็จแล้ว! ตรวจสอบรายละเอียดได้ที่นี่'
    ];
    // ** CORRECT: Redirect to the booking history page **
    header('Location: booking_history.php');
    exit();

} catch (Exception $e) {
    // If any error occurs, rollback the transaction
    $pdo->rollBack();
    
    // Set error flash message
    $_SESSION['flash_message'] = [
        'type' => 'error',
        'message' => $e->getMessage() // Show the specific error message
    ];

    // ** FIXED: Redirect back to the specific booking page for the user to try again **
    header('Location: booking.php?service_id=' . $serviceId);
    exit();
}
?>