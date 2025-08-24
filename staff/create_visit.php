<?php
// ... PHP Logic at the top remains the same ...
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('staff');
$bookingId = filter_input(INPUT_GET, 'booking_id', FILTER_VALIDATE_INT);
if (!$bookingId) { header('Location: booking_list.php'); exit(); }
try {
    $stmtCheck = $pdo->prepare("SELECT id FROM visits WHERE booking_id = ?");
    $stmtCheck->execute([$bookingId]);
    if ($stmtCheck->fetch()) {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'การจองนี้ได้สร้าง Visit ไปแล้ว'];
        header('Location: booking_list.php');
        exit();
    }
    $stmtBooking = $pdo->prepare("SELECT c.first_name, c.last_name, s.name AS service_name, b.booking_datetime FROM bookings b JOIN users c ON b.customer_id = c.id JOIN services s ON b.service_id = s.id WHERE b.id = ?");
    $stmtBooking->execute([$bookingId]);
    $booking = $stmtBooking->fetch(PDO::FETCH_ASSOC);
    if (!$booking) throw new Exception("ไม่พบข้อมูลการจอง");
    $medications = $pdo->query("SELECT id, name FROM medications ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $_SESSION['flash_message'] = ['type' => 'error', 'message' => $e->getMessage()];
    header('Location: booking_list.php');
    exit();
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class=" w-full overflow-y-auto">
    
    <?php include '../includes/navbar_internal.php'; ?>

    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">สร้างบันทึกการเข้ารับบริการ (Visit)</h1>
            <p class="text-gray-500 mt-1">สำหรับ Booking ID: <span class="font-semibold text-gray-700"><?= $bookingId ?></span></p>
        </header>

        <div class="max-w-4xl mx-auto">
            <!-- Booking Info Display -->
            <div class="bg-blue-50 border-l-4 border-blue-500 text-blue-800 p-4 mb-8 rounded-r-lg">
                <p><strong>ลูกค้า:</strong> <?= htmlspecialchars($booking['first_name'] . ' ' . $booking['last_name']) ?></p>
                <p><strong>บริการ:</strong> <?= htmlspecialchars($booking['service_name']) ?></p>
                <p><strong>เวลานัด:</strong> <?= (new DateTime($booking['booking_datetime']))->format('d F Y, H:i') ?></p>
            </div>

            <form action="process_visit.php" method="POST" id="visitForm" class="bg-white p-8 rounded-xl shadow-lg space-y-6">
                <input type="hidden" name="booking_id" value="<?= $bookingId ?>">
                <input type="hidden" name="staff_id" value="<?= $_SESSION['user_id'] ?>">

                <h2 class="text-xl font-semibold text-gray-700 border-b pb-3">ข้อมูลสุขภาพเบื้องต้น</h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label for="weight_kg" class="block text-sm font-medium text-gray-700">น้ำหนัก (kg)</label>
                        <input type="number" step="0.1" name="weight_kg" id="weight_kg" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    <div>
                        <label for="height_cm" class="block text-sm font-medium text-gray-700">ส่วนสูง (cm)</label>
                        <input type="number" step="0.1" name="height_cm" id="height_cm" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                    <div>
                        <label for="blood_pressure" class="block text-sm font-medium text-gray-700">ความดัน (เช่น 120/80)</label>
                        <input type="text" name="blood_pressure" id="blood_pressure" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]">
                    </div>
                </div>
                <div>
                    <label for="symptoms" class="block text-sm font-medium text-gray-700">อาการเบื้องต้น</label>
                    <textarea name="symptoms" id="symptoms" rows="4" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring-[#ea689e] focus:border-[#ea689e]"></textarea>
                </div>
                
                <hr class="!my-8">

                <h2 class="text-xl font-semibold text-gray-700">สิทธิพิเศษ (ถ้ามี)</h2>
                <div class="flex items-center">
                    <input type="checkbox" id="special_privilege_checkbox" class="h-4 w-4 text-[#ea689e] border-gray-300 rounded focus:ring-[#ea689e]">
                    <label for="special_privilege_checkbox" class="ml-2 block text-sm text-gray-900">มีสิทธิพิเศษ (รับยา)</label>
                </div>

                <div id="medication_form" class="hidden pt-4 border-t border-dashed">
                    <h3 class="font-semibold text-lg text-gray-800 mb-2">เลือกรายการยา (สูงสุด 3 รายการ)</h3>
                    <div id="medication_list" class="grid grid-cols-2 md:grid-cols-3 gap-4">
                        <?php foreach($medications as $med): ?>
                            <label class="flex items-center p-3 border rounded-md hover:bg-gray-50 cursor-pointer has-[:checked]:bg-[#ea689e]/10 has-[:checked]:border-[#ea689e]">
                                <input type="checkbox" name="medications[]" value="<?= $med['id'] ?>" class="h-4 w-4 text-[#ea689e] border-gray-300 rounded focus:ring-[#ea689e] med-checkbox">
                                <span class="ml-3 text-sm text-gray-700"><?= htmlspecialchars($med['name']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p id="med_error" class="text-red-500 text-sm mt-2 hidden">คุณสามารถเลือกยาได้สูงสุด 3 รายการเท่านั้น</p>
                </div>

                <div class="pt-6 flex justify-end gap-x-4">
                    <a href="booking_list.php" class="bg-gray-200 text-gray-800 font-bold py-3 px-6 rounded-md hover:bg-gray-300 transition">ยกเลิก</a>
                    <button type="submit" class="primary-bg text-white font-bold py-3 px-6 rounded-md hover:opacity-90 transition">
                        บันทึก Visit
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const privilegeCheckbox = document.getElementById('special_privilege_checkbox');
    const medicationForm = document.getElementById('medication_form');
    const medCheckboxes = document.querySelectorAll('.med-checkbox');
    const medError = document.getElementById('med_error');
    
    privilegeCheckbox.addEventListener('change', function() {
        medicationForm.classList.toggle('hidden', !this.checked);
    });

    const maxMeds = 3;
    medCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const checkedCount = document.querySelectorAll('.med-checkbox:checked').length;
            if (checkedCount > maxMeds) {
                this.checked = false;
                medError.classList.remove('hidden');
                setTimeout(() => medError.classList.add('hidden'), 3000); // Hide error after 3s
            }
        });
    });
});
</script>