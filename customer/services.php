<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('customer');

try {
    $stmt = $pdo->query("SELECT * FROM services ORDER BY type ASC, name ASC");
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("เกิดข้อผิดพลาดในการดึงข้อมูลบริการ: " . $e->getMessage());
}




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
                    <!-- Group Header -->
                    <div class="mb-8 md:flex md:items-center md:justify-between">
                        <div class="flex-1 min-w-0">
                            <h2 class="text-3xl font-bold leading-7 text-gray-900 sm:text-4xl sm:truncate">
                                <?= htmlspecialchars($type) ?>
                            </h2>
                            <div class="mt-1 flex flex-col sm:flex-row sm:flex-wrap sm:mt-2 sm:space-x-6">
                            </div>
                        </div>
                    </div>

                    <!-- Service Grid for this group -->
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <?php foreach ($servicesOfType as $service): ?>
                            <!-- 
                                ** MAJOR CHANGE: The <a> tag is now only on the button. **
                                The main container is now a <div>.
                            -->
                            <div class="group flex flex-col bg-white rounded-xl shadow-lg overflow-hidden transform hover:-translate-y-2 transition-all duration-300 hover:shadow-2xl">
                                <div class="relative">
                                    <img class="w-full h-56 object-cover" src="../<?= htmlspecialchars($service['image_url']) ?>" alt="<?= htmlspecialchars($service['name']) ?>">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-75"></div>
                                </div>
                                
                                <!-- Content Wrapper (takes remaining height) -->
                                <div class="p-6 flex flex-col flex-grow">
                                    <h3 class="text-xl font-bold text-gray-900 mb-2 truncate"><?= htmlspecialchars($service['name']) ?></h3>
                                    <p class="text-gray-600 text-sm mb-4 flex-grow"><?= htmlspecialchars($service['description']) ?></p>
                                    
                                    <!-- Price and Button at the bottom -->
                                    <div class="flex justify-between items-center mt-6">
                                        <p class="text-2xl font-bold primary-text"><?= number_format($service['price'], 2) ?> บาท</p>
                                        
                                        <!-- ** The link is now only here ** -->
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