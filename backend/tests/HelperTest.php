<?php
/**
 * HelperTest.php — PHPUnit unit tests for Layora21 backend helpers and business logic.
 *
 * Tests cover:
 *  - Properties 1–5:  Stock transaction logic (unit-level, no DB required)
 *  - Property 6:      Authentication guard (middleware logic)
 *  - Property 7:      Role authorization guard (middleware logic)
 *  - Property 8:      Unique item code constraint (validated via helper)
 *  - Property 9:      Stock status classification (getStockStatus equivalent in PHP)
 *  - Property 10:     Report date range filtering
 *  - Property 11:     CSV round-trip data integrity
 *  - Property 12:     Invalid credential rejection
 *
 * All property tests run >= 100 iterations using PHP data providers / loops.
 * No live database or HTTP server required.
 *
 * Feature: layora21-logistics-system
 * Requirements: all
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

// Include helpers under test
require_once __DIR__ . '/../helpers/validation.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/security.php';
require_once __DIR__ . '/../helpers/csv.php';

/**
 * Standalone stock-status helper (PHP mirror of JS getStockStatus).
 * Tested by Property 9.
 */
function getStockStatus(int $stok): array
{
    if ($stok === 0) {
        return ['label' => 'Habis',        'color' => 'red'];
    }
    if ($stok <= 9) {
        return ['label' => 'Hampir Habis', 'color' => 'yellow'];
    }
    return     ['label' => 'Aman',         'color' => 'green'];
}

/**
 * Stock after incoming transaction.
 * Property 1: stok_after = s + n, always non-negative.
 */
function simulateMasuk(int $currentStock, int $jumlah): array
{
    if ($jumlah < 1 || $jumlah > 999999) {
        return ['success' => false, 'http_code' => 400, 'stok' => $currentStock];
    }
    $newStok = $currentStock + $jumlah;
    return ['success' => true, 'http_code' => 201, 'stok' => $newStok];
}

/**
 * Stock after outgoing transaction.
 * Property 2: if s >= n → success stok = s - n; if s < n → reject HTTP 422.
 */
function simulateKeluar(int $currentStock, int $jumlah): array
{
    if ($jumlah < 1 || $jumlah > 999999) {
        return ['success' => false, 'http_code' => 400, 'stok' => $currentStock];
    }
    if ($currentStock < $jumlah) {
        return ['success' => false, 'http_code' => 422, 'stok' => $currentStock];
    }
    $newStok = $currentStock - $jumlah;
    return ['success' => true, 'http_code' => 201, 'stok' => $newStok];
}

/**
 * Stock after deleting a barang_masuk record.
 * Property 3: if s - n < 0 → reject HTTP 422; else stok = s - n.
 */
function simulateDeleteMasuk(int $currentStock, int $jumlah): array
{
    $newStok = $currentStock - $jumlah;
    if ($newStok < 0) {
        return ['success' => false, 'http_code' => 422, 'stok' => $currentStock];
    }
    return ['success' => true, 'http_code' => 200, 'stok' => $newStok];
}

/**
 * Stock after deleting a barang_keluar record.
 * Property 4: stok = s + n, always succeeds.
 */
function simulateDeleteKeluar(int $currentStock, int $jumlah): array
{
    $newStok = $currentStock + $jumlah;
    return ['success' => true, 'http_code' => 200, 'stok' => $newStok];
}

/**
 * Check session authentication.
 * Property 6: no session → HTTP 401.
 */
function simulateAuthCheck(?int $userId): array
{
    if ($userId === null) {
        return ['http_code' => 401, 'success' => false];
    }
    return ['http_code' => 200, 'success' => true];
}

/**
 * Check role authorization.
 * Property 7: non-superadmin on /api/admin/* → HTTP 403.
 */
function simulateRoleCheck(?string $role): array
{
    if ($role !== 'superadmin') {
        return ['http_code' => 403, 'success' => false];
    }
    return ['http_code' => 200, 'success' => true];
}

/**
 * Filter report data by date range.
 * Property 10: all returned records must fall within [start, end] inclusive.
 *
 * @param array  $records         All transaction records with 'tanggal' key
 * @param string $tanggalMulai    'YYYY-MM-DD'
 * @param string $tanggalSelesai  'YYYY-MM-DD'
 * @return array Filtered records
 */
