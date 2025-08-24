<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('doctor');

// ฟังก์ชันสำหรับแปลงวันที่เป็นรูปแบบไทย สำหรับใช้กับการ์ดเลือกวัน
function formatThaiDateCard($dateString) {
    if (!$dateString) return ['day' => '', 'date' => ''];
    // ** UPDATED: Use fuller, more readable day names **
    $thai_days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัส', 'ศุกร์', 'เสาร์'];
    try {
        $date = new DateTime($dateString);
        return [
            // ** UPDATED: Remove "วัน" prefix and use the new array **
            'day' => $thai_days[$date->format('w')],
            'date' => $date->format('j'),
            'full_date' => formatFullThaiDate($date)
        ];
    } catch (Exception $e) {
        return ['day' => '', 'date' => ''];
    }
}
// ฟังก์ชันสำหรับแสดงวันที่แบบเต็ม (remains the same)
function formatFullThaiDate($dateObj) {
    $thai_months = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม',
        4 => 'เมษายน', 5 => 'พฤษภาคม', 6 => 'มิถุนายน',
        7 => 'กรกฎาคม', 8 => 'สิงหาคม', 9 => 'กันยายน',
        10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
    ];
    $day = $dateObj->format('j');
    $month = (int)$dateObj->format('n');
    $year = (int)$dateObj->format('Y') + 543;
    $dayName = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'][$dateObj->format('w')];
    return "วัน{$dayName}ที่ $day {$thai_months[$month]} พ.ศ. $year";
}


$doctorId = $_SESSION['user_id'];
$daysToShow = 14; 

// DYNAMIC TIME SLOTS LOGIC (remains the same)
// 1. Get the logged-in doctor's specialty
$stmtSpecialty = $pdo->prepare("SELECT specialty FROM users WHERE id = ?");
$stmtSpecialty->execute([$doctorId]);
$doctorSpecialty = $stmtSpecialty->fetchColumn();

// 2. Fetch time slots from the new table based on the doctor's specialty
$timeSlots = [];
if ($doctorSpecialty) {
    $stmtSlots = $pdo->prepare("SELECT slot_value FROM time_slots WHERE specialty = ? ORDER BY sort_order ASC");
    $stmtSlots->execute([$doctorSpecialty]);
    $timeSlots = $stmtSlots->fetchAll(PDO::FETCH_COLUMN, 0);
}


// Handle form submission (remains the same)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedSchedules = $_POST['schedule'] ?? [];
    
    $pdo->beginTransaction();
    try {
        $stmtOld = $pdo->prepare("SELECT id, work_date, time_slot FROM doctor_schedules WHERE doctor_id = ? AND work_date >= CURDATE() AND is_booked = FALSE");
        $stmtOld->execute([$doctorId]);
        
        $oldSlotsMap = [];
        foreach ($stmtOld->fetchAll(PDO::FETCH_ASSOC) as $slot) {
            $key = $slot['work_date'] . '_' . $slot['time_slot'];
            $oldSlotsMap[$key] = $slot['id'];
        }

        $stmtInsert = $pdo->prepare("INSERT INTO doctor_schedules (doctor_id, work_date, time_slot) VALUES (?, ?, ?)");
        
        foreach ($submittedSchedules as $date => $slots) {
            foreach ($slots as $slot) {
                $key = $date . '_' . $slot;
                if (in_array($slot, $timeSlots)) {
                    if (array_key_exists($key, $oldSlotsMap)) {
                        unset($oldSlotsMap[$key]);
                    } else {
                        $stmtInsert->execute([$doctorId, $date, $slot]);
                    }
                }
            }
        }

        if (!empty($oldSlotsMap)) {
            $idsToDelete = array_values($oldSlotsMap);
            $placeholders = implode(',', array_fill(0, count($idsToDelete), '?'));
            $stmtDelete = $pdo->prepare("DELETE FROM doctor_schedules WHERE id IN ($placeholders)");
            $stmtDelete->execute($idsToDelete);
        }
        
        $pdo->commit();
        $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'บันทึกตารางเวรสำเร็จ'];

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาดในการบันทึก: ' . $e->getMessage()];
    }

    header('Location: schedule.php');
    exit();
}

