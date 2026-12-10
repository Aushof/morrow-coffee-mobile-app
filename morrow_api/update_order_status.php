
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

function responseJson($success, $message, $statusCode = 200)
{
    http_response_code($statusCode);

    echo json_encode([
        'success' => $success,
        'message' => $message
    ]);

    exit;
}

// Pastikan admin sudah login
if (!isset($_SESSION['admin_id'])) {
    responseJson(false, 'Akses ditolak. Admin harus login.', 401);
}

// Hanya menerima POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responseJson(false, 'Metode request tidak diizinkan.', 405);
}

// Pastikan request JSON
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';

if (stripos($contentType, 'application/json') === false) {
    responseJson(false, 'Format request harus JSON.', 415);
}

// Koneksi database
require_once __DIR__ . '/db.php';

// Ambil data JSON
$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    responseJson(false, 'Data request tidak valid.', 400);
}

$orderId = filter_var(
    $input['order_id'] ?? null,
    FILTER_VALIDATE_INT
);

$newStatus = $input['status'] ?? '';

if (!$orderId || $orderId < 1) {
    responseJson(false, 'ID pesanan tidak valid.', 400);
}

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
    responseJson(false, 'Status pesanan tidak valid.', 400);
}

try {

    $pdo->beginTransaction();

    // Ambil pesanan dan kunci baris selama transaksi
    $check = $pdo->prepare("
        SELECT id, session_id, table_id
        FROM orders
        WHERE id = ?
        LIMIT 1
        FOR UPDATE
    ");

    $check->execute([$orderId]);
    $order = $check->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        $pdo->rollBack();
        responseJson(false, 'Pesanan tidak ditemukan.', 404);
    }

    // Perbarui status pesanan
    $updateOrder = $pdo->prepare("
        UPDATE orders
        SET status = ?
        WHERE id = ?
    ");

    $updateOrder->execute([
        $newStatus,
        $orderId
    ]);

    // Jika pesanan selesai, akhiri sesi meja
    if ($newStatus === 'completed') {

        $sessionId = $order['session_id'];
        $tableId = $order['table_id'];

        // Ubah sesi menjadi expired
        $updateSession = $pdo->prepare("
            UPDATE table_sessions
            SET
                status = 'expired',
                expires_at = NOW(),
                closed_at = NOW()
            WHERE id = ?
              AND status = 'active'
        ");

        $updateSession->execute([$sessionId]);

        // Meja tersedia kembali jika tidak ada sesi aktif lain
        $updateTable = $pdo->prepare("
            UPDATE coffee_tables
            SET status = 'available'
            WHERE id = ?
              AND status = 'occupied'
              AND NOT EXISTS (
                  SELECT 1
                  FROM table_sessions
                  WHERE table_id = ?
                    AND status = 'active'
              )
        ");

        $updateTable->execute([
            $tableId,
            $tableId
        ]);
    }

    $pdo->commit();

    responseJson(
        true,
        $newStatus === 'completed'
            ? 'Pesanan selesai. Sesi meja telah diakhiri.'
            : 'Status pesanan berhasil diperbarui.'
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Update order status error: ' . $e->getMessage());

    responseJson(
        false,
        'Gagal memperbarui status pesanan.',
        500
    );
}
