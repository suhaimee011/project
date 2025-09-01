<?php
// public/ajax/search_bookings.php

header('Content-Type: text/html; charset=utf-8');
session_start();
require_once '../../config/database.php';

// ตรวจสอบสิทธิ์
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff' || empty($_SESSION['user_specialty'])) {
    // ***** จุดแก้ไขที่ 1: ส่งกลับเป็น TR เสมอ *****
    echo '<tr><td colspan="5" class="text-center py-10 text-red-500">คุณไม่มีสิทธิ์ในการดูข้อมูลนี้ หรือยังไม่ได้กำหนดขอบเขตหน้าที่</td></tr>';
    exit();
}

$staff_specialty = $_SESSION['user_specialty'];
$searchTerm = $_GET['q'] ?? '';

try {
    // Query เดิมถูกต้องแล้ว
    $sql = "
        SELECT 
            b.id AS booking_id,
            b.booking_datetime,
            c.first_name AS customer_fname,
            c.last_name AS customer_lname,
            c.national_id,
            s.name AS service_name,
            d.first_name AS doctor_fname,
            d.last_name AS doctor_lname
        FROM bookings b
        JOIN users c ON b.customer_id = c.id
        JOIN users d ON b.doctor_id = d.id
        JOIN services s ON b.service_id = s.id
        LEFT JOIN visits v ON b.id = v.booking_id
        WHERE b.status = 'confirmed'
          AND v.id IS NULL
          AND s.type = ?
    ";

    $params = [$staff_specialty];

    if (!empty($searchTerm)) {
        $sql .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR c.national_id LIKE ?)";
        $likeTerm = "%" . $searchTerm . "%";
        $params[] = $likeTerm;
        $params[] = $likeTerm;
        $params[] = $likeTerm;
    }
    
    $sql .= " ORDER BY b.booking_datetime ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ***** จุดแก้ไขที่ 2: ตรวจสอบผลลัพธ์และส่ง TR กลับไปเสมอ *****
    if (empty($bookings)) {
        // ถ้าไม่พบข้อมูล ให้ส่ง TR พร้อมข้อความแจ้งเตือนกลับไป
        echo '<tr><td colspan="5" class="text-center py-10 text-gray-500">ไม่พบรายการจองที่ตรงกับเงื่อนไขสำหรับแผนกของคุณ</td></tr>';
        exit();
    }

    // ถ้าพบข้อมูล ให้สร้าง TR สำหรับแต่ละรายการ (โค้ดส่วนนี้เหมือนเดิม แต่มีการปรับปรุงเล็กน้อย)
    foreach ($bookings as $booking) {
        $bookingDateTime = new DateTime($booking['booking_datetime']);
        $isToday = $bookingDateTime->format('Y-m-d') === date('Y-m-d');
        
        echo '<tr>';
        echo '  <td class="px-6 py-4 whitespace-nowrap">';
        echo '    <div class="text-sm font-medium text-gray-900">' . htmlspecialchars($booking['customer_fname'] . ' ' . $booking['customer_lname']) . '</div>';
        echo '    <div class="text-sm text-gray-500">' . htmlspecialchars($booking['national_id']) . '</div>';
        echo '  </td>';
        echo '  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">' . htmlspecialchars($booking['service_name']) . '</td>';
        echo '  <td class="px-6 py-4 whitespace-nowrap">';
        if ($isToday) {
            echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">วันนี้</span> ';
        }
        echo '    <span class="text-sm text-gray-700">' . $bookingDateTime->format('d/m/Y, H:i') . '</span>';
        echo '  </td>';
        echo '  <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">' . htmlspecialchars($booking['doctor_fname'] . ' ' . $booking['doctor_lname']) . '</td>';
        echo '  <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">';
        echo '    <a href="create_visit.php?booking_id=' . $booking['booking_id'] . '" class="text-white bg-green-500 hover:bg-green-600 font-bold py-2 px-4 rounded-md transition duration-150 ease-in-out">สร้าง Visit</a>';
        echo '    <a href="update_booking_status.php?id=' . $booking['booking_id'] . '&status=cancelled_by_system" class="text-white bg-red-500 hover:bg-red-600 font-bold py-2 px-4 rounded-md transition duration-150 ease-in-out ml-2" onclick="return confirm(\'คุณต้องการยกเลิกการจองนี้ใช่หรือไม่?\');">ยกเลิก</a>';
        echo '  </td>';
        echo '</tr>';
    }

} catch (PDOException $e) {
    error_log("Database Error in search_bookings.php: " . $e->getMessage());
    // ***** จุดแก้ไขที่ 3: ส่งกลับเป็น TR เสมอ *****
    echo '<tr><td colspan="5" class="text-center py-10 text-red-500">เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล</td></tr>';
}
?>