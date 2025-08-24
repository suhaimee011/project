<?php
require_once 'config/database.php';
session_start();

// ถ้าล็อคอินอยู่แล้ว ให้ redirect ไปหน้า dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $national_id = trim($_POST['national_id']);
    $password = $_POST['password'];

    if (empty($national_id) || empty($password)) {
        $error = 'กรุณากรอกเลขบัตรประชาชนและรหัสผ่าน';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE national_id = ?");
        $stmt->execute([$national_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            // ล็อคอินสำเร็จ
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['first_name'] . ' ' . $user['last_name'];
            
            // ส่งไปหน้าแรก ให้ index.php จัดการต่อ
            header('Location: index.php');
            exit();
        } else {
            $error = 'เลขบัตรประชาชนหรือรหัสผ่านไม่ถูกต้อง';
        }
    }
}
?>
<?php include 'includes/header.php'; ?>
<div class="w-full flex items-center justify-center min-h-screen bg-gray-100">
    <div class="w-full max-w-sm p-8 space-y-6 bg-white rounded-lg shadow-md">
        <h1 class="text-3xl font-bold text-center primary-text">เข้าสู่ระบบ</h1>
        
        <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative" role="alert">
                <p><?php echo $error; ?></p>
            </div>
        <?php endif; ?>

        <form class="space-y-6" action="login.php" method="POST">
            <div>
                <label for="national_id" class="block text-sm font-medium text-gray-700">เลขบัตรประชาชน</label>
                <input id="national_id" name="national_id" type="text" required class="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-gray-700">รหัสผ่าน</label>
                <input id="password" name="password" type="password" required class="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-[#ea689e] focus:border-[#ea689e]">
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
<?php include 'includes/footer.php'; ?>