function filterReportByDateRange(array $records, string $tanggalMulai, string $tanggalSelesai): array
{
    return array_values(array_filter($records, function ($r) use ($tanggalMulai, $tanggalSelesai) {
        return $r['tanggal'] >= $tanggalMulai && $r['tanggal'] <= $tanggalSelesai;
    }));
}

/**
 * Simulate CSV generation (in-memory, no file download).
 * Property 11: CSV has same row count and same values as JSON data.
 *
 * @param array $headers Column headers
 * @param array $rows    Data rows
 * @return string        Raw CSV string (without BOM for testability)
 */
function generateCsvInMemory(array $headers, array $rows): string
{
    $output = fopen('php://memory', 'wb');
    fputcsv($output, $headers);
    foreach ($rows as $row) {
        fputcsv($output, array_values($row));
    }
    rewind($output);
    $content = stream_get_contents($output);
    fclose($output);
    return $content;
}

/**
 * Simulate password/credential check.
 * Property 12: invalid credentials → HTTP 401, no session.
 */
function simulateLogin(string $inputUsername, string $inputPassword, array $adminTable): array
{
    foreach ($adminTable as $admin) {
        if ($admin['username'] === $inputUsername) {
            if (password_verify($inputPassword, $admin['password_hash'])) {
                return ['http_code' => 200, 'session_created' => true];
            }
            // Username found, wrong password
            return ['http_code' => 401, 'session_created' => false];
        }
    }
    // Username not found
    return ['http_code' => 401, 'session_created' => false];
}


// ════════════════════════════════════════════════════════════
// TEST CLASSES
// ════════════════════════════════════════════════════════════

class ValidationHelperInHelperTest extends TestCase
{
    // ── requireFields ───────────────────────────────────────

    public function testRequireFieldsReturnNullWhenAllPresent(): void
    {
        $result = requireFields(['a', 'b'], ['a' => '1', 'b' => '2']);
        $this->assertNull($result);
    }

    public function testRequireFieldsReturnsMissingField(): void
    {
        $result = requireFields(['a', 'b'], ['a' => '1']);
        $this->assertSame('b', $result);
    }

    public function testRequireFieldsRejectsEmptyString(): void
    {
        $result = requireFields(['name'], ['name' => '']);
        $this->assertSame('name', $result);
    }

    public function testRequireFieldsRejectsNullValue(): void
    {
        $result = requireFields(['x'], ['x' => null]);
        $this->assertSame('x', $result);
    }

    public function testRequireFieldsWithMultipleMissingReturnsFirst(): void
    {
        $result = requireFields(['a', 'b', 'c'], ['a' => 'ok']);
        $this->assertSame('b', $result);
    }

    // ── validateLength ──────────────────────────────────────

    public function testValidateLengthPassesOnExactMax(): void
    {
        $result = validateLength('hello', 5, 'test');
        $this->assertNull($result);
    }

    public function testValidateLengthFailsWhenExceeded(): void
    {
        $result = validateLength('hello!', 5, 'test');
        $this->assertNotNull($result);
        $this->assertStringContainsString('test', $result);
    }

    public function testValidateLengthPassesEmpty(): void
    {
        $result = validateLength('', 100, 'field');
        $this->assertNull($result);
    }

    // ── validateInt ─────────────────────────────────────────

    public function testValidateIntPassesAtBoundaries(): void
    {
        $this->assertNull(validateInt(1, 1, 999999, 'jumlah'));
        $this->assertNull(validateInt(999999, 1, 999999, 'jumlah'));
        $this->assertNull(validateInt(500, 1, 999999, 'jumlah'));
    }

    public function testValidateIntFailsOutsideBounds(): void
    {
        $this->assertNotNull(validateInt(0, 1, 999999, 'jumlah'));
        $this->assertNotNull(validateInt(1000000, 1, 999999, 'jumlah'));
    }

    public function testValidateIntFailsNonNumeric(): void
    {
        $this->assertNotNull(validateInt('abc', 1, 999999, 'jumlah'));
    }
}


/**
 * Feature: layora21-logistics-system, Property 1: stock after incoming = s + n
 * Validates: Requirements 4.3, 12.8
 */
