<?php

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (
    preg_match('/^http:\/\/localhost:\d+$/', $origin) ||
    preg_match('/^http:\/\/127\.0\.0\.1:\d+$/', $origin)
) {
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

$token = $input['session_token'] ?? '';

if (
    !is_string($token) ||
    !preg_match('/^[a-f0-9]{64}$/', $token)
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Token sesi tidak valid.',
    ]);

    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT
            ts.id,
            ts.table_id,
            ts.status,
            ts.expires_at,
            ct.table_name
         FROM table_sessions ts
         INNER JOIN coffee_tables ct
            ON ct.id = ts.table_id
         WHERE ts.session_token = ?
           AND ts.status = 'active'
           AND ts.expires_at > NOW()
           AND ct.status = 'available'
         LIMIT 1"
    );

    $stmt->execute([$token]);

    $session = $stmt->fetch();

    if (!$session) {
        http_response_code(401);

        echo json_encode([
            'success' => false,
            'message' => 'Sesi tidak valid atau sudah berakhir.',
        ]);

        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Sesi pemesanan valid.',
        'table' => $session['table_name'],
        'expires_at' => $session['expires_at'],
    ]);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Terjadi kesalahan pada server.',
    ]);
}