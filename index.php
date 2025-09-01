<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['user_role'];

switch ($role) {
    case 'customer':
        header('Location: customer/services.php');
        break;
    case 'staff':
        header('Location: staff/booking_list.php');
        break;
    case 'doctor':
        header('Location: doctor/my_bookings.php');
        break;
    case 'executive':
        header('Location: executive/dashboard.php');
        break;
    case 'registrar':
        header('Location: registrar/approve_user.php');
        break;
    case 'admin':
        header('Location: admin/dashboard.php');
        break;
    default:
        // ถ้ามี role แปลกๆ ให้ logout
        header('Location: logout.php');
        break;
}
exit();
?>