
<?php

// ==========================================
// REPORT DATA - MORROW COFFEE ADMIN
// ==========================================

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/database.php';

// ==========================================
// 1. FILTER TANGGAL
// ==========================================

function reportValidDate($date)
{
    if (!is_string($date)) {
        return false;
    }

    $parsed = DateTime::createFromFormat('!Y-m-d', $date);

    return $parsed && $parsed->format('Y-m-d') === $date;
}

$today = date('Y-m-d');

$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? $today;

if (!reportValidDate($startDate)) {
    $startDate = date('Y-m-01');
}

if (!reportValidDate($endDate)) {
    $endDate = $today;
}

if ($startDate > $endDate) {
    $startDate = $endDate;
}

$startDateTime = $startDate . ' 00:00:00';

$endExclusive = (new DateTime($endDate))
    ->modify('+1 day')
    ->format('Y-m-d') . ' 00:00:00';

$reportParams = [
    ':start_date' => $startDateTime,
    ':end_date' => $endExclusive
];

// ==========================================
// 2. RINGKASAN TRANSAKSI
// Hanya pesanan completed
// ==========================================

$summarySql = "
    SELECT
        COUNT(*) AS total_transactions,
        COALESCE(SUM(total_amount), 0) AS total_revenue,
        COALESCE(AVG(total_amount), 0) AS average_transaction
    FROM orders
    WHERE status = 'completed'
      AND created_at >= :start_date
      AND created_at < :end_date
";

$summaryStmt = $pdo->prepare($summarySql);
$summaryStmt->execute($reportParams);

$reportSummary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

// Konversi angka

$reportSummary['total_transactions'] =
    (int) $reportSummary['total_transactions'];

$reportSummary['total_revenue'] =
    (float) $reportSummary['total_revenue'];

$reportSummary['average_transaction'] =
    (float) $reportSummary['average_transaction'];

// ==========================================
// 3. GRAFIK PENDAPATAN HARIAN
// ==========================================

$dailySql = "
    SELECT
        DATE(created_at) AS report_date,
        SUM(total_amount) AS daily_revenue,
        COUNT(*) AS total_transactions
    FROM orders
    WHERE status = 'completed'
      AND created_at >= :start_date
      AND created_at < :end_date
    GROUP BY DATE(created_at)
    ORDER BY report_date ASC
";

$dailyStmt = $pdo->prepare($dailySql);
$dailyStmt->execute($reportParams);

$dailyRevenue = $dailyStmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 4. PRODUK TERLARIS
// ==========================================

$productSql = "
    SELECT
        oi.product_name,
        SUM(oi.quantity) AS total_sold,
        SUM(oi.subtotal) AS total_revenue
    FROM order_items oi
    INNER JOIN orders o
        ON oi.order_id = o.id
    WHERE o.status = 'completed'
      AND o.created_at >= :start_date
      AND o.created_at < :end_date
    GROUP BY oi.product_name
    ORDER BY total_sold DESC, total_revenue DESC
    LIMIT 5
";

$productStmt = $pdo->prepare($productSql);
$productStmt->execute($reportParams);

$topProducts = $productStmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// 5. RIWAYAT TRANSAKSI
// ==========================================

$transactionSql = "
    SELECT
        o.id,
        o.order_number,
        o.status,
        o.total_amount,
        o.payment_method,
        o.created_at,
        ct.table_name,
        COALESCE(items.menu_list, '-') AS menu_list
    FROM orders o

    LEFT JOIN coffee_tables ct
        ON o.table_id = ct.id

    LEFT JOIN (
        SELECT
            order_id,
            GROUP_CONCAT(
                CONCAT(product_name, ' (', quantity, 'x)')
                ORDER BY product_name
                SEPARATOR ', '
            ) AS menu_list
        FROM order_items
        GROUP BY order_id
    ) items
        ON items.order_id = o.id

    WHERE o.created_at >= :start_date
      AND o.created_at < :end_date

    ORDER BY o.created_at DESC
";

$transactionStmt = $pdo->prepare($transactionSql);
$transactionStmt->execute($reportParams);

$reportTransactions = $transactionStmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// 5. FORMAT RUPIAH
// ==========================================

function reportRupiah($amount)
{
    return 'Rp ' . number_format(
        (float) $amount,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 6. ESCAPE HTML
// ==========================================

function reportEscape($value)
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}
