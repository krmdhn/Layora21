<?php
/**
 * Property9StockStatusTest.php
 *
 * Feature: layora21-logistics-system, Property 9: stock status is exhaustive
 * Validates: Requirements 6.4
 *
 * For any non-negative integer stock value s:
 *   - s >= 10        → "Aman" / green
 *   - 1 <= s <= 9    → "Hampir Habis" / yellow
 *   - s == 0         → "Habis" / red
 * These three cases are exhaustive and mutually exclusive.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property9StockStatusTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 9: stock status is exhaustive
     * Validates: Requirements 6.4
     * Runs 100 random iterations across the full valid range [0, 1_000_000].
     */
    public function testProperty9StockStatusClassification(): void
    {
        $iterations  = 100;
        $validLabels = ['Aman', 'Hampir Habis', 'Habis'];

        for ($i = 0; $i < $iterations; $i++) {
            $s      = random_int(0, 1000000);
            $result = getStockStatus($s);

            // Every stok value must map to exactly one label
            $this->assertContains(
                $result['label'],
                $validLabels,
                "Stock $s must produce a valid label"
            );

            // Verify the precise mapping
            if ($s >= 10) {
                $this->assertSame('Aman',        $result['label'], "s=$s >= 10 must be Aman");
                $this->assertSame('green',       $result['color']);
            } elseif ($s >= 1) {
                $this->assertSame('Hampir Habis', $result['label'], "1 <= s=$s <= 9 must be Hampir Habis");
                $this->assertSame('yellow',       $result['color']);
            } else {
                $this->assertSame(0,      $s,             "Only s=0 can be Habis");
                $this->assertSame('Habis', $result['label'], "s=0 must be Habis");
                $this->assertSame('red',   $result['color']);
            }
        }
    }

    public function testProperty9ExactBoundaryValues(): void
    {
        // s = 0 → Habis / red
        $r = getStockStatus(0);
        $this->assertSame('Habis',        $r['label']);
        $this->assertSame('red',          $r['color']);

        // s = 1 → Hampir Habis / yellow
        $r = getStockStatus(1);
        $this->assertSame('Hampir Habis', $r['label']);
        $this->assertSame('yellow',       $r['color']);

        // s = 9 → Hampir Habis / yellow (upper boundary)
        $r = getStockStatus(9);
        $this->assertSame('Hampir Habis', $r['label']);
        $this->assertSame('yellow',       $r['color']);

        // s = 10 → Aman / green (threshold)
        $r = getStockStatus(10);
        $this->assertSame('Aman',  $r['label']);
        $this->assertSame('green', $r['color']);

        // s = 11 → Aman / green
        $r = getStockStatus(11);
        $this->assertSame('Aman',  $r['label']);
        $this->assertSame('green', $r['color']);

        // s = 1_000_000 → Aman / green
        $r = getStockStatus(1000000);
        $this->assertSame('Aman',  $r['label']);
        $this->assertSame('green', $r['color']);
    }

    public function testProperty9MutualExclusivity(): void
    {
        // No stok value can produce more than one status
        for ($s = 0; $s <= 20; $s++) {
            $r = getStockStatus($s);

            $isAman       = $r['label'] === 'Aman';
            $isHampirHabis = $r['label'] === 'Hampir Habis';
            $isHabis      = $r['label'] === 'Habis';

            // Exactly one must be true
            $count = (int)$isAman + (int)$isHampirHabis + (int)$isHabis;
            $this->assertSame(1, $count, "stok=$s must have exactly one status, got label={$r['label']}");
        }
    }
}
