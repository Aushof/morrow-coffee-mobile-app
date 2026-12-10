
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/dashboard_data.php';

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

date_default_timezone_set('Asia/Jakarta');

$hari = [
    'Sunday' => 'Minggu',
    'Monday' => 'Senin',
    'Tuesday' => 'Selasa',
    'Wednesday' => 'Rabu',
    'Thursday' => 'Kamis',
    'Friday' => 'Jumat',
    'Saturday' => 'Sabtu'
];

$bulan = [
    1 => 'Januari', 'Februari', 'Maret', 'April',
    'Mei', 'Juni', 'Juli', 'Agustus',
    'September', 'Oktober', 'November', 'Desember'
];

$tanggal = $hari[date('l')] . ', ' . date('d') . ' ' .
           $bulan[(int)date('n')] . ' ' . date('Y');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | MORROW COFFEE</title>

  <link rel="stylesheet" href="assets/css/dashboard.css?v=5">
</head>

<body>

<!-- SIDEBAR -->
<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>☕ MORROW</h2>
        <p>COFFEE</p>
    </div>

    <nav class="sidebar-menu">

        <div class="menu-label">MAIN MENU</div>

        <a href="index.php" class="active">
            <span class="menu-icon">⌂</span>
            <span>Dashboard</span>
        </a>

        <a href="orders.php">
            <span class="menu-icon">▤</span>
            <span>Pesanan</span>
            <span class="menu-badge">!</span>
        </a>

        <a href="menu.php">
            <span class="menu-icon">▦</span>
            <span>Menu</span>
        </a>

        <a href="meja.php">
            <span class="menu-icon">▣</span>
            <span>Meja</span>
        </a>

        <a href="laporan.php">
            <span class="menu-icon">▧</span>
            <span>Laporan</span>
        </a>


    </nav>

    <div class="sidebar-bottom">
        <a href="logout.php">
            <span class="menu-icon">⇥</span>
            <span>Logout</span>
        </a>
    </div>

</aside>


<!-- MAIN CONTENT -->
<div class="main-content">

    <!-- TOPBAR -->
    <header class="topbar">

        <div class="topbar-left">
            <div style="font-size:27px;">☰</div>

            <div>
                <h2>Dashboard Admin</h2>
                <p>Sistem Manajemen MORROW COFFEE</p>
            </div>
        </div>

        <div class="admin-profile">

    <div style="font-size:23px;">♧</div>

    <div class="admin-avatar">♙</div>

    <div>
        <strong><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></strong>
        <small>Administrator</small>
    </div>

    <a href="logout.php" class="logout-button">
        <span>⇥</span> Logout
    </a>

</div>

    </header>


    <!-- PAGE CONTENT -->
    <main class="page-content">

        <!-- WELCOME -->
        <section class="welcome-section">

            <div>
                <h1>Selamat Datang, Admin!</h1>
                <p>
                    Kelola pesanan, menu, meja, dan laporan
                    penjualan MORROW COFFEE di sini.
                </p>
            </div>

            <div class="date-box">
                ▦ &nbsp; <?= htmlspecialchars($tanggal) ?>
            </div>

        </section>


        <!-- STATISTICS -->
        <section class="stats-grid">

            <div class="stat-card primary">
                <div class="stat-icon">🛒</div>

                <div class="stat-info">
    <p>Total Pesanan</p>
    <h2><?= number_format($totalOrders, 0, ',', '.') ?></h2>
    <small>
        <?= number_format($pendingOrders, 0, ',', '.') ?> pesanan menunggu
    </small>
</div>
            </div>


            <div class="stat-card">
                <div class="stat-icon">▤</div>

                <div class="stat-info">
    <p>Total Pendapatan</p>
    <h2>Rp <?= number_format($totalRevenue, 0, ',', '.') ?></h2>
    <small>Dari pesanan yang selesai</small>
</div>
            </div>


            <div class="stat-card">
                <div class="stat-icon">☕</div>

                <div class="stat-info">
    <p>Jenis Menu Terjual</p>
    <h2><?= number_format($totalProductsSold, 0, ',', '.') ?></h2>
    <small>Jenis produk yang pernah dipesan</small>
</div>
            </div>


            <div class="stat-card">
                <div class="stat-icon">▣</div>

                <div class="stat-info">
    <p>Total Meja</p>
    <h2><?= number_format($totalTables, 0, ',', '.') ?></h2>
    <small>Meja terdaftar</small>
