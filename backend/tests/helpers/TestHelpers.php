<?php
/**
 * TestHelpers.php — Shared simulation functions for Layora21 unit tests.
 *
 * These functions simulate business logic without requiring a live database
 * or HTTP server, making them suitable for fast unit tests.
 *
 * Feature: layora21-logistics-system
 */

declare(strict_types=1);

// Include real backend helpers
require_once __DIR__ . '/../../helpers/validation.php';
require_once __DIR__ . '/../../helpers/csv.php';

// ────────────────────────────────────────────────────────────
// Stock status classifier (PHP mirror of utils/stockStatus.js)
// Property 9
// ────────────────────────────────────────────────────────────

if (!function_exists('getStockStatus')) {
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
}

// ────────────────────────────────────────────────────────────
// Stock transaction simulators (Properties 1–4)
// ────────────────────────────────────────────────────────────

if (!function_exists('simulateMasuk')) {
    /**
     * Property 1: stok_after = s + n, always non-negative.
     */
    function simulateMasuk(int $currentStock, int $jumlah): array
    {
        if ($jumlah < 1 || $jumlah > 999999) {
            return ['success' => false, 'http_code' => 400, 'stok' => $currentStock];
        }
        return ['success' => true, 'http_code' => 201, 'stok' => $currentStock + $jumlah];
    }
}

if (!function_exists('simulateKeluar')) {
    /**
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
        return ['success' => true, 'http_code' => 201, 'stok' => $currentStock - $jumlah];
    }
}

if (!function_exists('simulateDeleteMasuk')) {
    /**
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
}

if (!function_exists('simulateDeleteKeluar')) {
    /**
     * Property 4: stok = s + n, always succeeds.
     */
    function simulateDeleteKeluar(int $currentStock, int $jumlah): array
    {
        return ['success' => true, 'http_code' => 200, 'stok' => $currentStock + $jumlah];
    }
}

// ────────────────────────────────────────────────────────────
// Auth / role simulators (Properties 6–7)
// ────────────────────────────────────────────────────────────

if (!function_exists('simulateAuthCheck')) {
    /**
     * Property 6: no session → HTTP 401.
     */
    function simulateAuthCheck(?int $userId): array
    {
        if ($userId === null) {
            return ['http_code' => 401, 'success' => false];
        }
        return ['http_code' => 200, 'success' => true];
    }
}

if (!function_exists('simulateRoleCheck')) {
    /**
     * Property 7: non-superadmin on /api/admin/* → HTTP 403.
     */
    function simulateRoleCheck(?string $role): array
    {
        if ($role !== 'superadmin') {
            return ['http_code' => 403, 'success' => false];
        }
        return ['http_code' => 200, 'success' => true];
    }
}

// ────────────────────────────────────────────────────────────
// Report filter (Property 10)
// ────────────────────────────────────────────────────────────

if (!function_exists('filterReportByDateRange')) {
    /**
     * Property 10: inclusive date range filter.
     */
    function filterReportByDateRange(array $records, string $tanggalMulai, string $tanggalSelesai): array
    {
        return array_values(array_filter($records, function ($r) use ($tanggalMulai, $tanggalSelesai) {
            return $r['tanggal'] >= $tanggalMulai && $r['tanggal'] <= $tanggalSelesai;
        }));
    }
}

// ────────────────────────────────────────────────────────────
// CSV generator (Property 11)
// ────────────────────────────────────────────────────────────

if (!function_exists('generateCsvInMemory')) {
    /**
     * Property 11: CSV round-trip. No BOM, no file download — testable in memory.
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
}

// ────────────────────────────────────────────────────────────
// Login simulator (Property 12)
// ────────────────────────────────────────────────────────────

if (!function_exists('simulateLogin')) {
    /**
     * Property 12: invalid credentials → HTTP 401, no session.
     */
    function simulateLogin(string $inputUsername, string $inputPassword, array $adminTable): array
    {
        foreach ($adminTable as $admin) {
            if ($admin['username'] === $inputUsername) {
                if (password_verify($inputPassword, $admin['password_hash'])) {
                    return ['http_code' => 200, 'session_created' => true];
                }
                return ['http_code' => 401, 'session_created' => false];
            }
        }
        return ['http_code' => 401, 'session_created' => false];
    }
}
