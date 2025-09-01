<?php
// =================================================================
// 1. INITIALIZE AND AUTHENTICATE
// =================================================================
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('customer');

// =================================================================
// 2. FETCH ENHANCED DATA FOR THE PAGE
// =================================================================
// ***** จุดแก้ไขที่ 1: แก้ไขการดึงข้อมูลบริการทั้งหมด *****
try {
    // 2.1 ดึงสิทธิ์ของลูกค้าที่ล็อกอินอยู่
    $stmtPrivilege = $pdo->prepare("SELECT privilege FROM users WHERE id = ?");
    $stmtPrivilege->execute([$_SESSION['user_id']]);
    $customer_privilege = $stmtPrivilege->fetchColumn() ?: 'ชำระเอง';

    // 2.2 ดึงข้อมูลบริการทั้งหมด พร้อม JOIN เพื่อหาราคาพิเศษตามสิทธิ์ของลูกค้า
    $sql = "
        SELECT 
            s.id, s.name, s.type, s.description, s.image_url,
            s.price AS full_price,
            pp.price AS privilege_price
        FROM services s
        LEFT JOIN privilege_pricing pp ON s.id = pp.service_id AND pp.privilege_name = ?
        ORDER BY s.type, s.name
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_privilege]);
    $services_with_pricing = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูลบริการ: " . $e->getMessage());
}

?>
<?php 
// =================================================================
// 3. RENDER HEADER AND PAGE LAYOUT
// =================================================================
include '../includes/header.php'; 
?>
<div class="flex h-screen bg-[#f8f8f8]">
    
    <?php include '../includes/sidebar_customer.php'; ?>

    <main class="flex-1 p-6 md:p-10 overflow-y-auto">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จองบริการ</h1>
            <p class="text-gray-500 mt-1">เลือกบริการ วันและเวลาที่ท่านต้องการเข้ารับบริการ</p>
        </header>

        <!-- Flash Message Display -->
        <?php if (isset($_SESSION['flash_message'])): ?>
            <?php 
                $message_type = $_SESSION['flash_message']['type'];
                $message_text = $_SESSION['flash_message']['message'];
                $alert_class = ($message_type === 'success') ? 'bg-green-100 border-green-400 text-green-700' : 'bg-red-100 border-red-400 text-red-700';
            ?>
            <div class="<?= $alert_class ?> border px-4 py-3 rounded-lg relative mb-6" role="alert">
                <span class="block sm:inline"><?= htmlspecialchars($message_text) ?></span>
            </div>
            <?php unset($_SESSION['flash_message']); ?>
        <?php endif; ?>
        
        <!-- Booking form container -->
        <form id="bookingForm" action="process_booking.php" method="POST" class="space-y-12">
            
            <!-- STEP 1: SERVICE SELECTION -->
            <section id="step1">
                <div class="flex items-center mb-4">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full primary-bg text-white font-bold text-xl">1</div>
                    <h2 class="text-2xl font-semibold text-gray-700 ml-4">เลือกบริการของคุณ</h2>
                </div>
                
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <label for="service_type" class="block text-md font-medium text-gray-700">ประเภทบริการ</label>
                    <select id="service_type" class="mt-2 block w-full md:w-1/2 rounded-lg border-gray-300 shadow-sm focus:border-[#ea689e] focus:ring focus:ring-[#ea689e] focus:ring-opacity-50 transition">
                        <option value="">-- กรุณาเลือกประเภทบริการ --</option>
                        <option value="แพทย์แผนไทย">แพทย์แผนไทย</option>
                        <option value="แพทย์แผนจีน">แพทย์แผนจีน</option>
                    </select>
                    
                    <div id="service_list" class="mt-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Service cards will be populated by JavaScript -->
                    </div>
                </div>
                <input type="hidden" name="service_id" id="selected_service_id" required>
            </section>

            <!-- STEP 2: DATE & PROVIDER SELECTION -->
            <section id="date_time_section" class="hidden">
                <div class="flex items-center mb-4">
                    <div class="flex items-center justify-center w-10 h-10 rounded-full primary-bg text-white font-bold text-xl">2</div>
                    <h2 class="text-2xl font-semibold text-gray-700 ml-4">เลือกวันและผู้ให้บริการ</h2>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <div class="mb-6">
                        <label for="booking_date" class="block text-md font-medium text-gray-700">เลือกวันที่</label>
                        <input type="date" id="booking_date" name="booking_date" class="mt-2 block w-full md:w-1/2 rounded-lg border-gray-300 shadow-sm focus:border-[#ea689e] focus:ring focus:ring-[#ea689e] focus:ring-opacity-50 transition" required>
                    </div>
                    
                    <div id="doctor_schedule_section">
                        <p class="text-center text-gray-500 bg-gray-50 p-4 rounded-lg">กรุณาเลือกบริการและวันที่ เพื่อค้นหาตารางผู้ให้บริการที่ว่าง</p>
                    </div>
                </div>
            </section>

            <!-- STEP 3: CONFIRMATION & SUBMIT -->
            <section id="confirmation_section" class="hidden">
                <div class="flex items-center mb-4">
                     <div class="flex items-center justify-center w-10 h-10 rounded-full primary-bg text-white font-bold text-xl">3</div>
                     <h2 class="text-2xl font-semibold text-gray-700 ml-4">สรุปและยืนยันการจอง</h2>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <div id="booking_summary">
                        <!-- Booking summary will be populated by JavaScript -->
                    </div>
                    <button type="submit" class="mt-6 w-full primary-bg text-white font-bold py-3 px-4 rounded-lg hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#ea689e] transition-transform transform hover:scale-[1.01]">
                        ยืนยันการจอง
                    </button>
                </div>
            </section>
        </form>
    </main>
