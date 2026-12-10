
<?php

// ==========================================
// MORROW COFFEE - DASHBOARD DATA
// ==========================================

require_once __DIR__ . '/database.php';

date_default_timezone_set('Asia/Jakarta');

// ==========================================
// 1. STATISTIK UTAMA
// ==========================================

// Total pesanan yang belum selesai
$stmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE status != 'completed'
");

$totalOrders = (int) $stmt->fetch()['total'];


// Pesanan pending
$stmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM orders
    WHERE status = 'pending'
");

$pendingOrders = (int) $stmt->fetch()['total'];


// Total pendapatan dari pesanan selesai
$stmt = $pdo->query("
    SELECT COALESCE(SUM(total_amount), 0) AS total
    FROM orders
    WHERE status = 'completed'
");

$totalRevenue = (float) $stmt->fetch()['total'];


// Total meja
$stmt = $pdo->query("
    SELECT COUNT(*) AS total
    FROM coffee_tables
");

$totalTables = (int) $stmt->fetch()['total'];


// Jumlah produk berbeda yang pernah dipesan
// Catatan: ini bukan jumlah seluruh katalog menu.
$stmt = $pdo->query("
    SELECT COUNT(DISTINCT product_name) AS total
    FROM order_items
");

$totalProductsSold = (int) $stmt->fetch()['total'];


// ==========================================
// 2. GRAFIK PENDAPATAN 7 HARI TERAKHIR
// ==========================================

$chartLabels = [];
$chartRevenue = [];

$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Jakarta'));

$startDate = $today->modify('-6 days');
$endDate = $today->modify('+1 day');

$stmt = $pdo->prepare("
    SELECT
        DATE(created_at) AS tanggal,
        SUM(total_amount) AS pendapatan
    FROM orders
    WHERE status = 'completed'
      AND created_at >= :start_date
      AND created_at < :end_date
    GROUP BY DATE(created_at)
    ORDER BY tanggal ASC
");

$stmt->execute([
    'start_date' => $startDate->format('Y-m-d 00:00:00'),
    'end_date' => $endDate->format('Y-m-d 00:00:00')
]);

$revenueRows = $stmt->fetchAll();

$revenueByDate = [];

foreach ($revenueRows as $row) {
    $revenueByDate[$row['tanggal']] = (float) $row['pendapatan'];
}

$dayNames = [
    'Monday' => 'Sen',
    'Tuesday' => 'Sel',
    'Wednesday' => 'Rab',
    'Thursday' => 'Kam',
    'Friday' => 'Jum',
    'Saturday' => 'Sab',
    'Sunday' => 'Min'
];

for ($i = 0; $i < 7; $i++) {

    $date = $startDate->modify("+$i days");

    $dateKey = $date->format('Y-m-d');

    $chartLabels[] = $dayNames[$date->format('l')];

    $chartRevenue[] = $revenueByDate[$dateKey] ?? 0;
}


// ==========================================
// 3. STATUS PESANAN
// ==========================================

$stmt = $pdo->query("
    SELECT
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
        SUM(CASE WHEN status IN ('confirmed', 'preparing', 'ready') THEN 1 ELSE 0 END) AS processing,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
    FROM orders
");

$orderStatus = $stmt->fetch();

$completedOrders = (int) ($orderStatus['completed'] ?? 0);
$processingOrders = (int) ($orderStatus['processing'] ?? 0);
$cancelledOrders = (int) ($orderStatus['cancelled'] ?? 0);


// ==========================================
// 4. PESANAN TERBARU
// ==========================================

$stmt = $pdo->query("
    SELECT
        o.id,
        o.order_number,
        o.status,
        o.total_amount,
        o.created_at,
        ct.table_name,
        GROUP_CONCAT(
            oi.product_name
            ORDER BY oi.id
            SEPARATOR ', '
        ) AS menu_names

    FROM orders o

    LEFT JOIN coffee_tables ct
        ON o.table_id = ct.id

    LEFT JOIN order_items oi
        ON o.id = oi.order_id

    WHERE o.status != 'completed'

    GROUP BY
        o.id,
        o.order_number,
        o.status,
        o.total_amount,
        o.created_at,
        ct.table_name

    ORDER BY o.created_at DESC

    LIMIT 5
");

$recentOrders = $stmt->fetchAll();


// ==========================================
// 5. MENU TERLARIS
// ==========================================


// ==========================================
// 5. MENU TERLARIS
// ==========================================

$stmt = $pdo->query("
    SELECT
        oi.product_name,
        SUM(oi.quantity) AS total_sold

    FROM order_items oi

    INNER JOIN orders o
        ON oi.order_id = o.id

    WHERE o.status != 'cancelled'

    GROUP BY oi.product_name

    ORDER BY total_sold DESC

    LIMIT 3
");

$bestSellingMenus = $stmt->fetchAll();



// ==========================================
// 6. TANGGAL DAN WAKTU DASHBOARD
// ==========================================

$indonesianMonths = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$indonesianDays = [
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu',
    'Sunday' => 'Minggu'
];

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));

$dashboardDate =
    $indonesianDays[$now->format('l')] . ', ' .
    $now->format('d') . ' ' .
    $indonesianMonths[(int) $now->format('n')] . ' ' .
    $now->format('Y');

$dashboardTime = $now->format('H:i:s');

?>
