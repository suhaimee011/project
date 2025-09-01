<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('staff');

$staff_specialty = $_SESSION['user_specialty'];
if (empty($staff_specialty)) {
    die("ไม่สามารถระบุแผนกของคุณได้");
}

try {
    // 1. ดึงรายการ Service ทั้งหมดที่ Staff คนนี้รับผิดชอบ
    $stmtServices = $pdo->prepare("SELECT id, name, price AS default_price FROM services WHERE type = ? ORDER BY name");
    $stmtServices->execute([$staff_specialty]);
    $services = $stmtServices->fetchAll(PDO::FETCH_ASSOC);

    // 2. ดึงราคาที่เคยตั้งค่าไว้แล้ว (Overrides) ทั้งหมด
    $stmtOverrides = $pdo->query("SELECT service_id, privilege_name, price FROM privilege_pricing");
    $price_overrides = [];
    foreach ($stmtOverrides->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $price_overrides[$row['service_id']][$row['privilege_name']] = $row['price'];
    }
    
    // 3. ดึงข้อมูลกฎที่เคยตั้งไว้
    $stmtRules = $pdo->prepare("SELECT privilege_name, limit_per_week FROM privilege_rules WHERE service_type = ?");
    $stmtRules->execute([$staff_specialty]);
    $current_rules = $stmtRules->fetchAll(PDO::FETCH_KEY_PAIR);

} catch (PDOException $e) {
    die("เกิดข้อผิดพลาด: " . $e->getMessage());
}

// 4. รายการสิทธิ์ทั้งหมดที่มีในระบบ
$privileges = [
    'เบิกตรงกรมบัญชีกลาง',
    'เบิกตรงองค์การปกครองส่วนท้องถิ่น(อปท.)',
    'เบิกต้นสังกัด',
    'สิทธิ 30บาท',
    'ชำระเอง'
];
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการราคาและสิทธิ์</h1>
            <p class="text-gray-500 mt-1">กำหนดราคาและจำนวนครั้งที่ใช้สิทธิ์ได้ต่อสัปดาห์สำหรับแผนก: <span class="font-semibold text-gray-800"><?= htmlspecialchars($staff_specialty) ?></span></p>
        </header>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-6">
                <?php 
                    $message = $_SESSION['flash_message'];
                    $alert_class = ($message['type'] === 'success') ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700';
                ?>
                <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                    <p class="font-bold"><?= $message['type'] === 'success' ? 'สำเร็จ!' : 'เกิดข้อผิดพลาด' ?></p>
                    <p><?= htmlspecialchars($message['message']) ?></p>
                </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <!-- ====================================================== -->
        <!-- ฟอร์มใหม่: จัดการกฎการใช้สิทธิ์ (จำนวนครั้ง/สัปดาห์)   -->
        <!-- ====================================================== -->
        <div class="mb-10 bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-2xl font-bold text-gray-800 border-b pb-4 mb-6">1. ตั้งค่าจำนวนครั้งที่ใช้สิทธิ์ได้ / สัปดาห์</h2>
            <form action="process_pricing.php" method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_rules">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <?php foreach ($privileges as $privilege): ?>
                        <?php if ($privilege === 'ชำระเอง') continue; // ไม่ต้องจำกัดสิทธิ์ชำระเอง ?>
                        <div>
                             <label for="limit_<?= md5($privilege) ?>" class="block text-sm font-medium text-gray-700">
                                <?= htmlspecialchars($privilege) ?>
                            </label>
                            <input type="number" min="0" required
                                   name="rules[<?= htmlspecialchars($privilege) ?>]" 
                                   id="limit_<?= md5($privilege) ?>"
                                   value="<?= htmlspecialchars($current_rules[$privilege] ?? 1) ?>"
                                   class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]">
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="text-right pt-4">
                     <button type="submit" class="primary-bg text-white font-bold py-2 px-6 rounded-lg hover:opacity-90">บันทึก</button>
                </div>
            </form>
        </div>

        <!-- ====================================================== -->
        <!-- ฟอร์มเดิม: จัดการราคาตามสิทธิ์ (ที่หายไป)                -->
        <!-- ====================================================== -->
        <div class="bg-white p-6 rounded-xl shadow-lg">
            <h2 class="text-2xl font-bold text-gray-800 border-b pb-4 mb-6">2. ตั้งค่าราคาตามสิทธิ์</h2>
            <form action="process_pricing.php" method="POST">
                <input type="hidden" name="action" value="update_prices">
                <div class="space-y-8">
                    <?php foreach ($services as $service): ?>
                        <div class="bg-gray-50 p-4 rounded-lg border">
                            <h3 class="text-lg font-bold text-gray-800">
                                <?= htmlspecialchars($service['name']) ?>
                                <span class="text-sm font-normal text-gray-500">(ราคามาตรฐาน: <?= number_format($service['default_price'], 2) ?> บาท)</span>
                            </h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-4 mt-4">
                                <?php foreach ($privileges as $privilege): ?>
                                    <?php
                                        // ถ้าเป็น 'ชำระเอง' จะใช้ราคาเต็มเสมอและแก้ไขไม่ได้
                                        $is_pay_เอง = ($privilege === 'ชำระเอง');
                                        $current_price = $is_pay_เอง ? $service['default_price'] : ($price_overrides[$service['id']][$privilege] ?? $service['default_price']);
                                    ?>
                                    <div>
                                        <label for="price_<?= $service['id'] ?>_<?= md5($privilege) ?>" class="block text-sm font-medium <?= $is_pay_เอง ? 'text-gray-400' : 'text-gray-700' ?>">
                                            <?= htmlspecialchars($privilege) ?>
                                        </label>
                                        <input type="number" step="0.01" min="0" required
                                               name="prices[<?= $service['id'] ?>][<?= htmlspecialchars($privilege) ?>]" 
                                               id="price_<?= $service['id'] ?>_<?= md5($privilege) ?>"
                                               value="<?= htmlspecialchars($current_price) ?>"
                                               class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e] <?= $is_pay_เอง ? 'bg-gray-200 cursor-not-allowed' : '' ?>"
                                               <?= $is_pay_เอง ? 'readonly' : '' ?>>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-8 text-right">
                    <button type="submit" class="primary-bg text-white font-bold py-3 px-8 rounded-lg hover:opacity-90 transition">
                        บันทึก
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>