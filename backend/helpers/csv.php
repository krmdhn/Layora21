<?php
// backend/helpers/csv.php
// Layora21 Logistics System — CSV Export Helper
// Requirements: 7.5

/**
 * Generate and output a CSV file for download.
 *
 * Writes UTF-8 BOM before content to ensure proper encoding in Excel.
 * Sets appropriate headers for browser file download.
 *
 * @param array $headers Column header names (first row of CSV)
 * @param array $rows    Array of associative or indexed arrays representing data rows
 */
function generateCsv(array $headers, array $rows): void {
    $filename = 'laporan-logistik-' . date('Y-m-d') . '.csv';

    // Set download headers
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    // Open stdout as file handle
    $output = fopen('php://output', 'wb');

    // Write UTF-8 BOM for Excel compatibility
    fwrite($output, "\xEF\xBB\xBF");

    // Write header row
    fputcsv($output, $headers);

    // Write data rows
    foreach ($rows as $row) {
        if (is_array($row)) {
            fputcsv($output, array_values($row));
        }
    }

    fclose($output);
    exit;
}
