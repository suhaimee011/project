<?php
// ไม่ต้องสตาร์ท session ที่นี่ถ้า header.php ทำให้อยู่แล้ว
// session_start();
require_once 'config/database.php';
$errors = [];
$success_message = '';
$form_data = []; // เก็บข้อมูลที่กรอกไว้กรณีเกิด error

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // รับข้อมูลและเก็บไว้ใน $form_data
    $form_data = $_POST;
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $national_id = trim($_POST['national_id'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $password_confirm = $_POST['password_confirm'] ?? '';

    // ตรวจสอบความถูกต้องของข้อมูล
    if (empty($first_name)) $errors[] = 'กรุณากรอกชื่อ';
    if (empty($last_name)) $errors[] = 'กรุณากรอกนามสกุล';
    if (!preg_match('/^[0-9]{13}$/', $national_id)) $errors[] = 'เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก';
    if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลัก';
    if (strlen($password) < 6) $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    if ($password !== $password_confirm) $errors[] = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';

    // ตรวจสอบว่ามีเลขบัตรประชาชนนี้ในระบบแล้วหรือยัง
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE national_id = ?");
        $stmt->execute([$national_id]);
        if ($stmt->fetch()) {
            $errors[] = 'เลขบัตรประชาชนนี้ถูกใช้สมัครสมาชิกแล้ว';
        }
    }

    // ถ้าไม่มีข้อผิดพลาด ให้บันทึกข้อมูล
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (first_name, last_name, national_id, phone, password, role) VALUES (?, ?, ?, ?, ?, 'customer')");
        if ($stmt->execute([$first_name, $last_name, $national_id, $phone, $hashed_password])) {
            $success_message = 'สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบ';
            $form_data = []; // เคลียร์ข้อมูลฟอร์มเมื่อสำเร็จ
        } else {
            $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล';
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

        <?php if ($success_message): ?>
            <div class="bg-green-50 border-l-4 border-green-500 text-green-800 p-4 rounded-r-lg text-center" role="alert">
                <p class="font-bold text-lg"><?= htmlspecialchars($success_message) ?></p>
                <div class="mt-4">
                    <a href="login.php" class="inline-block w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 transition-opacity">ไปหน้าเข้าสู่ระบบ</a>
                </div>
            </div>
        <?php else: ?>
            <form class="space-y-5" action="register.php" method="POST" novalidate>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label for="first_name" class="block text-sm font-medium text-gray-700">ชื่อ <span class="text-red-500">*</span></label>
                        <div class="relative mt-1">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" /></svg>
                            </div>
                            <input id="first_name" name="first_name" type="text" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['first_name'] ?? '') ?>">
                        </div>
                    </div>
                    <div>
                        <label for="last_name" class="block text-sm font-medium text-gray-700">นามสกุล <span class="text-red-500">*</span></label>
                        <div class="relative mt-1">
                             <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" /></svg>
                            </div>
                            <input id="last_name" name="last_name" type="text" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['last_name'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                <div>
                    <label for="national_id" class="block text-sm font-medium text-gray-700">เลขบัตรประชาชน <span class="text-red-500">*</span></label>
                    <div class="relative mt-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                           <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M2.5 4A1.5 1.5 0 001 5.5v2A1.5 1.5 0 002.5 9h15A1.5 1.5 0 0019 7.5v-2A1.5 1.5 0 0017.5 4h-15zM1.5 5.5a.5.5 0 01.5-.5h15a.5.5 0 01.5.5v2a.5.5 0 01-.5.5h-15a.5.5 0 01-.5-.5v-2zM2.5 11A1.5 1.5 0 001 12.5v2A1.5 1.5 0 002.5 16h5A1.5 1.5 0 009 14.5v-2A1.5 1.5 0 007.5 11h-5zM2.5 12a.5.5 0 01.5-.5h5a.5.5 0 01.5.5v2a.5.5 0 01-.5.5h-5a.5.5 0 01-.5-.5v-2z" /></svg>
                        </div>
                        <input id="national_id" name="national_id" type="text" maxlength="13" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['national_id'] ?? '') ?>">
                    </div>
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700">เบอร์โทรศัพท์ <span class="text-red-500">*</span></label>
                     <div class="relative mt-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" /></svg>
                        </div>
                        <input id="phone" name="phone" type="tel" maxlength="10" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]" value="<?= htmlspecialchars($form_data['phone'] ?? '') ?>">
                    </div>
                </div>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน <span class="text-red-500">*</span></label>
                     <div class="relative mt-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" /></svg>
                        </div>
                        <input id="password" name="password" type="password" required minlength="6" class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    <p class="mt-1 text-xs text-gray-500">ต้องมีความยาวอย่างน้อย 6 ตัวอักษร</p>
                </div>
                <div>
                    <label for="password_confirm" class="block text-sm font-medium text-gray-700">ยืนยันรหัสผ่าน <span class="text-red-500">*</span></label>
                    <div class="relative mt-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" /></svg>
                        </div>
                        <input id="password_confirm" name="password_confirm" type="password" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                </div>
                <div>
                    <button type="submit" class="w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ea689e] transition-opacity">
                        สมัครสมาชิก
                    </button>
                </div>
            </form>
        <?php endif; ?>
        <p class="text-sm text-center text-gray-500 pt-4">
            มีบัญชีอยู่แล้ว?
            <a href="login.php" class="font-medium primary-text hover:underline">เข้าสู่ระบบที่นี่</a>
        </p>
    </div>
</div>

<!-- ** JAVASCRIPT for input validation ** -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const nationalIdInput = document.getElementById('national_id');
    const phoneInput = document.getElementById('phone');

    // Function to allow only numeric input
    const enforceNumericInput = (element) => {
        if (element) {
            element.addEventListener('input', function(event) {
                // Replace any non-digit characters with an empty string
                event.target.value = event.target.value.replace(/[^0-9]/g, '');
            });
        }
    };

    // Apply the function to the national ID and phone inputs
    enforceNumericInput(nationalIdInput);
    enforceNumericInput(phoneInput);
});
</script>

<?php include 'includes/footer.php'; ?>