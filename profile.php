<?php
// /profile.php - Shared profile page for all internal roles

require_once 'includes/auth_check.php';
require_once 'config/database.php';

check_login();

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

// Redirect customer role to their specific profile page
if ($userRole === 'customer') {
    header('Location: customer/profile.php');
    exit();
}

$errors = [];
$success_message = '';

// =================================================================
// HANDLE FORM SUBMISSIONS (Update Info OR Change Password)
// =================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check which form was submitted
    if (isset($_POST['update_info'])) {
        // --- LOGIC FOR UPDATING USER INFO ---
        // 1. รับค่าเฉพาะเบอร์โทรศัพท์เท่านั้น
        $phone = trim($_POST['phone']);
        
        // --- VALIDATION ---
        // 2. ลบการตรวจสอบชื่อและนามสกุลออก
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $errors['info'] = 'เบอร์โทรศัพท์ต้องเป็นตัวเลข 10 หลัก';
        }

        if (empty($errors)) {
            try {
                // 3. ปรับ SQL Query ให้อัปเดตเฉพาะ phone
                $stmt = $pdo->prepare("UPDATE users SET phone = ? WHERE id = ?");
                $stmt->execute([$phone, $userId]);
                $success_message = 'อัปเดตข้อมูลสำเร็จแล้ว!';

            } catch (PDOException $e) {
                 $errors['info'] = 'เกิดข้อผิดพลาดกับฐานข้อมูล ไม่สามารถอัปเดตข้อมูลได้';
            }
        }

    } elseif (isset($_POST['change_password'])) {
        // --- LOGIC FOR CHANGING PASSWORD (เหมือนเดิม) ---
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        if (empty($currentPassword) || empty($newPassword) || empty($passwordConfirm)) $errors['password'] = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
        if (strlen($newPassword) < 6) $errors['password'] = "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร";
        if ($newPassword !== $passwordConfirm) $errors['password'] = "รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน";

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user && password_verify($currentPassword, $user['password'])) {
                    $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                    $stmtUpdate = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmtUpdate->execute([$newHashedPassword, $userId]);
                    $success_message = "เปลี่ยนรหัสผ่านสำเร็จแล้ว!";
                } else {
                    $errors['password'] = "รหัสผ่านปัจจุบันไม่ถูกต้อง";
                }
            } catch (PDOException $e) {
                $errors['password'] = "เกิดข้อผิดพลาดกับฐานข้อมูล ไม่สามารถเปลี่ยนรหัสผ่านได้";
            }
        }
    }
}

// Fetch current user data for display (เหมือนเดิม)
$stmtUser = $pdo->prepare("SELECT first_name, last_name, national_id, phone, role, specialty FROM users WHERE id = ?");
$stmtUser->execute([$userId]);
$currentUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

if (!$currentUser) {
    exit('ไม่พบข้อมูลผู้ใช้');
}

?>
<?php include 'includes/header_internal.php'; ?>
<?php
    $sidebar_path = 'includes/sidebar.php';
    if (file_exists($sidebar_path)) {
        include $sidebar_path;
    }
?>

