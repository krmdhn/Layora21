<?php
/**
 * Property3DeleteMasukTest.php
 *
 * Feature: layora21-logistics-system, Property 3: delete masuk reverses stock
 * Validates: Requirements 4.7, 4.8
 *
 * For any existing barang_masuk record with jumlah n and current stok s:
 *   - if s - n >= 0 → delete succeeds, stok = s - n
 *   - if s - n < 0  → rejected HTTP 422, stok unchanged
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property3DeleteMasukTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 3: delete masuk reverses stock
     * Validates: Requirements 4.7, 4.8
     * Runs 100 random iterations covering both branches.
     */
    public function testProperty3DeleteMasukReversal(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $n = random_int(1, 999999);
            if ($i % 2 === 0) {
                $s = $n + random_int(0, 1000); // sufficient
            } else {
                $s = random_int(0, max(0, $n - 1)); // insufficient
            }

            $result = simulateDeleteMasuk($s, $n);

            if ($s >= $n) {
                $this->assertTrue($result['success'],       "delete masuk should succeed for s=$s n=$n");
                $this->assertSame(200, $result['http_code']);
                $this->assertSame($s - $n, $result['stok'], "stok = s-n after delete masuk");
                $this->assertGreaterThanOrEqual(0, $result['stok']);
            } else {
                $this->assertFalse($result['success'],       "delete masuk should be rejected for s=$s n=$n");
                $this->assertSame(422, $result['http_code']);
                $this->assertSame($s, $result['stok'],       "stok unchanged on rejection");
            }
        }
    }

    public function testProperty3RejectsWhenWouldGoBelowZero(): void
    {
        $r = simulateDeleteMasuk(5, 10);
        $this->assertFalse($r['success']);
        $this->assertSame(422, $r['http_code']);
        $this->assertSame(5, $r['stok']);
    }

    public function testProperty3AllowsWhenStokSufficient(): void
    {
        $r = simulateDeleteMasuk(10, 5);
        $this->assertTrue($r['success']);
        $this->assertSame(5, $r['stok']);

        // Exact boundary: s == n → stok becomes 0 (not negative)
        $r = simulateDeleteMasuk(5, 5);
        $this->assertTrue($r['success']);
        $this->assertSame(0, $r['stok']);
    }

    public function testProperty3DeleteMasukEndpointContent(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/barang-masuk/delete.php');
        $this->assertStringContainsString('beginTransaction', $content, 'delete masuk must use transaction');
        $this->assertStringContainsString('422', $content, 'delete masuk must return 422 for negative stok');
    }
}
