<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Ensure the user is a doctor
check_role('doctor');
$doctorId = $_SESSION['user_id'];

// Check if the request method is POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize and validate input
    $bookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $newStatus = filter_input(INPUT_POST, 'new_status', FILTER_SANITIZE_STRING);

    // List of allowed statuses to be set by a doctor
    $allowed_statuses = ['confirmed', 'cancelled_by_doctor'];

    if ($bookingId && $newStatus && in_array($newStatus, $allowed_statuses)) {
        try {
            // **Security Check**: Verify that this booking belongs to the logged-in doctor
            // This prevents a doctor from updating another doctor's bookings
            $checkStmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND doctor_id = ? AND status = 'pending'");
            $checkStmt->execute([$bookingId, $doctorId]);
            $booking = $checkStmt->fetch();

            if ($booking) {
                // If the booking exists, belongs to this doctor, and is pending, then update it
                $updateStmt = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
                $updateStmt->execute([$newStatus, $bookingId]);

                // Optional: Set a success message in the session
                $_SESSION['success_message'] = "สถานะนัดหมายได้รับการอัปเดตเรียบร้อยแล้ว";
            } else {
                // Optional: Set an error message
                $_SESSION['error_message'] = "ไม่สามารถอัปเดตสถานะนัดหมายได้ หรือนัดหมายนี้ไม่ใช่ของคุณ";
            }
        } catch (PDOException $e) {
            // Handle database errors
            // In a real application, you might want to log this error instead of showing it
            $_SESSION['error_message'] = "เกิดข้อผิดพลาดกับฐานข้อมูล: " . $e->getMessage();
        }
    } else {
        // Invalid input
        $_SESSION['error_message'] = "ข้อมูลที่ส่งมาไม่ถูกต้อง";
    }
} else {
    // Redirect if not a POST request
    $_SESSION['error_message'] = "การเข้าถึงไม่ถูกต้อง";
}

// Redirect back to the bookings page
header("Location: my_bookings.php");
exit();
?>