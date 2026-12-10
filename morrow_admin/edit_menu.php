
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Jakarta');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$errors = [];

/* Validasi ID produk */
$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$productId || $productId <= 0) {
    header('Location: menu.php');
    exit;
}

/* Ambil data produk */
try {
    $stmt = $pdo->prepare("
        SELECT id, category_id, name, price, description, image, is_available
        FROM products
        WHERE id = ?
        LIMIT 1
    ");
    $stmt->execute([$productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header('Location: menu.php?not_found=1');
        exit;
    }

    $categoryStmt = $pdo->query("
        SELECT id, name
        FROM categories
        ORDER BY id ASC
    ");
    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log('Edit menu load error: ' . $e->getMessage());
    http_response_code(500);
    exit('Data produk gagal dimuat.');
}

/* Token keamanan formulir */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* Nilai awal formulir */
$name = $product['name'];
$categoryId = (string) $product['category_id'];
$price = (string) $product['price'];
$description = $product['description'] ?? '';
$isAvailable = (int) $product['is_available'];

/* Proses update */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $postedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($postedToken) ||
        !hash_equals($_SESSION['csrf_token'], $postedToken)
    ) {
        $errors[] = 'Permintaan tidak valid. Silakan muat ulang halaman.';
    }

    $name = trim($_POST['name'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';
    $price = trim($_POST['price'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $isAvailable = isset($_POST['is_available']) ? 1 : 0;

    if ($name === '' || mb_strlen($name) > 150) {
        $errors[] = 'Nama produk wajib diisi dan maksimal 150 karakter.';
    }

    if (
        $categoryId === '' ||
        filter_var($categoryId, FILTER_VALIDATE_INT) === false
    ) {
        $errors[] = 'Silakan pilih kategori yang valid.';
    }

    if (
        $price === '' ||
        !ctype_digit($price) ||
        (int) $price <= 0
    ) {
        $errors[] = 'Harga harus berupa angka lebih dari 0.';
    }

    /* Pastikan kategori tersedia */
    if (
        $categoryId !== '' &&
        filter_var($categoryId, FILTER_VALIDATE_INT) !== false
    ) {
        $checkCategory = $pdo->prepare(
            "SELECT COUNT(*) FROM categories WHERE id = ?"
        );
        $checkCategory->execute([(int) $categoryId]);

        if ((int) $checkCategory->fetchColumn() === 0) {
            $errors[] = 'Kategori yang dipilih tidak ditemukan.';
        }
    }

    /* Pertahankan gambar lama jika tidak ada unggahan baru */
    $imageName = $product['image'];
    $uploadedPath = null;

    if (
        isset($_FILES['image']) &&
        $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Gambar gagal diunggah.';
        } elseif ($_FILES['image']['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Ukuran gambar maksimal 3 MB.';
        } else {
            $allowedMime = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp'
            ];

            $fileInfo = new finfo(FILEINFO_MIME_TYPE);
            $mimeType = $fileInfo->file($_FILES['image']['tmp_name']);

            if (!isset($allowedMime[$mimeType])) {
                $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
            } else {
                $uploadDirectory = __DIR__ . '/uploads/menu/';

                if (!is_dir($uploadDirectory)) {
                    if (!mkdir($uploadDirectory, 0755, true)) {
                        $errors[] = 'Folder penyimpanan gambar gagal dibuat.';
                    }
                }

                if (empty($errors)) {
                    $newImageName = bin2hex(random_bytes(16))
                        . '.' . $allowedMime[$mimeType];

                    $uploadedPath = $uploadDirectory . $newImageName;

                    if (move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $uploadedPath
                    )) {
                        $imageName = $newImageName;
                    } else {
                        $errors[] = 'Gambar tidak dapat disimpan.';
                        $uploadedPath = null;
                    }
                }
            }
        }
    }

    /* Simpan perubahan */
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE products
                SET
                    category_id = :category_id,
                    name = :name,
                    price = :price,
                    description = :description,
                    image = :image,
                    is_available = :is_available
                WHERE id = :id
            ");

            $stmt->execute([
                ':category_id' => (int) $categoryId,
                ':name' => $name,
                ':price' => (int) $price,
                ':description' => $description !== '' ? $description : null,
                ':image' => $imageName,
                ':is_available' => $isAvailable,
                ':id' => $productId
            ]);

            /* Hapus gambar unggahan lama hanya jika berasal dari uploads/menu */
            if (
                $uploadedPath &&
                $product['image'] &&
                basename($product['image']) === $product['image']
            ) {
                $oldImagePath = __DIR__ . '/uploads/menu/' . $product['image'];

                if (is_file($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }

            header('Location: menu.php?updated=1');
            exit;

        } catch (PDOException $e) {
            if ($uploadedPath && is_file($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log('Edit menu update error: ' . $e->getMessage());
            $errors[] = 'Perubahan produk gagal disimpan.';
        }
    }
}

function editMenuEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Menu - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/add_menu.css?v=1">
</head>
<body>

<div class="dashboard-container">

    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>MORROW</h2>
            <span>COFFEE ADMIN</span>
        </div>

        <nav class="sidebar-menu">
            <a href="index.php">▦ &nbsp; Dashboard</a>
            <a href="orders.php">▤ &nbsp; Pesanan</a>
            <a href="menu.php" class="active">☕ &nbsp; Menu</a>
            <a href="#">▧ &nbsp; Kategori</a>
            <a href="#">□ &nbsp; Meja</a>
            <a href="#">▥ &nbsp; Laporan</a>
            <a href="#">♙ &nbsp; Pengguna</a>
            <a href="#">⚙ &nbsp; Pengaturan</a>
            <a href="logout.php">↪ Keluar</a>
        </nav>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h3>Manajemen Menu</h3>
                <p>Kelola produk MORROW COFFEE</p>
            </div>

            <div class="topbar-user">
                Administrator
                <strong><?= editMenuEscape($adminName) ?></strong>
            </div>
        </header>

        <section class="add-menu-page">

            <div class="add-menu-heading">
                <div>
                    <h2>Edit Menu</h2>
                    <p>Perbarui informasi produk MORROW COFFEE.</p>
                </div>

                <a href="menu.php" class="btn-back-menu">Kembali</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="add-menu-alert">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= editMenuEscape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                action="edit_menu.php?id=<?= (int) $productId ?>"
                method="POST"
                enctype="multipart/form-data"
                class="add-menu-form"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= editMenuEscape($_SESSION['csrf_token']) ?>"
                >

                <div class="form-group">
                    <label for="name">Nama Produk <span>*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        value="<?= editMenuEscape($name) ?>"
                        required
                    >
                </div>

                <div class="form-row">

                    <div class="form-group">
                        <label for="category_id">Kategori <span>*</span></label>
                        <select id="category_id" name="category_id" required>
                            <option value="">Pilih kategori</option>

                            <?php foreach ($categories as $category): ?>
                                <option
                                    value="<?= (int) $category['id'] ?>"
                                    <?= (string) $categoryId === (string) $category['id'] ? 'selected' : '' ?>
                                >
                                    <?= editMenuEscape($category['name']) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="price">Harga (Rupiah) <span>*</span></label>
                        <input
                            type="number"
                            id="price"
                            name="price"
                            min="1"
                            step="1"
                            value="<?= editMenuEscape($price) ?>"
                            required
                        >
                    </div>

                </div>

                <div class="form-group">
                    <label for="description">Deskripsi Produk</label>
                    <textarea
                        id="description"
                        name="description"
                        rows="4"
                    ><?= editMenuEscape($description) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Ganti Gambar Produk (Opsional)</label>
                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >
                    <small>
                        Kosongkan jika tidak ingin mengganti gambar.
                        Format JPG, PNG, atau WEBP. Maksimal 3 MB.
                    </small>
                </div>

                <div class="form-availability">
                    <input
                        type="checkbox"
                        id="is_available"
                        name="is_available"
                        value="1"
                        <?= $isAvailable === 1 ? 'checked' : '' ?>
                    >
                    <label for="is_available">Produk tersedia dan dapat dijual</label>
                </div>

                <div class="form-actions">
                    <a href="menu.php" class="btn-cancel-menu">Batal</a>
                    <button type="submit" class="btn-save-menu">
                        Simpan Perubahan
                    </button>
                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