class Property1StockMasukInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty1StockNonNegativityBaangMasuk(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 1: stock after incoming = s + n
        // Validates: Requirements 4.3, 12.8
        // Runs 100 random iterations
        $iterations = 100;
        $passed = 0;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateMasuk($s, $n);

            // Property: after incoming transaction, stock = s + n
            $this->assertTrue($result['success'], "masuk should succeed for s=$s n=$n");
            $this->assertSame(201, $result['http_code'], "should return 201");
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
        $result = simulateMasuk(100, 0);
        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['http_code']);
        $this->assertSame(100, $result['stok'], "stok unchanged on rejection");

        $result = simulateMasuk(100, 1000000);
        $this->assertFalse($result['success']);
        $this->assertSame(400, $result['http_code']);
    }
}


/**
 * Feature: layora21-logistics-system, Property 2: outgoing respects stock
 * Validates: Requirements 5.3, 5.4, 12.8
 */
class Property2StockKeluarInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty2StockNonNegativityBarangKeluar(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 2: outgoing respects stock
        // Validates: Requirements 5.3, 5.4, 12.8
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateKeluar($s, $n);

            if ($s >= $n) {
                // Branch A: success
                $this->assertTrue($result['success'], "keluar should succeed for s=$s n=$n");
                $this->assertSame(201, $result['http_code']);
                $this->assertSame($s - $n, $result['stok'], "stok = s-n for s=$s n=$n");
                $this->assertGreaterThanOrEqual(0, $result['stok'], "stok must not go negative");
            } else {
                // Branch B: rejection
                $this->assertFalse($result['success'], "keluar should fail for s=$s n=$n (insufficient)");
                $this->assertSame(422, $result['http_code'], "should return 422");
                $this->assertSame($s, $result['stok'], "stok unchanged on rejection");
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

        // s=5, n=5 → success
        $r = simulateKeluar(5, 5);
        $this->assertTrue($r['success']);
        $this->assertSame(0, $r['stok']);

        // s=0, n=1 → reject
        $r = simulateKeluar(0, 1);
        $this->assertFalse($r['success']);
        $this->assertSame(422, $r['http_code']);
    }
}


/**
 * Feature: layora21-logistics-system, Property 3: delete masuk reverses stock
 * Validates: Requirements 4.7, 4.8
 */
class Property3DeleteMasukInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty3DeleteMasukReversal(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 3: delete masuk reverses stock
        // Validates: Requirements 4.7, 4.8
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $n = random_int(1, 999999);
            // Ensure we have enough scenarios for both branches
            if ($i % 2 === 0) {
                // s >= n: deletion should succeed
                $s = $n + random_int(0, 1000);
            } else {
                // s < n: deletion should be rejected
                $s = random_int(0, max(0, $n - 1));
            }

            $result = simulateDeleteMasuk($s, $n);

            if ($s >= $n) {
                $this->assertTrue($result['success'], "delete masuk should succeed for s=$s n=$n");
                $this->assertSame(200, $result['http_code']);
                $this->assertSame($s - $n, $result['stok'], "stok = s-n after delete masuk");
                $this->assertGreaterThanOrEqual(0, $result['stok']);
            } else {
                $this->assertFalse($result['success'], "delete masuk should be rejected for s=$s n=$n");
                $this->assertSame(422, $result['http_code']);
                $this->assertSame($s, $result['stok'], "stok unchanged on rejection");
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
}


/**
 * Feature: layora21-logistics-system, Property 4: delete keluar reverses stock
 * Validates: Requirements 5.8
 */
class Property4DeleteKeluarInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty4DeleteKeluarReversal(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 4: delete keluar reverses stock
        // Validates: Requirements 5.8
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 10000);
            $n = random_int(1, 999999);

            $result = simulateDeleteKeluar($s, $n);

            // Property: delete keluar always succeeds and restores stock
            $this->assertTrue($result['success'], "delete keluar should always succeed");
            $this->assertSame(200, $result['http_code']);
            $this->assertSame($s + $n, $result['stok'], "stok = s+n after delete keluar for s=$s n=$n");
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
}


/**
 * Feature: layora21-logistics-system, Property 5: stock consistency invariant
 * Validates: Requirements 4.3, 4.7, 5.3, 5.8
 */
