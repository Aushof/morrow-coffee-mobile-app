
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Gunakan metode POST.',
    ]);

    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Format data tidak valid.',
    ]);

    exit;
}

$tableNumber = filter_var(
    $input['table_number'] ?? null,
    FILTER_VALIDATE_INT
);

// Ambil FCM Token dari Flutter.
$fcmToken = isset($input['fcm_token'])
    ? trim((string) $input['fcm_token'])
    : null;

// Token boleh kosong, tetapi jika dikirim harus valid panjangnya.
if ($fcmToken === '') {
    $fcmToken = null;
}

if ($fcmToken !== null && strlen($fcmToken) > 255) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'FCM Token tidak valid.',
    ]);

    exit;
}

if (
    $tableNumber === false ||
    $tableNumber === null ||
    $tableNumber < 1 ||
    $tableNumber > 6
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Nomor meja tidak valid.',
    ]);

    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "SELECT id, table_name, status
         FROM coffee_tables
         WHERE table_number = ?
         FOR UPDATE"
    );

    $stmt->execute([$tableNumber]);
    $table = $stmt->fetch();

    if (!$table || $table['status'] !== 'available') {
        $pdo->rollBack();

        http_response_code(409);

        echo json_encode([
            'success' => false,
            'message' => 'Meja tidak tersedia.',
        ]);

        exit;
    }

    // Ubah sesi yang sudah kedaluwarsa menjadi expired.
    $stmt = $pdo->prepare(
        "UPDATE table_sessions
         SET status = 'expired'
         WHERE table_id = ?
           AND status = 'active'
           AND expires_at <= NOW()"
    );

    $stmt->execute([$table['id']]);

    $stmt = $pdo->prepare(
        "SELECT id
         FROM table_sessions
         WHERE table_id = ?
           AND status = 'active'
           AND expires_at > NOW()
         LIMIT 1"
    );

    $stmt->execute([$table['id']]);

    if ($stmt->fetch()) {
        $pdo->rollBack();

        http_response_code(409);

        echo json_encode([
            'success' => false,
            'message' => 'Meja sudah memiliki sesi aktif.',
        ]);

        exit;
    }

    // Buat session token.
    $token = bin2hex(random_bytes(32));

    // Simpan sesi beserta FCM Token.
    $stmt = $pdo->prepare(
        "INSERT INTO table_sessions
         (session_token, table_id, fcm_token, expires_at)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 2 HOUR))"
    );

    $stmt->execute([
        $token,
        $table['id'],
        $fcmToken
    ]);

    $sessionId = $pdo->lastInsertId();

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Sesi meja berhasil dibuat.',
        'table' => $table['table_name'],
        'session_id' => $sessionId,
        'session_token' => $token,
        'expires_in_minutes' => 120,
    ]);

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan pada server.',
    ]);
}
