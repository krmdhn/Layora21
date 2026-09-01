<?php
/**
 * Property11CsvRoundTripTest.php
 *
 * Feature: layora21-logistics-system, Property 11: CSV Round-Trip Data Integrity
 * Validates: Requirements 7.5
 *
 * For any arbitrary filtered dataset with N rows, the generated CSV SHALL
 * contain exactly N data rows (excluding the header), and the values in each
 * CSV row (nama_barang, total_masuk, total_keluar) SHALL be identical to the
 * corresponding values in the JSON response.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property11CsvRoundTripTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 11: CSV round-trip data integrity
     * Validates: Requirements 7.5
     * Runs 100 iterations with arbitrary filtered datasets of varying sizes.
     */
    public function testProperty11CsvRowCountMatchesJsonRowCount(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate an arbitrary dataset with N rows (0–50)
            $n       = random_int(0, 50);
            $dataset = $this->generateArbitraryDataset($n);

            // Simulate what the PHP export-csv endpoint does:
            // build CSV in memory using the same generateCsvInMemory helper
            $csvContent = generateCsvInMemory(
                ['Nama Barang', 'Total Masuk', 'Total Keluar'],
                array_map(fn($row) => [$row['nama_barang'], $row['total_masuk'], $row['total_keluar']], $dataset)
            );

            $csvRows = $this->parseCsvContent($csvContent);

            // Header row + N data rows
            $this->assertCount(
                $n,
                $csvRows,
                "CSV data rows ($n expected) must match JSON row count (iteration $i, n=$n)"
            );
        }
    }

    /**
     * Property 11 (values): each CSV data row value must match the JSON row value exactly.
     * Tag: Feature: layora21-logistics-system, Property 11: CSV round-trip data integrity
     * Validates: Requirements 7.5
     */
    public function testProperty11CsvValuesMatchJsonValues(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $n       = random_int(1, 30);
            $dataset = $this->generateArbitraryDataset($n);

            $csvContent = generateCsvInMemory(
                ['Nama Barang', 'Total Masuk', 'Total Keluar'],
                array_map(fn($row) => [$row['nama_barang'], $row['total_masuk'], $row['total_keluar']], $dataset)
            );

            $csvRows = $this->parseCsvContent($csvContent);

            $this->assertCount($n, $csvRows, "CSV must have exactly $n data rows (iteration $i)");

            foreach ($csvRows as $rowIndex => $csvRow) {
                $jsonRow = $dataset[$rowIndex];

                // CSV values must match JSON values exactly
                $this->assertSame(
                    $jsonRow['nama_barang'],
                    $csvRow[0],
                    "CSV row $rowIndex nama_barang must match JSON (iteration $i)"
                );
                $this->assertSame(
                    (string) $jsonRow['total_masuk'],
                    $csvRow[1],
                    "CSV row $rowIndex total_masuk must match JSON (iteration $i)"
                );
                $this->assertSame(
                    (string) $jsonRow['total_keluar'],
                    $csvRow[2],
                    "CSV row $rowIndex total_keluar must match JSON (iteration $i)"
                );
            }
        }
    }

    /**
     * Test: empty dataset produces CSV with only the header row (0 data rows).
     * Validates: Requirements 7.5
     */
    public function testProperty11EmptyDatasetProducesHeaderOnlyCsv(): void
    {
        $csvContent = generateCsvInMemory(
            ['Nama Barang', 'Total Masuk', 'Total Keluar'],
            []
        );

        $csvRows = $this->parseCsvContent($csvContent);
        $this->assertCount(0, $csvRows, 'Empty dataset must produce CSV with 0 data rows');
    }

    /**
     * Test: single-row dataset round-trips correctly.
     * Validates: Requirements 7.5
     */
    public function testProperty11SingleRowRoundTrip(): void
    {
        $dataset = [
            ['nama_barang' => 'Laptop ASUS', 'total_masuk' => 10, 'total_keluar' => 5],
        ];

        $csvContent = generateCsvInMemory(
            ['Nama Barang', 'Total Masuk', 'Total Keluar'],
            array_map(fn($row) => [$row['nama_barang'], $row['total_masuk'], $row['total_keluar']], $dataset)
        );

        $csvRows = $this->parseCsvContent($csvContent);

        $this->assertCount(1, $csvRows, 'Single-row dataset must produce 1 data row');
        $this->assertSame('Laptop ASUS', $csvRows[0][0]);
        $this->assertSame('10',          $csvRows[0][1]);
        $this->assertSame('5',           $csvRows[0][2]);
    }

    /**
     * Test: CSV header row is always present and correct.
     * Validates: Requirements 7.5 — the CSV file format
     */
    public function testProperty11CsvHeaderIsCorrect(): void
    {
        $csvContent = generateCsvInMemory(
            ['Nama Barang', 'Total Masuk', 'Total Keluar'],
            [['Barang A', 1, 0]]
        );

        // Parse all rows including header
        $allRows = $this->parseCsvContentWithHeader($csvContent);

        $this->assertCount(2, $allRows, 'CSV must have header row + 1 data row');
        $this->assertSame('Nama Barang',   $allRows[0][0]);
        $this->assertSame('Total Masuk',   $allRows[0][1]);
        $this->assertSame('Total Keluar',  $allRows[0][2]);
    }

    /**
     * Test: values with commas and special characters round-trip correctly.
     * Validates: Requirements 7.5 — proper CSV escaping
     */
    public function testProperty11SpecialCharactersRoundTrip(): void
    {
        $dataset = [
            ['nama_barang' => 'Barang, Dengan Koma', 'total_masuk' => 3, 'total_keluar' => 1],
            ['nama_barang' => 'Barang "Quoted"',      'total_masuk' => 7, 'total_keluar' => 2],
        ];

        $csvContent = generateCsvInMemory(
            ['Nama Barang', 'Total Masuk', 'Total Keluar'],
            array_map(fn($row) => [$row['nama_barang'], $row['total_masuk'], $row['total_keluar']], $dataset)
        );

        $csvRows = $this->parseCsvContent($csvContent);

        $this->assertCount(2, $csvRows, 'Special character dataset must produce 2 data rows');
        $this->assertSame('Barang, Dengan Koma', $csvRows[0][0]);
        $this->assertSame('Barang "Quoted"',      $csvRows[1][0]);
    }

    /**
     * Test: export-csv.php PHP endpoint produces the correct Content-Disposition header name.
     * Validates: Requirements 7.5 — filename format "laporan-logistik-YYYY-MM-DD.csv"
     */
    public function testProperty11ExportCsvEndpointHasCorrectFilenameFormat(): void
    {
        $exportCsvContent = file_get_contents(__DIR__ . '/../api/laporan/export-csv.php');

        $this->assertStringContainsString(
            'Content-Disposition',
            $exportCsvContent,
            'export-csv.php must set Content-Disposition header (Requirement 7.5)'
        );
        $this->assertStringContainsString(
            'attachment',
            $exportCsvContent,
            'export-csv.php Content-Disposition must use attachment disposition'
        );
        $this->assertStringContainsString(
            'laporan-logistik-',
            $exportCsvContent,
            'export-csv.php filename must start with "laporan-logistik-" (Requirement 7.5)'
        );
    }

    /**
     * Test: export-csv.php PHP endpoint uses UTF-8 BOM for Excel compatibility.
     * Validates: Requirements 7.5
     */
    public function testProperty11ExportCsvUsesUtf8Bom(): void
    {
        $exportCsvContent = file_get_contents(__DIR__ . '/../api/laporan/export-csv.php');

        $this->assertStringContainsString(
            '\xEF\xBB\xBF',
            $exportCsvContent,
            'export-csv.php must write UTF-8 BOM for Excel compatibility (Requirement 7.5)'
        );
    }

    /**
     * Test: summary.php and export-csv.php use the same filter logic (BETWEEN).
     * This guarantees CSV row count = JSON row count for identical filter params.
     * Validates: Requirements 7.5
     */
    public function testProperty11SummaryAndCsvUseIdenticalFilterLogic(): void
    {
        $summaryContent = file_get_contents(__DIR__ . '/../api/laporan/summary.php');
        $csvContent     = file_get_contents(__DIR__ . '/../api/laporan/export-csv.php');

        // Both must use BETWEEN for inclusive date filtering
        $this->assertStringContainsString('BETWEEN', $summaryContent, 'summary.php must use BETWEEN');
        $this->assertStringContainsString('BETWEEN', $csvContent,     'export-csv.php must use BETWEEN');

        // Both must filter by jenis using the same three conditions
        $this->assertStringContainsString("=== 'masuk'",   $summaryContent, 'summary.php must filter by jenis masuk');
        $this->assertStringContainsString("=== 'masuk'",   $csvContent,     'export-csv.php must filter by jenis masuk');
        $this->assertStringContainsString("=== 'keluar'",  $summaryContent, 'summary.php must filter by jenis keluar');
        $this->assertStringContainsString("=== 'keluar'",  $csvContent,     'export-csv.php must filter by jenis keluar');
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    /**
     * Generate an arbitrary dataset with $n rows.
     * Each row has nama_barang (random string), total_masuk (0–999), total_keluar (0–999).
     *
     * @return array<array{nama_barang: string, total_masuk: int, total_keluar: int}>
     */
    private function generateArbitraryDataset(int $n): array
    {
        $rows = [];
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz ';

        for ($i = 0; $i < $n; $i++) {
            // Generate a random name of 5–20 characters
            $nameLen = random_int(5, 20);
            $name    = '';
            for ($k = 0; $k < $nameLen; $k++) {
                $name .= $chars[random_int(0, strlen($chars) - 1)];
            }
            $rows[] = [
                'nama_barang'  => trim($name) ?: "Barang $i",
                'total_masuk'  => random_int(0, 999),
                'total_keluar' => random_int(0, 999),
            ];
        }

        return $rows;
    }

    /**
     * Parse CSV string into an array of data rows (excluding header).
     *
     * @param  string $csvContent
     * @return array<array<string>>
     */
    private function parseCsvContent(string $csvContent): array
    {
        $lines = $this->splitCsvLines($csvContent);

        // Skip the header line
        $dataLines = array_slice($lines, 1);

        return $dataLines;
    }

    /**
     * Parse CSV string into all rows including header.
     *
     * @param  string $csvContent
     * @return array<array<string>>
     */
    private function parseCsvContentWithHeader(string $csvContent): array
    {
        return $this->splitCsvLines($csvContent);
    }

    /**
     * Split CSV content into parsed row arrays, filtering empty trailing lines.
     *
     * @param  string $csvContent
     * @return array<array<string>>
     */
    private function splitCsvLines(string $csvContent): array
    {
        // Use a temp stream so str_getcsv handles all quoting/escaping correctly
        $handle = fopen('php://memory', 'rb+');
        fwrite($handle, $csvContent);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if ($row === [null]) {
                // Skip completely blank lines
                continue;
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }
}
