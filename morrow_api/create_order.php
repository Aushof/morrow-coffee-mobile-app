

<?php

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

$allowedOrigins = [
    'https://randy.tailc62207.ts.net:8443',
];

$isLocalhost =
    preg_match('#^http://localhost:\d+$#', $origin) ||
    preg_match('#^http://127\.0\.0\.1:\d+$#', $origin);

if ($isLocalhost || in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Vary: Origin');
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db.php';


function responseJson($success, $message, $extra = []) {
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
    empty($input['session_token']) ||
    empty($input['items']) ||
    !is_array($input['items'])
) {
    http_response_code(400);
    responseJson(false, 'Data pesanan tidak lengkap atau tidak valid.');
}

$sessionToken = $input['session_token'];
$paymentMethod = $input['payment_method'] ?? null;
$notes = $input['notes'] ?? null;
$items = $input['items'];

if (!preg_match('/^[a-f0-9]{64}$/', $sessionToken)) {
    http_response_code(400);
    responseJson(false, 'Token sesi tidak valid.');
}

if (count($items) === 0) {
    http_response_code(400);
    responseJson(false, 'Keranjang masih kosong.');
}

error_log(
    'PAYMENT DEBUG: ' . json_encode($paymentMethod)
);

if (
    !is_string($paymentMethod) ||
    !in_array($paymentMethod, [
        'Transfer Bank - BCA',
        'Transfer Bank - Mandiri',
        'Transfer Bank - BNI',
        'Transfer Bank - BRI',
        'GoPay',
        'OVO',
        'DANA',
        'ShopeePay',
        'QRIS'
    ], true)
) {
    http_response_code(400);
    responseJson(false, 'Metode pembayaran tidak valid.');
}

try {
    $pdo->beginTransaction();

    // Validasi sesi meja.
    $stmt = $pdo->prepare("
        SELECT
            ts.id AS session_id,
            ts.table_id,
            ts.status AS session_status,
            ts.expires_at,
            ct.table_name,
            ct.status AS table_status
        FROM table_sessions ts
        JOIN coffee_tables ct ON ct.id = ts.table_id
        WHERE ts.session_token = ?
        FOR UPDATE
    ");

    $stmt->execute([$sessionToken]);
    $session = $stmt->fetch();

    if (
        !$session ||
        $session['session_status'] !== 'active' ||
        strtotime($session['expires_at']) <= time() ||
        $session['table_status'] !== 'available'
    ) {
        $pdo->rollBack();
        http_response_code(403);
        responseJson(false, 'Sesi meja tidak aktif atau sudah kedaluwarsa.');
    }

    // Validasi dan hitung ulang detail pesanan.
    $validatedItems = [];
    $totalAmount = 0;

    foreach ($items as $item) {
        $name = trim($item['name'] ?? '');
        $price = $item['price'] ?? null;
        $quantity = $item['quantity'] ?? null;

        if (
            $name === '' ||
            strlen($name) > 150 ||
            !is_numeric($price) ||
            !is_numeric($quantity) ||
            (float)$price < 0 ||
            (int)$quantity < 1 ||
            (int)$quantity != $quantity
        ) {
            throw new Exception('Detail produk tidak valid.');
        }

        $price = round((float)$price, 2);
        $quantity = (int)$quantity;
        $subtotal = round($price * $quantity, 2);

        $validatedItems[] = [
            'name' => $name,
            'price' => $price,
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];

        $totalAmount += $subtotal;
    }

    $totalAmount = round($totalAmount, 2);

    // Buat nomor pesanan.
    $orderNumber = 'MRW-' . date('YmdHis') . '-' .
        strtoupper(bin2hex(random_bytes(3)));
    
// Simpan pesanan utama.
$stmt = $pdo->prepare("
    INSERT INTO orders (
        order_number,
        table_id,
        session_id,
        status,
        total_amount,
        payment_method,
        notes
    ) VALUES (?, ?, ?, 'pending', ?, ?, ?)
");

$stmt->execute([
    $orderNumber,
    $session['table_id'],
    $session['session_id'],
    $totalAmount,
    $paymentMethod,
    $notes
]);


    $orderId = $pdo->lastInsertId();

    // Simpan detail produk.
    $stmtItem = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_name,
            unit_price,
            quantity,
            subtotal
        ) VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($validatedItems as $item) {
        $stmtItem->execute([
            $orderId,
            $item['name'],
            $item['price'],
            $item['quantity'],
            $item['subtotal']
        ]);
    }

    $pdo->commit();

    responseJson(true, 'Pesanan berhasil disimpan.', [
        'order_id' => (int)$orderId,
        'order_number' => $orderNumber,
        'table_name' => $session['table_name'],
        'total_amount' => $totalAmount,
        'status' => 'pending'
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Create order error: ' . $e->getMessage());

    http_response_code(500);
    responseJson(false, 'Pesanan gagal disimpan.');
}
