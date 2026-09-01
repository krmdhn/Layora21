<?php
/**
 * Property1StockMasukTest.php
 *
 * Feature: layora21-logistics-system, Property 1: stock after incoming = s + n
 * Validates: Requirements 4.3, 12.8
 *
 * For any barang with initial stock s and incoming jumlah n in [1, 999999],
 * after the atomic transaction: stok = s + n (non-negative).
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property1StockMasukTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 1: stock after incoming = s + n
     * Validates: Requirements 4.3, 12.8
     * Runs 100 random iterations.
     */
    public function testProperty1StockNonNegativityBarangMasuk(): void
    {
        $iterations = 100;
        $passed     = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateMasuk($s, $n);

            $this->assertTrue($result['success'],       "masuk should succeed for s=$s n=$n");
            $this->assertSame(201, $result['http_code'], "should return 201 for s=$s n=$n");
            $this->assertSame($s + $n, $result['stok'], "stok should be s+n for s=$s n=$n");
            $this->assertGreaterThanOrEqual(0, $result['stok'], "stok must be non-negative");
            $passed++;
        }

        $this->assertSame($iterations, $passed, "All $iterations iterations should pass");
    }

    public function testProperty1ValidJumlahBoundary(): void
    {
        // jumlah = 1 (minimum valid)
        $result = simulateMasuk(0, 1);
        $this->assertTrue($result['success']);
        $this->assertSame(1, $result['stok']);

        // jumlah = 999999 (maximum valid)
        $result = simulateMasuk(0, 999999);
        $this->assertTrue($result['success']);
        $this->assertSame(999999, $result['stok']);
    }

    public function testProperty1InvalidJumlahRejected(): void
    {
        // jumlah = 0 → rejected HTTP 400
        $result = simulateMasuk(100, 0);
        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['http_code']);
        $this->assertSame(100, $result['stok'], "stok unchanged on rejection");

        // jumlah = 1000000 → rejected HTTP 400
        $result = simulateMasuk(100, 1000000);
        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['http_code']);
        $this->assertSame(100, $result['stok'], "stok unchanged on rejection");
    }

    public function testProperty1StockNeverNegativeAfterMasuk(): void
    {
        // Stok starts at 0, any valid masuk makes it positive
        for ($i = 0; $i < 20; $i++) {
            $n = random_int(1, 999999);
            $result = simulateMasuk(0, $n);
            $this->assertGreaterThan(0, $result['stok'], "stok after masuk from 0 must be > 0");
        }
    }
}