<div class="flex flex-col flex-1 w-full overflow-y-auto">
    
    <?php include 'includes/navbar_internal.php'; ?>

    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">ข้อมูลส่วนตัว</h1>
            <p class="text-gray-500 mt-1">จัดการข้อมูลและเปลี่ยนรหัสผ่านของคุณ</p>
        </header>

        <?php if ($success_message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg" role="alert">
                <p class="font-bold">สำเร็จ!</p>
                <p><?= htmlspecialchars($success_message) ?></p>
            </div>
        <?php endif; ?>

        <div class="max-w-4xl mx-auto grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <div class="lg:col-span-1">
                <form action="profile.php" method="POST" class="bg-white p-6 rounded-xl shadow-lg h-full flex flex-col">
                    <h2 class="text-xl font-bold text-gray-700 mb-4 border-b pb-3">ข้อมูลบัญชี</h2>
                    <div class="space-y-4 flex-grow">
                        
                        <!-- 4. เปลี่ยน input ของชื่อและนามสกุลเป็น readonly -->
                        <div>
                            <label for="first_name" class="block text-sm font-medium text-gray-500">ชื่อ</label>
                            <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($currentUser['first_name']) ?>" class="mt-1 w-full p-2 bg-gray-100 border-gray-200 rounded-md" readonly>
                        </div>

                        <div>
                            <label for="last_name" class="block text-sm font-medium text-gray-500">นามสกุล</label>
                            <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($currentUser['last_name']) ?>" class="mt-1 w-full p-2 bg-gray-100 border-gray-200 rounded-md" readonly>
                        </div>
                        
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">เบอร์โทรศัพท์ (แก้ไขได้)</label>
                            <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($currentUser['phone']) ?>" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm" required>
                        </div>

                        <!-- ส่วนที่เหลือเหมือนเดิม -->
                        <div>
                            <label for="national_id" class="block text-sm font-medium text-gray-500">เลขบัตรประชาชน</label>
                            <input type="text" id="national_id" value="<?= htmlspecialchars($currentUser['national_id']) ?>" class="mt-1 w-full p-2 bg-gray-100 border-gray-200 rounded-md" readonly>
                        </div>
                        <div>
                            <label for="role" class="block text-sm font-medium text-gray-500">ตำแหน่ง</label>
                            <input type="text" id="role" value="<?= htmlspecialchars(ucfirst($currentUser['role'])) ?>" class="mt-1 w-full p-2 bg-gray-100 border-gray-200 rounded-md" readonly>
                        </div>
                        <?php if ($currentUser['role'] === 'doctor' && !empty($currentUser['specialty'])): ?>
                        <div>
                            <label for="specialty" class="block text-sm font-medium text-gray-500">ความเชี่ยวชาญ</label>
                            <input type="text" id="specialty" value="<?= htmlspecialchars($currentUser['specialty']) ?>" class="mt-1 w-full p-2 bg-gray-100 border-gray-200 rounded-md" readonly>
                        </div>
                        <?php endif; ?>

                    </div>
                     <?php if (isset($errors['info'])): ?><p class="text-red-500 text-sm mt-2"><?= $errors['info'] ?></p><?php endif; ?>
                    <div class="mt-6">
                        <button type="submit" name="update_info" class="w-full primary-bg text-white font-bold py-2 px-4 rounded-md hover:opacity-90">
                            บันทึกข้อมูล
                        </button>
                    </div>
                </form>
            </div>

            <!-- ส่วนเปลี่ยนรหัสผ่าน (ไม่มีการแก้ไข) -->
            <div class="lg:col-span-2">
                <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg h-full">
                    <h2 class="text-xl font-bold text-gray-700 mb-4 border-b pb-3">เปลี่ยนรหัสผ่าน</h2>
                    <form action="profile.php" method="POST" class="space-y-6">
                        <div>
                            <label for="current_password" class="block text-sm font-medium text-gray-700">รหัสผ่านปัจจุบัน</label>
                            <input type="password" id="current_password" name="current_password" required class="mt-1 w-full p-3 border border-gray-300 rounded-md shadow-sm">
                        </div>
                        <div>
                            <label for="new_password" class="block text-sm font-medium text-gray-700">รหัสผ่านใหม่</label>
                            <input type="password" id="new_password" name="new_password" required class="mt-1 w-full p-3 border border-gray-300 rounded-md shadow-sm">
                        </div>
                        <div>
                            <label for="password_confirm" class="block text-sm font-medium text-gray-700">ยืนยันรหัสผ่านใหม่</label>
                            <input type="password" id="password_confirm" name="password_confirm" required class="mt-1 w-full p-3 border border-gray-300 rounded-md shadow-sm">
                        </div>
                        <?php if (isset($errors['password'])): ?><p class="text-red-500 text-sm"><?= $errors['password'] ?></p><?php endif; ?>
                        <div class="pt-2 text-right">
                             <button type="submit" name="change_password" class="primary-bg text-white font-bold py-2 px-6 rounded-md hover:opacity-90">
                                เปลี่ยนรหัสผ่าน
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>