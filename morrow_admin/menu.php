
<?php
session_start();

// =========================================
// AUTENTIKASI ADMIN
// =========================================

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

require_once __DIR__ . '/config/database.php';

date_default_timezone_set('Asia/Jakarta');

$adminName = $_SESSION['admin_name'] ?? 'Administrator';


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// =========================================
// INISIALISASI DATA
// =========================================

$products = [];
$categories = [];

$totalProducts = 0;
$availableProducts = 0;
$unavailableProducts = 0;
$totalCategories = 0;

$pageError = '';

// =========================================
// MENGAMBIL DATA MENU DARI DATABASE
// =========================================

try {

    // Mengambil seluruh produk beserta kategorinya
    $stmt = $pdo->query("
        SELECT
            p.id,
            p.category_id,
            p.name,
            p.price,
            p.description,
            p.image,
            p.is_available,
            c.name AS category_name
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.id
        ORDER BY c.id ASC, p.name ASC
    ");

    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);


    // Mengambil seluruh kategori
    $categoryStmt = $pdo->query("
        SELECT
            id,
            name
        FROM categories
        ORDER BY id ASC
    ");

    $categories = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);


    // Menghitung total produk
    $totalProducts = (int) $pdo->query("
        SELECT COUNT(*)
        FROM products
    ")->fetchColumn();


    // Menghitung produk tersedia
    $availableProducts = (int) $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE is_available = 1
    ")->fetchColumn();


    // Menghitung produk tidak tersedia
    $unavailableProducts = (int) $pdo->query("
        SELECT COUNT(*)
        FROM products
        WHERE is_available = 0
    ")->fetchColumn();


    // Menghitung total kategori
    $totalCategories = count($categories);


} catch (PDOException $e) {

    error_log('Menu page error: ' . $e->getMessage());

    $pageError = 'Data menu gagal dimuat. Silakan coba kembali.';

}


// =========================================
// HELPER FORMAT DATA
// =========================================

function menuEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}


function menuRupiah($amount)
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Menu - MORROW COFFEE</title>

    <link rel="stylesheet" href="assets/css/dashboard.css?v=3">
    <link rel="stylesheet" href="assets/css/menu.css?v=1">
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

            <a href="orders.php">
                <span class="menu-icon">▤</span>
                <span>Pesanan</span>
            </a>

            <a href="menu.php" class="active">
                <span class="menu-icon">▤</span>
                <span>Menu</span>
            </a>

           <a href="meja.php">
    <span class="menu-icon">▣</span>
    Meja
</a>

           <a href="laporan.php">
                <span class="menu-icon">▥</span>
                Laporan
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
                <h3>Manajemen Menu</h3>
                <p>Kelola produk MORROW COFFEE</p>
            </div>

            <div class="admin-profile">
                <span>Administrator</span>
                <strong><?= menuEscape($adminName) ?></strong>
            </div>

        </header>


        <!-- CONTENT -->
        <section class="menu-page">

            <!-- HEADING -->
            <div class="menu-heading">

                <div>
                    <h2>Daftar Menu</h2>
                    <p>
                        Kelola seluruh produk dan ketersediaan
                        menu MORROW COFFEE.
                    </p>
                </div>

                <a href="add_menu.php" class="btn-add-menu">
                    + Tambah Menu
                </a>

            </div>


            <!-- SUMMARY -->
            <div class="menu-summary">

                <div class="menu-summary-card">
                    <div class="menu-summary-icon">☕</div>
                    <div>
                        <span>Total Produk</span>
                        <strong><?= $totalProducts ?></strong>
                    </div>
                </div>

                <div class="menu-summary-card">
                    <div class="menu-summary-icon">▤</div>
                    <div>
                        <span>Total Kategori</span>
                        <strong><?= $totalCategories ?></strong>
                    </div>
                </div>

                <div class="menu-summary-card">
                    <div class="menu-summary-icon">✓</div>
                    <div>
                        <span>Produk Tersedia</span>
                        <strong><?= $availableProducts ?></strong>
                    </div>
                </div>

                <div class="menu-summary-card">
                    <div class="menu-summary-icon">○</div>
                    <div>
                        <span>Produk Tidak Tersedia</span>
                        <strong><?= $unavailableProducts ?></strong>
                    </div>
                </div>

            </div>


            <!-- MENU PANEL -->
            <div class="menu-panel">

                <div class="menu-toolbar">

                    <div>
                        <h3>Semua Produk</h3>
                        <p>
                            Ditemukan <?= count($products) ?> produk
                        </p>
                    </div>

                    <div class="menu-filter">

                        <input
                            type="text"
                            id="menuSearch"
                            placeholder="Cari nama produk..."
                        >

                        <select id="categoryFilter">

                            <option value="">Semua Kategori</option>

                            <?php foreach ($categories as $category): ?>

                                <option value="<?= menuEscape($category['name']) ?>">
                                    <?= menuEscape($category['name']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>


                <!-- ERROR MESSAGE -->
                <?php if ($pageError !== ''): ?>

                    <div class="menu-error">
                        <?= menuEscape($pageError) ?>
                    </div>

                <?php endif; ?>


                <!-- PRODUCT TABLE -->
                <div class="menu-table-wrapper">

                    <table class="menu-table">

                        <thead>
                            <tr>
                                <th>No.</th>
                                <th>Produk</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Ketersediaan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>

                        <tbody id="menuTableBody">

                            <?php if (!empty($products)): ?>

                                <?php foreach ($products as $index => $product): ?>

                                    <tr
                                        data-name="<?= menuEscape(strtolower($product['name'])) ?>"
                                        data-category="<?= menuEscape($product['category_name']) ?>"
                                    >

                                        <td><?= $index + 1 ?></td>

                                        <td>
                                            <div class="menu-product-info">

                                            
   

<div class="menu-product-image">
    <?php
        $imageName = basename($product['image'] ?? '');
        $imagePath = '';

        if ($imageName !== '') {
            $uploadedFile = __DIR__ . '/uploads/menu/' . $imageName;

            if (is_file($uploadedFile)) {
                // Gambar yang diunggah melalui Admin
                $imagePath = 'uploads/menu/' . rawurlencode($imageName);
            } else {
                // Gambar bawaan dari aplikasi Flutter
                $imagePath = '../belajar_flutter/aplikasi_mobile/assets/images/'
                    . rawurlencode($imageName);
            }
        }
    ?>

    <?php if ($imagePath !== ''): ?>
        <img
            src="<?= menuEscape($imagePath) ?>"
            alt="<?= menuEscape($product['name']) ?>"
            onerror="this.style.display='none'; this.parentElement.textContent='☕';"
        >
    <?php else: ?>
        ☕
    <?php endif; ?>
</div>


                                                <div>
                                                    <strong>
                                                        <?= menuEscape($product['name']) ?>
                                                    </strong>
                                                </div>

                                            </div>
                                        </td>

                                        <td>
                                            <?= menuEscape($product['category_name']) ?>
                                        </td>

                                        <td>
                                            <strong>
                                                <?= menuRupiah($product['price']) ?>
                                            </strong>
                                        </td>

                                        <td>

                                            <?php if ((int) $product['is_available'] === 1): ?>

                                                <span class="menu-status available">
                                                    Tersedia
                                                </span>

                                            <?php else: ?>

                                                <span class="menu-status unavailable">
                                                    Tidak Tersedia
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                        
<td>
    <div class="menu-action-buttons">

        <a
            href="edit_menu.php?id=<?= (int) $product['id'] ?>"
            class="btn-menu-edit"
        >
            Edit
        </a>

        <form
            action="delete_menu.php"
            method="POST"
            onsubmit="return confirm('Apakah kamu yakin ingin menghapus produk ini secara permanen?');"
        >
            <input
                type="hidden"
                name="product_id"
                value="<?= (int) $product['id'] ?>"
            >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
            >

            <button type="submit" class="btn-menu-delete">
                Hapus
            </button>
        </form>

    </div>
</td>


                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="6" class="menu-empty">
                                        Belum ada produk.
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


<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('menuSearch');
    const categoryFilter = document.getElementById('categoryFilter');
    const tableBody = document.getElementById('menuTableBody');

    if (!searchInput || !categoryFilter || !tableBody) {
        return;
    }

    const productRows = Array.from(
        tableBody.querySelectorAll('tr[data-name]')
    );

    const resultText = document.querySelector('.menu-toolbar p');

    function filterProducts() {
        const keyword = searchInput.value.trim().toLowerCase();
        const selectedCategory = categoryFilter.value.toLowerCase();

        let visibleCount = 0;

        productRows.forEach(function (row) {
            const productName = (row.dataset.name || '').toLowerCase();
            const productCategory = (row.dataset.category || '').toLowerCase();

            const matchesName = productName.includes(keyword);
            const matchesCategory =
                selectedCategory === '' ||
                productCategory === selectedCategory;

            const shouldShow = matchesName && matchesCategory;

            row.style.display = shouldShow ? '' : 'none';

            if (shouldShow) {
                visibleCount++;
            }
        });

        let emptyRow = document.getElementById('menuNoResults');

        if (emptyRow) {
            emptyRow.remove();
        }

        if (visibleCount === 0) {
            emptyRow = document.createElement('tr');
            emptyRow.id = 'menuNoResults';

            const cell = document.createElement('td');
            cell.colSpan = 6;
            cell.className = 'menu-empty';
            cell.textContent = 'Produk tidak ditemukan.';

            emptyRow.appendChild(cell);
            tableBody.appendChild(emptyRow);
        }

        if (resultText) {
            resultText.textContent = 'Ditemukan ' + visibleCount + ' produk';
        }
    }

    searchInput.addEventListener('input', filterProducts);
    categoryFilter.addEventListener('change', filterProducts);
});
</script>
</body>
</html>