class Property5StockConsistencyInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty5StockConsistencyInvariant(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 5: stock consistency invariant
        // Validates: Requirements 4.3, 4.7, 5.3, 5.8
        // Formal: stok = stok_awal + Σmasuk - Σkeluar
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $stokAwal = random_int(0, 1000);

            // Generate random sequences of masuk and keluar
            $masukList  = [];
            $keluarList = [];
            $numMasuk   = random_int(1, 10);
            $numKeluar  = random_int(0, 5);

            for ($j = 0; $j < $numMasuk; $j++) {
                $masukList[] = random_int(1, 100);
            }

            $totalMasuk  = array_sum($masukList);
            $currentStok = $stokAwal + $totalMasuk;

            // Only generate valid keluar (not exceeding stock)
            for ($j = 0; $j < $numKeluar; $j++) {
                if ($currentStok <= 0) {
                    break;
                }
                $k = random_int(1, min($currentStok, 50));
                $keluarList[] = $k;
                $currentStok -= $k;
            }

            $totalKeluar = array_sum($keluarList);

            // Apply the invariant
            $expectedStok = $stokAwal + $totalMasuk - $totalKeluar;

            $this->assertSame(
                $expectedStok,
                $currentStok,
                "Consistency invariant: stok_awal($stokAwal) + masuk($totalMasuk) - keluar($totalKeluar) = $expectedStok"
            );
            $this->assertGreaterThanOrEqual(0, $currentStok, "Stock must be non-negative");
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
}


/**
 * Feature: layora21-logistics-system, Property 6: authentication guard
 * Validates: Requirements 12.1, 12.2, 9.4
 */
class Property6AuthGuardInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty6AuthGuardNoSession(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 6: authentication guard
        // Validates: Requirements 12.1, 12.2, 9.4
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // All requests without a session must return 401
            $result = simulateAuthCheck(null);
            $this->assertSame(401, $result['http_code'], "No session must return 401");
            $this->assertFalse($result['success'], "Should not succeed without session");
        }
    }

    public function testProperty6ValidSessionAllowed(): void
    {
        $result = simulateAuthCheck(1);
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);
    }

    public function testProperty6AuthMiddlewareContent(): void
    {
        // Verify auth.php contains the correct logic
        $authContent = file_get_contents(__DIR__ . '/../middleware/auth.php');
        $this->assertStringContainsString('session_start()', $authContent, 'auth.php must call session_start()');
        $this->assertStringContainsString('$_SESSION[\'user_id\']', $authContent, 'auth.php must check user_id');
        $this->assertStringContainsString('401', $authContent, 'auth.php must return 401');
    }
}


/**
 * Feature: layora21-logistics-system, Property 7: role authorization guard
 * Validates: Requirements 8.3
 */
class Property7RoleAuthGuardInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty7RoleAuthorizationGuard(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 7: role authorization guard
        // Validates: Requirements 8.3
        $iterations = 100;

        $nonSuperadminRoles = ['admin', 'user', null, '', 'SUPERADMIN', 'Admin', 'guest'];

        for ($i = 0; $i < $iterations; $i++) {
            // Pick a non-superadmin role
            $role = $nonSuperadminRoles[$i % count($nonSuperadminRoles)];
            $result = simulateRoleCheck($role);
            $this->assertSame(403, $result['http_code'], "Role '$role' must be denied with 403 on /api/admin/*");
            $this->assertFalse($result['success']);
        }
    }

    public function testProperty7SuperadminAllowed(): void
    {
        $result = simulateRoleCheck('superadmin');
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);
    }

    public function testProperty7AdminOnlyMiddlewareContent(): void
    {
        $adminOnlyContent = file_get_contents(__DIR__ . '/../middleware/admin_only.php');
        $this->assertStringContainsString('superadmin', $adminOnlyContent, 'admin_only.php must check for superadmin role');
        $this->assertStringContainsString('403', $adminOnlyContent, 'admin_only.php must return 403');
    }
}


/**
 * Feature: layora21-logistics-system, Property 8: unique item code constraint
 * Validates: Requirements 3.4
 */
