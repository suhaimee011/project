<?php
// public/ajax/search_bookings.php

header('Content-Type: text/html; charset=utf-8');
require_once '../../includes/auth_check.php';
require_once '../../config/database.php';

check_role('staff');

$searchTerm = $_GET['q'] ?? '';

try {
    // Query to get confirmed bookings that DO NOT have a visit record yet.
    $sql = "
        SELECT 
            b.id AS booking_id,
            b.booking_datetime,
            c.first_name AS customer_fname,
            c.last_name AS customer_lname,
            c.national_id,
            s.name AS service_name,
            d.first_name AS doctor_fname
        FROM bookings b
        JOIN users c ON b.customer_id = c.id
        JOIN users d ON b.doctor_id = d.id
        JOIN services s ON b.service_id = s.id
        LEFT JOIN visits v ON b.id = v.booking_id
        WHERE b.status = 'confirmed'
          AND v.id IS NULL
    ";

    $params = [];
    if (!empty($searchTerm)) {
        $sql .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR c.national_id LIKE ?)";
        $likeTerm = "%" . $searchTerm . "%";
        $params = [$likeTerm, $likeTerm, $likeTerm];
    }
    
    // By default, show today's and future bookings first
    $sql .= " ORDER BY b.booking_datetime ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (empty($bookings)) {
        echo '<tr><td colspan="5" class="text-center py-10 text-gray-500">ไม่พบรายการจองที่ตรงกับเงื่อนไข</td></tr>';
        exit();
    }

    foreach ($bookings as $booking) {
        $bookingDateTime = new DateTime($booking['booking_datetime']);
        $isToday = $bookingDateTime->format('Y-m-d') === date('Y-m-d');
        
        echo '<tr>';
        echo '<td class="px-6 py-4 whitespace-nowrap">';
        echo '<div class="text-sm font-medium text-gray-900">' . htmlspecialchars($booking['customer_fname'] . ' ' . $booking['customer_lname']) . '</div>';
        echo '<div class="text-sm text-gray-500">' . htmlspecialchars($booking['national_id']) . '</div>';
        echo '</td>';
        echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">' . htmlspecialchars($booking['service_name']) . '</td>';
        echo '<td class="px-6 py-4 whitespace-nowrap">';
        if ($isToday) {
            echo '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">วันนี้</span> ';
        }
        echo '<span class="text-sm text-gray-700">' . $bookingDateTime->format('d/m/Y, H:i') . '</span>';
        echo '</td>';
        echo '<td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">' . htmlspecialchars('นพ. ' . $booking['doctor_fname']) . '</td>';
        echo '<td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">';
        echo '<a href="create_visit.php?booking_id=' . $booking['booking_id'] . '" class="primary-bg text-white font-bold py-2 px-4 rounded-md hover:opacity-90">สร้าง Visit</a>';
        echo '</td>';
        echo '</tr>';
    }

} catch (PDOException $e) {
    echo '<tr><td colspan="5" class="text-center py-10 text-red-500">Database Error: ' . $e->getMessage() . '</td></tr>';
}