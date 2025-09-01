<?php
// public/ajax/get_doctors.php
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// รับค่าและตรวจสอบ Input พื้นฐาน
$date = $_GET['date'] ?? null;
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
$customerId = $_SESSION['user_id'] ?? null;

if (!$date || !$serviceId || !$customerId) {
    echo json_encode(['error' => 'ข้อมูลไม่สมบูรณ์ (ขาด วันที่, บริการ, หรือ ID ลูกค้า)']);
    exit();
}

try {
    // ดึงข้อมูลประเภทของ "บริการใหม่" ที่กำลังจะจอง
    $stmtNewService = $pdo->prepare("SELECT type FROM services WHERE id = ?");
    $stmtNewService->execute([$serviceId]);
    $newServiceType = $stmtNewService->fetchColumn();
    if (!$newServiceType) {
        echo json_encode(['error' => 'ไม่พบประเภทของบริการที่เลือก']);
        exit();
    }

    // ==========================================================
    // ส่วนตรวจสอบกฎการจองตามระยะเวลา
    // ==========================================================
    
    // 1. ค้นหา "การจองครั้งล่าสุด" ที่ยืนยันแล้วของลูกค้าคนนี้
    $stmtLastBooking = $pdo->prepare("
        SELECT b.booking_datetime, s.type AS service_type
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.customer_id = ? AND b.status IN ('confirmed', 'completed')
        ORDER BY b.booking_datetime DESC
        LIMIT 1
    ");
    $stmtLastBooking->execute([$customerId]);
    $lastBooking = $stmtLastBooking->fetch(PDO::FETCH_ASSOC);

    // 2. ถ้ามีการจองล่าสุดอยู่ ให้เริ่มตรวจสอบเงื่อนไข
    if ($lastBooking) {
        $lastBookingTime = new DateTime($lastBooking['booking_datetime']);
        $currentTime = new DateTime();
        $interval = $currentTime->diff($lastBookingTime);
        $hoursSinceLastBooking = ($interval->days * 24) + $interval->h;
        $lastServiceType = $lastBooking['service_type'];

        // 3. ตรวจสอบเงื่อนไขตามประเภทบริการ
        // กรณีที่ 1: จอง "ประเภทเดียวกัน" ต้องรอ 48 ชั่วโมง
        if ($newServiceType === $lastServiceType && $hoursSinceLastBooking < 48) {
            $remainingHours = 48 - $hoursSinceLastBooking;
            echo json_encode(['error' => "คุณเพิ่งจองบริการในหมวดหมู่นี้ไป กรุณารออีกประมาณ {$remainingHours} ชั่วโมง จึงจะสามารถจองบริการในหมวดหมู่นี้ได้อีกครั้ง"]);
            exit();
        }

        // กรณีที่ 2: จอง "คนละประเภท" ต้องรอ 24 ชั่วโมง
        if ($newServiceType !== $lastServiceType && $hoursSinceLastBooking < 24) {
            $remainingHours = 24 - $hoursSinceLastBooking;
            echo json_encode(['error' => "คุณเพิ่งจองบริการไปล่าสุด กรุณารออีกประมาณ {$remainingHours} ชั่วโมง จึงจะสามารถจองบริการในหมวดหมู่อื่นได้"]);
            exit();
        }
    }
    // ==========================================================
    // จบส่วนตรวจสอบ
    // ==========================================================

    // ถ้าผ่านการตรวจสอบทั้งหมด ให้ค้นหาหมอและเวลาว่างตามปกติ
    $sql = "
        SELECT 
            u.id as doctor_id,
            CONCAT(u.first_name, ' ', u.last_name) as doctor_name,
            ds.id as schedule_id,
            ds.time_slot
        FROM doctor_schedules ds
        JOIN users u ON ds.doctor_id = u.id
        WHERE ds.work_date = ? 
          AND ds.is_booked = FALSE
          AND u.role = 'doctor'
          AND u.specialty = ?
        ORDER BY u.id, ds.time_slot
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date, $newServiceType]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $doctors = [];
    foreach ($results as $row) {
        $doctorId = $row['doctor_id'];
        if (!isset($doctors[$doctorId])) {
            $doctors[$doctorId] = [
                'id' => $doctorId,
                'name' => $row['doctor_name'],
                'slots' => []
            ];
        }
        $doctors[$doctorId]['slots'][] = [
            'schedule_id' => $row['schedule_id'],
            'time' => $row['time_slot']
        ];
    }
    
    // ส่งข้อมูลกลับไปแบบไม่มี notice เพราะเราบล็อกด้วย error ไปแล้ว
    // เราส่งกลับในรูปแบบ object เพื่อให้โครงสร้างเหมือนกับโค้ดก่อนหน้าที่ client คาดหวัง
    echo json_encode(['doctors' => array_values($doctors), 'notice' => null]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>