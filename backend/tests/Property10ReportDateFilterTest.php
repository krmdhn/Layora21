<?php
/**
 * Property10ReportDateFilterTest.php
 *
 * Feature: layora21-logistics-system, Property 10: report filter inclusive
 * Validates: Requirements 7.3
 *
 * For any date range [tanggal_mulai, tanggal_selesai] where mulai <= selesai,
 * all transaction records returned by the laporan endpoint SHALL have a tanggal
 * that falls within [tanggal_mulai, tanggal_selesai] inclusive. No transaction
 * outside this range SHALL appear in the response.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property10ReportDateFilterTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 10: report filter inclusive
     * Validates: Requirements 7.3
     * Runs 100 iterations with arbitrary valid date ranges where mulai <= selesai.
     */
    public function testProperty10DateRangeFilterIsInclusive(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate a random valid date range (mulai <= selesai)
            [$tanggalMulai, $tanggalSelesai] = $this->generateValidDateRange();

            // Generate a dataset with random transaction dates spanning wider than the range
            $records = $this->generateRecordsAroundRange($tanggalMulai, $tanggalSelesai);

            // Apply the filter (simulates what backend does)
            $filtered = filterReportByDateRange($records, $tanggalMulai, $tanggalSelesai);

            // Property: ALL returned records must be within [mulai, selesai]
            foreach ($filtered as $record) {
                $this->assertGreaterThanOrEqual(
                    $tanggalMulai,
                    $record['tanggal'],
                    "Returned date {$record['tanggal']} must be >= mulai $tanggalMulai (iteration $i)"
                );
                $this->assertLessThanOrEqual(
                    $tanggalSelesai,
                    $record['tanggal'],
                    "Returned date {$record['tanggal']} must be <= selesai $tanggalSelesai (iteration $i)"
                );
            }

            // Property: records outside the range must NOT appear in filtered results
            $outsideRecords = array_filter($records, function ($r) use ($tanggalMulai, $tanggalSelesai) {
                return $r['tanggal'] < $tanggalMulai || $r['tanggal'] > $tanggalSelesai;
            });
            foreach ($outsideRecords as $outside) {
                $filteredDates = array_column($filtered, 'tanggal');
                // Records outside range should not be in filtered results
                // (there may be duplicate dates, so we check by record id)
                $filteredIds = array_column($filtered, 'id');
                $this->assertNotContains(
                    $outside['id'],
                    $filteredIds,
                    "Record with date {$outside['tanggal']} (outside range) must not appear in filtered results (iteration $i)"
                );
            }
        }
    }

    /**
     * Test that the inclusive boundary dates (mulai AND selesai) are included.
     * Validates: Requirements 7.3 — "secara inklusif (termasuk tanggal_mulai dan tanggal_selesai)"
     */
    public function testProperty10BoundaryDatesAreIncluded(): void
    {
        $tanggalMulai   = '2024-01-15';
        $tanggalSelesai = '2024-01-20';

        $records = [
            ['id' => 1, 'tanggal' => '2024-01-14', 'total_masuk' => 5,  'total_keluar' => 0], // before range
            ['id' => 2, 'tanggal' => '2024-01-15', 'total_masuk' => 10, 'total_keluar' => 0], // exactly mulai
            ['id' => 3, 'tanggal' => '2024-01-17', 'total_masuk' => 7,  'total_keluar' => 3], // within range
            ['id' => 4, 'tanggal' => '2024-01-20', 'total_masuk' => 0,  'total_keluar' => 8], // exactly selesai
            ['id' => 5, 'tanggal' => '2024-01-21', 'total_masuk' => 15, 'total_keluar' => 0], // after range
        ];

        $filtered = filterReportByDateRange($records, $tanggalMulai, $tanggalSelesai);
        $ids = array_column($filtered, 'id');

        // mulai and selesai dates MUST be included (inclusive)
        $this->assertContains(2, $ids, 'Record on tanggal_mulai must be included (inclusive)');
        $this->assertContains(3, $ids, 'Record within range must be included');
        $this->assertContains(4, $ids, 'Record on tanggal_selesai must be included (inclusive)');

        // Dates outside range MUST NOT be included
        $this->assertNotContains(1, $ids, 'Record before tanggal_mulai must be excluded');
        $this->assertNotContains(5, $ids, 'Record after tanggal_selesai must be excluded');
        $this->assertCount(3, $filtered, 'Should return exactly 3 records');
    }

    /**
     * Test: single-day range (mulai == selesai) returns only that day's records.
     */
    public function testProperty10SingleDayRange(): void
    {
        $singleDay = '2024-03-10';

        $records = [
            ['id' => 1, 'tanggal' => '2024-03-09', 'total_masuk' => 5,  'total_keluar' => 0],
            ['id' => 2, 'tanggal' => '2024-03-10', 'total_masuk' => 10, 'total_keluar' => 3],
            ['id' => 3, 'tanggal' => '2024-03-10', 'total_masuk' => 7,  'total_keluar' => 0],
            ['id' => 4, 'tanggal' => '2024-03-11', 'total_masuk' => 2,  'total_keluar' => 1],
        ];

        $filtered = filterReportByDateRange($records, $singleDay, $singleDay);
        $ids = array_column($filtered, 'id');

        $this->assertCount(2, $filtered, 'Single-day range should return only that day\'s records');
        $this->assertContains(2, $ids, 'Record on the single day must be included');
        $this->assertContains(3, $ids, 'All records on the single day must be included');
        $this->assertNotContains(1, $ids, 'Day before must be excluded');
        $this->assertNotContains(4, $ids, 'Day after must be excluded');
    }

    /**
     * Test: empty dataset returns empty result.
     */
    public function testProperty10EmptyDataset(): void
    {
        $filtered = filterReportByDateRange([], '2024-01-01', '2024-12-31');
        $this->assertCount(0, $filtered, 'Empty dataset should return empty filtered result');
    }

    /**
     * Test: no records in range returns empty.
     */
    public function testProperty10NoRecordsInRange(): void
    {
        $records = [
            ['id' => 1, 'tanggal' => '2023-12-31', 'total_masuk' => 5,  'total_keluar' => 0],
            ['id' => 2, 'tanggal' => '2025-01-01', 'total_masuk' => 10, 'total_keluar' => 0],
        ];

        $filtered = filterReportByDateRange($records, '2024-01-01', '2024-12-31');
        $this->assertCount(0, $filtered, 'No records in range should return empty array');
    }

    /**
     * Test: laporan summary.php endpoint uses inclusive BETWEEN query for date filtering.
     * Validates the SQL implementation.
     */
    public function testProperty10SummaryEndpointUsesInclusiveBetween(): void
    {
        $summaryContent = file_get_contents(__DIR__ . '/../api/laporan/summary.php');
        $this->assertStringContainsString(
            'BETWEEN',
            $summaryContent,
            'summary.php must use BETWEEN for inclusive date filtering (Requirement 7.3)'
        );
        $this->assertStringContainsString(
            'tanggal',
            $summaryContent,
            'summary.php must filter by tanggal column'
        );
    }

    /**
     * Test: export-csv.php endpoint also uses inclusive BETWEEN query.
     * Validates CSV and JSON use the same filter logic.
     */
    public function testProperty10ExportCsvUsesInclusiveBetween(): void
    {
        $csvContent = file_get_contents(__DIR__ . '/../api/laporan/export-csv.php');
        $this->assertStringContainsString(
            'BETWEEN',
            $csvContent,
            'export-csv.php must use BETWEEN for inclusive date filtering (Requirement 7.5)'
        );
    }

    // ──────────────────────────────────────────────
    // Helpers
    // ──────────────────────────────────────────────

    /**
     * Generate a random valid date range where mulai <= selesai.
     * Base year is 2020–2024; range spans 0–365 days.
     *
     * @return array{string, string} [tanggal_mulai, tanggal_selesai]
     */
    private function generateValidDateRange(): array
    {
        // Random start date: somewhere in 2020-01-01 to 2024-12-01
        $startTimestamp = random_int(
            mktime(0, 0, 0, 1, 1, 2020),
            mktime(0, 0, 0, 12, 1, 2024)
        );
        // Range length: 0 to 365 days (0 = single day, valid per spec)
        $rangeLength = random_int(0, 365);
        $endTimestamp = $startTimestamp + ($rangeLength * 86400);

        return [
            date('Y-m-d', $startTimestamp),
            date('Y-m-d', $endTimestamp),
        ];
    }

    /**
     * Generate a set of records whose dates span wider than the given range
     * (some before, some within, some after) to properly exercise the filter.
     *
     * @return array<array{id: int, tanggal: string, total_masuk: int, total_keluar: int}>
     */
    private function generateRecordsAroundRange(string $tanggalMulai, string $tanggalSelesai): array
    {
        $records = [];
        $mulaiTs  = strtotime($tanggalMulai);
        $selesaiTs = strtotime($tanggalSelesai);
        $rangeSeconds = max($selesaiTs - $mulaiTs, 86400);

        // 3 records before range
        for ($j = 1; $j <= 3; $j++) {
            $ts = $mulaiTs - ($j * 86400);
            $records[] = [
                'id'          => count($records) + 1,
                'tanggal'     => date('Y-m-d', $ts),
                'total_masuk' => random_int(1, 100),
                'total_keluar' => random_int(0, 50),
            ];
        }

        // 5 records within range
        for ($j = 0; $j < 5; $j++) {
            $offset = random_int(0, (int)($rangeSeconds / 86400));
            $ts = $mulaiTs + ($offset * 86400);
            // Clamp to selesai
            if ($ts > $selesaiTs) {
                $ts = $selesaiTs;
            }
            $records[] = [
                'id'          => count($records) + 1,
                'tanggal'     => date('Y-m-d', $ts),
                'total_masuk' => random_int(1, 200),
                'total_keluar' => random_int(0, 100),
            ];
        }

        // 3 records after range
        for ($j = 1; $j <= 3; $j++) {
            $ts = $selesaiTs + ($j * 86400);
            $records[] = [
                'id'          => count($records) + 1,
                'tanggal'     => date('Y-m-d', $ts),
                'total_masuk' => random_int(1, 100),
                'total_keluar' => random_int(0, 50),
            ];
        }

        return $records;
    }
}
