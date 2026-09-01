<?php
/**
 * Property2StockKeluarTest.php
 *
 * Feature: layora21-logistics-system, Property 2: outgoing respects stock
 * Validates: Requirements 5.3, 5.4, 12.8
 *
 * For any barang with stock s and outgoing jumlah n:
 *   - if s >= n → transaction succeeds, stok = s - n (never negative)
 *   - if s < n  → HTTP 422, stock unchanged at s
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property2StockKeluarTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 2: outgoing respects stock
     * Validates: Requirements 5.3, 5.4, 12.8
     * Runs 100 random iterations covering both branches.
     */
    public function testProperty2StockNonNegativityBarangKeluar(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateKeluar($s, $n);

            if ($s >= $n) {
                // Branch A: success
                $this->assertTrue($result['success'],       "keluar should succeed for s=$s n=$n");
                $this->assertSame(201, $result['http_code'], "should return 201");
                $this->assertSame($s - $n, $result['stok'], "stok = s-n for s=$s n=$n");
                $this->assertGreaterThanOrEqual(0, $result['stok'], "stok must not go negative");
            } else {
                // Branch B: rejection
                $this->assertFalse($result['success'],       "keluar should fail for s=$s n=$n (insufficient)");
                $this->assertSame(422, $result['http_code'], "should return 422");
                $this->assertSame($s, $result['stok'],       "stok unchanged on rejection");
            }
        }
    }

    public function testProperty2RejectsExactlyWhenInsufficient(): void
    {
        // s=5, n=6 → reject
        $r = simulateKeluar(5, 6);
        $this->assertFalse($r['success']);
        $this->assertSame(422, $r['http_code']);
        $this->assertSame(5, $r['stok']);

        // s=5, n=5 → success (exact boundary)
        $r = simulateKeluar(5, 5);
        $this->assertTrue($r['success']);
        $this->assertSame(0, $r['stok']);

        // s=0, n=1 → reject
        $r = simulateKeluar(0, 1);
        $this->assertFalse($r['success']);
        $this->assertSame(422, $r['http_code']);
    }

    public function testProperty2StockNeverGoesNegative(): void
    {
        // Any valid rejection keeps stok unchanged (non-negative)
        for ($i = 0; $i < 50; $i++) {
            $s = random_int(0, 100);
            $n = $s + random_int(1, 1000); // always insufficient

            $r = simulateKeluar($s, $n);
            $this->assertFalse($r['success']);
            $this->assertGreaterThanOrEqual(0, $r['stok'], "stok must remain non-negative even on rejection");
        }
    }
}
