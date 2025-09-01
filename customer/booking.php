<?php
// =================================================================
// 1. INITIALIZE, AUTHENTICATE & FETCH DATA
// =================================================================
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('customer');

$serviceId = filter_input(INPUT_GET, 'service_id', FILTER_VALIDATE_INT);
if (!$serviceId) {
    header('Location: services.php'); // or dashboard.php
    exit();
}

try {
    // 1.1 ดึงสิทธิ์ของลูกค้า
    $stmtPrivilege = $pdo->prepare("SELECT privilege FROM users WHERE id = ?");
    $stmtPrivilege->execute([$_SESSION['user_id']]);
    $customer_privilege = $stmtPrivilege->fetchColumn() ?: 'ชำระเอง';

    // 1.2 ดึงข้อมูลบริการ พร้อมราคาเต็ม และราคาตามสิทธิ์
    $sql = "
        SELECT 
            s.id, s.name, s.type, s.description, s.image_url,
            s.price AS full_price,
            pp.price AS privilege_price
        FROM services s
        LEFT JOIN privilege_pricing pp ON s.id = pp.service_id AND pp.privilege_name = ?
        WHERE s.id = ?
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_privilege, $serviceId]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        header('Location: services.php'); // or dashboard.php
        exit();
    }
    
    // 1.3 คำนวณราคาสุดท้ายในฝั่ง PHP (สำหรับแสดงผลใน Step 1)
    $final_price = $service['privilege_price'] ?? $service['full_price'];
    $full_price = $service['full_price'];
    $has_discount = floatval($final_price) < floatval($full_price);

} catch (PDOException $e) {
    die("เกิดข้อผิดพลาด: " . $e->getMessage());
}
?>
<?php include '../includes/header_customer.php'; ?>
<?php include '../includes/navbar_customer.php'; ?>

<!-- CDN สำหรับ Flatpickr ภาษาไทย -->
<script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>

