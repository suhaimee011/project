<?php
require_once 'config/database.php';

// ***** 1. เริ่ม session เพื่อใช้ flash message *****
session_start(); 

$errors = [];
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form_data = $_POST;
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $national_id = trim($_POST['national_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    if (empty($first_name)) $errors[] = 'กรุณากรอกชื่อ';
    if (empty($last_name)) $errors[] = 'กรุณากรอกนามสกุล';
    if (!preg_match('/^[0-9]{13}$/', $national_id)) $errors[] = 'เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก';
    if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลัก';
    if (strlen($password) < 6) $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    if ($password !== $password_confirm) $errors[] = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE national_id = ?");
        $stmt->execute([$national_id]);
        if ($stmt->fetch()) {
            $errors[] = 'เลขบัตรประชาชนนี้ถูกใช้สมัครสมาชิกแล้ว';
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // ***** 2. แก้ไข SQL INSERT: ไม่ต้องระบุ status เพราะฐานข้อมูลมีค่า default เป็น 'pending_approval' *****
        // เรายังคง role เป็น 'customer' ตามเดิม
        $sql = "INSERT INTO users (first_name, last_name, national_id, phone, password, role) VALUES (?, ?, ?, ?, ?, 'customer')";
        $stmt = $pdo->prepare($sql);

        if ($stmt->execute([$first_name, $last_name, $national_id, $phone, $hashed_password])) {
            
            // ***** 3. เปลี่ยนจากการแสดงข้อความในหน้านี้ เป็นการใช้ flash message แล้ว redirect ไปหน้า login *****
            $_SESSION['flash_message'] = [
                'type' => 'success',
                'message' => 'สมัครสมาชิกสำเร็จ! บัญชีของคุณจะพร้อมใช้งานหลังจากได้รับการอนุมัติจากเจ้าหน้าที่'
            ];
            header('Location: login.php');
            exit(); // **สำคัญมาก** ต้อง exit() หลัง header() เสมอ

        } else {
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="w-full flex items-center justify-center min-h-screen bg-gray-50 p-4">
    <div class="w-full max-w-lg p-6 md:p-8 space-y-6 bg-white rounded-xl shadow-lg">
        <div class="text-center">
            <h1 class="text-3xl font-bold text-gray-800">สร้างบัญชีผู้ใช้ใหม่</h1>
            <p class="text-gray-500 mt-2">กรุณากรอกข้อมูลด้านล่างให้ครบถ้วนเพื่อเริ่มใช้งาน</p>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="bg-red-50 border-l-4 border-red-500 text-red-800 p-4 rounded-r-lg" role="alert">
                <p class="font-bold mb-2">เกิดข้อผิดพลาด</p>
                <ul class="list-disc list-inside text-sm">
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- ***** 4. ลบส่วนแสดงผล success message ออก เพราะเราจะ redirect ไปหน้า login แทน ***** -->
        
        <form class="space-y-5" action="register.php" method="POST" novalidate>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="first_name" class="block text-sm font-medium text-gray-700">ชื่อ <span class="text-red-500">*</span></label>
                    <div class="mt-1">
                        <input id="first_name" name="first_name" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['first_name'] ?? '') ?>">
                    </div>
                </div>
                <div>
                    <label for="last_name" class="block text-sm font-medium text-gray-700">นามสกุล <span class="text-red-500">*</span></label>
                    <div class="mt-1">
                        <input id="last_name" name="last_name" type="text" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['last_name'] ?? '') ?>">
                    </div>
                </div>
            </div>
            <div>
                <label for="national_id" class="block text-sm font-medium text-gray-700">เลขบัตรประชาชน <span class="text-red-500">*</span></label>
                <div class="mt-1">
                    <input id="national_id" name="national_id" type="text" maxlength="13" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['national_id'] ?? '') ?>">
                </div>
            </div>
            <div>
                <label for="phone" class="block text-sm font-medium text-gray-700">เบอร์โทรศัพท์ <span class="text-red-500">*</span></label>
                 <div class="mt-1">
                    <input id="phone" name="phone" type="tel" maxlength="10" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['phone'] ?? '') ?>">
                </div>
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน <span class="text-red-500">*</span></label>
                 <div class="mt-1">
                    <input id="password" name="password" type="password" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
                </div>
                <p class="mt-1 text-xs text-gray-500">ต้องมีความยาวอย่างน้อย 6 ตัวอักษร</p>
            </div>
            <div>
                <label for="password_confirm" class="block text-sm font-medium text-gray-700">ยืนยันรหัสผ่าน <span class="text-red-500">*</span></label>
                <div class="mt-1">
                    <input id="password_confirm" name="password_confirm" type="password" required class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
                </div>
            </div>
            <div>
                <button type="submit" class="w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ea689e] transition-opacity">
                    สมัครสมาชิก
                </button>
            </div>
        </form>

        <p class="text-sm text-center text-gray-500 pt-4">
            มีบัญชีอยู่แล้ว?
            <a href="login.php" class="font-medium primary-text hover:underline">เข้าสู่ระบบที่นี่</a>
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const nationalIdInput = document.getElementById('national_id');
    const phoneInput = document.getElementById('phone');

    const enforceNumericInput = (element) => {
        if (element) {
            element.addEventListener('input', function(event) {
                event.target.value = event.target.value.replace(/[^0-9]/g, '');
            });
        }
    };

    enforceNumericInput(nationalIdInput);
    enforceNumericInput(phoneInput);
});
</script>

<?php include 'includes/footer.php'; ?>