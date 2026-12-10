
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Mengambil notifikasi perubahan status pesanan
$flashSuccess = $_SESSION['flash_success'] ?? '';

// Menghapus notifikasi dari session agar hanya tampil sekali
unset($_SESSION['flash_success']);

require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Jakarta');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// Filter pencarian
$search = trim($_GET['search'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');

$allowedStatuses = [
    'pending',
    'confirmed',
    'preparing',
    'ready',
    'completed',
    'cancelled'
];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Query daftar pesanan
$sql = "
    SELECT
        o.id,
        o.order_number,
        o.status,
        o.total_amount,
        o.created_at,
        ct.table_name,
        COALESCE(items.menu_list, '-') AS menu_list
    FROM orders o
    LEFT JOIN coffee_tables ct
        ON o.table_id = ct.id
    LEFT JOIN (
        SELECT
            order_id,
            GROUP_CONCAT(
                CONCAT(product_name, ' (', quantity, 'x)')
                ORDER BY product_name
                SEPARATOR ', '
            ) AS menu_list
        FROM order_items
        GROUP BY order_id
    ) items
        ON items.order_id = o.id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= " AND o.order_number LIKE :search";
    $params[':search'] = '%' . $search . '%';
}

if ($statusFilter !== '') {
    $sql .= " AND o.status = :status";
    $params[':status'] = $statusFilter;
}

$sql .= " ORDER BY o.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Menghitung jumlah pesanan berdasarkan status
$statusCounts = [
    'pending' => 0,
    'confirmed' => 0,
    'preparing' => 0,
    'ready' => 0,
    'completed' => 0,
    'cancelled' => 0
];

$countStmt = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM orders
    GROUP BY status
");

foreach ($countStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    if (isset($statusCounts[$row['status']])) {
        $statusCounts[$row['status']] = (int) $row['total'];
    }
}

// Label status pesanan
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'preparing' => 'Sedang Disiapkan',
    'ready' => 'Siap Disajikan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];

function ordersEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function ordersRupiah($amount)
{
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pesanan - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/orders.css?v=2">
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

            <a href="orders.php" class="active">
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
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">

            <div class="topbar-title">
                <h3>Manajemen Pesanan</h3>
                <p>Kelola dan pantau pesanan pelanggan</p>
            </div>

            <div class="admin-profile">
                <span>Administrator</span>
                <strong><?= ordersEscape($adminName) ?></strong>
            </div>

        </header>

        <!-- CONTENT -->
        <section class="orders-page">

            <div class="orders-heading">
                <div>
                    <h2>Daftar Pesanan</h2>
                    <p>
                        Pantau seluruh transaksi dan status pesanan
                        MORROW COFFEE.
                    </p>
                </div>
            </div>

                        <!-- NOTIFIKASI STATUS PESANAN -->
            <?php if ($flashSuccess !== ''): ?>
                <div class="flash-success">
                    <span class="flash-success-icon">✓</span>

                    <div class="flash-success-content">
                        <strong>Berhasil!</strong>
                        <p><?= ordersEscape($flashSuccess) ?></p>
                    </div>

                    <button
                        type="button"
                        class="flash-success-close"
                        onclick="this.parentElement.remove()"
                        aria-label="Tutup notifikasi"
                    >
                        &times;
                    </button>
                </div>
            <?php endif; ?>

            <!-- RINGKASAN STATUS -->
            <div class="order-summary">

                <div class="summary-card">
                    <div class="summary-icon">◷</div>
                    <div>
                        <span>Menunggu Konfirmasi</span>
                        <strong>
                            <?= $statusCounts['pending'] ?>
                        </strong>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon">☕</div>
                    <div>
                        <span>Sedang Diproses</span>
                        <strong>
                            <?= $statusCounts['confirmed']
                                + $statusCounts['preparing'] ?>
                        </strong>
                    </div>
                </div>

                <div class="summary-card">
                    <div class="summary-icon">✓</div>
                    <div>
                        <span>Siap Disajikan</span>
                        <strong>
                            <?= $statusCounts['ready'] ?>
                        </strong>
                    </div>
                </div>

            </div>

            <!-- DAFTAR PESANAN -->
            <div class="orders-panel">

                <div class="orders-toolbar">

                    <div>
                        <h3>Semua Pesanan</h3>
                        <p>
                            Ditemukan <?= count($orders) ?> pesanan
                        </p>
                    </div>

                    <form method="GET"
                          action="orders.php"
                          class="orders-filter">

                        <input
                            type="text"
                            name="search"
                            placeholder="Cari nomor pesanan..."
                            value="<?= ordersEscape($search) ?>"
                        >

                        <select name="status">
                            <option value="">Semua Status</option>

                            <?php foreach ($statusLabels as $value => $label): ?>
                                <option
                                    value="<?= ordersEscape($value) ?>"
                                    <?= $statusFilter === $value ? 'selected' : '' ?>
                                >
                                    <?= ordersEscape($label) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>

                        <button type="submit">
                            Cari
                        </button>

                        <?php if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="orders.php" class="reset-filter">
                                Reset
                            </a>
                        <?php endif; ?>

                    </form>

                </div>

                <!-- TABEL PESANAN -->
                <div class="orders-table-wrapper">

                    <table class="orders-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nomor Pesanan</th>
                                <th>Meja</th>
                                <th>Menu Pesanan</th>
                                <th>Total</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($orders)): ?>

                                <?php foreach ($orders as $index => $order): ?>

                                    <?php
                                    $status = $order['status'];
                                    $statusLabel = $statusLabels[$status]
                                        ?? ucfirst($status);

                                    $statusClass = 'status-' . $status;
                                    ?>

                                    <tr>

                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= ordersEscape($order['order_number']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= ordersEscape(
                                                $order['table_name'] ?? 'Tidak diketahui'
                                            ) ?>
                                        </td>

                                        <td class="order-menu-list">
                                            <?= ordersEscape($order['menu_list']) ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= ordersRupiah($order['total_amount']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= date(
                                                'd/m/Y H:i',
                                                strtotime($order['created_at'])
                                            ) ?>
                                        </td>

                                        <td>
                                      <span class="order-status <?= ordersEscape($statusClass) ?>">
                                        <?= ordersEscape($statusLabel) ?>
                                      </span>
                                        </td>

                                        <td>
                                            <a
                                                href="order_detail.php?id=<?= (int) $order['id'] ?>"
                                                class="btn-order-detail"
                                            >
                                                Detail
                                            </a>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8" class="empty-orders">
                                        <strong>Belum Ada Pesanan</strong>
                                        <p>
                                            Tidak ditemukan pesanan
                                            yang sesuai dengan pencarian.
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

<script src="assets/js/orders.js?v=1"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toast = document.querySelector('.flash-success');

    if (!toast) return;

    setTimeout(function () {
        toast.classList.add('hide');

        setTimeout(function () {
            toast.remove();
        }, 400);

    }, 4000);
});
</script>

</body>
</html>
