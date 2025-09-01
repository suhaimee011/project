<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('customer');

// ***** จุดแก้ไข: เปลี่ยนวิธีการดึงข้อมูลทั้งหมด *****
try {
    // 1. ดึงสิทธิ์ของลูกค้าที่ล็อกอินอยู่
    $stmtPrivilege = $pdo->prepare("SELECT privilege FROM users WHERE id = ?");
    $stmtPrivilege->execute([$_SESSION['user_id']]);
    $customer_privilege = $stmtPrivilege->fetchColumn() ?: 'ชำระเอง';

    // 2. ดึงข้อมูลบริการทั้งหมด พร้อม JOIN เพื่อหาราคาพิเศษตามสิทธิ์ของลูกค้า
    $sql = "
        SELECT 
            s.id, s.name, s.type, s.description, s.image_url,
            s.price AS full_price,
            pp.price AS privilege_price
        FROM services s
        LEFT JOIN privilege_pricing pp ON s.id = pp.service_id AND pp.privilege_name = ?
        ORDER BY s.type ASC, s.name ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$customer_privilege]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูลบริการ: " . $e->getMessage());
}

// จัดกลุ่มบริการตามประเภท (โค้ดส่วนนี้ยังใช้ได้เหมือนเดิม)
$groupedServices = [];
foreach ($services as $service) {
    $groupedServices[$service['type']][] = $service;
}

?>
<?php include '../includes/header_customer.php'; ?>
<?php include '../includes/navbar_customer.php'; ?>

<body class="bg-gray-100">
    <div class="container mx-auto px-4 sm:px-6 lg:px-20 py-12">
        <section class="text-center mb-16">
            <h1 class="text-4xl md:text-5xl font-extrabold text-gray-800 tracking-tight">ค้นพบบริการเพื่อสุขภาพ</h1>
            <p class="text-lg text-gray-600 mt-4 max-w-3xl mx-auto">เราคัดสรรศาสตร์แห่งการบำบัดทั้งการแพทย์แผนไทยและแผนจีนที่ดีที่สุด เพื่อดูแลร่างกายและจิตใจของคุณอย่างยั่งยืน</p>
        </section>

        <div class="space-y-16">
            <?php foreach ($groupedServices as $type => $servicesOfType): ?>
                <section>
                    <div class="mb-8 md:flex md:items-center md:justify-between">
                        <div class="flex-1 min-w-0">
                            <h2 class="text-3xl font-bold leading-7 text-gray-900 sm:text-4xl sm:truncate">
                                <?= htmlspecialchars($type) ?>
                            </h2>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <?php foreach ($servicesOfType as $service): ?>
                            <?php
                                // ***** จุดแก้ไข: คำนวณราคาและเตรียมตัวแปรก่อนแสดงผล *****
                                $fullPrice = (float)$service['full_price'];
                                $finalPrice = $service['privilege_price'] !== null ? (float)$service['privilege_price'] : $fullPrice;
                                $hasDiscount = $finalPrice < $fullPrice;
                            ?>
                            <div class="group flex flex-col bg-white rounded-xl shadow-lg overflow-hidden transform hover:-translate-y-2 transition-all duration-300 hover:shadow-2xl">
                                <div class="relative">
                                    <img class="w-full h-56 object-cover" src="../<?= htmlspecialchars($service['image_url']) ?>" alt="<?= htmlspecialchars($service['name']) ?>">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-75"></div>
                                </div>
                                
                                <div class="p-6 flex flex-col flex-grow">
                                    <h3 class="text-xl font-bold text-gray-900 mb-2 truncate"><?= htmlspecialchars($service['name']) ?></h3>
                                    <p class="text-gray-600 text-sm mb-4 flex-grow"><?= htmlspecialchars($service['description']) ?></p>
                                    
                                    <!-- ***** จุดแก้ไข: แสดงราคาตามเงื่อนไข ***** -->
                                    <div class="flex justify-between items-center mt-6">
                                        <div class="text-left">
                                            <?php if ($hasDiscount): ?>
                                                <p class="text-sm text-gray-400 line-through">ราคาเต็ม <?= number_format($fullPrice, 2) ?> บาท</p>
                                            <?php endif; ?>
                                            <p class="text-2xl font-bold primary-text"><?= number_format($finalPrice, 2) ?> บาท</p>
                                        </div>
                                        
                                        <a href="booking.php?service_id=<?= $service['id'] ?>" class="inline-flex items-center text-white font-bold py-2 px-4 rounded-md primary-bg hover:opacity-80 transition-opacity transform hover:scale-105">
                                            จองเลย <span class="ml-2">&rarr;</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>
        </div>
    </div>
</body>

<?php include '../includes/footer.php'; ?>