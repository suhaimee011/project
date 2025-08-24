<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

$userId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pageTitle = $userId ? 'แก้ไขผู้ใช้งาน' : 'เพิ่มผู้ใช้ใหม่';
$isEditing = (bool)$userId;
$errors = [];

// Default user structure
$user = [
    'id' => '', 
    'first_name' => '', 
    'last_name' => '', 
    'national_id' => '', 
    'phone' => '', 
    'role' => 'customer', 
    'specialty' => null
];

// Handle form submission for both CREATE and UPDATE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $phone = trim($_POST['phone']);
    
    // --- START: LOGIC FOR PASSWORD RESET ---
    if ($isEditing && isset($_POST['reset_password'])) {
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
             $errors[] = 'ไม่สามารถรีเซ็ตรหัสผ่านได้ เนื่องจากรูปแบบเบอร์โทรศัพท์ไม่ถูกต้อง (ต้องเป็นตัวเลข 10 หลัก)';
        } else {
            try {
                $newPasswordHashed = password_hash($phone, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$newPasswordHashed, $id]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'รีเซ็ตรหัสผ่านสำหรับผู้ใช้ ID: ' . $id . ' เป็นเบอร์โทรศัพท์สำเร็จ'];
                header('Location: manage_users.php');
                exit();
            } catch (PDOException $e) {
                $errors[] = 'เกิดข้อผิดพลาดกับฐานข้อมูลขณะรีเซ็ตรหัสผ่าน: ' . $e->getMessage();
            }
        }
    // --- END: LOGIC FOR PASSWORD RESET ---

    } else { // Handle Regular Save (Create or Update)
        $firstName = trim($_POST['first_name']);
        $lastName = trim($_POST['last_name']);
        $nationalId = trim($_POST['national_id']);
        $role = $_POST['role'];
        $specialty = ($role === 'doctor') ? $_POST['specialty'] : null;

        // Validation
        if (!$isEditing) { // Validate these fields only when creating a new user
            if (empty($firstName)) $errors[] = "กรุณากรอกชื่อ";
            if (empty($lastName)) $errors[] = "กรุณากรอกนามสกุล";
            if (!preg_match('/^[0-9]{13}$/', $nationalId)) $errors[] = 'เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก';
        }
        if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลัก';
        
        // Password validation for NEW users only
        if (!$isEditing) {
            $password = $_POST['password'];
            $passwordConfirm = $_POST['password_confirm'];
            if (empty($password)) {
                $errors[] = "ต้องกรอกรหัสผ่านสำหรับผู้ใช้ใหม่";
            }
            if (strlen($password) < 6) $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
            if ($password !== $passwordConfirm) $errors[] = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
        }

        // Check for duplicate National ID
        if (empty($errors) && !$isEditing) { // Only check when creating
            $sqlCheck = "SELECT id FROM users WHERE national_id = ?";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([$nationalId]);
            if ($stmtCheck->fetch()) {
                $errors[] = 'เลขบัตรประชาชนนี้ถูกใช้งานแล้วในระบบ';
            }
        }
        
        if (empty($errors)) {
            try {
                if ($isEditing) {
                    // ** CHANGE 1: UPDATE statement no longer includes 'phone' **
                    $sql = "UPDATE users SET role=?, specialty=? WHERE id=?";
                    $params = [$role, $specialty, $id];
                    $pdo->prepare($sql)->execute($params);
                    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตข้อมูลผู้ใช้ ID: ' . $id . ' สำเร็จ'];
                } else {
                    // CREATE a new user (logic remains the same)
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $sql = "INSERT INTO users (first_name, last_name, national_id, phone, role, specialty, password) VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $pdo->prepare($sql)->execute([$firstName, $lastName, $nationalId, $phone, $role, $specialty, $hashedPassword]);
                    $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'เพิ่มผู้ใช้ใหม่สำเร็จ'];
                }
                header('Location: manage_users.php');
                exit();
            } catch (PDOException $e) {
                $errors[] = 'เกิดข้อผิดพลาดกับฐานข้อมูล: ' . $e->getMessage();
            }
        }
    }
    // Repopulate form with submitted data if there are errors
    $user = $_POST;
}