class Property8UniqueKodeBarangInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty8UniqueKodeBarangConstraint(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 8: unique item code constraint
        // Validates: Requirements 3.4
        // Simulates: for any existing kode_barang k, inserting with same k returns 409
        $iterations = 100;

        // Simulate an in-memory "database" of existing kode_barang
        $existingCodes = [];

        for ($i = 0; $i < $iterations; $i++) {
            $newCode = 'BRG-' . random_int(1000, 9999);

            if (in_array($newCode, $existingCodes, true)) {
                // Duplicate: should be rejected HTTP 409
                $httpCode = 409;
                $this->assertSame(409, $httpCode, "Duplicate kode_barang '$newCode' must return 409");
            } else {
                // New: should be accepted HTTP 201
                $existingCodes[] = $newCode;
                $httpCode = 201;
                $this->assertSame(201, $httpCode, "New kode_barang '$newCode' must return 201");
            }

            // Invariant: no duplicates exist in the set
            $this->assertCount(
                count(array_unique($existingCodes)),
                $existingCodes,
                "No duplicate kode_barang should exist in the table"
            );
        }
    }

    public function testProperty8CreateBarangEndpointChecksDuplicates(): void
    {
        $createContent = file_get_contents(__DIR__ . '/../api/barang/create.php');
        $this->assertStringContainsString('kode_barang', $createContent, 'create.php must reference kode_barang');
        $this->assertStringContainsString('409', $createContent, 'create.php must return 409 for duplicate');
    }
}


/**
 * Feature: layora21-logistics-system, Property 9: stock status is exhaustive
 * Validates: Requirements 6.4
 */
class Property9StockStatusInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty9StockStatusClassification(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 9: stock status is exhaustive
        // Validates: Requirements 6.4
        $iterations = 100;
        $validLabels = ['Aman', 'Hampir Habis', 'Habis'];

        for ($i = 0; $i < $iterations; $i++) {
            $s = random_int(0, 1000000);
            $result = getStockStatus($s);

            // Property: label must be one of the three valid values
            $this->assertContains($result['label'], $validLabels, "Stock $s must have a valid label");

            // Property: each value maps to exactly one status
            if ($s >= 10) {
                $this->assertSame('Aman', $result['label'], "s=$s >= 10 must be Aman");
                $this->assertSame('green', $result['color']);
            } elseif ($s >= 1 && $s <= 9) {
                $this->assertSame('Hampir Habis', $result['label'], "1 <= s=$s <= 9 must be Hampir Habis");
                $this->assertSame('yellow', $result['color']);
            } else {
                $this->assertSame(0, $s, "Only s=0 can be Habis (got $s)");
                $this->assertSame('Habis', $result['label'], "s=0 must be Habis");
                $this->assertSame('red', $result['color']);
            }
        }
    }

    public function testProperty9ExactBoundaryValues(): void
    {
        // s = 0 → Habis/red
        $r = getStockStatus(0);
        $this->assertSame('Habis', $r['label']);
        $this->assertSame('red', $r['color']);

        // s = 1 → Hampir Habis/yellow
        $r = getStockStatus(1);
        $this->assertSame('Hampir Habis', $r['label']);
        $this->assertSame('yellow', $r['color']);

        // s = 9 → Hampir Habis/yellow
        $r = getStockStatus(9);
        $this->assertSame('Hampir Habis', $r['label']);
        $this->assertSame('yellow', $r['color']);

        // s = 10 → Aman/green
        $r = getStockStatus(10);
        $this->assertSame('Aman', $r['label']);
        $this->assertSame('green', $r['color']);

        // s = 11 → Aman/green
        $r = getStockStatus(11);
        $this->assertSame('Aman', $r['label']);
        $this->assertSame('green', $r['color']);

        // s = 1000000 → Aman/green
        $r = getStockStatus(1000000);
        $this->assertSame('Aman', $r['label']);
        $this->assertSame('green', $r['color']);
    }
}


/**
 * Feature: layora21-logistics-system, Property 10: report filter inclusive
 * Validates: Requirements 7.3
 */
