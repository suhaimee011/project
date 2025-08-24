<?php
// includes/auth_check.php

// เริ่ม session ทุกครั้งที่เรียกใช้ไฟล์นี้
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * ตรวจสอบว่าผู้ใช้ล็อคอินเข้าระบบหรือยัง
 * ถ้ายังไม่ล็อคอิน จะส่งกลับไปหน้า login
 */
function check_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

/**
 * ตรวจสอบว่าผู้ใช้มีสิทธิ์ (role) ที่ถูกต้องหรือไม่
 * @param string|array $required_role สิทธิ์ที่ต้องการ เช่น 'customer' หรือ ['admin', 'executive']
 */
function check_role($required_role) {
    // ตรวจสอบการล็อคอินก่อนเป็นอันดับแรก
    check_login();

    // แปลง string เป็น array เพื่อให้รองรับได้ทั้งสองแบบ
    if (!is_array($required_role)) {
        $required_role = [$required_role];
    }

    // ตรวจสอบว่า role ของผู้ใช้ อยู่ในกลุ่มที่ได้รับอนุญาตหรือไม่
    if (!isset($_SESSION['user_role']) || !in_array($_SESSION['user_role'], $required_role)) {
        // หากไม่มีสิทธิ์ ให้ส่งกลับไปหน้าแรก (index.php จะจัดการส่งไปหน้า dashboard ของ role นั้นๆเอง)
        // หรือจะส่งไปหน้า "Access Denied" ก็ได้
        // ในที่นี้เลือก logout เพื่อความปลอดภัยสูงสุด
        header('Location: ../logout.php');
        exit();
    }
}
?>