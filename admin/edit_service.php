<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role('admin');

$serviceId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$pageTitle = $serviceId ? 'แก้ไขบริการ' : 'เพิ่มบริการใหม่';
$isEditing = (bool)$serviceId;
$errors = [];

$service = ['id' => '', 'name' => '', 'type' => 'แพทย์แผนไทย', 'description' => '', 'price' => '', 'image_url' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $name = trim($_POST['name']);
    $type = $_POST['type'];
    $description = trim($_POST['description']);
    $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
    $current_image_url = $_POST['current_image_url'];

    if (empty($name)) $errors[] = "กรุณากรอกชื่อบริการ";
    if ($price === false || $price < 0) $errors[] = "กรุณากรอกราคาเป็นตัวเลขที่ถูกต้อง";

    $newImageUrl = $current_image_url;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $image = $_FILES['image'];
        $uploadDir = '../assets/images/';
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        
        if (in_array($image['type'], $allowedTypes)) {
            $imageName = uniqid() . '-' . basename($image['name']);
            $uploadPath = $uploadDir . $imageName;
            
            if (move_uploaded_file($image['tmp_name'], $uploadPath)) {
                if ($isEditing && !empty($current_image_url) && file_exists('../' . $current_image_url)) {
                    @unlink('../' . $current_image_url);
                }
                $newImageUrl = 'assets/images/' . $imageName;
            } else {
                $errors[] = "ไม่สามารถอัปโหลดไฟล์รูปภาพได้";
            }
        } else {
            $errors[] = "ประเภทไฟล์รูปภาพไม่ถูกต้อง (อนุญาตเฉพาะ JPG, PNG, GIF, WEBP)";
        }
    }
    
    if (empty($errors)) {
        try {
            if ($isEditing) {
                $sql = "UPDATE services SET name=?, type=?, description=?, price=?, image_url=? WHERE id=?";
                $pdo->prepare($sql)->execute([$name, $type, $description, $price, $newImageUrl, $id]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'อัปเดตบริการสำเร็จ'];
            } else {
                $sql = "INSERT INTO services (name, type, description, price, image_url) VALUES (?, ?, ?, ?, ?)";
                $pdo->prepare($sql)->execute([$name, $type, $description, $price, $newImageUrl]);
                $_SESSION['flash_message'] = ['type' => 'success', 'message' => 'เพิ่มบริการใหม่สำเร็จ'];
            }
            header('Location: manage_services.php');
            exit();
        } catch (PDOException $e) {
            $errors[] = 'เกิดข้อผิดพลาดกับฐานข้อมูล: ' . $e->getMessage();
        }
    }
    $service = $_POST;
    $service['image_url'] = $current_image_url;
}

if ($isEditing) {
    $stmt = $pdo->prepare("SELECT * FROM services WHERE id = ?");
    $stmt->execute([$serviceId]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($data) $service = $data;
    else { header('Location: manage_services.php'); exit(); }
}
?>
<?php include '../includes/header_internal.php'; ?>
<?php include '../includes/sidebar.php'; ?>

<div class="w-full overflow-y-auto">
    <?php include '../includes/navbar_internal.php'; ?>
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8"><h1 class="text-3xl md:text-4xl font-bold text-gray-800"><?= $pageTitle ?></h1></header>

        <div class="max-w-2xl mx-auto">
            <?php if (!empty($errors)): ?>
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded-r-lg" role="alert">
                    <p class="font-bold">เกิดข้อผิดพลาด:</p>
                    <ul class="list-disc list-inside mt-2">
                        <?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="bg-white p-8 rounded-xl shadow-lg">
                <form action="edit_service.php<?= $isEditing ? '?id=' . $service['id'] : '' ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($service['id']) ?>">
                    <input type="hidden" name="current_image_url" value="<?= htmlspecialchars($service['image_url']) ?>">
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700">ชื่อบริการ</label>
                        <input type="text" name="name" id="name" required value="<?= htmlspecialchars($service['name']) ?>" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label for="type" class="block text-sm font-medium text-gray-700">ประเภทบริการ</label>
                        <select name="type" id="type" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm">
                            <option value="แพทย์แผนไทย" <?= $service['type'] == 'แพทย์แผนไทย' ? 'selected' : '' ?>>แพทย์แผนไทย</option>
                            <option value="แพทย์แผนจีน" <?= $service['type'] == 'แพทย์แผนจีน' ? 'selected' : '' ?>>แพทย์แผนจีน</option>
                        </select>
                    </div>
                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-700">ราคา (บาท)</label>
                        <input type="number" step="0.01" name="price" id="price" required value="<?= htmlspecialchars($service['price']) ?>" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm">
                    </div>
                    <div>
                        <label for="description" class="block text-sm font-medium text-gray-700">คำอธิบาย</label>
                        <textarea name="description" id="description" rows="4" class="mt-1 w-full p-2 border border-gray-300 rounded-md shadow-sm"><?= htmlspecialchars($service['description']) ?></textarea>
                    </div>
                    <div>
                        <label for="image" class="block text-sm font-medium text-gray-700">รูปภาพ</label>
                        <input type="file" name="image" id="image" class="mt-1 w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-[#ea689e]/10 file:text-[#ea689e] hover:file:bg-[#ea689e]/20">
                        <?php if ($isEditing && !empty($service['image_url'])): ?>
                        <div class="mt-4">
                            <p class="text-sm font-medium">รูปภาพปัจจุบัน:</p>
                            <img src="../<?= htmlspecialchars($service['image_url']) ?>" alt="Current Image" class="mt-2 h-24 w-auto rounded-md border">
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="pt-4 flex justify-end gap-4">
                        <a href="manage_services.php" class="bg-gray-200 text-gray-800 font-bold py-2 px-4 rounded-md">ยกเลิก</a>
                        <button type="submit" class="primary-bg text-white font-bold py-2 px-4 rounded-md">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>