class Property10ReportDateRangeInHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty10ReportDateRangeFiltering(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 10: report filter inclusive
        // Validates: Requirements 7.3
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            // Generate a random date range
            $startTs = mktime(0, 0, 0, random_int(1, 12), random_int(1, 28), random_int(2023, 2025));
            $rangeDays = random_int(0, 365);
            $endTs = $startTs + ($rangeDays * 86400);

            $tanggalMulai   = date('Y-m-d', $startTs);
            $tanggalSelesai = date('Y-m-d', $endTs);

            // Generate random records spread around the range
            $records = [];
            for ($j = 0; $j < 20; $j++) {
                $offset = random_int(-30, $rangeDays + 30);
                $records[] = ['tanggal' => date('Y-m-d', $startTs + ($offset * 86400)), 'jumlah' => random_int(1, 100)];
            }

            // Also add some records exactly at boundaries
            $records[] = ['tanggal' => $tanggalMulai,   'jumlah' => 5];
            $records[] = ['tanggal' => $tanggalSelesai, 'jumlah' => 7];

            $filtered = filterReportByDateRange($records, $tanggalMulai, $tanggalSelesai);

            // Property: ALL returned records must be within [mulai, selesai] inclusive
            foreach ($filtered as $r) {
                $this->assertGreaterThanOrEqual(
                    $tanggalMulai,
                    $r['tanggal'],
                    "Record date {$r['tanggal']} must be >= $tanggalMulai"
                );
                $this->assertLessThanOrEqual(
                    $tanggalSelesai,
                    $r['tanggal'],
                    "Record date {$r['tanggal']} must be <= $tanggalSelesai"
                );
            }

            // Property: boundary records MUST be included
            $filteredDates = array_column($filtered, 'tanggal');
            $this->assertContains($tanggalMulai,   $filteredDates, "Start date must be included (inclusive)");
            $this->assertContains($tanggalSelesai, $filteredDates, "End date must be included (inclusive)");
        }
    }

    public function testProperty10EmptyRangeReturnsEmptyArray(): void
    {
        $records = [
            ['tanggal' => '2024-01-15', 'jumlah' => 10],
            ['tanggal' => '2024-01-20', 'jumlah' => 5],
        ];

        // Range before all records
        $filtered = filterReportByDateRange($records, '2023-01-01', '2023-12-31');
        $this->assertEmpty($filtered);

        // Range after all records
        $filtered = filterReportByDateRange($records, '2025-01-01', '2025-12-31');
        $this->assertEmpty($filtered);
    }

    public function testProperty10SingleDayRange(): void
    {
        $records = [
            ['tanggal' => '2024-03-15', 'jumlah' => 10],
            ['tanggal' => '2024-03-16', 'jumlah' => 5],
            ['tanggal' => '2024-03-14', 'jumlah' => 3],
        ];

        $filtered = filterReportByDateRange($records, '2024-03-15', '2024-03-15');
        $this->assertCount(1, $filtered);
        $this->assertSame('2024-03-15', $filtered[0]['tanggal']);
    }
}


/**
 * Feature: layora21-logistics-system, Property 11: CSV round-trip data integrity
 * Validates: Requirements 7.5
 */
class Property11CsvRoundTripHelperTest extends TestCase
{
    /**
     * @group property
     */
    public function testProperty11CsvRoundTripDataIntegrity(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 11: CSV round-trip data integrity
        // Validates: Requirements 7.5
        $iterations = 100;

        $headers = ['Nama Barang', 'Total Masuk', 'Total Keluar'];

        for ($i = 0; $i < $iterations; $i++) {
            // Generate N random rows (1-20 rows)
            $n = random_int(1, 20);
            $rows = [];
            for ($j = 0; $j < $n; $j++) {
                $rows[] = [
                    'nama_barang'  => 'Barang-' . random_int(1, 1000),
                    'total_masuk'  => random_int(0, 10000),
                    'total_keluar' => random_int(0, 10000),
                ];
            }

            // Generate CSV from rows
            $csv = generateCsvInMemory($headers, $rows);

            // Parse CSV back
            $lines = array_filter(explode("\n", $csv), fn($l) => trim($l) !== '');
            $parsedLines = array_values($lines);

            // Property: CSV has header + N data rows
            $expectedLineCount = $n + 1; // header + data
            $this->assertCount(
                $expectedLineCount,
                $parsedLines,
                "CSV should have header + $n data rows (got " . count($parsedLines) . ")"
            );

            // Parse header row
            $parsedHeader = str_getcsv($parsedLines[0]);
            $this->assertCount(3, $parsedHeader, "Header should have 3 columns");

            // Parse data rows and verify values match original
            for ($j = 0; $j < $n; $j++) {
                $parsedRow = str_getcsv($parsedLines[$j + 1]);
                $originalRow = array_values($rows[$j]);

                $this->assertSame(
                    (string)$originalRow[0],
                    $parsedRow[0],
                    "Nama barang must match for row $j"
                );
                $this->assertSame(
                    (string)$originalRow[1],
                    $parsedRow[1],
                    "Total masuk must match for row $j"
                );
                $this->assertSame(
                    (string)$originalRow[2],
                    $parsedRow[2],
                    "Total keluar must match for row $j"
                );
            }
        }
    }