<body class="bg-gray-100">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Flash Message Display Area -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="mb-8">
                <?php
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = 'bg-red-100 border-red-500 text-red-700';
                ?>
                <div class="border-l-4 p-4 rounded-r-lg <?= $alert_class ?>" role="alert">
                    <div class="flex">
                        <div class="py-1">
                            <svg class="h-6 w-6 text-red-500 mr-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div>
                            <p class="font-bold">เกิดข้อผิดพลาดในการจอง</p>
                            <p class="text-sm"><?= htmlspecialchars($message_text) ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>

        <form id="bookingForm" action="process_booking.php" method="POST" class="space-y-10">
            <!-- PAGE HEADER -->
            <header class="text-center">
                <h1 class="text-4xl font-extrabold text-gray-800 tracking-tight">ขั้นตอนการจองบริการ</h1>
                <p class="mt-2 text-lg text-gray-600">กรุณาตรวจสอบข้อมูลและทำตามขั้นตอนด้านล่างให้ครบถ้วน</p>
            </header>

            <!-- STEP 1: SERVICE DETAILS -->
            <section id="step1" class="bg-white p-6 md:p-8 rounded-2xl shadow-lg">
                <div class="flex items-center border-b border-gray-200 pb-4 mb-6">
                    <span class="flex items-center justify-center w-12 h-12 rounded-full primary-bg text-white font-bold text-2xl">1</span>
                    <h2 class="ml-4 text-2xl font-bold text-gray-800">บริการที่คุณเลือก</h2>
                </div>
                <div class="flex flex-col md:flex-row gap-6">
                    <img src="../<?= htmlspecialchars($service['image_url']) ?>" alt="<?= htmlspecialchars($service['name']) ?>" class="w-full md:w-48 h-auto object-cover rounded-lg">
                    <div class="flex-1">
                        <h3 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($service['name']) ?></h3>
                        <p class="text-gray-600 mt-2"><?= htmlspecialchars($service['description']) ?></p>
                        <div class="mt-4 flex justify-between items-center">
                            <span class="px-3 py-1 text-sm font-semibold rounded-full <?= $service['type'] === 'แพทย์แผนไทย' ? 'bg-green-100 text-green-800' : 'bg-blue-100 text-blue-800' ?>">
                                <?= htmlspecialchars($service['type']) ?>
                            </span>
                            <div class="text-right">
                                <?php if ($has_discount): ?>
                                    <p class="text-sm text-gray-400 line-through">ราคาเต็ม <?= number_format($full_price, 2) ?> บาท</p>
                                <?php endif; ?>
                                <p class="text-2xl font-bold primary-text"><?= number_format($final_price, 2) ?> บาท</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 2: DATE & PROVIDER SELECTION -->
            <section id="step2" class="bg-white p-6 md:p-8 rounded-2xl shadow-lg">
                <div class="flex items-center border-b border-gray-200 pb-4 mb-6">
                    <span class="flex items-center justify-center w-12 h-12 rounded-full bg-gray-200 text-[#ea689e] font-bold text-2xl">2</span>
                    <h2 class="ml-4 text-2xl font-bold text-gray-800">เลือกวันและผู้ให้บริการ</h2>
                </div>
                <div class="space-y-6">
                    <div>
                        <label for="booking_date_picker" class="block text-md font-medium text-gray-700 mb-2">เลือกวันที่ที่ต้องการจอง</label>
                        <div class="relative max-w-sm">
                            <div class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none">
                                <svg class="w-5 h-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0h18M-4.5 12h22.5" /></svg>
                            </div>
                            <input type="text" id="booking_date_picker" placeholder="กรุณาคลิกเพื่อเลือกวันที่..." class="block w-full rounded-lg border-gray-300 shadow-sm pl-12 pr-4 py-3 text-base text-gray-700 focus:border-[#ea689e] focus:ring focus:ring-[#ea689e] focus:ring-opacity-50 cursor-pointer bg-gray-50">
                        </div>
                        <input type="hidden" name="booking_date" id="booking_date_hidden_input" required>
                    </div>

                    <!-- ***** ส่วนที่เพิ่มเข้ามา: พื้นที่สำหรับแสดงข้อความแจ้งเตือน ***** -->
                    <div id="booking_notice_section" class="hidden"></div>

                    <div id="doctor_schedule_section">
                        <div class="text-center text-gray-500 bg-gray-50 p-8 rounded-lg border-2 border-dashed">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path vector-effect="non-scaling-stroke" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                            <h3 class="mt-4 text-lg font-medium text-gray-900">รอการเลือกวันที่</h3>
                            <p class="mt-1 text-sm text-gray-500">กรุณาเลือกวันที่ด้านบนเพื่อค้นหาตารางเวลาที่ว่าง</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- STEP 3: CONFIRMATION & SUBMIT -->
            <section id="step3" class="bg-white p-6 md:p-8 rounded-2xl shadow-lg hidden">
                <div class="flex items-center border-b border-gray-200 pb-4 mb-6">
                    <span class="flex items-center justify-center w-12 h-12 rounded-full bg-gray-200 text-[#ea689e] font-bold text-2xl">3</span>
                    <h2 class="ml-4 text-2xl font-bold text-gray-800">สรุปและยืนยัน</h2>
                </div>
                <div id="booking_summary" class="space-y-4"></div>
                <div class="mt-8 border-t pt-6">
                    <p class="text-sm text-gray-600 mb-4">กรุณาตรวจสอบข้อมูลการจองของท่านให้ถูกต้องครบถ้วนก่อนกดยืนยัน</p>
                    <input type="hidden" name="service_id" value="<?= $service['id'] ?>">
                    <button type="submit" id="submit_button" class="w-full primary-bg text-white font-bold py-4 px-4 rounded-lg text-lg hover:opacity-90 transition-opacity">
                        ยืนยันการจอง
                    </button>
                </div>
            </section>
        </form>
    </div>
</body>

