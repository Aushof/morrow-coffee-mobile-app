
document.addEventListener('DOMContentLoaded', function () {

    // ======================================
    // 1. VALIDASI FILTER TANGGAL
    // ======================================

    const filterForm = document.querySelector(
        '.reports-filter-form'
    );

    if (filterForm) {

        filterForm.addEventListener('submit', function (event) {

            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');

            if (
                startDate.value &&
                endDate.value &&
                startDate.value > endDate.value
            ) {
                event.preventDefault();

                alert(
                    'Tanggal mulai tidak boleh melebihi tanggal akhir.'
                );

                return;
            }

        });

    }

    // ======================================
    // 2. EKSPOR RIWAYAT TRANSAKSI KE CSV
    // ======================================

    const exportButton = document.getElementById(
        'reportExportBtn'
    );

    if (exportButton) {

        exportButton.addEventListener('click', function () {

            const table = document.querySelector(
                '.reports-table'
            );

            if (!table) {
                alert('Tabel transaksi tidak ditemukan.');
                return;
            }

            const headers = Array.from(
                table.querySelectorAll('thead th')
            ).map(function (th) {
                return th.innerText.trim();
            });

            const rows = Array.from(
                table.querySelectorAll('tbody tr')
            );

            const dataRows = rows.filter(function (row) {
                return row.querySelectorAll('td').length === headers.length;
            });

            if (dataRows.length === 0) {
                alert('Tidak ada transaksi untuk diekspor.');
                return;
            }

            // Mencegah formula injection di Excel
            function escapeCSV(value) {

                let text = String(value ?? '').trim();

                if (/^[\s]*[=+\-@]/.test(text)) {
                    text = "'" + text;
                }

                return '"' + text.replace(/"/g, '""') + '"';
            }

            const csvRows = [];

// Instruksi delimiter untuk Microsoft Excel
csvRows.push('sep=;');

csvRows.push(
    headers.map(escapeCSV).join(';')
);

            dataRows.forEach(function (row) {

                const cells = Array.from(
                    row.querySelectorAll('td')
                );

                const values = cells.map(function (cell) {

                    const status = cell.querySelector(
                        '.order-status'
                    );

                    return status
                        ? status.innerText.trim()
                        : cell.innerText.trim();
                });

                csvRows.push(
    values.map(escapeCSV).join(';')
);
            });

            // BOM agar karakter Indonesia terbaca Excel
            const csvContent =
                '\uFEFF' + csvRows.join('\r\n');

            const blob = new Blob(
                [csvContent],
                {
                    type: 'text/csv;charset=utf-8;'
                }
            );

            const url = URL.createObjectURL(blob);

            const startDate = document.getElementById(
                'start_date'
            ).value;

            const endDate = document.getElementById(
                'end_date'
            ).value;

            const link = document.createElement('a');

            link.href = url;

            link.download =
                'Laporan_MORROW_COFFEE_' +
                startDate + '_sampai_' + endDate +
                '.csv';

            document.body.appendChild(link);

            link.click();

            link.remove();

            URL.revokeObjectURL(url);

        });

    }

});