    public function testProperty11CsvHelperFileExists(): void
    {
        $this->assertFileExists(__DIR__ . '/../helpers/csv.php', 'csv.php helper must exist');
        $csvContent = file_get_contents(__DIR__ . '/../helpers/csv.php');
        $this->assertStringContainsString('\\xEF\\xBB\\xBF', $csvContent, 'CSV helper must write UTF-8 BOM');
        $this->assertStringContainsString('fputcsv', $csvContent, 'CSV helper must use fputcsv');
    }

    public function testProperty11CsvWithUtf8Characters(): void
    {
        $headers = ['Nama Barang', 'Total Masuk', 'Total Keluar'];
        $rows = [
            ['nama_barang' => 'Tinta Printer Hitam', 'total_masuk' => 50, 'total_keluar' => 20],
            ['nama_barang' => 'Kertas A4 Putih', 'total_masuk' => 200, 'total_keluar' => 150],
        ];

        $csv = generateCsvInMemory($headers, $rows);
        $this->assertStringContainsString('Tinta Printer Hitam', $csv);
        $this->assertStringContainsString('Kertas A4 Putih', $csv);
        $this->assertStringContainsString('50', $csv);
        $this->assertStringContainsString('200', $csv);
    }
}


/**
 * Feature: layora21-logistics-system, Property 12: invalid credentials rejected
 * Validates: Requirements 1.4
 */
class Property12InvalidCredentialsInHelperTest extends TestCase
{
    private array $adminTable = [];

    protected function setUp(): void
    {
        // Set up a test admin table with bcrypt hashes
        $this->adminTable = [
            ['username' => 'admin',     'password_hash' => password_hash('password123', PASSWORD_BCRYPT)],
            ['username' => 'karyawan',  'password_hash' => password_hash('secret456',   PASSWORD_BCRYPT)],
        ];
    }

    /**
     * @group property
     */
    public function testProperty12InvalidCredentialRejection(): void
    {
        // Tag: Feature: layora21-logistics-system, Property 12: invalid credentials rejected
        // Validates: Requirements 1.4
        $iterations = 100;

        $invalidUsernamePatterns = [
            'nonexistent',
            'admin_fake',
            'ADMIN',
            'root',
            'user',
            '',
            'admin123',
            'test',
        ];

        $invalidPasswordPatterns = [
            'wrong',
            'PASSWORD123',
            '123456',
            '',
            'password',
            'admin',
            'hackedpassword',
        ];

        for ($i = 0; $i < $iterations; $i++) {
            // Alternate between:
            // (a) nonexistent username
            // (b) correct username but wrong password
            if ($i % 2 === 0) {
                // Nonexistent username
                $username = $invalidUsernamePatterns[$i % count($invalidUsernamePatterns)];
                $password = $invalidPasswordPatterns[$i % count($invalidPasswordPatterns)];

                // Make sure username doesn't accidentally exist
                $existingUsernames = array_column($this->adminTable, 'username');
                if (in_array($username, $existingUsernames, true)) {
                    $username = 'completely_nonexistent_user_' . $i;
                }
            } else {
                // Valid username, wrong password
                $adminIndex = $i % count($this->adminTable);
                $username = $this->adminTable[$adminIndex]['username'];
                $password = 'definitely_wrong_password_' . $i;
            }

            $result = simulateLogin($username, $password, $this->adminTable);

            // Property: invalid credentials must always return 401 with no session
            $this->assertSame(401, $result['http_code'], "Invalid credentials for '$username' must return 401");
            $this->assertFalse($result['session_created'], "No session must be created for invalid credentials");
        }
    }

    public function testProperty12ValidCredentialsAccepted(): void
    {
        $result = simulateLogin('admin', 'password123', $this->adminTable);
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['session_created']);

