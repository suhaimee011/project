<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('customer');
$customerId = $_SESSION['user_id'];

$errors = [];
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- CASE 1: ฟอร์ม "แก้ไขข้อมูลส่วนตัว" ถูกส่งมา ---
    if (isset($_POST['update_profile'])) {
        $phone = trim($_POST['phone'] ?? '');

        if (empty($phone)) {
            $errors[] = "กรุณากรอกเบอร์โทรศัพท์";
        } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors[] = "รูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง (ต้องเป็นตัวเลข 10 หลัก)";
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
                $stmt->execute([$phone, $customerId]);
                $success_message = "อัปเดตเบอร์โทรศัพท์สำเร็จ!";
            } catch (PDOException $e) {
                $errors[] = "เกิดข้อผิดพลาดในการอัปเดตข้อมูล: " . $e->getMessage();
            }
        }
    }

    // --- CASE 2: ฟอร์ม "เปลี่ยนรหัสผ่าน" ถูกส่งมา ---
    if (isset($_POST['update_password'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($passwordConfirm)) {
            $errors[] = "กรุณากรอกข้อมูลรหัสผ่านให้ครบทุกช่อง";
        } elseif (strlen($newPassword) < 6) {
            $errors[] = "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร";
        } elseif ($newPassword !== $passwordConfirm) {
            $errors[] = "รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน";
        }

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$customerId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($currentPassword, $user['password'])) {
                    $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmtUpdate = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmtUpdate->execute([$newHashedPassword, $customerId]);
                    $success_message = "เปลี่ยนรหัสผ่านสำเร็จแล้ว!";
                } else {
                    $errors[] = "รหัสผ่านปัจจุบันไม่ถูกต้อง";
                }
            } catch (PDOException $e) {
                $errors[] = "เกิดข้อผิดพลาดกับฐานข้อมูล: " . $e->getMessage();
            }
        }
    }
}

// --- ดึงข้อมูลลูกค้าล่าสุดมาแสดงผลเสมอ ---
// ***** จุดแก้ไขที่ 1: เพิ่ม `privilege` เข้าไปใน SELECT *****
$customer_data = null;
try {
    $stmt = $pdo->prepare("SELECT first_name, last_name, phone, privilege FROM users WHERE id = ?");
    $stmt->execute([$customerId]);
    $customer_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$customer_data) {
        $errors[] = "ไม่สามารถโหลดข้อมูลผู้ใช้ได้";
    }
} catch (PDOException $e) {
    $errors[] = "เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล: " . $e->getMessage();
}

?>
<?php include '../includes/header_customer.php'; ?>
<?php include '../includes/navbar_customer.php'; ?>

<body class="bg-gray-100">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <header class="text-center mb-12">
            <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">ข้อมูลส่วนตัว</h1>
            <p class="mt-2 text-lg text-gray-600">จัดการข้อมูลและเปลี่ยนรหัสผ่านของคุณ</p>
        </header>

        <div class="max-w-2xl mx-auto">
            <!-- แสดงข้อความ Error หรือ Success -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg" role="alert">
                    <p class="font-bold">เกิดข้อผิดพลาด:</p>
                    <ul class="list-disc list-inside mt-2">
                        <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <?php if ($success_message): ?>
                <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg" role="alert">
                    <p class="font-bold">สำเร็จ!</p>
                    <p><?= htmlspecialchars($success_message) ?></p>
                </div>
            <?php endif; ?>

            <!-- ฟอร์มแก้ไขข้อมูลส่วนตัว -->
            <div class="bg-white p-6 md:p-8 rounded-2xl shadow-lg mb-8">
                <h2 class="text-2xl font-bold text-gray-700 mb-6 border-b pb-4">ข้อมูลบัญชี</h2>
                <?php if ($customer_data): ?>
                <form action="profile.php" method="POST" class="space-y-6">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <label class="text-sm font-medium text-gray-600">ชื่อ-สกุล</label>
                            <span class="text-gray-900 font-semibold">
                                <?= htmlspecialchars($customer_data['first_name'] . ' ' . $customer_data['last_name']) ?>
                            </span>
                        </div>
                        
                        <!-- ***** จุดแก้ไขที่ 2: เพิ่มส่วนแสดงผลสิทธิ์ ***** -->
                        <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                            <label class="text-sm font-medium text-gray-600">สิทธิ์การรักษา</label>
                            <span class="text-green-700 font-semibold bg-green-100 px-3 py-1 rounded-full">
                                <?= htmlspecialchars($customer_data['privilege'] ?? 'ยังไม่ถูกกำหนด') ?>
                            </span>
                        </div>

                    </div>
                     
                     <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">เบอร์โทรศัพท์ (แก้ไขได้)</label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($customer_data['phone'] ?? '') ?>" required maxlength="10" class="w-full px-4 py-3 mt-1 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" name="update_profile" class="w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 text-lg">
                            บันทึกข้อมูล
                        </button>
                    </div>
                </form>
                <?php else: ?>
                    <p class="text-center text-gray-500">ไม่สามารถโหลดข้อมูลได้</p>
                <?php endif; ?>
            </div>
            
            <!-- ฟอร์มเปลี่ยนรหัสผ่าน -->
            <div class="bg-white p-6 md:p-8 rounded-2xl shadow-lg">
                <h2 class="text-2xl font-bold text-gray-700 mb-6 border-b pb-4">เปลี่ยนรหัสผ่าน</h2>
                <form action="profile.php" method="POST" class="space-y-6">
                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่านปัจจุบัน</label>
                        <input type="password" id="current_password" name="current_password" required class="w-full px-4 py-3 mt-1 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    <div>
                        <label for="new_password" class="block text-sm font-medium text-gray-700 mb-1">รหัสผ่านใหม่</label>
                        <input type="password" id="new_password" name="new_password" required class="w-full px-4 py-3 mt-1 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-[#ea689e] focus:border-[#ea689e]">
                        <p class="text-xs text-gray-500 mt-1">ต้องมีความยาวอย่างน้อย 6 ตัวอักษร</p>
                    </div>
                    <div>
                        <label for="password_confirm" class="block text-sm font-medium text-gray-700 mb-1">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" id="password_confirm" name="password_confirm" required class="w-full px-4 py-3 mt-1 border border-gray-300 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    <div class="pt-4">
                        <button type="submit" name="update_password" class="w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 text-lg">
                            เปลี่ยนรหัสผ่าน
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
<?php include '../includes/footer.php'; ?>