</div>

<!-- ================================================================= -->
<!-- 4. JAVASCRIPT LOGIC FOR DYNAMIC CONTENT                           -->
<!-- ================================================================= -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // --- Element Selections ---
    // ***** จุดแก้ไขที่ 2: รับข้อมูลบริการที่มีราคาครบถ้วนจาก PHP *****
    const allServices = <?= json_encode($services_with_pricing) ?>;
    
    const serviceTypeSelect = document.getElementById('service_type');
    const serviceListDiv = document.getElementById('service_list');
    const selectedServiceIdInput = document.getElementById('selected_service_id');
    
    const dateTimeSection = document.getElementById('date_time_section');
    const bookingDateInput = document.getElementById('booking_date');
    const doctorScheduleSection = document.getElementById('doctor_schedule_section');
    
    const confirmationSection = document.getElementById('confirmation_section');
    const bookingSummaryDiv = document.getElementById('booking_summary');

    // --- State Management ---
    let selectedServiceInfo = null;
    let selectedDoctorInfo = null;
    let selectedSlotInfo = null;

    // --- Core Functions ---

    /** Renders service cards based on the selected type. */
    function renderServices(type) {
        serviceListDiv.innerHTML = '';
        if (!type) return;

        const filteredServices = allServices.filter(s => s.type === type);
        
        filteredServices.forEach(service => {
            // ***** จุดแก้ไขที่ 3: คำนวณราคาและสร้าง HTML ใหม่ *****
            const fullPrice = parseFloat(service.full_price);
            const finalPrice = service.privilege_price !== null ? parseFloat(service.privilege_price) : fullPrice;
            const hasDiscount = finalPrice < fullPrice;

            const card = document.createElement('div');
            card.id = `service-card-${service.id}`;
            card.className = 'service-card relative bg-white p-4 rounded-lg shadow-md cursor-pointer border-2 border-transparent hover:border-[#ea689e] hover:shadow-xl transition-all duration-300';
            
            let priceHtml = `<p class="mt-4 font-bold primary-text text-xl">${finalPrice.toFixed(2)} บาท</p>`;
            if (hasDiscount) {
                priceHtml = `
                    <p class="mt-2 text-sm text-gray-400 line-through">ราคาเต็ม ${fullPrice.toFixed(2)} บาท</p>
                    <p class="font-bold primary-text text-xl">ราคาของคุณ ${finalPrice.toFixed(2)} บาท</p>
                `;
            }

            card.innerHTML = `
                <img src="../${service.image_url || 'assets/images/default.jpg'}" alt="${service.name}" class="w-full h-40 object-cover rounded-md mb-4">
                <h3 class="font-bold text-lg text-gray-800">${service.name}</h3>
                <p class="text-sm text-gray-600 mt-1 h-12 overflow-hidden">${service.description}</p>
                <div class="text-right">${priceHtml}</div>
            `;
            
            card.addEventListener('click', () => handleServiceSelection(service));
            serviceListDiv.appendChild(card);
        });
    }

    /** Handles the logic when a service card is clicked. */
    function handleServiceSelection(service) {
        selectedServiceInfo = service;

        document.querySelectorAll('.service-card').forEach(c => c.classList.remove('border-[#ea689e]', 'ring-4', 'ring-[#ea689e]/20'));
        document.getElementById(`service-card-${service.id}`).classList.add('border-[#ea689e]', 'ring-4', 'ring-[#ea689e]/20');
        
        selectedServiceIdInput.value = service.id;
        dateTimeSection.classList.remove('hidden');

        if (bookingDateInput.value) {
            fetchDoctorsAndSchedules();
        }
    }

    /** Fetches available doctors and their schedules via AJAX. */
    async function fetchDoctorsAndSchedules() {
        const serviceId = selectedServiceIdInput.value;
        const bookingDate = bookingDateInput.value;

        if (!serviceId || !bookingDate) {
            doctorScheduleSection.innerHTML = '<p class="text-center text-gray-500 bg-gray-50 p-4 rounded-lg">กรุณาเลือกบริการและวันที่ เพื่อค้นหาตารางผู้ให้บริการที่ว่าง</p>';
            return;
        }

        doctorScheduleSection.innerHTML = '<p class="text-center text-blue-600 p-4">กำลังค้นหาผู้ให้บริการ...</p>';
        confirmationSection.classList.add('hidden');
        
        try {
            const response = await fetch(`../public/ajax/get_doctors.php?date=${bookingDate}&service_id=${serviceId}`);
            if (!response.ok) throw new Error('Network response was not ok.');
            
            const doctors = await response.json();

            if (doctors.error) {
                doctorScheduleSection.innerHTML = `<p class="text-center text-red-600 bg-red-50 p-4 rounded-lg">${doctors.error}</p>`;
            } else if (doctors.length === 0) {
                doctorScheduleSection.innerHTML = '<p class="text-center text-orange-600 bg-orange-50 p-4 rounded-lg">ขออภัย ไม่มีผู้ให้บริการในวันที่ท่านเลือก</p>';
            } else {
                displayDoctorSchedules(doctors);
            }
        } catch (error) {
            console.error('Fetch error:', error);
            doctorScheduleSection.innerHTML = '<p class="text-center text-red-600 bg-red-50 p-4 rounded-lg">เกิดข้อผิดพลาดในการดึงข้อมูล</p>';
        }
    }

    /** Displays the fetched doctor schedules. */
    function displayDoctorSchedules(doctors) {
        let html = '<h3 class="font-semibold text-lg mb-4 text-gray-700">เลือกผู้ให้บริการและช่วงเวลา</h3>';
        doctors.forEach(doctor => {
            html += `
                <div class="bg-gray-50 p-4 rounded-lg mb-4 border">
                    <h4 class="font-bold text-gray-800">${doctor.name}</h4>
                    <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2 mt-3">
                        ${doctor.slots.map(slot => `
                            <label class="slot-label border rounded-md p-2 text-center cursor-pointer hover:bg-gray-200 transition-colors has-[:checked]:bg-[#ea689e] has-[:checked]:text-white has-[:checked]:border-[#ea689e]">
                                <input type="radio" name="schedule_id" value="${slot.schedule_id}" class="hidden" required
                                       data-doctor-id="${doctor.id}" data-doctor-name="${doctor.name}" data-slot-time="${slot.time}">
                                <span>${slot.time}</span>
                            </label>
                        `).join('')}
                    </div>
                </div>
            `;
        });
        doctorScheduleSection.innerHTML = html;
        
        document.querySelectorAll('input[name="schedule_id"]').forEach(radio => {
            radio.addEventListener('change', handleSlotSelection);
        });
    }

    /** Handles logic when a time slot is selected. */
    function handleSlotSelection(e) {
        const radio = e.target;
        selectedDoctorInfo = { id: radio.dataset.doctorId, name: radio.dataset.doctorName };
        selectedSlotInfo = { id: radio.value, time: radio.dataset.slotTime };
        
        updateSummary();
        confirmationSection.classList.remove('hidden');
        confirmationSection.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    /** Updates the booking summary section. */
    function updateSummary() {
        if (!selectedServiceInfo || !selectedDoctorInfo || !selectedSlotInfo) return;
        
        // ***** จุดแก้ไขที่ 4: คำนวณและแสดงราคาที่ถูกต้องใน Summary *****
        const fullPrice = parseFloat(selectedServiceInfo.full_price);
        const finalPrice = selectedServiceInfo.privilege_price !== null ? parseFloat(selectedServiceInfo.privilege_price) : fullPrice;

        const formattedDate = new Date(bookingDateInput.value).toLocaleDateString('th-TH', {
            year: 'numeric', month: 'long', day: 'numeric', weekday: 'long'
        });

        const summaryHtml = `
            <h3 class="font-bold text-xl mb-4 border-b pb-3 text-gray-800">สรุปรายการจอง</h3>
            <div class="space-y-3 text-gray-700">
                <p class="flex justify-between"><strong>บริการ:</strong> <span>${selectedServiceInfo.name}</span></p>
                <p class="flex justify-between"><strong>วันที่:</strong> <span>${formattedDate}</span></p>
                <p class="flex justify-between"><strong>เวลา:</strong> <span>${selectedSlotInfo.time}</span></p>
                <p class="flex justify-between"><strong>ผู้ให้บริการ:</strong> <span>${selectedDoctorInfo.name}</span></p>
                <hr class="my-3">
                <p class="flex justify-between text-xl font-bold"><strong>ยอดชำระ:</strong> <span class="primary-text">${finalPrice.toFixed(2)} บาท</span></p>
            </div>
        `;
        bookingSummaryDiv.innerHTML = summaryHtml;
    }

    /** Resets selections from the date/time step onwards. */
    function resetDateTimeSelection() {
        doctorScheduleSection.innerHTML = '<p class="text-center text-gray-500 bg-gray-50 p-4 rounded-lg">กรุณาเลือกบริการและวันที่ เพื่อค้นหาตารางผู้ให้บริการที่ว่าง</p>';
        confirmationSection.classList.add('hidden');
        selectedDoctorInfo = null;
        selectedSlotInfo = null;
    }

    // --- Event Listeners Setup ---
    serviceTypeSelect.addEventListener('change', (e) => {
        dateTimeSection.classList.add('hidden');
        confirmationSection.classList.add('hidden');
        bookingDateInput.value = '';
        selectedServiceIdInput.value = '';
        selectedServiceInfo = null;
        resetDateTimeSelection();
        renderServices(e.target.value);
    });

    bookingDateInput.addEventListener('change', () => {
        resetDateTimeSelection();
        fetchDoctorsAndSchedules();
    });

    const today = new Date();
    today.setDate(today.getDate());
    bookingDateInput.setAttribute('min', today.toISOString().split('T')[0]);
});
</script>

<?php include '../includes/footer.php'; ?>```