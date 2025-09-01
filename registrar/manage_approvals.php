<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role(['registrar', 'admin']);

try {
    // ดึงข้อมูลผู้ใช้ทั้งหมดที่มีสถานะเป็น 'pending_approval'
    $stmt = $pdo->prepare("SELECT id, first_name, last_name, national_id, created_at FROM users WHERE status = 'pending_approval' ORDER BY created_at ASC");
    $stmt->execute();
    $pending_users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูล: " . $e->getMessage());
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; // อย่าลืมเพิ่มเมนูไปยังหน้านี้ใน sidebar ของคุณ ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">อนุมัติการลงทะเบียน</h1>
            <p class="text-gray-500 mt-1">จัดการผู้ใช้งานใหม่ที่ลงทะเบียนและกำลังรอการอนุมัติ</p>
        </header>
        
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อ-นามสกุล</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">เลขบัตรประชาชน</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่สมัคร</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if (empty($pending_users)): ?>
                            <tr><td colspan="4" class="text-center py-10 text-gray-500">ไม่มีผู้ใช้งานที่รอการอนุมัติ</td></tr>
                        <?php else: ?>
                            <?php foreach ($pending_users as $user): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($user['national_id']) ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap"><?= (new DateTime($user['created_at']))->format('d/m/Y H:i') ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="approve_user.php?id=<?= $user['id'] ?>" class="text-white bg-green-500 hover:bg-green-600 font-bold py-2 px-4 rounded-md transition-colors">
                                            ตรวจสอบและอนุมัติ
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>