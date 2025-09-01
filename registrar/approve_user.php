<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role(['registrar', 'admin']);

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$userId) { header('Location: manage_approvals.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND status = 'pending_approval'");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่พบผู้ใช้ที่รออนุมัติ หรืออาจถูกจัดการไปแล้ว'];
    header('Location: manage_approvals.php');
    exit();
}

$privileges = [
    'เบิกตรงกรมบัญชีกลาง',
    'เบิกตรงองค์การปกครองส่วนท้องถิ่น(อปท.)',
    'เบิกต้นสังกัด',
    'สิทธิ 30บาท',
    'ชำระเอง'
];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $privilege = $_POST['privilege'];
    if (in_array($privilege, $privileges)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET status = 'active', privilege = ? WHERE id = ?");
            $stmt->execute([$privilege, $userId]);
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อนุมัติผู้ใช้งานและกำหนดสิทธิ์สำเร็จ!'];
            header('Location: manage_approvals.php');
            exit();
        } catch(PDOException $e) {
            $error = "เกิดข้อผิดพลาดกับฐานข้อมูล: " . $e->getMessage();
        }
    } else {
        $error = "กรุณาเลือกสิทธิ์ที่ถูกต้อง";
    }
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>
<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">อนุมัติและกำหนดสิทธิ์</h1>
            <p class="text-gray-500 mt-1">สำหรับ: <span class="font-semibold text-gray-800"><?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?></span></p>
        </header>

        <div class="max-w-lg mx-auto bg-white p-8 rounded-xl shadow-lg">
            <?php if ($error): ?>
                <div class="bg-red-100 text-red-700 p-4 mb-6 rounded"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="approve_user.php?id=<?= $userId ?>">
                <div class="mb-6">
                    <label for="privilege" class="block text-sm font-medium text-gray-700 mb-2">เลือกสิทธิประโยชน์สำหรับลูกค้า <span class="text-red-500">*</span></label>
                    <select name="privilege" id="privilege" required class="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
                        <option value="">-- กรุณาเลือกสิทธิ์ --</option>
                        <?php foreach ($privileges as $p): ?>
                            <option value="<?= htmlspecialchars($p) ?>"><?= htmlspecialchars($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pt-4 flex justify-end gap-x-4">
                    <a href="manage_approvals.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-6 rounded-md hover:bg-gray-300 transition">ยกเลิก</a>
                    <button type="submit" class="primary-bg text-white font-bold py-2 px-6 rounded-md hover:opacity-90 transition">
                        ยืนยันการอนุมัติ
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>