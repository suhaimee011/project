<?php
require_once 'config/database.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$errors = []; 
$submitted_national_id = '';
$focus_on_field = ''; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $national_id = trim($_POST['national_id']);
    $password = $_POST['password'];
    $submitted_national_id = $national_id; 

    if (empty($national_id)) $errors['national_id'] = 'กรุณากรอกเลขบัตรประชาชน';
    if (empty($password)) $errors['password'] = 'กรุณากรอกรหัสผ่าน';

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE national_id = ?");
        $stmt->execute([$national_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if (password_verify($password, $user['password'])) {
                
                // ***** 1. จุดแก้ไขสำคัญ: ตรวจสอบสถานะ (status) ของผู้ใช้ *****
                if ($user['status'] === 'active') {
                    // สถานะ 'active': ล็อกอินสำเร็จ
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
                    
                    if ($user['role'] === 'staff') {
                        $_SESSION['user_specialty'] = $user['specialty'];
                    }
                    
                    header('Location: index.php');
                    exit();

                } elseif ($user['status'] === 'pending_approval') {
                    // สถานะ 'pending_approval': แจ้งให้รอ
                    $errors['national_id'] = 'บัญชีของคุณกำลังรอการอนุมัติจากเจ้าหน้าที่';
                } else { 
                    // สถานะอื่นๆ (เช่น 'inactive'): แจ้งว่าถูกระงับ
                    $errors['national_id'] = 'บัญชีของคุณถูกระงับการใช้งาน';
                }

            } else {
                $errors['password'] = 'รหัสผ่านไม่ถูกต้อง';
            }
        } else {
            $errors['national_id'] = 'ไม่พบผู้ใช้งานเลขบัตรประชาชนนี้';
        }
    }
    
    if (!empty($errors)) {
        $focus_on_field = array_key_first($errors);
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="w-full flex items-center justify-center min-h-screen bg-gray-100">
    <div class="w-full max-w-sm p-8 space-y-6 bg-white rounded-lg shadow-md">
        <h1 class="text-3xl font-bold text-center primary-text">เข้าสู่ระบบ</h1>
        
        <!-- ***** 2. จุดที่เพิ่มเข้ามา: โค้ดสำหรับแสดง Flash Message ***** -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <?php
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                // กำหนด class ตามประเภทของ message
                $alert_class = ($message_type === 'success') 
                    ? 'bg-green-100 border-green-500 text-green-700' 
                    : 'bg-red-100 border-red-500 text-red-700';
            ?>
            <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                <p><?= htmlspecialchars($message_text) ?></p>
            </div>
            <?php unset($_SESSION['flash_message']); // เคลียร์ message ทิ้งหลังจากแสดงผลแล้ว ?>
        <?php endif; ?>
        
        <form class="space-y-6" action="login.php" method="POST" novalidate>
            <div>
                <label for="national_id" class="block text-sm font-medium text-gray-700">เลขบัตรประชาชน</label>
                <input id="national_id" name="national_id" type="text" required 
                       class="w-full px-3 py-2 mt-1 border rounded-md shadow-sm focus:outline-none 
                              <?php if (isset($errors['national_id'])): ?>
                                  border-red-500 focus:ring-red-500 focus:border-red-500
                              <?php else: ?>
                                  border-gray-300 focus:ring-[#ea689e] focus:border-[#ea689e]
                              <?php endif; ?>"
                       value="<?= htmlspecialchars($submitted_national_id) ?>">
                
                <?php if (isset($errors['national_id'])): ?>
                    <p class="mt-1 text-xs text-red-600"><?= htmlspecialchars($errors['national_id']) ?></p>
                <?php endif; ?>
            </div>
            
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                <input id="password" name="password" type="password" required 
                       class="w-full px-3 py-2 mt-1 border rounded-md shadow-sm focus:outline-none 
                              <?php if (isset($errors['password'])): ?>
                                  border-red-500 focus:ring-red-500 focus:border-red-500
                              <?php else: ?>
                                  border-gray-300 focus:ring-[#ea689e] focus:border-[#ea689e]
                              <?php endif; ?>">

                <?php if (isset($errors['password'])): ?>
                    <p class="mt-1 text-xs text-red-600"><?= htmlspecialchars($errors['password']) ?></p>
                <?php endif; ?>
            </div>

            <div>
                <button type="submit" class="w-full primary-bg text-white font-bold py-2 px-4 rounded-md hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ea689e]">
                    เข้าสู่ระบบ
                </button>
            </div>
        </form>
        <p class="text-sm text-center text-gray-500">
            ยังไม่มีบัญชี?
            <a href="register.php" class="font-medium primary-text hover:underline">สมัครสมาชิก</a>
        </p>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fieldToFocusId = '<?php echo $focus_on_field; ?>';
    if (fieldToFocusId) {
        const elementToFocus = document.getElementById(fieldToFocusId);
        if (elementToFocus) {
            elementToFocus.focus();
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>