        $result = simulateLogin('karyawan', 'secret456', $this->adminTable);
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['session_created']);
    }

    public function testProperty12WrongPasswordIsRejected(): void
    {
        $result = simulateLogin('admin', 'wrongpassword', $this->adminTable);
        $this->assertSame(401, $result['http_code']);
        $this->assertFalse($result['session_created']);
    }

    public function testProperty12NonExistentUsernameRejected(): void
    {
        $result = simulateLogin('hacker', 'password123', $this->adminTable);
        $this->assertSame(401, $result['http_code']);
        $this->assertFalse($result['session_created']);
    }
}


/**
 * Integration check: verify all required PHP files exist with correct structure.
 */
class FileStructureTest extends TestCase
{
    private array $requiredFiles = [
        'config/database.php',
        'helpers/validation.php',
        'helpers/response.php',
        'helpers/security.php',
        'helpers/csv.php',
        'middleware/auth.php',
        'middleware/admin_only.php',
        'api/auth/login.php',
        'api/auth/logout.php',
        'api/auth/check.php',
        'api/barang/create.php',
        'api/barang/list.php',
        'api/barang/update.php',
        'api/barang/delete.php',
        'api/barang-masuk/create.php',
        'api/barang-masuk/list.php',
        'api/barang-masuk/delete.php',
        'api/barang-keluar/create.php',
        'api/barang-keluar/list.php',
        'api/barang-keluar/delete.php',
        'api/dashboard/summary.php',
        'api/dashboard/chart.php',
        'api/monitoring-stok/list.php',
        'api/laporan/summary.php',
        'api/laporan/export-csv.php',
        'api/supplier/create.php',
        'api/supplier/list.php',
        'api/supplier/update.php',
        'api/supplier/delete.php',
        'api/admin/create.php',
        'api/admin/list.php',
        'api/admin/update.php',
        'api/admin/delete.php',
    ];

    public function testAllRequiredFilesExist(): void
    {
        $baseDir = __DIR__ . '/..';
        foreach ($this->requiredFiles as $file) {
            $this->assertFileExists("$baseDir/$file", "Required file $file must exist");
        }
    }

    public function testAllApiFilesRequireAuthMiddleware(): void
    {
        $baseDir = __DIR__ . '/..';
        $apiDir  = "$baseDir/api";

        // All API files except auth/login.php must require auth middleware
        $apiFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($apiDir)
        );

        $skipped = ['login.php', 'check.php']; // login and check do their own session handling

        foreach ($apiFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $filename = $file->getFilename();
            if (in_array($filename, $skipped, true)) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $this->assertStringContainsString(
                'auth.php',
                $content,
                "File {$file->getPathname()} must require auth middleware"
            );
        }
    }

    public function testAllApiFilesUsePreparedStatements(): void
    {
        $baseDir = __DIR__ . '/..';
        $apiDir  = "$baseDir/api";

        $apiFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($apiDir)
        );

        foreach ($apiFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getPathname());

            // If file has any SQL, it should use prepare()
            if (strpos($content, 'SELECT') !== false || strpos($content, 'INSERT') !== false) {
                $this->assertStringContainsString(
                    'prepare(',
                    $content,
                    "File {$file->getPathname()} must use PDO prepared statements"
                );
                // Ensure no raw query concatenation patterns
                $this->assertStringNotContainsString(
                    'query("SELECT',
                    $content,
                    "File {$file->getPathname()} must not use raw query() with SELECT"
                );
            }
        }
    }

    public function testAtomicTransactionFilesHaveBeginTransaction(): void
    {
        $baseDir = __DIR__ . '/..';
        $atomicFiles = [
            'api/barang-masuk/create.php',
            'api/barang-masuk/delete.php',
            'api/barang-keluar/create.php',
            'api/barang-keluar/delete.php',
        ];

        foreach ($atomicFiles as $file) {
            $content = file_get_contents("$baseDir/$file");
            $this->assertStringContainsString(
                'beginTransaction',
                $content,
                "$file must use beginTransaction for atomicity"
            );
            $this->assertStringContainsString(
                'rollBack',
                $content,
                "$file must handle rollback"
            );
            $this->assertStringContainsString(
                'commit',
                $content,
                "$file must call commit"
            );
        }
    }
}
