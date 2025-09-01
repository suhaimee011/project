<?php
// staff/process_visit.php

require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: booking_list.php');
    exit();
}

// 1. Sanitize and Validate Inputs
$bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
$staffId = filter_input(INPUT_POST, 'staff_id', FILTER_VALIDATE_INT);
$weight = filter_input(INPUT_POST, 'weight_kg', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
$height = filter_input(INPUT_POST, 'height_cm', FILTER_VALIDATE_FLOAT, FILTER_FLAG_ALLOW_FRACTION);
$bp = filter_input(INPUT_POST, 'blood_pressure', FILTER_SANITIZE_STRING);
$symptoms = filter_input(INPUT_POST, 'symptoms', FILTER_SANITIZE_STRING);
$medications = $_POST['medications'] ?? [];

if (!$bookingId || !$staffId) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ข้อมูลไม่ถูกต้อง'];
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


    // Validate medication count server-side
    if (count($medications) > 3) {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'คุณเลือกยาเกิน 3 รายการ'];
        header('Location: create_visit.php?booking_id=' . $bookingId);
        exit();
    }

    // 2. Database Transaction
    $pdo->beginTransaction();
    
    // 2.1) Insert into visits table
    $sqlVisit = "INSERT INTO visits (booking_id, staff_id, weight_kg, height_cm, blood_pressure, symptoms) VALUES (?, ?, ?, ?, ?, ?)";
    $stmtVisit = $pdo->prepare($sqlVisit);
    $stmtVisit->execute([$bookingId, $staffId, $weight, $height, $bp, $symptoms]);
    $visitId = $pdo->lastInsertId();

    // 2.2) Insert into visit_medications if any
    if (!empty($medications)) {
        $sqlMeds = "INSERT INTO visit_medications (visit_id, medication_id) VALUES (?, ?)";
        $stmtMeds = $pdo->prepare($sqlMeds);
        foreach ($medications as $medId) {
            $stmtMeds->execute([$visitId, $medId]);
        }
    }
    
    // 2.3) Update booking status to 'completed'
    $sqlBooking = "UPDATE bookings SET status = 'completed' WHERE id = ?";
    $stmtBooking = $pdo->prepare($sqlBooking);
    $stmtBooking->execute([$bookingId]);

    // 2.4) Commit transaction
    $pdo->commit();

    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'บันทึก Visit สำเร็จ'];
    header('Location: booking_list.php');
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage()];
    header('Location: create_visit.php?booking_id=' . $bookingId);
    exit();
}