<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

// Delete logic remains the same
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $idToDelete = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($idToDelete) {
        try {
            // Delete associated image file
            $stmtImg = $pdo->prepare("SELECT image_url FROM services WHERE id = ?");
            $stmtImg->execute([$idToDelete]);
            $imageUrl = $stmtImg->fetchColumn();
            if ($imageUrl && file_exists('../' . $imageUrl)) {
                @unlink('../' . $imageUrl);
            }
            
            // Delete the service from the database
            $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
            $stmt->execute([$idToDelete]);
            $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'ลบบริการสำเร็จ'];
        } catch (PDOException $e) {
            $_SESSION['flash_message'] = ['type' => 'error', 'message' => 'ไม่สามารถลบบริการได้ อาจมีการอ้างอิงถึงในการจอง'];
        }
    }
    header('Location: manage_services.php');
    exit();
}

// Fetch services, still ordered by type to ensure consistent grouping
$services = $pdo->query("SELECT * FROM services ORDER BY type, name")->fetchAll(PDO::FETCH_ASSOC);

// ** NEW: Group services by type **
$groupedServices = [];
foreach ($services as $service) {
    $groupedServices[$service['type']][] = $service;
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="flex justify-between items-center mb-8">
            <div>
                <h1 class="text-3xl md:text-4xl font-bold text-gray-800">จัดการบริการ</h1>
                <p class="text-gray-500 mt-1">เพิ่ม ลบ และแก้ไขข้อมูลบริการทั้งหมดในระบบ</p>
            </div>
            <a href="edit_service.php" class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white primary-bg hover:opacity-90">
                + เพิ่ม
            </a>
        </header>

        <!-- Flash messages remain the same -->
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

        <!-- ** UPDATED: Main content area with grouped tables ** -->
        <div class="space-y-12">
            <?php if (empty($groupedServices)): ?>
                <div class="bg-white p-6 rounded-xl shadow-lg text-center py-16">
                    <h3 class="text-lg font-medium text-gray-900">ยังไม่มีบริการในระบบ</h3>
                    <p class="mt-1 text-sm text-gray-500">คลิก "เพิ่มบริการใหม่" เพื่อเริ่มต้น</p>
                </div>
            <?php else: ?>
                <?php foreach ($groupedServices as $type => $servicesInType): ?>
                    <div class="bg-white p-6 rounded-xl shadow-lg">
                        <!-- Group Header -->
                        <h2 class="text-2xl font-bold text-gray-800 mb-4 border-b pb-2">
                            <?= htmlspecialchars($type) ?>
                        </h2>
                        
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">รูปภาพ</th>
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อบริการ</th>
                                        <!-- ** REMOVED: Type column is no longer needed here ** -->
                                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ราคา (บาท)</th>
                                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($servicesInType as $service): ?>
                                        <tr>
                                            <td class="px-6 py-4">
                                                <img src="../<?= htmlspecialchars($service['image_url']) ?>" alt="<?= htmlspecialchars($service['name']) ?>" class="h-12 w-16 object-cover rounded-md">
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap font-medium text-gray-900"><?= htmlspecialchars($service['name']) ?></td>
                                            <!-- ** REMOVED: Type cell is no longer needed here ** -->
                                            <td class="px-6 py-4 whitespace-nowrap text-gray-700"><?= number_format($service['price'], 2) ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                                <a href="edit_service.php?id=<?= $service['id'] ?>" class="text-indigo-600 hover:text-indigo-900">แก้ไข</a>
                                                <a href="manage_services.php?action=delete&id=<?= $service['id'] ?>" class="text-red-600 hover:text-red-900 ml-4" onclick="return confirm('คุณแน่ใจหรือไม่ที่จะลบบริการนี้?')">ลบ</a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
</div>