</div>
            </div>

        </section>


        <!-- CHART SECTION -->
        <section class="dashboard-grid">

            <!-- REVENUE CHART -->
            <div class="panel">

                <div class="panel-header">
                    <h3>▥ Pendapatan 7 Hari Terakhir</h3>

                    <select>
                        <option>Pendapatan</option>
                        <option>Pesanan</option>
                    </select>
                </div>

                <div class="chart-container">
                    <canvas
    id="revenueChart"
    data-labels="<?= htmlspecialchars(json_encode($chartLabels), ENT_QUOTES, 'UTF-8') ?>"
    data-values="<?= htmlspecialchars(json_encode($chartRevenue), ENT_QUOTES, 'UTF-8') ?>"
></canvas>
                </div>

            </div>


            <!-- ORDER STATUS -->
            <div class="panel">

                <div class="panel-header">
                    <h3>♙ Status Pesanan Hari Ini</h3>
                </div>

                <div class="status-content">

                    <div class="donut-container">
                        <canvas
    id="orderChart"
    data-values="<?= htmlspecialchars(json_encode([
        $pendingOrders,
        $processingOrders,
        $completedOrders,
        $cancelledOrders
    ]), ENT_QUOTES, 'UTF-8') ?>"
></canvas>
                    </div>

                    <div class="status-legend">

    <div class="legend-item">
        <span class="legend-dot pending"></span>
        <span>Menunggu Konfirmasi</span>
        <strong><?= number_format($pendingOrders, 0, ',', '.') ?></strong>
    </div>

    <div class="legend-item">
        <span class="legend-dot processing"></span>
        <span>Diproses</span>
        <strong><?= number_format($processingOrders, 0, ',', '.') ?></strong>
    </div>

    <div class="legend-item">
        <span class="legend-dot completed"></span>
        <span>Selesai</span>
        <strong><?= number_format($completedOrders, 0, ',', '.') ?></strong>
    </div>

    <div class="legend-item">
        <span class="legend-dot cancelled"></span>
        <span>Dibatalkan</span>
        <strong><?= number_format($cancelledOrders, 0, ',', '.') ?></strong>
    </div>

</div>

                </div>

            </div>

        </section>


        <!-- BOTTOM SECTION -->
        <section class="dashboard-grid">

            <!-- LATEST ORDERS -->
             <?php
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'preparing' => 'Sedang Disiapkan',
    'ready' => 'Siap Disajikan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];
?>

            <div class="panel">

                <div class="panel-header">
                    <h3>◷ Pesanan Terbaru</h3>
                    <a href="#" style="font-size:13px;color:#684126;">
                        Lihat Semua →
                    </a>
                </div>

                <div class="table-wrapper">

                    <table class="recent-orders-table">

                        <thead>
                            <tr>
                                <th># Pesanan</th>
                                <th>Meja</th>
                                <th>Menu</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

    <?php if (!empty($recentOrders)): ?>

        <?php foreach ($recentOrders as $order): ?>

            <tr>
                <td>
                    <?= htmlspecialchars($order['order_number']) ?>
                </td>

                <td>
                    <?= htmlspecialchars($order['table_name'] ?? '-') ?>
                </td>

                <td>
                    <?= htmlspecialchars($order['menu_names'] ?? '-') ?>
                </td>

                <td>
                    Rp <?= number_format($order['total_amount'], 0, ',', '.') ?>
                </td>

             <td>
    <span class="order-status <?= htmlspecialchars($order['status']) ?>">
        <?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status']) ?>
    </span>
</td>
            </tr>

        <?php endforeach; ?>

    <?php else: ?>

        <tr>
            <td colspan="5" class="empty-table">
                Belum ada pesanan.
            </td>
        </tr>

    <?php endif; ?>

</tbody>

                    </table>

                </div>

            </div>


            <!-- BEST SELLER -->
            <div class="panel">

                <div class="panel-header">
                    <h3>🏆 Menu Terlaris</h3>
                </div>

                
<?php if (!empty($bestSellingMenus)): ?>

    <?php foreach ($bestSellingMenus as $index => $menu): ?>

        <div class="best-seller">

            <div class="seller-rank">
                <?= $index + 1 ?>
            </div>

            <div class="seller-image">
                <?= ['☕', '🥤', '🍵'][$index] ?>
            </div>

            <div class="seller-info">

                <strong>
                    <?= htmlspecialchars($menu['product_name']) ?>
                </strong>

                <p>
    Dipesan <?= (int) $menu['total_sold'] ?> item
</p>

            </div>

        </div>

    <?php endforeach; ?>

<?php else: ?>

    <div class="seller-info">
        <strong>Belum Ada Penjualan</strong>
        <p>Data menu terlaris belum tersedia</p>
    </div>

<?php endif; ?>


            </div>

        </section>

    </main>

</div>

<!-- CHART JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="assets/js/dashboard.js?v=2"></script>

</body>
</html>