if ($isEditing) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($data) $user = $data;
    else {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่พบผู้ใช้งาน ID: ' . $userId];
        header('Location: manage_users.php');
        exit();
    }
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800"><?= $pageTitle ?></h1>
        </header>

        <div class="max-w-2xl mx-auto">
            <!-- Error/Success Messages -->
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg" role="alert">
                    <p class="font-bold">เกิดข้อผิดพลาด:</p>
                    <ul class="list-disc list-inside mt-2">
                        <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="bg-white p-8 rounded-xl shadow-lg">
                <form action="edit_user.php<?= $isEditing ? '?id=' . $user['id'] : '' ?>" method="POST" class="space-y-6">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($user['id']) ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-700">ชื่อ</label>
                            <input type="text" name="first_name" id="first_name" required value="<?= htmlspecialchars($user['first_name']) ?>" 
                                   class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm <?= $isEditing ? 'bg-gray-100 cursor-not-allowed' : '' ?>" 
                                   <?= $isEditing ? 'readonly' : '' ?>>
                        </div>
                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-700">นามสกุล</label>
                            <input type="text" name="last_name" id="last_name" required value="<?= htmlspecialchars($user['last_name']) ?>" 
                                   class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm <?= $isEditing ? 'bg-gray-100 cursor-not-allowed' : '' ?>" 
                                   <?= $isEditing ? 'readonly' : '' ?>>
                        </div>
                    </div>

                    <div>
                        <label for="national_id" class="block text-sm font-medium text-gray-700">เลขบัตรประชาชน</label>
                        <input type="text" name="national_id" id="national_id" required maxlength="13" value="<?= htmlspecialchars($user['national_id']) ?>" 
                               class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm <?= $isEditing ? 'bg-gray-100 cursor-not-allowed' : '' ?>" 
                               <?= $isEditing ? 'readonly' : '' ?>>
                    </div>

                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700">เบอร์โทรศัพท์</label>
                        <!-- ** CHANGE 2: Phone input is now readonly when editing ** -->
                        <input type="text" name="phone" id="phone" required maxlength="10" value="<?= htmlspecialchars($user['phone']) ?>" 
                               class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm <?= $isEditing ? 'bg-gray-100 cursor-not-allowed' : '' ?>" 
                               <?= $isEditing ? 'readonly' : '' ?>>
                    </div>

                    <div>
                        <label for="role" class="block text-sm font-medium text-gray-700">สิทธิ์ (Role)</label>
                        <select name="role" id="role_select" class="mt-1 block w-full p-2 border border-gray-300 bg-white rounded-md shadow-sm">
                            <option value="customer" <?= $user['role'] == 'customer' ? 'selected' : '' ?>>Customer</option>
                            <option value="staff" <?= $user['role'] == 'staff' ? 'selected' : '' ?>>Staff</option>
                            <option value="doctor" <?= $user['role'] == 'doctor' ? 'selected' : '' ?>>Doctor</option>
                            <option value="executive" <?= $user['role'] == 'executive' ? 'selected' : '' ?>>Executive</option>
                            <option value="admin" <?= $user['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                        </select>
                    </div>

                    <div id="specialty_field" class="hidden">
                        <label for="specialty" class="block text-sm font-medium text-gray-700">ความเชี่ยวชาญของแพทย์</label>
                        <select name="specialty" id="specialty_select" class="mt-1 block w-full p-2 border border-gray-300 bg-white rounded-md shadow-sm">
                            <option value="แพทย์แผนไทย" <?= ($user['specialty'] ?? '') == 'แพทย์แผนไทย' ? 'selected' : '' ?>>แพทย์แผนไทย</option>
                            <option value="แพทย์แผนจีน" <?= ($user['specialty'] ?? '') == 'แพทย์แผนจีน' ? 'selected' : '' ?>>แพทย์แผนจีน</option>
                        </select>
                    </div>

                    <hr>

                    <!-- Password Section: Conditional display -->
                    <?php if (!$isEditing): ?>
                        <h3 class="text-lg font-medium text-gray-800">ตั้งรหัสผ่าน</h3>
                        <div>
                            <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                            <input type="password" name="password" id="password" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm">
                            <p class="text-xs text-gray-500 mt-1">ต้องมีความยาวอย่างน้อย 6 ตัวอักษร</p>
                        </div>
                        <div>
                            <label for="password_confirm" class="block text-sm font-medium text-gray-700">ยืนยันรหัสผ่าน</label>
                            <input type="password" name="password_confirm" id="password_confirm" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm">
                        </div>
                    <?php endif; ?>

                    <div class="pt-4 flex items-center justify-between gap-x-4">
                        <div>
                             <?php if ($isEditing): ?>
                                <button type="submit" name="reset_password" value="1" 
                                        onclick="return confirm('คุณต้องการรีเซ็ตรหัสผ่านของผู้ใช้นี้เป็นเบอร์โทรศัพท์ใช่หรือไม่?')"
                                        class="bg-yellow-500 text-white font-bold py-2 px-6 rounded-md hover:bg-yellow-600 transition">
                                    รีเซ็ตรหัสผ่าน
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-x-4">
                            <a href="manage_users.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-6 rounded-md hover:bg-gray-300 transition">ยกเลิก</a>
                            <button type="submit" class="primary-bg text-white font-bold py-2 px-6 rounded-md hover:opacity-90 transition">บันทึก</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const roleSelect = document.getElementById('role_select');
    const specialtyField = document.getElementById('specialty_field');
    function toggleSpecialtyField() {
        if (roleSelect.value === 'doctor') specialtyField.classList.remove('hidden');
        else specialtyField.classList.add('hidden');
    }
    toggleSpecialtyField();
    roleSelect.addEventListener('change', toggleSpecialtyField);
});
</script>```