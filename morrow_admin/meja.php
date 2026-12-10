
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

// Mengambil data meja dan sesi aktif
try {
    $stmt = $pdo->query("
        SELECT
            ct.id,
            ct.table_number,
            ct.table_name,
            ct.status,
            ct.created_at,
            ts.session_token,
            ts.started_at,
            ts.expires_at
        FROM coffee_tables ct
        LEFT JOIN table_sessions ts
            ON ts.id = (
                SELECT ts2.id
                FROM table_sessions ts2
                WHERE ts2.table_id = ct.id
                  AND ts2.status = 'active'
                ORDER BY ts2.started_at DESC
                LIMIT 1
            )
        ORDER BY ct.table_number ASC
    ");

    $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log($e->getMessage());
    $tables = [];
    $errorMessage = 'Gagal mengambil data meja.';
}

$totalTables = count($tables);
$availableTables = 0;
$occupiedTables = 0;
$inactiveTables = 0;

foreach ($tables as $table) {
    if ($table['status'] === 'available') {
        $availableTables++;
    } elseif ($table['status'] === 'occupied') {
        $occupiedTables++;
    } elseif ($table['status'] === 'inactive') {
        $inactiveTables++;
    }
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatDate($date) {
    if (!$date) return '-';

    return date('d/m/Y H:i', strtotime($date));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Meja | MORROW COFFEE</title>

    <link rel="stylesheet"
          href="assets/css/dashboard.css?v=3">

    <link rel="stylesheet"
          href="assets/css/meja.css?v=1">
</head>

<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-header">
            <h2>MORROW COFFEE</h2>
            <span>Administrator</span>
        </div>

        <nav class="sidebar-menu">

            <a href="index.php">
                <span class="menu-icon">▦</span>
                Dashboard
            </a>

            <a href="orders.php">
                <span class="menu-icon">▤</span>
                Pesanan
            </a>

            <a href="menu.php">
                <span class="menu-icon">☕</span>
                Menu
            </a>

            <a href="meja.php" class="active">
                <span class="menu-icon">▣</span>
                Meja
            </a>

            <a href="laporan.php">
                <span class="menu-icon">▥</span>
                Laporan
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

        <header class="topbar">

            <div class="topbar-title">
                <h2>Manajemen Meja</h2>
                <p>Kelola meja dan pantau status penggunaan meja.</p>
            </div>

            <div class="admin-profile">
                Administrator
            </div>

        </header>


        <section class="meja-content">

            <!-- STATISTIK -->
            <div class="meja-statistics">

                <div class="meja-stat-card">
                    <div class="stat-icon">▣</div>
                    <div>
                        <p>Total Meja</p>
                        <h3><?= $totalTables ?></h3>
                    </div>
                </div>

                <div class="meja-stat-card">
                    <div class="stat-icon available-icon">✓</div>
                    <div>
                        <p>Meja Tersedia</p>
                        <h3><?= $availableTables ?></h3>
                    </div>
                </div>

                <div class="meja-stat-card">
                    <div class="stat-icon occupied-icon">◷</div>
                    <div>
                        <p>Sedang Digunakan</p>
                        <h3><?= $occupiedTables ?></h3>
                    </div>
                </div>

                <div class="meja-stat-card">
                    <div class="stat-icon inactive-icon">⊘</div>
                    <div>
                        <p>Meja Nonaktif</p>
                        <h3><?= $inactiveTables ?></h3>
                    </div>
                </div>

            </div>


            <!-- DAFTAR MEJA -->
            <div class="meja-panel">

                <div class="meja-panel-header">

                    <div>
                        <h3>Daftar Meja</h3>
                        <p>Informasi seluruh meja MORROW COFFEE.</p>
                    </div>

                </div>


                <?php if (isset($errorMessage)): ?>

                    <div class="meja-alert">
                        <?= e($errorMessage) ?>
                    </div>

                <?php elseif (empty($tables)): ?>

                    <div class="meja-empty">
                        Belum ada data meja.
                    </div>

                <?php else: ?>

                    <div class="meja-grid">

                        <?php foreach ($tables as $table): ?>

                            <?php
                            $status = $table['status'];

                            $statusLabels = [
                                'available' => 'Tersedia',
                                'occupied'  => 'Digunakan',
                                'inactive'  => 'Nonaktif'
                            ];

                            $statusLabel = $statusLabels[$status]
                                ?? 'Tidak diketahui';
                            ?>

                            <article class="meja-card">

                                <div class="meja-card-header">

                                    <div class="meja-number">
                                        <?= sprintf(
                                            '%02d',
                                            (int)$table['table_number']
                                        ) ?>
                                    </div>

                                    <span class="meja-status <?= e($status) ?>">
                                        <?= e($statusLabel) ?>
                                    </span>

                                </div>


                                <div class="meja-card-body">

                                    <h3>
                                        <?= e($table['table_name']) ?>
                                    </h3>

                                    <p class="meja-id">
                                        ID Meja: <?= (int)$table['id'] ?>
                                    </p>

                                    <div class="meja-divider"></div>

                                    <div class="meja-information">

                                        <div>
                                            <span>Status Sesi</span>

                                            <strong>
                                                <?= $table['session_token']
                                                    ? 'Sesi Aktif'
                                                    : 'Tidak Ada Sesi' ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span>Mulai Digunakan</span>

                                            <strong>
                                                <?= $table['started_at']
                                                    ? e(formatDate($table['started_at']))
                                                    : '-' ?>
                                            </strong>
                                        </div>

                                        <div>
                                            <span>Masa Berlaku</span>

                                            <strong>
                                                <?= $table['expires_at']
                                                    ? e(formatDate($table['expires_at']))
                                                    : '-' ?>
                                            </strong>
                                        </div>

                                    </div>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                <?php endif; ?>
            </div>

            <!-- QR CODE MEJA -->
            <section class="qr-section">
                <div class="qr-section-header">
                    <div>
                        <h2>QR Code Meja</h2>
                        <p>Scan QR Code untuk membuka menu MORROW COFFEE sesuai nomor meja.</p>
                    </div>
                </div>

                <div class="qr-grid">
                    <?php for ($i = 1; $i <= 6; $i++):
                        $number = str_pad($i, 2, '0', STR_PAD_LEFT);
                        $qrUrl = "https://randy.tailc62207.ts.net:8443/?table=" . $number;
                    ?>
                        <div class="qr-card">
                            <div class="qr-card-title">
                                <h3>Meja <?= $number ?></h3>
                                <span>QR Code</span>
                            </div>

                            <div
                                class="qr-image"
                                id="qrcode-<?= $number ?>"
                                data-url="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>"
                            ></div>

                            <p>Scan untuk membuka menu</p>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>

        </section>


    </main>

</div>


<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", function () {
    document.querySelectorAll(".qr-image").forEach(function (element) {
        const url = element.dataset.url;

        new QRCode(element, {
            text: url,
            width: 180,
            height: 180,
            colorDark: "#29251f",
            colorLight: "#ffffff",
            correctLevel: QRCode.CorrectLevel.H
        });
    });
});
</script>


</body>
</html>
