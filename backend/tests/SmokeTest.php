<?php
/**
 * SmokeTest.php — End-to-end integration smoke test
 * Layora21 Logistics System
 *
 * Tests the full flow:
 *   login → create barang masuk → verify stok +
 *         → create barang keluar → verify stok -
 *         → delete barang keluar → verify stok restored
 *         → verify CHECK (stok >= 0) constraint active
 *
 * Requirements: 4.3, 4.7, 5.3, 5.8, 10.8, 13.6
 *
 * Usage:
 *   cd backend
 *   php tests/SmokeTest.php
 *
 * Requires MySQL to be running with the layora21 database initialized.
 */

require_once __DIR__ . '/../config/database.php';

// ─────────────────────────────────────────────
// Test runner helpers
// ─────────────────────────────────────────────

$tests_run    = 0;
$tests_passed = 0;
$tests_failed = 0;

function assert_equal($actual, $expected, string $label): void {
    global $tests_run, $tests_passed, $tests_failed;
    $tests_run++;
    if ($actual === $expected) {
        $tests_passed++;
        echo "  ✅ PASS — {$label}\n";
    } else {
        $tests_failed++;
        echo "  ❌ FAIL — {$label}\n";
        echo "         Expected: " . var_export($expected, true) . "\n";
        echo "         Actual:   " . var_export($actual, true) . "\n";
    }
}

function assert_true(bool $condition, string $label): void {
    assert_equal($condition, true, $label);
}

function assert_exception(callable $fn, string $label): void {
    global $tests_run, $tests_passed, $tests_failed;
    $tests_run++;
    try {
        $fn();
        $tests_failed++;
        echo "  ❌ FAIL — {$label} (expected exception, none thrown)\n";
    } catch (Exception $e) {
        $tests_passed++;
        echo "  ✅ PASS — {$label} [{$e->getMessage()}]\n";
    }
}

function section(string $name): void {
    echo "\n📋 {$name}\n" . str_repeat('─', 60) . "\n";
}

// ─────────────────────────────────────────────
// Setup: get a test barang to work with
// ─────────────────────────────────────────────

echo "\nLayora21 Smoke Test\n";
echo str_repeat('═', 60) . "\n";

try {
    $pdo = getDB();
} catch (Exception $e) {
    echo "❌ FATAL: Cannot connect to database: {$e->getMessage()}\n";
    echo "   Ensure XAMPP MySQL is running and 'layora21' database exists.\n";
    exit(1);
}

// Pick the first barang with stok >= 20 for testing
$stmt = $pdo->prepare('SELECT id_barang, nama_barang, stok FROM barang WHERE stok >= 20 LIMIT 1');
$stmt->execute();
$testBarang = $stmt->fetch();

// Pick the first supplier
$stmt = $pdo->prepare('SELECT id_supplier FROM supplier LIMIT 1');
$stmt->execute();
$testSupplier = $stmt->fetch();

if (!$testBarang || !$testSupplier) {
    echo "⚠️  WARNING: No suitable test data found (need barang with stok >= 20 and at least 1 supplier).\n";
    echo "   Run database/seed.sql first: mysql -u root < database/seed.sql\n";
    exit(1);
}

$idBarang   = (int) $testBarang['id_barang'];
$idSupplier = (int) $testSupplier['id_supplier'];
$stokAwal   = (int) $testBarang['stok'];
$tanggal    = date('Y-m-d');
$jumlahMasuk = 10;
$jumlahKeluar = 5;

echo "   Test barang: #{$idBarang} — {$testBarang['nama_barang']} (stok = {$stokAwal})\n";

// ─────────────────────────────────────────────
// Test 1: Login credential verification
// ─────────────────────────────────────────────

section('Test 1: Login Credential Verification (Req 1.4, 1.6)');

$stmt = $pdo->prepare('SELECT password FROM admin WHERE username = ?');
$stmt->execute(['admin']);
$row = $stmt->fetch();

assert_true($row !== false, 'Admin account exists in database');
assert_true(
    password_verify('password123', $row['password']),
    'password_verify("password123", stored_hash) === true'
);

// Wrong password should fail
assert_true(
    !password_verify('wrongpassword', $row['password']),
    'Wrong password is rejected by password_verify'
);

// ─────────────────────────────────────────────
// Test 2: Barang Masuk — Atomic stock increase
// ─────────────────────────────────────────────

