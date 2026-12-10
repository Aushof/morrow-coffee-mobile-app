
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once dirname(__DIR__) . '/morrow_api/firebase/send_notification.php';

date_default_timezone_set('Asia/Jakarta');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';

// Token keamanan untuk form perubahan status
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Mengambil ID pesanan dari URL
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId < 1) {
    header('Location: orders.php');
    exit;
}

// Mengambil informasi utama pesanan
$stmt = $pdo->prepare("
    SELECT
    o.id,
    o.order_number,
    o.status,
    o.total_amount,
    o.created_at,
    o.session_id,
    o.table_id,
    ct.table_name
    FROM orders o
    LEFT JOIN coffee_tables ct
        ON o.table_id = ct.id
    WHERE o.id = :id
    LIMIT 1
");

$stmt->execute([':id' => $orderId]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Jika pesanan tidak ditemukan
if (!$order) {
    header('Location: orders.php');
    exit;
}

// Label status
$statusLabels = [
    'pending' => 'Menunggu Konfirmasi',
    'confirmed' => 'Dikonfirmasi',
    'preparing' => 'Sedang Disiapkan',
    'ready' => 'Siap Disajikan',
    'completed' => 'Selesai',
    'cancelled' => 'Dibatalkan'
];


// Memproses perubahan status pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validasi CSRF
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrfToken) ||
        !hash_equals($_SESSION['csrf_token'], $csrfToken)
    ) {
        die('Permintaan tidak valid. Silakan muat ulang halaman.');
    }

    // Ambil status dari form
    $newStatus = $_POST['status'] ?? '';

    // Status yang diperbolehkan
    $allowedStatuses = [
        'pending',
        'confirmed',
        'preparing',
        'ready',
        'completed',
        'cancelled'
    ];

    if (!in_array($newStatus, $allowedStatuses, true)) {
        die('Status pesanan tidak valid.');
    }

    try {

        // Mulai transaksi database
        $pdo->beginTransaction();

        // Ambil dan kunci data pesanan
        $lockStmt = $pdo->prepare("
            SELECT session_id, table_id
            FROM orders
            WHERE id = :id
            LIMIT 1
            FOR UPDATE
        ");

        $lockStmt->execute([':id' => $orderId]);
        $lockedOrder = $lockStmt->fetch(PDO::FETCH_ASSOC);

        if (!$lockedOrder) {
            throw new Exception('Pesanan tidak ditemukan.');
        }

        // Perbarui status pesanan
        $updateStmt = $pdo->prepare("
            UPDATE orders
            SET status = :status
            WHERE id = :id
        ");

        $updateStmt->execute([
            ':status' => $newStatus,
            ':id' => $orderId
        ]);

        // Jika pesanan selesai, periksa sesi meja
        if ($newStatus === 'completed') {

            $sessionId = (int) $lockedOrder['session_id'];
            $tableId = (int) $lockedOrder['table_id'];

            // Periksa pesanan lain dalam sesi yang sama
            $remainingStmt = $pdo->prepare("
                SELECT COUNT(*)
                FROM orders
                WHERE session_id = :session_id
                  AND status NOT IN ('completed', 'cancelled')
            ");

            $remainingStmt->execute([
                ':session_id' => $sessionId
            ]);

            $remainingOrders = (int) $remainingStmt->fetchColumn();

            // Akhiri sesi jika semua pesanan sudah selesai
            if ($remainingOrders === 0) {

                $expireStmt = $pdo->prepare("
                    UPDATE table_sessions
                    SET
                        status = 'expired',
                        expires_at = NOW(),
                        closed_at = NOW()
                    WHERE id = :session_id
                      AND status = 'active'
                ");

                $expireStmt->execute([
                    ':session_id' => $sessionId
                ]);

                // Kembalikan meja menjadi tersedia
                // jika tidak ada sesi aktif lainnya
                $tableStmt = $pdo->prepare("
                    UPDATE coffee_tables
                    SET status = 'available'
                    WHERE id = :table_id
                      AND status = 'occupied'
                      AND NOT EXISTS (
                          SELECT 1
                          FROM table_sessions
                          WHERE table_id = :check_table_id
                            AND status = 'active'
                      )
                ");

                $tableStmt->execute([
                    ':table_id' => $tableId,
                    ':check_table_id' => $tableId
                ]);
            }
        }

        
// Simpan seluruh perubahan database
$pdo->commit();

// Informasi pesanan
$tableName = $order['table_name'] ?? 'Meja';
$orderNumber = $order['order_number'] ?? 'Pesanan';
$statusText = $statusLabels[$newStatus] ?? $newStatus;

// Kirim notifikasi hanya jika status benar-benar berubah
if ($order['status'] !== $newStatus) {
    try {
        // Ambil FCM token berdasarkan sesi meja pesanan
        $tokenStmt = $pdo->prepare("
            SELECT fcm_token
            FROM table_sessions
            WHERE id = :session_id
            LIMIT 1
        ");

        $tokenStmt->execute([
            ':session_id' => $lockedOrder['session_id']
        ]);

        $fcmToken = $tokenStmt->fetchColumn();

        if (is_string($fcmToken) && $fcmToken !== '') {
            $notificationTitle = 'Pembaruan Pesanan MORROW COFFEE';

            $notificationBody =
                "Pesanan {$orderNumber} dari {$tableName} " .
                "sekarang berstatus: {$statusText}.";

            $sent = sendFCMNotification(
                $fcmToken,
                $notificationTitle,
                $notificationBody,
                [
                    'order_id' => (string) $orderId,
                    'order_number' => (string) $orderNumber,
                    'status' => (string) $newStatus
                ]
            );

            if (!$sent) {
                error_log(
                    "FCM gagal dikirim untuk pesanan {$orderNumber}."
                );
            }
        } else {
            error_log(
                "FCM token tidak tersedia untuk sesi pesanan {$orderNumber}."
            );
        }

    } catch (Throwable $notificationError) {
        // Kegagalan notifikasi tidak membatalkan transaksi yang sudah commit
        error_log(
            'FCM Notification Error: ' .
            $notificationError->getMessage()
        );
    }
}

// Pesan sukses untuk admin
if ($newStatus === 'completed') {
    $_SESSION['flash_success'] =
        "Pesanan {$orderNumber} dari {$tableName} berhasil diselesaikan.";
} else {
    $_SESSION['flash_success'] =
        "Status pesanan {$orderNumber} dari {$tableName} berhasil diubah menjadi {$statusText}.";
}

        header('Location: orders.php');
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log('Update status error: ' . $e->getMessage());

        die('Gagal memperbarui status pesanan.');
    }
}



// Mengambil rincian menu pesanan
$itemStmt = $pdo->prepare("
    SELECT
        id,
        product_name,
        quantity
    FROM order_items
    WHERE order_id = :order_id
    ORDER BY id ASC
");

$itemStmt->execute([':order_id' => $orderId]);
$orderItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

$status = $order['status'];
$statusLabel = $statusLabels[$status] ?? ucfirst($status);

function detailEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function detailRupiah($amount)
{
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
}

$totalQuantity = 0;

foreach ($orderItems as $item) {
    $totalQuantity += (int) $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/order_detail.css?v=1">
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

            <a href="#">
                <span class="menu-icon">☕</span>
                <span>Menu</span>
            </a>

            <a href="#">
                <span class="menu-icon">▧</span>
                <span>Kategori</span>
            </a>

            <a href="#">
                <span class="menu-icon">▣</span>
                <span>Meja</span>
            </a>

            <a href="#">
                <span class="menu-icon">▥</span>
                <span>Laporan</span>
            </a>

            <a href="#">
                <span class="menu-icon">♙</span>
                <span>Pengguna</span>
            </a>

            <a href="#">
                <span class="menu-icon">⚙</span>
                <span>Pengaturan</span>
            </a>

        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">↪ Keluar</a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">

            <div class="topbar-title">
                <h3>Detail Pesanan</h3>
                <p>Informasi lengkap transaksi pelanggan</p>
            </div>

            <div class="admin-profile">
                <span>Administrator</span>
                <strong><?= detailEscape($adminName) ?></strong>
            </div>

        </header>

        <section class="order-detail-page">

            <!-- JUDUL HALAMAN -->
            <div class="detail-heading">

                <div>
                    <a href="orders.php" class="back-link">
                        ← Kembali ke Daftar Pesanan
                    </a>

                    <h2>Detail Pesanan</h2>

                    <p>
                        Nomor Pesanan:
                        <strong>
                            <?= detailEscape($order['order_number']) ?>
                        </strong>
                    </p>
                </div>

                <span class="order-status status-<?= detailEscape($status) ?>">
                    <?= detailEscape($statusLabel) ?>
                </span>

            </div>

            <!-- INFORMASI PESANAN -->
            <div class="detail-info-grid">

                <div class="detail-info-card">
                    <span>Nomor Pesanan</span>
                    <strong>
                        <?= detailEscape($order['order_number']) ?>
                    </strong>
                </div>

                <div class="detail-info-card">
                    <span>Meja</span>
                    <strong>
                        <?= detailEscape(
                            $order['table_name'] ?? 'Tidak diketahui'
                        ) ?>
                    </strong>
                </div>

                <div class="detail-info-card">
                    <span>Tanggal Pesanan</span>
                    <strong>
                        <?= date(
                            'd/m/Y H:i',
                            strtotime($order['created_at'])
                        ) ?>
                    </strong>
                </div>

                <div class="detail-info-card">
                    <span>Jumlah Item</span>
                    <strong>
                        <?= $totalQuantity ?> item
                    </strong>
                </div>

            </div>

            <!-- UBAH STATUS PESANAN -->
<div class="detail-panel">

    <div class="detail-panel-header">
        <div>
            <h3>Ubah Status Pesanan</h3>
            <p>Perbarui proses pesanan pelanggan</p>
        </div>
    </div>

    <form method="POST" class="status-update-form">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= detailEscape($_SESSION['csrf_token']) ?>"
        >

        <div class="status-form-group">

            <label for="status">Status Pesanan</label>

            <select name="status" id="status" required>

                <?php foreach ($statusLabels as $value => $label): ?>

                    <option
                        value="<?= detailEscape($value) ?>"
                        <?= $status === $value ? 'selected' : '' ?>
                    >
                        <?= detailEscape($label) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <button type="submit" class="btn-update-status">
            Simpan Perubahan
        </button>

    </form>

</div>

            <!-- RINCIAN MENU -->
            <div class="detail-panel">

                <div class="detail-panel-header">
                    <div>
                        <h3>Rincian Menu</h3>
                        <p>Daftar produk dalam pesanan ini</p>
                    </div>
                </div>

                <div class="detail-table-wrapper">

                    <table class="detail-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Nama Menu</th>
                                <th>Jumlah</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (!empty($orderItems)): ?>

                                <?php foreach ($orderItems as $index => $item): ?>

                                    <tr>
                                        <td>
                                            <?= $index + 1 ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= detailEscape($item['product_name']) ?>
                                            </strong>
                                        </td>

                                        <td>
                                            <?= (int) $item['quantity'] ?> item
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="3" class="detail-empty">
                                        Tidak ada rincian menu.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <!-- TOTAL TRANSAKSI -->
                <div class="detail-total">

                    <span>Total Pembayaran</span>

                    <strong>
                        <?= detailRupiah($order['total_amount']) ?>
                    </strong>

                </div>

            </div>

        </section>

    </main>

</div>

<script src="assets/js/orders.js?v=1"></script>

</body>
</html>
