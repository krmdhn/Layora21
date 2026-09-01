<?php
/**
 * Property4DeleteKeluarTest.php
 *
 * Feature: layora21-logistics-system, Property 4: delete keluar reverses stock
 * Validates: Requirements 5.8
 *
 * For any existing barang_keluar record with jumlah n and current stok s,
 * after deletion: stok = s + n (always succeeds).
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property4DeleteKeluarTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 4: delete keluar reverses stock
     * Validates: Requirements 5.8
     * Runs 100 random iterations.
     */
    public function testProperty4DeleteKeluarReversal(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateDeleteKeluar($s, $n);

            $this->assertTrue($result['success'],           "delete keluar should always succeed");
            $this->assertSame(200, $result['http_code'],    "should return 200");
            $this->assertSame($s + $n, $result['stok'],     "stok = s+n after delete keluar for s=$s n=$n");
            $this->assertGreaterThanOrEqual(0, $result['stok'], "stok must be non-negative");
        }
    }

    public function testProperty4StockRestoredToCorrectValue(): void
    {
        $r = simulateDeleteKeluar(0, 10);
        $this->assertSame(10, $r['stok']);

        $r = simulateDeleteKeluar(100, 50);
        $this->assertSame(150, $r['stok']);
    }

    public function testProperty4DeleteKeluarEndpointContent(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/barang-keluar/delete.php');
        $this->assertStringContainsString('beginTransaction', $content, 'delete keluar must use transaction');
        $this->assertStringContainsString('stok = stok + ?', $content, 'delete keluar must restore stock');
    }
}
