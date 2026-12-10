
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

$name = '';
$categoryId = '';
$price = '';
$description = '';

/* Ambil kategori dari database */
try {
    $stmt = $pdo->query("SELECT id, name FROM categories ORDER BY id ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Add menu category error: ' . $e->getMessage());
    $categories = [];
    $errors[] = 'Kategori gagal dimuat dari database.';
}

/* Proses penyimpanan produk */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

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

    /* Pastikan kategori benar-benar tersedia */
    if ($categoryId !== '' && filter_var($categoryId, FILTER_VALIDATE_INT) !== false) {
        $checkCategory = $pdo->prepare(
            "SELECT COUNT(*) FROM categories WHERE id = ?"
        );
        $checkCategory->execute([(int) $categoryId]);

        if ((int) $checkCategory->fetchColumn() === 0) {
            $errors[] = 'Kategori yang dipilih tidak ditemukan.';
        }
    }

    /* Validasi gambar jika admin memilih file */
    $imageName = null;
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
                    $imageName = bin2hex(random_bytes(16))
                        . '.' . $allowedMime[$mimeType];

                    $uploadedPath = $uploadDirectory . $imageName;

                    if (!move_uploaded_file(
                        $_FILES['image']['tmp_name'],
                        $uploadedPath
                    )) {
                        $errors[] = 'Gambar tidak dapat disimpan.';
                        $uploadedPath = null;
                        $imageName = null;
                    }
                }
            }
        }
    }

    /* Simpan ke database */
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO products
                    (category_id, name, price, description, image, is_available)
                VALUES
                    (:category_id, :name, :price, :description, :image, :is_available)
            ");

            $stmt->execute([
                ':category_id' => (int) $categoryId,
                ':name' => $name,
                ':price' => (int) $price,
                ':description' => $description !== '' ? $description : null,
                ':image' => $imageName,
                ':is_available' => $isAvailable
            ]);

            header('Location: menu.php?added=1');
            exit;

        } catch (PDOException $e) {
            if ($uploadedPath && file_exists($uploadedPath)) {
                unlink($uploadedPath);
            }

            error_log('Add menu insert error: ' . $e->getMessage());
            $errors[] = 'Produk gagal disimpan. Silakan periksa kembali data.';
        }
    }
}

function addMenuEscape($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Menu - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/add_menu.css?v=1">
</head>
<body>

<div class="dashboard-container">

    <!-- SIDEBAR -->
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

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <h3>Manajemen Menu</h3>
                <p>Kelola produk MORROW COFFEE</p>
            </div>

            <div class="topbar-user">
                Administrator
                <strong><?= addMenuEscape($adminName) ?></strong>
            </div>
        </header>

        <section class="add-menu-page">

            <div class="add-menu-heading">
                <div>
                    <h2>Tambah Menu</h2>
                    <p>Tambahkan produk baru ke daftar menu MORROW COFFEE.</p>
                </div>

                <a href="menu.php" class="btn-back-menu">Kembali</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="add-menu-alert">
                    <strong>Periksa kembali data berikut:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= addMenuEscape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form
                action="add_menu.php"
                method="POST"
                enctype="multipart/form-data"
                class="add-menu-form"
            >

                <div class="form-group">
                    <label for="name">Nama Produk <span>*</span></label>
                    <input
                        type="text"
                        id="name"
                        name="name"
                        maxlength="150"
                        value="<?= addMenuEscape($name) ?>"
                        placeholder="Contoh: Caramel Latte"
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
                                    <?= addMenuEscape($category['name']) ?>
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
                            value="<?= addMenuEscape($price) ?>"
                            placeholder="Contoh: 25000"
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
                        placeholder="Tuliskan deskripsi produk..."
                    ><?= addMenuEscape($description) ?></textarea>
                </div>

                <div class="form-group">
                    <label for="image">Gambar Produk</label>
                    <input
                        type="file"
                        id="image"
                        name="image"
                        accept=".jpg,.jpeg,.png,.webp"
                    >
                    <small>Format JPG, PNG, atau WEBP. Maksimal 3 MB. Boleh dikosongkan.</small>
                </div>

                <div class="form-availability">
                    <input
                        type="checkbox"
                        id="is_available"
                        name="is_available"
                        value="1"
                        checked
                    >
                    <label for="is_available">Produk tersedia dan dapat dijual</label>
                </div>

                <div class="form-actions">
                    <a href="menu.php" class="btn-cancel-menu">Batal</a>
                    <button type="submit" class="btn-save-menu">
                        Simpan Produk
                    </button>
                </div>

            </form>

        </section>

    </main>

</div>

</body>
</html>