<!-- JAVASCRIPT LOGIC -->
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // --- Element Selections ---
        const service = <?= json_encode($service) ?>;
        const customerPrivilege = '<?= htmlspecialchars($customer_privilege) ?>';
        const hiddenDateInput = document.getElementById('booking_date_hidden_input');
        const doctorScheduleSection = document.getElementById('doctor_schedule_section');
        const noticeSection = document.getElementById('booking_notice_section'); // Element ใหม่
        const step3Section = document.getElementById('step3');
        const bookingSummaryDiv = document.getElementById('booking_summary');
        let selectedDoctorInfo = null;
        let selectedSlotInfo = null;

        // --- Flatpickr Initialization ---
        const fp = flatpickr("#booking_date_picker", {
            altInput: true, dateFormat: "Y-m-d", minDate: "today", locale: "th",
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    const selectedDate = selectedDates[0];
                    hiddenDateInput.value = dateStr;
                    const yearBE = selectedDate.getFullYear() + 543;
                    const thaiMonth = flatpickr.l10ns.th.months.longhand[selectedDate.getMonth()];
                    const thaiDay = flatpickr.l10ns.th.weekdays.longhand[selectedDate.getDay()];
                    const date = selectedDate.getDate();
                    instance.altInput.value = `วัน${thaiDay} ${date} ${thaiMonth} พ.ศ. ${yearBE}`;
                    fetchDoctorsAndSchedules(dateStr);
                }
            },
        });

        // --- AJAX and Display Functions ---
        async function fetchDoctorsAndSchedules(dateStr) {
            doctorScheduleSection.innerHTML = `<div class="text-center p-6"><p class="text-blue-600 animate-pulse">กำลังค้นหาตารางเวลา...</p></div>`;
            step3Section.classList.add('hidden');
            noticeSection.classList.add('hidden'); // ซ่อน notice เก่าทุกครั้งที่ค้นหาใหม่

            try {
                const response = await fetch(`../public/ajax/get_doctors.php?date=${dateStr}&service_id=${service.id}`);
                
                // ***** จุดแก้ไขที่ 1: รับข้อมูลเป็น object และประมวลผล *****
                const data = await response.json();
                
                // 1. ตรวจสอบ error ก่อน
                if (data.error) {
                    doctorScheduleSection.innerHTML = `<div class="text-center text-red-600 bg-red-50 p-6 rounded-lg border-2 border-dashed border-red-200"><p>${data.error}</p></div>`;
                    return;
                }

                // 2. แสดงข้อความแจ้งเตือน (notice) ถ้ามี
                if (data.notice) {
                    noticeSection.innerHTML = `<div class="bg-yellow-100 border-l-4 border-yellow-500 text-yellow-800 p-4 rounded-r-lg" role="alert"><p class="font-bold">แจ้งเพื่อทราบ</p><p>${data.notice}</p></div>`;
                    noticeSection.classList.remove('hidden');
                }

                // 3. แสดงผลตารางแพทย์ (ใช้ data.doctors)
                const doctors = data.doctors;
                if (doctors.length === 0) {
                    doctorScheduleSection.innerHTML = `<div class="text-center text-orange-600 bg-orange-50 p-6 rounded-lg border-2 border-dashed border-orange-200"><p>ขออภัย ไม่มีผู้ให้บริการที่เชี่ยวชาญด้านนี้ว่างในวันที่ท่านเลือก</p></div>`;
                } else {
                    displayDoctorSchedules(doctors);
                }
            } catch (error) {
                doctorScheduleSection.innerHTML = `<div class="text-center text-red-600 bg-red-50 p-6 rounded-lg border-2 border-dashed border-red-200"><p>เกิดข้อผิดพลาดในการเชื่อมต่อ</p></div>`;
            }
        }

        function displayDoctorSchedules(doctors) {
            let html = '<div class="space-y-5">';
            doctors.forEach(doctor => {
                html += `<div class="bg-gray-50 p-4 rounded-lg border transition-all hover:shadow-md hover:border-gray-300"><h4 class="font-bold text-gray-800 text-lg">${doctor.name}</h4><div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 mt-3">`;
                doctor.slots.forEach(slot => {
                    html += `<label class="slot-label border rounded-md p-2 text-center cursor-pointer hover:bg-gray-200 transition-colors has-[:checked]:bg-[#ea689e] has-[:checked]:text-white has-[:checked]:border-transparent has-[:checked]:ring-2 has-[:checked]:ring-offset-1 has-[:checked]:ring-[#ea689e]"><input type="radio" name="schedule_id" value="${slot.schedule_id}" class="sr-only" required data-doctor-id="${doctor.id}" data-doctor-name="${doctor.name}" data-slot-time="${slot.time}"><span class="font-medium">${slot.time}</span></label>`;
                });
                html += `</div></div>`;
            });
            html += '</div>';
            doctorScheduleSection.innerHTML = html;
            document.querySelectorAll('input[name="schedule_id"]').forEach(radio => radio.addEventListener('change', handleSlotSelection));
        }

        function handleSlotSelection(e) {
            const radio = e.target;
            selectedDoctorInfo = { id: radio.dataset.doctorId, name: radio.dataset.doctorName };
            selectedSlotInfo = { id: radio.value, time: radio.dataset.slotTime };
            updateSummary();
            step3Section.classList.remove('hidden');
            step3Section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function updateSummary() {
            if (!selectedDoctorInfo || !selectedSlotInfo) return;

            // ***** จุดแก้ไขที่ 2: คำนวณราคาและข้อความสิทธิ์แบบไดนามิก *****
            let finalPrice = service.privilege_price !== null ? parseFloat(service.privilege_price) : parseFloat(service.full_price);
            let privilegeText = customerPrivilege;
            const fullPrice = parseFloat(service.full_price);
            
            // ถ้ามี notice แสดงอยู่ (หมายถึงโควต้าหมด) ให้บังคับใช้ราคาเต็ม
            if (!noticeSection.classList.contains('hidden')) {
                finalPrice = fullPrice;
                privilegeText = `ชำระเอง (เนื่องจากสิทธิ์ครบโควต้า)`;
            }
            
            const hasDiscount = finalPrice < fullPrice;
            const formattedDate = fp.altInput.value;

            let priceSummaryHtml = `
                <div class="flex justify-between items-center border-t pt-4 mt-4">
                    <dt class="text-lg font-bold text-gray-800">ยอดชำระ:</dt>
                    <dd class="font-bold primary-text text-2xl">${finalPrice.toFixed(2)} บาท</dd>
                </div>
            `;
            if (hasDiscount) {
                priceSummaryHtml = `
                    <div class="flex justify-between items-center text-sm">
                        <dt class="text-gray-600">ราคาเต็ม:</dt>
                        <dd class="font-semibold text-gray-500 line-through">${fullPrice.toFixed(2)} บาท</dd>
                    </div>
                    ${priceSummaryHtml}
                `;
            }

            const summaryHtml = `
                <dl class="space-y-3">
                    <div class="flex justify-between items-center"><dt class="text-gray-600">บริการ:</dt><dd class="font-semibold text-gray-900 text-right">${service.name}</dd></div>
                    <div class="flex justify-between items-center"><dt class="text-gray-600">สิทธิ์ของคุณ:</dt><dd class="font-semibold text-gray-900 text-right">${privilegeText}</dd></div>
                    <div class="flex justify-between items-center"><dt class="text-gray-600">วันที่นัดหมาย:</dt><dd class="font-semibold text-gray-900 text-right">${formattedDate}</dd></div>
                    <div class="flex justify-between items-center"><dt class="text-gray-600">เวลา:</dt><dd class="font-semibold text-gray-900">${selectedSlotInfo.time}</dd></div>
                    <div class="flex justify-between items-center"><dt class="text-gray-600">ผู้ให้บริการ:</dt><dd class="font-semibold text-gray-900">${selectedDoctorInfo.name}</dd></div>
                </dl>
                ${priceSummaryHtml}
            `;
            bookingSummaryDiv.innerHTML = summaryHtml;
        }
    });
</script>

<?php include '../includes/footer.php'; ?>