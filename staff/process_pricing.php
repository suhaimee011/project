<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: manage_pricing.php');
    exit();
}

$staff_specialty = $_SESSION['user_specialty'];
$action = $_POST['action'] ?? '';

try {
    $pdo->beginTransaction();

    if ($action === 'update_rules') {
        $rules = $_POST['rules'] ?? [];
        $sql = "INSERT INTO privilege_rules (privilege_name, service_type, limit_per_week) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE limit_per_week = VALUES(limit_per_week)";
        $stmt = $pdo->prepare($sql);
        foreach ($rules as $privilege_name => $limit) {
            $stmt->execute([$privilege_name, $staff_specialty, $limit]);
        }
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตกฎการใช้สิทธิ์เรียบร้อยแล้ว'];

    } elseif ($action === 'update_prices') {
        $prices = $_POST['prices'] ?? [];
        if (empty($prices)) throw new Exception('ไม่มีข้อมูลราคาถูกส่งมา');
        
        $stmt = $pdo->prepare("SELECT id FROM services WHERE type = ?");
        $stmt->execute([$staff_specialty]);
        $allowed_service_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $sql = "INSERT INTO privilege_pricing (service_id, privilege_name, price) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE price = VALUES(price)";
        $stmtInsert = $pdo->prepare($sql);

        foreach ($prices as $service_id => $privilege_prices) {
            if (!in_array($service_id, $allowed_service_ids)) continue;
            foreach ($privilege_prices as $privilege_name => $price) {
                $stmtInsert->execute([$service_id, $privilege_name, $price]);
            }
        }
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตราคาตามสิทธิ์เรียบร้อยแล้ว'];

    } else {
        throw new Exception('การกระทำไม่ถูกต้อง');
    }

    $pdo->commit();

} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
}

header('Location: manage_pricing.php');
exit();