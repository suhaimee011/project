<?php
header('Content-Type: application/json');
require_once '../../config/database.php';

// ** NEW: Get service_id along with the date **
$date = $_GET['date'] ?? '';
$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);

// ** NEW: Validate both inputs **
if (empty($date) || empty($serviceId)) {
    echo json_encode(['error' => 'ข้อมูลไม่สมบูรณ์ (ไม่ได้ระบุวันที่หรือบริการ)']);
    exit();
}

try {
    // ** NEW: First, get the type of the selected service **
    $stmtServiceType = $pdo->prepare("SELECT type FROM services WHERE id = ?");
    $stmtServiceType->execute([$serviceId]);
    $serviceType = $stmtServiceType->fetchColumn();

    if (!$serviceType) {
        echo json_encode(['error' => 'ไม่พบบริการที่ท่านเลือก']);
        exit();
    }

    // ** NEW: The main query now filters doctors by their 'specialty' **
    // The query now finds doctors whose specialty matches the service type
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
          AND u.specialty = ?  -- This is the crucial new condition
        ORDER BY u.id, ds.time_slot
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date, $serviceType]);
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
    
    echo json_encode(array_values($doctors));

} catch (PDOException $e) {
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
}
?>