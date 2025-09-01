<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

// รายการสิทธิ์ทั้งหมดที่มีในระบบ
$privileges = [
    'เบิกตรงกรมบัญชีกลาง',
    'เบิกตรงองค์การปกครองส่วนท้องถิ่น(อปท.)',
    'เบิกต้นสังกัด',
    'สิทธิ 30บาท',
    'ชำระเอง'
];

// ดึงกฎที่ตั้งค่าไว้แล้วจากฐานข้อมูล
$stmt = $pdo->query("SELECT privilege_name, limit_count FROM privilege_rules WHERE limit_period = 'week'");
$current_rules = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; // อย่าลืมเพิ่มเมนูนี้ใน sidebar ของ admin ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการโควต้าการใช้สิทธิ์</h1>
            <p class="text-gray-500 mt-1">กำหนดจำนวนครั้งที่ลูกค้าสามารถใช้สิทธิ์แต่ละประเภทได้ต่อสัปดาห์</p>
        </header>

        <?php if (isset($_SESSION['flash_message'])): /* ... โค้ดแสดง flash message ... */ endif; ?>

        <div class="max-w-2xl mx-auto bg-white p-8 rounded-xl shadow-lg">
            <form action="process_privileges.php" method="POST">
                <div class="space-y-6">
                    <?php foreach ($privileges as $privilege): ?>
                        <?php
                            // หากเป็น "ชำระเอง" ไม่ต้องจำกัด, ถ้าเป็นสิทธิ์อื่นให้มีค่า default เป็น 1
                            $is_self_pay = ($privilege === 'ชำระเอง');
                            $current_limit = $current_rules[$privilege] ?? ($is_self_pay ? 999 : 1);
                        ?>
                        <div>
                            <label for="limit_<?= md5($privilege) ?>" class="block text-md font-medium text-gray-800">
                                <?= htmlspecialchars($privilege) ?>
                            </label>
                            <input type="number" min="0" required 
                                   name="rules[<?= htmlspecialchars($privilege) ?>]" 
                                   id="limit_<?= md5($privilege) ?>"
                                   value="<?= $current_limit ?>"
                                   class="mt-2 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]"
                                   <?= $is_self_pay ? 'readonly class="bg-gray-100"' : '' ?>>
                            <p class="text-xs text-gray-500 mt-1">
                                <?php if ($is_self_pay): ?>
                                    สิทธิ์ชำระเองไม่จำกัดจำนวนครั้ง
                                <?php else: ?>
                                    กรอกจำนวนครั้งที่ใช้ได้ต่อสัปดาห์ (ใส่ 0 เพื่อไม่จำกัด)
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="mt-8 pt-6 border-t text-right">
                    <button type="submit" class="primary-bg text-white font-bold py-3 px-8 rounded-lg hover:opacity-90 transition">
                        บันทึกการตั้งค่า
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>