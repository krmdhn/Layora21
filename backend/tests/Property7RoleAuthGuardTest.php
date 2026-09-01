<?php
/**
 * Property7RoleAuthGuardTest.php
 *
 * Feature: layora21-logistics-system, Property 7: role authorization guard
 * Validates: Requirements 8.3
 *
 * For any HTTP request to /api/admin/*, if session role != 'superadmin' → HTTP 403.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property7RoleAuthGuardTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 7: role authorization guard
     * Validates: Requirements 8.3
     * Runs 100 iterations with various non-superadmin roles.
     */
    public function testProperty7RoleAuthorizationGuard(): void
    {
        $iterations = 100;

        $nonSuperadminRoles = [
            'admin', 'user', null, '', 'SUPERADMIN',
            'Admin', 'guest', 'manager', 'staff',
            'Super Admin', 'super_admin', 'root',
        ];

        for ($i = 0; $i < $iterations; $i++) {
            $role   = $nonSuperadminRoles[$i % count($nonSuperadminRoles)];
            $result = simulateRoleCheck($role);
            $this->assertSame(403, $result['http_code'], "Role '$role' must be denied with 403 (iteration $i)");
            $this->assertFalse($result['success'],        "Non-superadmin role must be denied");
        }
    }

    public function testProperty7SuperadminAllowed(): void
    {
        $result = simulateRoleCheck('superadmin');
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);
    }

    public function testProperty7RoleCaseSensitive(): void
    {
        // 'SUPERADMIN' and 'Superadmin' are not valid — only 'superadmin'
        $this->assertSame(403, simulateRoleCheck('SUPERADMIN')['http_code']);
        $this->assertSame(403, simulateRoleCheck('Superadmin')['http_code']);
        $this->assertSame(403, simulateRoleCheck('super admin')['http_code']);
    }

    public function testProperty7AdminOnlyMiddlewareContent(): void
    {
        $adminOnlyContent = file_get_contents(__DIR__ . '/../middleware/admin_only.php');
        $this->assertStringContainsString('superadmin', $adminOnlyContent, 'admin_only.php must check for superadmin role');
        $this->assertStringContainsString('403', $adminOnlyContent, 'admin_only.php must return 403');
        $this->assertStringContainsString('$_SESSION[\'role\']', $adminOnlyContent, 'admin_only.php must check $_SESSION role');
    }

    public function testProperty7AllAdminEndpointsRequireAdminOnly(): void
    {
        $adminDir = __DIR__ . '/../api/admin';
        $this->assertDirectoryExists($adminDir, '/api/admin directory must exist');

        $apiFiles = new DirectoryIterator($adminDir);
        $checkedCount = 0;

        foreach ($apiFiles as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $this->assertStringContainsString(
                'admin_only.php',
                $content,
                "Admin endpoint {$file->getFilename()} must require admin_only middleware"
            );
            $checkedCount++;
        }

        $this->assertGreaterThan(0, $checkedCount, "Should have checked at least one admin endpoint");
    }
}
