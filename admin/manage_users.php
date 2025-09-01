<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $idToDelete = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($idToDelete && $idToDelete != $_SESSION['user_id']) { 
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$idToDelete]);
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'ลบผู้ใช้งานสำเร็จ'];
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่สามารถลบผู้ใช้งานได้ อาจมีการอ้างอิงถึงในระบบ'];
        }
    } else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่สามารถลบผู้ใช้งานนี้ได้ (ไม่สามารถลบตัวเอง)'];
    }
    header('Location: manage_users.php');
    exit();
}

// *** ส่วนที่แก้ไข: เปลี่ยนการเรียงลำดับจาก ORDER BY role, id เป็น ORDER BY id ASC ***
$users = $pdo->query("SELECT id, first_name, last_name, national_id, phone, role, specialty FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<!-- Main content wrapper -->
<div class="w-full overflow-y-auto">
    
    <!-- Navbar -->
    <?php include '../includes/navbar_internal.php'; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6 md:p-10">
        <header class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการผู้ใช้งาน</h1>
                <p class="text-gray-500 mt-1">เพิ่ม ลบ แก้ไขข้อมูลและสิทธิ์ของผู้ใช้งานในระบบ</p>
            </div>
            <a href="edit_user.php" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white primary-bg hover:opacity-90">
                + เพิ่ม
            </a>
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลําดับ</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อ-นามสกุล</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สิทธิ์ ตําแหน่ง & เชี่ยวชาญ</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900"><?= $user['id'] ?></td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></div>
                                    <div class="text-sm text-gray-500"><?= htmlspecialchars($user['phone']) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                        <?= htmlspecialchars(ucfirst($user['role'])) ?>
                                    </span>
                                    <?php if ($user['role'] === 'doctor' && $user['specialty']): ?>
                                        <span class="ml-2 px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                            <?= htmlspecialchars($user['specialty']) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="edit_user.php?id=<?= $user['id'] ?>" class="text-indigo-600 hover:text-indigo-900">แก้ไข</a>
                                    <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="manage_users.php?action=delete&id=<?= $user['id'] ?>" class="text-red-600 hover:text-red-900 ml-4" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบผู้ใช้งานนี้? การกระทำนี้ไม่สามารถย้อนกลับได้')">ลบ</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>