// Fetch current schedule for display (remains the same)
$currentSchedules = [];
$stmt = $pdo->prepare("SELECT work_date, time_slot, is_booked FROM doctor_schedules WHERE doctor_id = ? AND work_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)");
$stmt->execute([$doctorId, $daysToShow]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach($results as $row) {
    $currentSchedules[$row['work_date']][$row['time_slot']] = $row['is_booked'];
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการตารางเวร</h1>
            <p class="text-gray-500 mt-1">เลือกวันที่ต้องการแล้วกำหนดช่วงเวลาที่พร้อมให้บริการ</p>
        </header>

        <!-- Flash Message -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-6">
            <?php 
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = ($message_type === 'success') ? 'bg-green-100 border-green-500 text-green-700' : 'bg-red-100 border-red-500 text-red-700';
            ?>
            <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                <p class="font-bold"><?= $message_type === 'success' ? 'สำเร็จ!' : 'เกิดข้อผิดพลาด' ?></p>
                <p><?= htmlspecialchars($message_text) ?></p>
            </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <!-- UI remains the same, it will now display the new date format automatically -->
        <form action="schedule.php" method="POST">
            <div class="bg-white rounded-xl shadow-lg">

                <!-- 1. Master View: Day Selector -->
                <div class="p-4 border-b border-gray-200">
                    <label class="text-sm font-medium text-gray-600 mb-2 block">เลือกวันที่ต้องการจัดการ:</label>
                    <div class="flex space-x-3 overflow-x-auto pb-3">
                        <?php for ($i = 0; $i < $daysToShow; $i++): 
                            $dateObj = (new DateTimeImmutable())->add(new DateInterval("P{$i}D"));
                            $date = $dateObj->format('Y-m-d');
                            $formattedDate = formatThaiDateCard($date);
                            $isScheduledOnDay = isset($currentSchedules[$date]) && in_array(0, $currentSchedules[$date], true);
                        ?>
                        <div class="day-selector-card flex-shrink-0 text-center p-3 w-20 rounded-lg cursor-pointer transition-colors duration-200 border-2"
                             data-date="<?= $date ?>">
                            <div class="font-semibold text-sm"><?= $formattedDate['day'] ?></div>
                            <div class="font-bold text-2xl mt-1"><?= $formattedDate['date'] ?></div>
                            <?php if ($isScheduledOnDay): ?>
                            <div class="indicator-dot w-2 h-2 primary-bg rounded-full mx-auto mt-2"></div>
                            <?php else: ?>
                            <div class="indicator-dot w-2 h-2 bg-transparent rounded-full mx-auto mt-2"></div>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- 2. Detail View: Slot Panels -->
                <div class="p-6">
                    <?php if (empty($timeSlots)): ?>
                        <div class="text-center py-10">
                            <p class="text-gray-600 font-semibold">ไม่พบช่วงเวลาให้บริการ</p>
                            <p class="text-gray-500 mt-2">กรุณาติดต่อผู้ดูแลระบบเพื่อกำหนดช่วงเวลาสำหรับแผนกของท่าน</p>
                        </div>
                    <?php else: ?>
                        <?php for ($i = 0; $i < $daysToShow; $i++): 
                            $dateObj = (new DateTimeImmutable())->add(new DateInterval("P{$i}D"));
                            $date = $dateObj->format('Y-m-d');
                            $formattedDate = formatThaiDateCard($date);
                            $hasBookedSlot = false;
                        ?>
                        <div id="slots-<?= $date ?>" class="slot-panel hidden">
                            <h3 class="font-bold text-xl mb-4 text-gray-800"><?= $formattedDate['full_date'] ?></h3>
                            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                                <?php foreach ($timeSlots as $slot): 
                                    $isScheduled = isset($currentSchedules[$date][$slot]);
                                    $isBooked = $isScheduled && $currentSchedules[$date][$slot] == 1;
                                    if ($isBooked) $hasBookedSlot = true;
                                    $labelClass = 'bg-gray-50 border-gray-200 hover:bg-gray-100 hover:border-gray-300';
                                    if ($isScheduled && !$isBooked) $labelClass = 'bg-[#ea689e] border-transparent text-white shadow-md';
                                    if ($isBooked) $labelClass = 'bg-gray-300 border-transparent text-gray-500 cursor-not-allowed';
                                ?>
                                <label class="flex items-center space-x-3 p-4 border rounded-lg transition-all duration-200 <?= $labelClass ?>">
                                    <input type="checkbox" name="schedule[<?= $date ?>][]" value="<?= $slot ?>" 
                                           class="form-checkbox h-5 w-5 rounded text-[#ea689e] focus:ring-2 focus:ring-offset-1 focus:ring-[#f092b3] disabled:opacity-50"
                                           <?= $isScheduled ? 'checked' : '' ?>
                                           <?= $isBooked ? 'disabled' : '' ?>>
                                    <span class="font-medium"><?= $slot ?></span>
                                </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if ($hasBookedSlot): ?>
                            <p class="text-sm text-yellow-700 bg-yellow-50 p-3 rounded-md mt-4">* หมายเหตุ: ไม่สามารถยกเลิกกะเวลาที่มีลูกค้าจองแล้วได้ (ช่องสีเทา)</p>
                            <?php endif; ?>
                        </div>
                        <?php endfor; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 3. Sticky Save Button -->
            <div class="sticky bottom-0 bg-white bg-opacity-80 backdrop-blur-sm border-t border-gray-200 mt-6 -mx-6 -mb-6 px-6 py-4">
                <div class="text-right">
                    <button type="submit" class="primary-bg text-white font-bold py-3 px-8 rounded-lg hover:opacity-90 transition duration-300 text-lg shadow-lg" <?= empty($timeSlots) ? 'disabled' : '' ?>>
                        บันทึก
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<!-- JAVASCRIPT LOGIC remains the same -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dayCards = document.querySelectorAll('.day-selector-card');
    const slotPanels = document.querySelectorAll('.slot-panel');
    const activeCardClass = 'border-pink-500 bg-pink-50';
    const defaultCardClass = 'border-gray-200 bg-white';

    function switchDay(selectedDate) {
        dayCards.forEach(card => {
            if (card.dataset.date === selectedDate) {
                card.classList.remove(...defaultCardClass.split(' '));
                card.classList.add(...activeCardClass.split(' '));
            } else {
                card.classList.remove(...activeCardClass.split(' '));
                card.classList.add(...defaultCardClass.split(' '));
            }
        });

        slotPanels.forEach(panel => {
            if (panel.id === `slots-${selectedDate}`) {
                panel.classList.remove('hidden');
            } else {
                panel.classList.add('hidden');
            }
        });
    }

    dayCards.forEach(card => {
        card.addEventListener('click', function() {
            const selectedDate = this.dataset.date;
            switchDay(selectedDate);
        });
    });

    if (dayCards.length > 0) {
        const initialDate = dayCards[0].dataset.date;
        switchDay(initialDate);
        dayCards[0].scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
    }
});
</script>