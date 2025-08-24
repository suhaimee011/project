<?php
require_once '../includes/auth_check.php';
require_once '../config/database.php';
check_role(['executive', 'admin']); 

// =================================================================
// DATA FETCHING & PROCESSING FOR DASHBOARD
// =================================================================
try {
    // 1. Stat Cards Data
    $totalBookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('confirmed', 'completed')")->fetchColumn();
    $totalRevenue = $pdo->query("SELECT SUM(s.price) FROM bookings b JOIN services s ON b.service_id = s.id WHERE b.status = 'completed'")->fetchColumn();
    $totalCustomers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();
    $totalDoctors = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'doctor'")->fetchColumn();

    // 2. Bookings by Service Type (for Doughnut Chart)
    $stmtType = $pdo->query("
        SELECT s.type, COUNT(b.id) as count
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.status IN ('confirmed', 'completed')
        GROUP BY s.type
    ");
    $bookingsByType = $stmtType->fetchAll(PDO::FETCH_ASSOC);
    $chartTypeLabels = array_column($bookingsByType, 'type');
    $chartTypeData = array_column($bookingsByType, 'count');

    // 3. Revenue per Month (for Bar Chart - Last 6 months)
    $monthlyRevenue = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $stmtMonth = $pdo->prepare("
            SELECT SUM(s.price) 
            FROM bookings b 
            JOIN services s ON b.service_id = s.id 
            WHERE b.status = 'completed' AND DATE_FORMAT(b.booking_datetime, '%Y-%m') = ?
        ");
        $stmtMonth->execute([$month]);
        $revenue = $stmtMonth->fetchColumn() ?: 0; // Use 0 if null
        $monthlyRevenue[] = [
            'month' => date('M Y', strtotime("-$i months")), // e.g., Aug 2025
            'revenue' => (float)$revenue
        ];
    }
    $chartMonthLabels = array_column($monthlyRevenue, 'month');
    $chartMonthData = array_column($monthlyRevenue, 'revenue');

    // 4. Top 5 Popular Services
    $stmtTopServices = $pdo->query("
        SELECT s.name, COUNT(b.id) as booking_count
        FROM bookings b
        JOIN services s ON b.service_id = s.id
        WHERE b.status IN ('confirmed', 'completed')
        GROUP BY s.name
        ORDER BY booking_count DESC
        LIMIT 5
    ");
    $topServices = $stmtTopServices->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Error fetching dashboard data: " . $e->getMessage());
}
?>
<?php include '../includes/header_internal.php'; ?>

<?php
    if ($_SESSION['user_role'] === 'admin') {
        include '../includes/sidebar_admin.php'; 
    } else {
        include '../includes/sidebar.php';
    }
?>

<!-- Main content wrapper -->
<div class="w-full overflow-y-auto">
    
    <!-- Navbar -->
    <?php include '../includes/navbar_internal.php'; ?>

    <!-- Page Content -->
    <main class="flex-1 p-6 md:p-10">
        <header class="mb-8">
            <h1 class="text-3xl md:text-4xl font-bold text-gray-800">Dashboard ภาพรวมระบบ</h1>
            <p class="text-gray-500 mt-1">สรุปข้อมูลสำคัญในรูปแบบสถิติและกราฟ</p>
        </header>

        <!-- Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="bg-white p-6 rounded-xl shadow-lg flex items-center space-x-4">
                <div class="bg-blue-100 p-3 rounded-full"><svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg></div>
                <div>
                    <p class="text-sm text-gray-500">ยอดจองทั้งหมด</p>
                    <p class="text-2xl font-bold text-gray-800"><?= number_format($totalBookings) ?></p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-lg flex items-center space-x-4">
                <div class="bg-green-100 p-3 rounded-full"><svg class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v.01" /></svg></div>
                <div>
                    <p class="text-sm text-gray-500">รายได้รวม (Completed)</p>
                    <p class="text-2xl font-bold text-gray-800">฿<?= number_format($totalRevenue, 2) ?></p>
                </div>
            </div>
            <div class="bg-white p-6 rounded-xl shadow-lg flex items-center space-x-4">
                 <div class="bg-yellow-100 p-3 rounded-full"><svg class="h-6 w-6 text-yellow-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg></div>
                <div>
                    <p class="text-sm text-gray-500">จำนวนลูกค้า</p>
                    <p class="text-2xl font-bold text-gray-800"><?= number_format($totalCustomers) ?></p>
                </div>
            </div>
             <div class="bg-white p-6 rounded-xl shadow-lg flex items-center space-x-4">
                 <div class="bg-indigo-100 p-3 rounded-full"><svg class="h-6 w-6 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" /></svg></div>
                <div>
                    <p class="text-sm text-gray-500">จำนวนแพทย์</p>
                    <p class="text-2xl font-bold text-gray-800"><?= number_format($totalDoctors) ?></p>
                </div>
            </div>
        </div>

        <!-- Charts Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-8">
            <!-- Main Chart: Monthly Revenue -->
            <div class="lg:col-span-3 bg-white p-6 rounded-xl shadow-lg">
                <h3 class="font-bold text-lg text-gray-800 mb-4">รายได้ย้อนหลัง 6 เดือน</h3>
                <canvas id="monthlyRevenueChart"></canvas>
            </div>
            <!-- Side Charts & Data -->
            <div class="lg:col-span-2 space-y-8">
                <div class="bg-white p-6 rounded-xl shadow-lg">
                    <h3 class="font-bold text-lg text-gray-800 mb-4">สัดส่วนการจองตามประเภท</h3>
                    <canvas id="bookingsByTypeChart" class="max-h-64 mx-auto"></canvas>
                </div>
                <div class="bg-white p-6 rounded-xl shadow-lg">
                     <h3 class="font-bold text-lg text-gray-800 mb-4">5 บริการยอดนิยม</h3>
                     <ul class="space-y-3">
                        <?php foreach($topServices as $index => $service): ?>
                        <li class="flex justify-between items-center text-sm">
                            <span><?= $index + 1 ?>. <?= htmlspecialchars($service['name']) ?></span>
                            <span class="font-bold text-gray-700"><?= number_format($service['booking_count']) ?> ครั้ง</span>
                        </li>
                        <?php endforeach; ?>
                     </ul>
                </div>
            </div>
        </div>

    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Data from PHP
    const chartTypeLabels = <?= json_encode($chartTypeLabels) ?>;
    const chartTypeData = <?= json_encode($chartTypeData) ?>;
    const chartMonthLabels = <?= json_encode($chartMonthLabels) ?>;
    const chartMonthData = <?= json_encode($chartMonthData) ?>;

    // 1. Monthly Revenue Chart (Bar)
    const monthlyCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: chartMonthLabels,
            datasets: [{
                label: 'รายได้ (บาท)',
                data: chartMonthData,
                backgroundColor: 'rgba(234, 104, 158, 0.6)',
                borderColor: 'rgba(234, 104, 158, 1)',
                borderWidth: 1,
                borderRadius: 5,
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) { return '฿' + value.toLocaleString(); }
                    }
                }
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return ' รายได้: ฿' + context.parsed.y.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // 2. Bookings by Type Chart (Doughnut)
    const typeCtx = document.getElementById('bookingsByTypeChart').getContext('2d');
    new Chart(typeCtx, {
        type: 'doughnut',
        data: {
            labels: chartTypeLabels,
            datasets: [{
                label: 'จำนวนการจอง',
                data: chartTypeData,
                backgroundColor: [
                    'rgba(52, 211, 153, 0.7)', // Green-ish
                    'rgba(59, 130, 246, 0.7)', // Blue-ish
                    'rgba(249, 115, 22, 0.7)'  // Orange-ish
                ],
                borderColor: [
                    'rgba(52, 211, 153, 1)',
                    'rgba(59, 130, 246, 1)',
                    'rgba(249, 115, 22, 1)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'top',
                },
            }
        }
    });
});
</script>