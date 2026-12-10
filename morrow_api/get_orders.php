
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';

function responseJson($success, $message, $extra = [])
{
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message
    ], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    responseJson(false, 'Metode request tidak diizinkan.');
}

$input = json_decode(file_get_contents('php://input'), true);

if (
    !is_array($input) ||
    empty($input['session_token'])
) {
    http_response_code(400);
    responseJson(false, 'Token sesi tidak tersedia.');
}

$sessionToken = $input['session_token'];

if (!preg_match('/^[a-f0-9]{64}$/', $sessionToken)) {
    http_response_code(400);
    responseJson(false, 'Token sesi tidak valid.');
}

try {
    // Validasi sesi meja
    $stmt = $pdo->prepare("
        SELECT id
        FROM table_sessions
        WHERE session_token = ?
        LIMIT 1
    ");

    $stmt->execute([$sessionToken]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        http_response_code(403);
        responseJson(false, 'Sesi meja tidak ditemukan.');
    }

    // Ambil pesanan milik sesi tersebut
    $stmt = $pdo->prepare("
        SELECT
            o.id,
            o.order_number,
            o.status,
            o.total_amount,
            o.created_at,
            ct.table_name
        FROM orders o
        LEFT JOIN coffee_tables ct
            ON ct.id = o.table_id
        WHERE o.session_id = ?
        ORDER BY o.created_at DESC
    ");

    $stmt->execute([$session['id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Ambil detail menu setiap pesanan
    $itemStmt = $pdo->prepare("
        SELECT
            product_name,
            quantity,
            unit_price,
            subtotal
        FROM order_items
        WHERE order_id = ?
        ORDER BY id ASC
    ");

    foreach ($orders as &$order) {
        $itemStmt->execute([$order['id']]);

        $order['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
        $order['id'] = (int) $order['id'];
        $order['total_amount'] = (float) $order['total_amount'];

        foreach ($order['items'] as &$item) {
            $item['quantity'] = (int) $item['quantity'];
            $item['unit_price'] = (float) $item['unit_price'];
            $item['subtotal'] = (float) $item['subtotal'];
        }

        unset($item);
    }

    unset($order);

    responseJson(true, 'Data pesanan berhasil diambil.', [
        'orders' => $orders
    ]);

} catch (Throwable $e) {
    error_log('Get orders error: ' . $e->getMessage());

    http_response_code(500);
    responseJson(false, 'Gagal mengambil data pesanan.');
}
