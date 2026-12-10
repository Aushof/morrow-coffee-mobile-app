
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

date_default_timezone_set('Asia/Jakarta');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

require_once __DIR__ . '/config/report_data.php';

// ==========================================
// LABEL STATUS PESANAN
// ==========================================

$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'preparing' => 'Sedang Disiapkan',
    'ready' => 'Siap Disajikan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

// ==========================================
// NILAI MAKSIMUM GRAFIK
// ==========================================

$maxRevenue = 0;

foreach ($dailyRevenue as $item) {
    $maxRevenue = max(
        $maxRevenue,
        (float) $item['daily_revenue']
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Laporan - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/reports.css?v=1">
</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-header">
            <h2>MORROW</h2>
            <p>COFFEE ADMIN</p>
        </div>

        <nav class="sidebar-menu">

            <a href="index.php">
                <span class="menu-icon">▦</span>
                <span>Dashboard</span>
            </a>

            <a href="orders.php">
                <span class="menu-icon">▤</span>
                <span>Pesanan</span>
            </a>

            <a href="menu.php">
                <span class="menu-icon">▦</span>
                <span>Menu</span>
            </a>

            <a href="meja.php">
                <span class="menu-icon">▣</span>
                <span>Meja</span>
            </a>

            <a href="laporan.php" class="active">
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
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="topbar-title">
                <h3>Laporan Transaksi</h3>
                <p>Ringkasan dan analisis transaksi MORROW COFFEE</p>
            </div>

            <div class="admin-profile">
                <span>Administrator</span>
                <strong><?= reportEscape($adminName) ?></strong>
            </div>

        </header>

        <!-- CONTENT -->
        <section class="reports-page">

            <!-- HEADING -->
            <div class="reports-heading">

                <div>
                    <h2>Laporan Penjualan</h2>

                    <p>
                        Pantau pendapatan dan aktivitas transaksi
                        MORROW COFFEE.
                    </p>
                </div>

            </div>

            <!-- FILTER PERIODE -->
            <div class="reports-filter-panel">

                <div class="reports-filter-heading">
                    <div>
                        <h3>Filter Periode Laporan</h3>
                        <p>Pilih rentang tanggal transaksi</p>
                    </div>
                </div>

                <form method="GET"
                      action="laporan.php"
                      class="reports-filter-form">

                    <div class="report-date-field">
                        <label for="start_date">
                            Tanggal Mulai
                        </label>

                        <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= reportEscape($startDate) ?>"
                            required
                        >
                    </div>

                    <div class="report-date-field">
                        <label for="end_date">
                            Tanggal Akhir
                        </label>

                        <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= reportEscape($endDate) ?>"
                            required
                        >
                    </div>

                    <button type="submit"
                            class="btn-report-filter">
                        Terapkan Filter
                    </button>

                    <a href="laporan.php"
                       class="btn-report-reset">
                        Reset
                    </a>

                </form>

            </div>

            <!-- SUMMARY -->
            <div class="reports-summary">

                <div class="report-summary-card">

                    <div class="report-summary-icon">
                        Rp
                    </div>

                    <div class="report-summary-info">
                        <span>Total Pendapatan</span>

                        <h3>
                            <?= reportRupiah(
                                $reportSummary['total_revenue']
                            ) ?>
                        </h3>

                        <small>Transaksi selesai</small>
                    </div>

                </div>

                <div class="report-summary-card">

                    <div class="report-summary-icon">
                        ▤
                    </div>

                    <div class="report-summary-info">
                        <span>Total Transaksi</span>

                        <h3>
                            <?= number_format(
                                $reportSummary['total_transactions'],
                                0,
                                ',',
                                '.'
                            ) ?>
                        </h3>

                        <small>Pesanan selesai</small>
                    </div>

                </div>

                <div class="report-summary-card">

                    <div class="report-summary-icon">
                        ◷
                    </div>

                    <div class="report-summary-info">
                        <span>Rata-rata Transaksi</span>

                        <h3>
                            <?= reportRupiah(
                                $reportSummary['average_transaction']
                            ) ?>
                        </h3>

                        <small>Per transaksi selesai</small>
                    </div>

                </div>

            </div>

            <!-- GRAFIK PENDAPATAN -->
            <div class="reports-panel">

                <div class="reports-panel-header">

                    <div>
                        <h3>Grafik Pendapatan</h3>

                        <p>
                            Pendapatan harian berdasarkan transaksi selesai
                        </p>
                    </div>

                </div>

                <div class="revenue-chart">

                    <?php if (!empty($dailyRevenue)): ?>

                        <div class="revenue-chart-bars">

                            <?php foreach ($dailyRevenue as $item): ?>

                                <?php
                                $revenue = (float) $item['daily_revenue'];

                                $barHeight = $maxRevenue > 0
                                    ? ($revenue / $maxRevenue) * 100
                                    : 0;
                                ?>

                                <div class="revenue-bar-item">

                                    <div class="revenue-bar-value">
                                        <?= reportRupiah($revenue) ?>
                                    </div>

                                    <div class="revenue-bar-container">

                                        <div
                                            class="revenue-bar"
                                            style="height: <?= $barHeight ?>%;"
                                            title="<?= reportRupiah($revenue) ?>"
                                        ></div>

                                    </div>

                                    <span class="revenue-bar-date">
                                        <?= date(
                                            'd/m',
                                            strtotime($item['report_date'])
                                        ) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="reports-empty">
                            <span>▤</span>
                            <strong>Belum Ada Data Pendapatan</strong>

                            <p>
                                Belum terdapat transaksi selesai
                                pada periode yang dipilih.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- PRODUK TERLARIS -->
            <div class="reports-panel">

                <div class="reports-panel-header">

                    <div>
                        <h3>Produk Terlaris</h3>

                        <p>
                            Lima produk dengan jumlah penjualan tertinggi
                        </p>
                    </div>

                </div>

                <div class="top-products-list">

                    <?php if (!empty($topProducts)): ?>

                        <?php foreach ($topProducts as $index => $product): ?>

                            <div class="top-product-item">

                                <div class="top-product-rank">
                                    <?= $index + 1 ?>
                                </div>

                                <div class="top-product-info">

                                    <strong>
                                        <?= reportEscape(
                                            $product['product_name']
                                        ) ?>
                                    </strong>

                                    <span>
                                        <?= number_format(
                                            (int) $product['total_sold'],
                                            0,
                                            ',',
                                            '.'
                                        ) ?>
                                        produk terjual
                                    </span>

                                </div>

                                <div class="top-product-revenue">

                                    <strong>
                                        <?= reportRupiah(
                                            $product['total_revenue']
                                        ) ?>
                                    </strong>

                                </div>

                            </div>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <div class="reports-empty">
                            <strong>Belum Ada Data Produk</strong>

                            <p>
                                Data produk terlaris akan muncul
                                setelah terdapat transaksi selesai.
                            </p>
                        </div>

                    <?php endif; ?>

                </div>

            </div>

            <!-- RIWAYAT TRANSAKSI -->
            
<div class="reports-panel-header">

    <div>
        <h3>Riwayat Transaksi</h3>

        <p>
            Ditemukan
            <?= number_format(
                count($reportTransactions),
                0,
                ',',
                '.'
            ) ?>
            transaksi pada periode ini
        </p>
    </div>

    <div class="report-export-actions">

    <button
        type="button"
        id="reportExportBtn"
        class="btn-report-export"
        <?= empty($reportTransactions) ? 'disabled' : '' ?>
    >
        <span>↓</span>
        Ekspor CSV
    </button>

    <a
        href="export_excel.php?start_date=<?= urlencode($startDate) ?>&end_date=<?= urlencode($endDate) ?>"
        class="btn-report-excel"
        <?= empty($reportTransactions) ? 'aria-disabled="true"' : '' ?>
        <?= empty($reportTransactions) ? 'tabindex="-1"' : '' ?>
    >
        <span>▦</span>
        Ekspor Excel
    </a>

</div>

</div>


                <div class="reports-table-wrapper">

                    <table class="reports-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nomor Pesanan</th>
                                <th>Meja</th>
                                <th>Menu Pesanan</th>
                                <th>Pembayaran</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($reportTransactions)): ?>

                                <?php foreach (
                                    $reportTransactions as $index => $transaction
                                ): ?>

                                    <?php
                                    $status = $transaction['status'];

                                    $statusLabel = $statusLabels[$status]
                                        ?? ucfirst($status);
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= reportEscape(
                                                    $transaction['order_number']
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= reportEscape(
                                                $transaction['table_name']
                                                ?? 'Tidak diketahui'
                                            ) ?>
                                        </td>

                                        <td class="report-menu-list">
                                            <?= reportEscape(
                                                $transaction['menu_list']
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= reportEscape(
                                                $transaction['payment_method']
                                            ) ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= reportRupiah(
                                                    $transaction['total_amount']
                                                ) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime(
                                                    $transaction['created_at']
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <span class="order-status status-<?= reportEscape($status) ?>">
                                                <?= reportEscape($statusLabel) ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8"
                                        class="reports-empty-cell">

                                        <strong>
                                            Belum Ada Transaksi
                                        </strong>

                                        <p>
                                            Tidak ditemukan transaksi
                                            pada periode yang dipilih.
                                        </p>

                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </section>

    </main>

</div>

<script src="assets/js/reports.js?v=1"></script>

</body>
</html>