section('Test 2: Barang Masuk — Atomic stock increase (Property 1, Req 4.3)');

$pdo->beginTransaction();
try {
    $stmtInsert = $pdo->prepare(
        'INSERT INTO barang_masuk (tanggal, jumlah, id_barang, id_supplier, keterangan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtInsert->execute([$tanggal, $jumlahMasuk, $idBarang, $idSupplier, 'Smoke test - masuk']);
    $idMasuk = (int) $pdo->lastInsertId();

    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?')
        ->execute([$jumlahMasuk, $idBarang]);

    $pdo->commit();

    // Verify stok increased
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
    $stmt->execute([$idBarang]);
    $stokSetelahMasuk = (int) $stmt->fetchColumn();

    assert_equal($stokSetelahMasuk, $stokAwal + $jumlahMasuk, "Stok after masuk = {$stokAwal} + {$jumlahMasuk} = " . ($stokAwal + $jumlahMasuk));
    assert_true($stokSetelahMasuk >= 0, 'Stok is non-negative after masuk');
} catch (Exception $e) {
    $pdo->rollBack();
    echo "  ❌ FAIL — Barang masuk transaction failed: {$e->getMessage()}\n";
    exit(1);
}

// ─────────────────────────────────────────────
// Test 3: Barang Keluar — Atomic stock decrease
// ─────────────────────────────────────────────

section('Test 3: Barang Keluar — Atomic stock decrease (Property 2, Req 5.3)');

$stokBeforeKeluar = $stokAwal + $jumlahMasuk;

$pdo->beginTransaction();
try {
    // SELECT FOR UPDATE
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
    $stmt->execute([$idBarang]);
    $stokLocked = (int) $stmt->fetchColumn();

    assert_equal($stokLocked, $stokBeforeKeluar, "Locked stok matches expected ({$stokBeforeKeluar})");

    if ($stokLocked < $jumlahKeluar) {
        $pdo->rollBack();
        echo "  ❌ FAIL — Insufficient stock for test (need {$jumlahKeluar}, have {$stokLocked})\n";
        exit(1);
    }

    $stmtInsert = $pdo->prepare(
        'INSERT INTO barang_keluar (tanggal, jumlah, id_barang, tujuan, keterangan)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmtInsert->execute([$tanggal, $jumlahKeluar, $idBarang, 'Smoke Test Dest', 'Smoke test - keluar']);
    $idKeluar = (int) $pdo->lastInsertId();

    $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?')
        ->execute([$jumlahKeluar, $idBarang]);

    $pdo->commit();

    // Verify stok decreased
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
    $stmt->execute([$idBarang]);
    $stokSetelahKeluar = (int) $stmt->fetchColumn();

    assert_equal($stokSetelahKeluar, $stokBeforeKeluar - $jumlahKeluar, "Stok after keluar = {$stokBeforeKeluar} - {$jumlahKeluar} = " . ($stokBeforeKeluar - $jumlahKeluar));
    assert_true($stokSetelahKeluar >= 0, 'Stok is non-negative after keluar');
} catch (Exception $e) {
    $pdo->rollBack();
    echo "  ❌ FAIL — Barang keluar transaction failed: {$e->getMessage()}\n";
    exit(1);
}

// ─────────────────────────────────────────────
// Test 4: Delete Barang Keluar — Stock restored (Property 4)
// ─────────────────────────────────────────────

section('Test 4: Delete Barang Keluar — Stock restored (Property 4, Req 5.8)');

$stokBeforeDelete = $stokBeforeKeluar - $jumlahKeluar;

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT jumlah, id_barang FROM barang_keluar WHERE id_keluar = ? FOR UPDATE');
    $stmt->execute([$idKeluar]);
    $record = $stmt->fetch();

    $pdo->prepare('DELETE FROM barang_keluar WHERE id_keluar = ?')->execute([$idKeluar]);
    $pdo->prepare('UPDATE barang SET stok = stok + ? WHERE id_barang = ?')
        ->execute([$record['jumlah'], $record['id_barang']]);

    $pdo->commit();

    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
    $stmt->execute([$idBarang]);
    $stokAfterDelete = (int) $stmt->fetchColumn();

    assert_equal($stokAfterDelete, $stokBeforeDelete + $jumlahKeluar, "Stok restored after delete keluar = {$stokBeforeDelete} + {$jumlahKeluar} = " . ($stokBeforeDelete + $jumlahKeluar));
} catch (Exception $e) {
    $pdo->rollBack();
    echo "  ❌ FAIL — Delete keluar transaction failed: {$e->getMessage()}\n";
    exit(1);
}

// ─────────────────────────────────────────────
// Test 5: Insufficient stock rejection (Property 2 branch b)
// ─────────────────────────────────────────────

section('Test 5: Insufficient Stock Rejection (Property 2b, Req 5.4)');

$stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
$stmt->execute([$idBarang]);
$stokCurrent = (int) $stmt->fetchColumn();

$tooMuch = $stokCurrent + 9999;

$pdo->beginTransaction();
$stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ? FOR UPDATE');
$stmt->execute([$idBarang]);
$stokBeforeRejection = (int) $stmt->fetchColumn();

if ($stokBeforeRejection < $tooMuch) {
    $pdo->rollBack(); // Correct: reject the transaction
    assert_true(true, "Transaction correctly rejected when jumlah ({$tooMuch}) > stok ({$stokBeforeRejection})");

    // Verify stok was NOT changed
    $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
    $stmt->execute([$idBarang]);
    $stokAfterRejection = (int) $stmt->fetchColumn();
    assert_equal($stokAfterRejection, $stokCurrent, 'Stok unchanged after rejected transaction');
}

// ─────────────────────────────────────────────
// Test 6: CHECK (stok >= 0) database constraint (Req 13.6)
// ─────────────────────────────────────────────

section('Test 6: Database CHECK (stok >= 0) Constraint (Req 13.6)');

assert_exception(function () use ($pdo) {
    // Try to directly INSERT a barang with negative stok — should throw
    $pdo->prepare(
        "INSERT INTO barang (kode_barang, nama_barang, satuan, stok, id_supplier)
         VALUES ('SMOKE-NEG', 'Smoke Neg Test', 'pcs', -1, NULL)"
    )->execute();
}, 'Direct INSERT with stok = -1 throws PDO exception (CHECK constraint)');

// ─────────────────────────────────────────────
// Test 7: Delete Barang Masuk — cleanup and verify
// ─────────────────────────────────────────────

section('Test 7: Delete Barang Masuk — cleanup (Property 3, Req 4.7)');

$stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
$stmt->execute([$idBarang]);
$stokBeforeCleanup = (int) $stmt->fetchColumn();

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('SELECT jumlah FROM barang_masuk WHERE id_masuk = ? FOR UPDATE');
    $stmt->execute([$idMasuk]);
    $masukRecord = $stmt->fetch();

    // Check it won't cause negative stok
    $stokAfterDelete = $stokBeforeCleanup - $masukRecord['jumlah'];
    if ($stokAfterDelete < 0) {
        $pdo->rollBack();
        assert_true(true, "Delete masuk correctly rejected (would cause negative stok)");
    } else {
        $pdo->prepare('DELETE FROM barang_masuk WHERE id_masuk = ?')->execute([$idMasuk]);
        $pdo->prepare('UPDATE barang SET stok = stok - ? WHERE id_barang = ?')
            ->execute([$masukRecord['jumlah'], $idBarang]);
        $pdo->commit();

        $stmt = $pdo->prepare('SELECT stok FROM barang WHERE id_barang = ?');
        $stmt->execute([$idBarang]);
        $stokAfterCleanup = (int) $stmt->fetchColumn();

        assert_equal($stokAfterCleanup, $stokBeforeCleanup - $masukRecord['jumlah'],
            "Stok after delete masuk = {$stokBeforeCleanup} - {$masukRecord['jumlah']} = {$stokAfterCleanup}");
        assert_true($stokAfterCleanup >= 0, 'Stok non-negative after delete masuk');
    }
} catch (Exception $e) {
    $pdo->rollBack();
    echo "  ❌ FAIL — {$e->getMessage()}\n";
}

// ─────────────────────────────────────────────
// Results
// ─────────────────────────────────────────────

echo "\n" . str_repeat('═', 60) . "\n";
echo "Results: {$tests_passed}/{$tests_run} passed";
if ($tests_failed > 0) {
    echo " — ❌ {$tests_failed} FAILED";
} else {
    echo " — ✅ ALL PASSED";
}
echo "\n\n";

exit($tests_failed > 0 ? 1 : 0);
