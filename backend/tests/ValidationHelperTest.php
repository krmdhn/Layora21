<?php
/**
 * ValidationHelperTest.php — Unit tests for validation.php helpers.
 * Feature: layora21-logistics-system
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../helpers/validation.php';

class ValidationHelperTest extends TestCase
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
