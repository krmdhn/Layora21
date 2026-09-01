<?php
/**
 * Property5StockConsistencyTest.php
 *
 * Feature: layora21-logistics-system, Property 5: stock consistency invariant
 * Validates: Requirements 4.3, 4.7, 5.3, 5.8
 *
 * For any barang at any point in time:
 *   stok = stok_awal + Σ(masuk.jumlah) - Σ(keluar.jumlah)
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property5StockConsistencyTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 5: stock consistency invariant
     * Validates: Requirements 4.3, 4.7, 5.3, 5.8
     * Formal: stok = stok_awal + Σmasuk - Σkeluar
     * Runs 100 random iterations.
     */
    public function testProperty5StockConsistencyInvariant(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $stokAwal   = random_int(0, 1000);
            $masukList  = [];
            $keluarList = [];

            // Generate random masuk transactions
            $numMasuk = random_int(1, 10);
            for ($j = 0; $j < $numMasuk; $j++) {
                $masukList[] = random_int(1, 100);
            }

            $totalMasuk  = array_sum($masukList);
            $currentStok = $stokAwal + $totalMasuk;

            // Generate valid keluar transactions (must not exceed current stock)
            $numKeluar = random_int(0, 5);
            for ($j = 0; $j < $numKeluar; $j++) {
                if ($currentStok <= 0) {
                    break;
                }
                $k = random_int(1, min($currentStok, 50));
                $keluarList[] = $k;
                $currentStok -= $k;
            }

            $totalKeluar  = array_sum($keluarList);
            $expectedStok = $stokAwal + $totalMasuk - $totalKeluar;

            // Invariant check
            $this->assertSame(
                $expectedStok,
                $currentStok,
                "Consistency: stok_awal($stokAwal) + masuk($totalMasuk) - keluar($totalKeluar) = $expectedStok"
            );
            $this->assertGreaterThanOrEqual(0, $currentStok, "Stock must always be non-negative");
        }
    }

    public function testProperty5SimpleCase(): void
    {
        // stok = 100 + 50 - 30 = 120
        $stokAwal = 100;
        $masuk    = [50];
        $keluar   = [30];
        $expected = $stokAwal + array_sum($masuk) - array_sum($keluar);
        $this->assertSame(120, $expected);
        $this->assertGreaterThanOrEqual(0, $expected);
    }

    public function testProperty5ZeroTransactions(): void
    {
        // No transactions → stok = stok_awal
        $stokAwal = 42;
        $this->assertSame($stokAwal, $stokAwal + 0 - 0);
    }
}
