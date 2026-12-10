
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

/* Hanya menerima permintaan POST */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: menu.php');
    exit;
}

/* Validasi token CSRF */
$postedToken = $_POST['csrf_token'] ?? '';

if (
    !is_string($postedToken) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $postedToken)
) {
    header('Location: menu.php?delete_error=invalid');
    exit;
}

/* Validasi ID produk */
$productId = filter_var(
    $_POST['product_id'] ?? '',
    FILTER_VALIDATE_INT
);

if (!$productId || $productId <= 0) {
    header('Location: menu.php?delete_error=id');
    exit;
}

try {
    /* Ambil data produk sebelum dihapus */
    $stmt = $pdo->prepare("
        SELECT id, image
        FROM products
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$productId]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: menu.php?delete_error=not_found');
        exit;
    }

    /* Hapus produk dari database */
    $deleteStmt = $pdo->prepare("
        DELETE FROM products
        WHERE id = ?
    ");
    $deleteStmt->execute([$productId]);

    /*
     * Hapus file gambar hanya jika file tersebut
     * berada di folder uploads/menu milik admin.
     * Gambar lama dari folder Flutter tidak disentuh.
     */
    if (
        !empty($product['image']) &&
        basename($product['image']) === $product['image']
    ) {
        $uploadDirectory = realpath(__DIR__ . '/uploads/menu');

        if ($uploadDirectory !== false) {
            $imagePath = $uploadDirectory
                . DIRECTORY_SEPARATOR
                . $product['image'];

            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }
    }

    header('Location: menu.php?deleted=1');
    exit;

} catch (PDOException $e) {
    error_log('Delete menu error: ' . $e->getMessage());
    header('Location: menu.php?delete_error=database');
    exit;
}
