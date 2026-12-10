
<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/report_data.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

// ==========================================
// MEMBUAT FILE EXCEL
// ==========================================

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('Laporan Transaksi');

// ==========================================
// JUDUL LAPORAN
// ==========================================

$sheet->mergeCells('A1:H1');
$sheet->setCellValue('A1', 'MORROW COFFEE');

$sheet->mergeCells('A2:H2');
$sheet->setCellValue('A2', 'LAPORAN PENJUALAN DAN TRANSAKSI');

$sheet->mergeCells('A3:H3');
$sheet->setCellValue(
    'A3',
    'Periode: ' . $startDate . ' sampai ' . $endDate
);

// ==========================================
// RINGKASAN LAPORAN
// ==========================================

$sheet->setCellValue('A5', 'RINGKASAN LAPORAN');

$sheet->setCellValue('A6', 'Total Pendapatan');
$sheet->setCellValue('B6', (float) $reportSummary['total_revenue']);

$sheet->setCellValue('A7', 'Total Transaksi');
$sheet->setCellValue('B7', (int) $reportSummary['total_transactions']);

$sheet->setCellValue('A8', 'Rata-rata Transaksi');
$sheet->setCellValue('B8', (float) $reportSummary['average_transaction']);

// ==========================================
// HEADER TABEL TRANSAKSI
// ==========================================

$headerRow = 10;

$headers = [
    'No.',
    'Nomor Pesanan',
    'Meja',
    'Menu Pesanan',
    'Pembayaran',
    'Total',
    'Tanggal',
    'Status'
];

$sheet->fromArray($headers, null, 'A' . $headerRow);

// ==========================================
// DATA TRANSAKSI
// ==========================================

$row = $headerRow + 1;

foreach ($reportTransactions as $index => $transaction) {

    $status = $transaction['status'];

    $statusLabel = $statusLabels[$status] ?? ucfirst($status);

    $sheet->setCellValue('A' . $row, $index + 1);

    $sheet->setCellValueExplicit(
        'B' . $row,
        (string) $transaction['order_number'],
        DataType::TYPE_STRING
    );

    $sheet->setCellValue(
        'C' . $row,
        $transaction['table_name'] ?? 'Tidak diketahui'
    );

    $sheet->setCellValue(
        'D' . $row,
        $transaction['menu_list']
    );

    $sheet->setCellValue(
        'E' . $row,
        $transaction['payment_method']
    );

    $sheet->setCellValue(
        'F' . $row,
        (float) $transaction['total_amount']
    );

    $sheet->setCellValue(
        'G' . $row,
        date('d/m/Y H:i', strtotime($transaction['created_at']))
    );

    $sheet->setCellValue(
        'H' . $row,
        $statusLabel
    );

    $row++;
}

// ==========================================
// FORMAT JUDUL
// ==========================================

$sheet->getStyle('A1:H1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 18,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '49362B']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getStyle('A2:H2')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 13,
        'color' => ['rgb' => '49362B']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);

$sheet->getStyle('A3:H3')->applyFromArray([
    'font' => [
        'italic' => true,
        'color' => ['rgb' => '666666']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER
    ]
]);

$sheet->getRowDimension(1)->setRowHeight(30);
$sheet->getRowDimension(2)->setRowHeight(24);

// ==========================================
// FORMAT RINGKASAN
// ==========================================

$sheet->getStyle('A5:B5')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '80634D']
    ]
]);

$sheet->getStyle('A6:A8')->getFont()->setBold(true);

$sheet->getStyle('B6')->getNumberFormat()
    ->setFormatCode('"Rp" #,##0');

$sheet->getStyle('B8')->getNumberFormat()
    ->setFormatCode('"Rp" #,##0');

// ==========================================
// FORMAT HEADER TABEL
// ==========================================

$sheet->getStyle('A10:H10')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '49362B']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(10)->setRowHeight(25);

// ==========================================
// FORMAT ISI TABEL
// ==========================================

$lastRow = max($headerRow, $row - 1);

$sheet->getStyle('A10:H' . $lastRow)->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'DDDDDD']
        ]
    ],
    'alignment' => [
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

if ($row > $headerRow + 1) {
    $sheet->getStyle('F11:F' . ($row - 1))
        ->getNumberFormat()
        ->setFormatCode('"Rp" #,##0');

    $sheet->getStyle('A11:A' . ($row - 1))
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->getStyle('G11:H' . ($row - 1))
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->getStyle('A11:H' . ($row - 1))
        ->getFill()
        ->setFillType(Fill::FILL_SOLID);

    for ($i = 11; $i < $row; $i++) {
        if ($i % 2 === 0) {
            $sheet->getStyle('A' . $i . ':H' . $i)
                ->getFill()
                ->getStartColor()
                ->setRGB('F7F4F1');
        }
    }
}


// ==========================================
// LEBAR KOLOM
// ==========================================

$widths = [
    'A' => 8,
    'B' => 25,
    'C' => 15,
    'D' => 42,
    'E' => 23,
    'F' => 18,
    'G' => 21,
    'H' => 23
];

foreach ($widths as $column => $width) {
    $sheet->getColumnDimension($column)->setWidth($width);
}

// ==========================================
// WRAP TEXT DAN TINGGI BARIS
// ==========================================

// Menu pesanan otomatis turun ke baris berikutnya
if ($row > $headerRow + 1) {

    $sheet->getStyle('D11:D' . ($row - 1))
        ->getAlignment()
        ->setWrapText(true)
        ->setVertical(Alignment::VERTICAL_TOP);

    // Pembayaran juga dapat turun baris jika panjang
    $sheet->getStyle('E11:E' . ($row - 1))
        ->getAlignment()
        ->setWrapText(true)
        ->setVertical(Alignment::VERTICAL_TOP);

    // Nomor pesanan dapat membungkus teks jika terlalu panjang
    $sheet->getStyle('B11:B' . ($row - 1))
        ->getAlignment()
        ->setWrapText(true)
        ->setVertical(Alignment::VERTICAL_CENTER);
}


// ==========================================
// FILTER DAN FREEZE HEADER
// ==========================================

$sheet->setAutoFilter('A10:H' . $lastRow);
$sheet->freezePane('A11');

// ==========================================
// DOWNLOAD FILE EXCEL
// ==========================================

$filename = 'Laporan_MORROW_COFFEE_'
    . $startDate . '_sampai_' . $endDate . '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

exit;
