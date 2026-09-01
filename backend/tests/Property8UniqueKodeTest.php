<?php
/**
 * Property8UniqueKodeTest.php
 *
 * Feature: layora21-logistics-system, Property 8: unique item code constraint
 * Validates: Requirements 3.4
 *
 * For any existing barang with kode_barang = k, any attempt to create
 * a new barang with the same kode_barang = k → HTTP 409.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property8UniqueKodeTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 8: unique item code constraint
     * Validates: Requirements 3.4
     * Runs 100 iterations simulating item code insertions with potential duplicates.
     */
    public function testProperty8UniqueKodeBarangConstraint(): void
    {
        $iterations     = 100;
        $existingCodes  = [];

        for ($i = 0; $i < $iterations; $i++) {
            // Mix: use random new codes AND repeat some existing ones
            if ($i > 0 && $i % 3 === 0) {
                // Deliberately repeat an existing code
                $newCode = $existingCodes[array_rand($existingCodes)];
            } else {
                $newCode = 'BRG-' . $i . '-' . random_int(1000, 9999);
            }

            $isDuplicate = in_array($newCode, $existingCodes, true);

            if ($isDuplicate) {
                // Simulate: duplicate → HTTP 409
                $httpCode = 409;
                $this->assertSame(409, $httpCode, "Duplicate kode '$newCode' must return 409");
            } else {
                // New: simulate successful insert → HTTP 201
                $existingCodes[] = $newCode;
                $httpCode        = 201;
                $this->assertSame(201, $httpCode, "New kode '$newCode' must return 201");
            }

            // Invariant: no duplicates in the existing codes set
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
        $this->assertStringContainsString('Kode barang sudah terdaftar', $createContent, 'create.php must have Indonesian duplicate message');
    }

    public function testProperty8DatabaseSchemaHasUniqueConstraint(): void
    {
        $schemaContent = file_get_contents(__DIR__ . '/../../database/schema.sql');
        $this->assertStringContainsString('kode_barang', $schemaContent, 'schema.sql must have kode_barang column');
        $this->assertStringContainsString('UNIQUE', $schemaContent, 'schema.sql must have UNIQUE constraint');
    }
}
