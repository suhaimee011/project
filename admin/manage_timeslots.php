<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

// Handle Add, Edit, and Delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    try {
        if ($action === 'save') { // Combined Add/Edit logic
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $start_time = trim($_POST['start_time']);
            $end_time = trim($_POST['end_time']);
            $specialty = $_POST['specialty'];
            // ** REMOVED: sort_order logic **

            // Basic validation
            if (empty($start_time) || empty($end_time) || empty($specialty)) {
                throw new Exception('กรุณากรอกข้อมูลให้ครบถ้วน');
            }
            if (strtotime($start_time) >= strtotime($end_time)) {
                throw new Exception('เวลาเริ่มต้นต้องน้อยกว่าเวลาสิ้นสุด');
            }

            $slot_value = $start_time . '-' . $end_time;

            if ($id) { // This is an EDIT
                // ** UPDATED: No longer includes sort_order **
                $stmt = $pdo->prepare("UPDATE time_slots SET slot_value=?, specialty=? WHERE id=?");
                $stmt->execute([$slot_value, $specialty, $id]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'แก้ไขช่วงเวลาสำเร็จ'];
            } else { // This is an ADD
                // ** UPDATED: No longer includes sort_order **
                $stmt = $pdo->prepare("INSERT INTO time_slots (slot_value, specialty) VALUES (?, ?)");
                $stmt->execute([$slot_value, $specialty]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'เพิ่มช่วงเวลาใหม่สำเร็จ'];
            }
        }
    } catch (Exception $e) {
        $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()];
    }
    header('Location: manage_timeslots.php');
    exit();
}

// Handle Delete Action
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $idToDelete = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($idToDelete) {
        try {
            $stmt = $pdo->prepare("DELETE FROM time_slots WHERE id = ?");
            $stmt->execute([$idToDelete]);
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'ลบช่วงเวลาสำเร็จ'];
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่สามารถลบได้ อาจมีการใช้งานอยู่'];
        }
    }
    header('Location: manage_timeslots.php');
    exit();
}

// ** UPDATED: Fetch all time slots ordered by time (slot_value) instead of sort_order **
$stmt = $pdo->query("SELECT * FROM time_slots ORDER BY specialty ASC, slot_value ASC");
$allSlots = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group slots by specialty
$slotsBySpecialty = [];
foreach ($allSlots as $slot) {
    $slotsBySpecialty[$slot['specialty']][] = $slot;
}
$specialties = ['แพทย์แผนไทย', 'แพทย์แผนจีน'];
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการช่วงเวลาให้บริการ</h1>
                <p class="text-gray-500 mt-1">กำหนดช่วงเวลาที่แพทย์สามารถเลือกเปิดให้บริการได้</p>
            </div>
            <button id="add-new-btn" class="primary-bg text-white font-bold py-2 px-4 rounded-md hover:opacity-90 shadow-sm">
                + เพิ่ม
            </button>
        </header>

        <!-- Flash Message Display -->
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <?php foreach ($specialties as $specialty): ?>
            <div class="bg-white p-6 rounded-xl shadow-lg">
                <h2 class="text-xl font-bold text-gray-800 mb-4"><?= $specialty ?></h2>
                <div class="space-y-2">
                    <?php if (!empty($slotsBySpecialty[$specialty])): ?>
                        <?php foreach ($slotsBySpecialty[$specialty] as $slot): ?>
                        <div class="flex justify-between items-center bg-gray-50 p-3 rounded-md hover:bg-gray-100">
                            <!-- ** UPDATED: Removed sort order display ** -->
                            <span class="font-medium text-gray-700"><?= htmlspecialchars($slot['slot_value']) ?></span>
                            <div class="space-x-3">
                                <button class="edit-btn text-indigo-600 hover:text-indigo-800 text-sm font-semibold"
                                        data-id="<?= $slot['id'] ?>"
                                        data-slot="<?= htmlspecialchars($slot['slot_value']) ?>"
                                        data-specialty="<?= htmlspecialchars($slot['specialty']) ?>">
                                    แก้ไข
                                </button>
                                <a href="manage_timeslots.php?action=delete&id=<?= $slot['id'] ?>" class="text-red-500 hover:text-red-700 text-sm font-semibold" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบช่วงเวลานี้?')">ลบ</a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">ยังไม่มีช่วงเวลาที่กำหนด</p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </main>
