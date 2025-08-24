<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';

check_role('doctor');
$doctorId = $_SESSION['user_id'];
$errors = [];
$success_message = '';

// ** Helper: แปลงวันที่เป็นรูปแบบไทย + พ.ศ. **
function formatThaiDate($dateString) {
    if (!$dateString) return '';
    $thai_months = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.', 5 => 'พ.ค.', 6 => 'มิ.ย.',
        7 => 'ก.ค.', 8 => 'ส.ค.', 9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    try {
        $date = new DateTime($dateString);
        $day = $date->format('j');
        $month = (int)$date->format('n');
        $year = (int)$date->format('Y') + 543;
        return "$day {$thai_months[$month]} {$year}";
    } catch (Exception $e) {
        return 'Invalid date';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $leaveDate = $_POST['leave_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (empty($leaveDate)) {
        $errors[] = "กรุณาเลือกวันที่ต้องการลา";
    } else {
        try {
            $leaveDateObj = new DateTime($leaveDate);
            $tomorrow = new DateTime('tomorrow');
            if ($leaveDateObj < $tomorrow) {
                $errors[] = "ต้องแจ้งล่วงหน้าอย่างน้อย 1 วัน (สามารถลาได้ตั้งแต่วันพรุ่งนี้เป็นต้นไป)";
            }
        } catch (Exception $e) {
            $errors[] = "รูปแบบวันที่ไม่ถูกต้อง";
        }
    }

    if (empty($reason)) $errors[] = "กรุณากรอกเหตุผลการลา";

    if (empty($errors)) {
        try {
            $stmtCheck = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE doctor_id = ? AND DATE(booking_datetime) = ? AND status = 'confirmed'");
            $stmtCheck->execute([$doctorId, $leaveDate]);
            if ($stmtCheck->fetchColumn() > 0) {
                throw new Exception("ไม่สามารถแจ้งลาได้ เนื่องจากมีนัดหมายที่ยืนยันแล้วในวันที่เลือก");
            }

            $pdo->beginTransaction();

            $stmtDelete = $pdo->prepare("DELETE FROM doctor_schedules WHERE doctor_id = ? AND work_date = ? AND is_booked = FALSE");
            $stmtDelete->execute([$doctorId, $leaveDate]);

            $stmtInsert = $pdo->prepare("INSERT INTO leave_requests (doctor_id, leave_date, reason, status) VALUES (?, ?, ?, 'pending')");
            $stmtInsert->execute([$doctorId, $leaveDate, $reason]);

            $pdo->commit();
            $success_message = "ส่งคำร้องขอลางานสำเร็จแล้ว ระบบจะทำการลบตารางเวลาที่ยังไม่ถูกจองในวันดังกล่าว";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$leaveHistory = $pdo->prepare("SELECT * FROM leave_requests WHERE doctor_id = ? ORDER BY leave_date DESC");
$leaveHistory->execute([$doctorId]);
$leaves = $leaveHistory->fetchAll(PDO::FETCH_ASSOC);
?>
<?php include '../includes/header_internal.php'; ?>

<!-- Flatpickr CSS/JS + Thai locale -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>

<?php include '../includes/sidebar.php'; ?>

<div class="flex flex-col flex-1 w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10 bg-gray-50">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">แจ้งและจัดการวันลา</h1>
            <p class="text-gray-500 mt-1">ส่งคำร้องขอลาหยุด (ต้องแจ้งล่วงหน้าอย่างน้อย 1 วันและไม่มีนัดหมายที่ยืนยันแล้ว)</p>
        </header>

        <?php if (!empty($errors)): ?>
        <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg shadow-sm" role="alert">
            <p class="font-bold">เกิดข้อผิดพลาด:</p>
            <ul class="list-disc list-inside mt-2 text-sm">
                <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-r-lg shadow-sm" role="alert">
            <p class="font-bold">สำเร็จ!</p>
            <p><?= htmlspecialchars($success_message) ?></p>
        </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
            <!-- Leave Request Form -->
            <div class="lg:col-span-3">
                <form action="leave_request.php" method="POST" class="bg-white p-6 md:p-8 rounded-xl shadow-lg space-y-6">
                    <h2 class="text-2xl font-bold text-gray-700 border-b pb-3">ส่งคำร้องขอลา</h2>
                    <div>
                        <label for="leave_date_picker" class="block text-sm font-medium text-gray-700 mb-1">วันที่ต้องการลา</label>
                        <div class="relative max-w-sm">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none">
                                <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0h18M-4.5 12h22.5" />
                                </svg>
                            </div>
                            <input
                                type="text"
                                id="leave_date_picker"
                                placeholder="กรุณาคลิกเพื่อเลือกวันที่..."
                                class="block w-full rounded-lg border border-gray-300 shadow-sm pl-11 pr-4 py-2.5 text-base text-gray-700 focus:border-indigo-500 focus:ring-indigo-500 cursor-pointer bg-gray-50"
                            >
                        </div>
                        <input type="hidden" name="leave_date" id="leave_date_hidden" required>
                    </div>
                    <div>
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-1">เนื่องจาก (เหตุผล)</label>
                        <textarea name="reason" id="reason" rows="4" required class="mt-1 block w-full rounded-lg border border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    </div>
                    <div class="pt-2 text-right">
                        <button type="submit" class="primary-bg text-white font-bold py-2.5 px-8 rounded-lg hover:opacity-90 transition-opacity shadow-md">
                            ส่งคำร้อง
                        </button>
                    </div>
                </form>
            </div>

            <!-- Leave History -->
            <div class="lg:col-span-2">
                <div class="bg-white p-6 md:p-8 rounded-xl shadow-lg h-full">
                    <h3 class="text-xl font-bold text-gray-700 mb-4 border-b pb-3">ประวัติการลา</h3>
                    <div class="space-y-4 max-h-[30rem] overflow-y-auto pr-2">
                        <?php if(empty($leaves)): ?>
                            <div class="text-center py-10 text-gray-500">
                                <svg class="mx-auto h-10 w-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                <p class="mt-2 text-sm">ไม่มีประวัติการลา</p>
                            </div>
                        <?php else: ?>
                            <?php foreach($leaves as $leave): ?>
                            <?php
                                $status_map = [
                                    'approved' => ['text' => 'อนุมัติ', 'class' => 'bg-green-100 text-green-800 border-green-200'],
                                    'rejected' => ['text' => 'ไม่อนุมัติ', 'class' => 'bg-red-100 text-red-800 border-red-200'],
                                    'pending'  => ['text' => 'รออนุมัติ', 'class' => 'bg-yellow-100 text-yellow-800 border-yellow-200'],
                                ];
                                $current_status = $status_map[$leave['status']] ?? ['text' => 'ไม่ระบุ', 'class' => 'bg-gray-100 text-gray-800'];
                            ?>
                            <div class="border rounded-lg p-4 flex items-start space-x-4 <?= $current_status['class'] ?>">
                                <div class="flex-shrink-0 bg-white/60 rounded-lg p-2 text-center w-20 shadow-sm">
                                    <p class="text-2xl font-bold text-gray-800"><?= (new DateTime($leave['leave_date']))->format('d') ?></p>
                                    <p class="text-xs font-semibold text-gray-600"><?= formatThaiDate($leave['leave_date']) ?></p>
                                </div>
                                <div class="flex-1">
                                    <div class="flex justify-between items-center">
                                        <p class="text-sm text-gray-600 font-medium truncate pr-2" title="<?= htmlspecialchars($leave['reason']) ?>"><?= htmlspecialchars($leave['reason']) ?></p>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded-full <?= $current_status['class'] ?>"><?= $current_status['text'] ?></span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const hiddenDateInput = document.getElementById('leave_date_hidden');

    function updateCalendarHeaderToBE(fp) {
        if (!fp || !fp.calendarContainer) return;
        const yearInput = fp.calendarContainer.querySelector('.numInput.cur-year');
        if (yearInput) {
            const ce = parseInt(fp.currentYear, 10);
            if (!isNaN(ce)) {
                yearInput.value = ce + 543;
                yearInput.setAttribute('data-mode', 'be');
            }
            yearInput.addEventListener('wheel', function(e){ e.preventDefault(); }, { passive: false });
        }
    }

    function attachYearInputHandler(fp) {
        if (!fp || !fp.calendarContainer) return;
        const yearInput = fp.calendarContainer.querySelector('.numInput.cur-year');
        if (!yearInput || yearInput.getAttribute('data-handler-attached') === '1') return;
        yearInput.setAttribute('data-handler-attached', '1');
        const commit = () => {
            const val = parseInt(yearInput.value, 10);
            if (!isNaN(val)) {
                const ce = val - 543;
                if (!isNaN(ce) && ce >= 1900 && ce <= 2600) {
                    fp.setYear(ce);
                }
            }
            updateCalendarHeaderToBE(fp);
        };
        yearInput.addEventListener('change', commit);
        yearInput.addEventListener('blur', commit);
        yearInput.addEventListener('keyup', function(e){
            if (e.key === 'Enter') commit();
        });
    }

    function setAltInputValueBE(instance, selectedDate) {
        if (!instance || !instance.altInput || !selectedDate) return;
        const yearBE = selectedDate.getFullYear() + 543;
        const thaiMonth = flatpickr.l10ns.th.months.longhand[selectedDate.getMonth()];
        const day = selectedDate.getDate();
        instance.altInput.value = `${day} ${thaiMonth} ${yearBE}`;
    }

    const fp = flatpickr("#leave_date_picker", {
        altInput: true,
        altFormat: "d F Y",
        dateFormat: "Y-m-d",
        minDate: "today",
        locale: "th",
        disable: [
            function(date) {
                return (date.setHours(0,0,0,0) <= new Date().setHours(0,0,0,0));
            }
        ],
        onReady: function(selectedDates, dateStr, instance) {
            updateCalendarHeaderToBE(instance);
            attachYearInputHandler(instance);
            if (selectedDates.length > 0) {
                setAltInputValueBE(instance, selectedDates[0]);
            }
        },
        onOpen: function(selectedDates, dateStr, instance) {
            updateCalendarHeaderToBE(instance);
            attachYearInputHandler(instance);
        },
        onMonthChange: function(selectedDates, dateStr, instance) {
            updateCalendarHeaderToBE(instance);
            attachYearInputHandler(instance);
        },
        onYearChange: function(selectedDates, dateStr, instance) {
            updateCalendarHeaderToBE(instance);
            attachYearInputHandler(instance);
        },
        onChange: function(selectedDates, dateStr, instance) {
            if (selectedDates.length > 0) {
                const selectedDate = selectedDates[0];
                hiddenDateInput.value = dateStr;
                setAltInputValueBE(instance, selectedDate);
            } else {
                hiddenDateInput.value = '';
            }
        },
    });
});
</script>

<?php // include '../includes/footer_internal.php'; ?>