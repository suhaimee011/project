<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

// Check for Staff or Admin role for flexibility
check_role(['staff', 'admin']);

// *** ส่วนที่เพิ่ม: ฟังก์ชันสำหรับแปลงวันที่เป็นภาษาไทย (ค.ศ.) ***
function formatDateThai($dateString) {
    if (!$dateString) {
        return '';
    }
    $date = new DateTime($dateString);
    $thai_months_short = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    $day = $date->format('d');
    $month_num = (int)$date->format('m');
    $year = $date->format('Y');
    return $day . ' ' . $thai_months_short[$month_num] . ' ' . $year;
}
// =================================================================

// HANDLE APPROVE/REJECT ACTIONS
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $leaveId = filter_var($_GET['id'], FILTER_VALIDATE_INT);

    if ($leaveId && ($action === 'approve' || $action === 'reject')) {
        $newStatus = ($action === 'approve') ? 'approved' : 'rejected';
        try {
            $stmt = $pdo->prepare("UPDATE leave_requests SET status = ? WHERE id = ? AND status = 'pending'");
            $stmt->execute([$newStatus, $leaveId]);
            
            if ($stmt->rowCount() > 0) {
                 $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตสถานะการลาสำเร็จ'];
            } else {
                 $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่สามารถอัปเดตสถานะได้ อาจมีการดำเนินการไปแล้ว'];
            }

        } catch (PDOException $e) {
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาดกับฐานข้อมูล: ' . $e->getMessage()];
        }
    }
    header('Location: leave_list.php');
    exit();
}

// --- Fetch Data for Display ---
try {
    $stmt = $pdo->query("
        SELECT 
            lr.id, lr.leave_date, lr.reason, lr.status, lr.requested_at,
            CONCAT(u.first_name, ' ', u.last_name) AS doctor_name
        FROM leave_requests lr
        JOIN users u ON lr.doctor_id = u.id
        ORDER BY lr.status = 'pending' DESC, lr.leave_date DESC, lr.requested_at DESC
    ");
    $leave_requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching leave requests: " . $e->getMessage());
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>
    
<div class="flex flex-col flex-1 w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>

    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการข้อมูลการลางานของหมอ</h1>
            <p class="text-gray-500 mt-1">ตรวจสอบและอนุมัติคำร้องขอลาของแพทย์</p>
        </header>

        <!-- Flash Message Display -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-6">
            <?php 
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = ($message_type === 'success') ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700';
            ?>
            <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                <p class="font-bold"><?= $message_type === 'success' ? 'สำเร็จ!' : 'เกิดข้อผิดพลาด' ?></p>
                <p><?= htmlspecialchars($message_text) ?></p>
            </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <div class="bg-white p-6 rounded-xl shadow-lg">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่ลา</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อหมอ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เหตุผล</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($leave_requests)): ?>
                            <tr><td colspan="5" class="text-center py-10 text-gray-500">ไม่มีข้อมูลการลางาน</td></tr>
                        <?php else: ?>
                            <?php foreach ($leave_requests as $request): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                        <!-- *** ส่วนที่แก้ไข: เรียกใช้ฟังก์ชัน formatDateThai() *** -->
                                        <?= formatDateThai($request['leave_date']) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <?= htmlspecialchars($request['doctor_name']) ?>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700 max-w-sm">
                                        <p class="truncate" title="<?= htmlspecialchars($request['reason']) ?>"><?= nl2br(htmlspecialchars($request['reason'])) ?></p>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                            $status = $request['status'];
                                            $status_class = '';
                                            switch ($status) {
                                                case 'approved': $status_class = 'bg-green-100 text-green-800'; break;
                                                case 'rejected': $status_class = 'bg-red-100 text-red-800'; break;
                                                case 'pending': default: $status_class = 'bg-yellow-100 text-yellow-800'; break;
                                            }
                                        ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_class ?>">
                                            <?= htmlspecialchars(ucfirst($status)) ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <?php if ($request['status'] === 'pending'): ?>
                                            <a href="leave_list.php?action=approve&id=<?= $request['id'] ?>" class="text-green-600 hover:text-green-900" onclick="return confirm('คุณต้องการอนุมัติการลานี้ใช่หรือไม่?')">อนุมัติ</a>
                                            <a href="leave_list.php?action=reject&id=<?= $request['id'] ?>" class="text-red-600 hover:text-red-900 ml-4" onclick="return confirm('คุณต้องการปฏิเสธการลานี้ใช่หรือไม่?')">ปฏิเสธ</a>
                                        <?php else: ?>
                                            <span class="text-gray-400">ดำเนินการแล้ว</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
</div>