</div>

<!-- Modal for Add/Edit -->
<div id="timeslot-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center p-4 hidden z-50">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md">
        <form action="manage_timeslots.php" method="POST">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="modal-id">

            <div class="p-6 border-b">
                <h3 id="modal-title" class="text-xl font-bold text-gray-800">เพิ่ม/แก้ไขช่วงเวลา</h3>
            </div>
            
            <div class="p-6 space-y-4">
                <div>
                    <label for="modal-specialty" class="block text-sm font-medium text-gray-700 mb-1">ประเภท</label>
                    <select id="modal-specialty" name="specialty" required class="w-full p-2 border border-gray-300 rounded-md shadow-sm">
                        <option value="แพทย์แผนไทย">แพทย์แผนไทย</option>
                        <option value="แพทย์แผนจีน">แพทย์แผนจีน</option>
                    </select>
                </div>
                
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="start_time" class="block text-sm font-medium text-gray-700 mb-1">เวลาเริ่ม</label>
                        <select id="start_time" name="start_time" required class="w-full p-2 border border-gray-300 rounded-md shadow-sm"></select>
                    </div>
                    <div>
                        <label for="end_time" class="block text-sm font-medium text-gray-700 mb-1">เวลาสิ้นสุด</label>
                        <select id="end_time" name="end_time" required class="w-full p-2 border border-gray-300 rounded-md shadow-sm"></select>
                    </div>
                </div>

                <!-- ** REMOVED: Sort order input field ** -->
            </div>

            <div class="p-4 bg-gray-50 flex justify-end gap-3 rounded-b-lg">
                <button type="button" id="cancel-btn" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-md hover:bg-gray-300">ยกเลิก</button>
                <button type="submit" class="primary-bg text-white font-bold py-2 px-4 rounded-md hover:opacity-90">บันทึก</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('timeslot-modal');
    const addNewBtn = document.getElementById('add-new-btn');
    const cancelBtn = document.getElementById('cancel-btn');
    const editBtns = document.querySelectorAll('.edit-btn');
    
    const modalTitle = document.getElementById('modal-title');
    const modalId = document.getElementById('modal-id');
    const modalSpecialty = document.getElementById('modal-specialty');
    const startTimeSelect = document.getElementById('start_time');
    const endTimeSelect = document.getElementById('end_time');
    // ** REMOVED: modalSort variable **

    // --- Helper function to generate time options ---
    function generateTimeOptions(selectElement) {
        selectElement.innerHTML = ''; // Clear existing options
        for (let h = 7; h < 22; h++) {
            for (let m = 0; m < 60; m += 15) { // 15-minute intervals
                const hour = String(h).padStart(2, '0');
                const minute = String(m).padStart(2, '0');
                const timeValue = `${hour}:${minute}`;
                
                const option = document.createElement('option');
                option.value = timeValue;
                option.textContent = timeValue;
                selectElement.appendChild(option);
            }
        }
    }
    
    generateTimeOptions(startTimeSelect);
    generateTimeOptions(endTimeSelect);

    // --- Modal Controls ---
    const openModal = () => modal.classList.remove('hidden');
    const closeModal = () => modal.classList.add('hidden');

    // --- Open for ADD ---
    addNewBtn.addEventListener('click', () => {
        modalTitle.textContent = 'เพิ่มช่วงเวลาใหม่';
        modalId.value = ''; // Ensure ID is empty for new entry
        document.querySelector('#timeslot-modal form').reset(); // Reset form fields
        openModal();
    });

    // --- Open for EDIT ---
    editBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const data = btn.dataset;
            const [start, end] = data.slot.split('-');

            modalTitle.textContent = 'แก้ไขช่วงเวลา';
            modalId.value = data.id;
            modalSpecialty.value = data.specialty;
            startTimeSelect.value = start;
            endTimeSelect.value = end;
            // ** REMOVED: logic for modalSort.value **

            openModal();
        });
    });

    // --- Close Modal ---
    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) {
            closeModal();
        }
    });
});
</script>