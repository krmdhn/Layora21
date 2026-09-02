<?php
/**
 * Property6AuthGuardTest.php
 *
 * Feature: layora21-logistics-system, Property 6: authentication guard
 * Validates: Requirements 12.1, 12.2, 9.4
 *
 * For any HTTP request to any API endpoint other than POST /api/auth/login.php,
 * if no valid session is present → HTTP 401, no business data returned.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property6AuthGuardTest extends TestCase
{
    /**
     * Tag: Feature: layora21-logistics-system, Property 6: authentication guard
     * Validates: Requirements 12.1, 12.2, 9.4
     * Runs 100 iterations — all requests without a session must return 401.
     */
    public function testProperty6AuthGuardNoSession(): void
    {
        $iterations = 100;

        for ($i = 0; $i < $iterations; $i++) {
            $result = simulateAuthCheck(null);
            $this->assertSame(401, $result['http_code'], "No session must return 401 (iteration $i)");
            $this->assertFalse($result['success'],       "Should not succeed without session (iteration $i)");
        }
    }

    public function testProperty6ValidSessionAllowed(): void
    {
        $result = simulateAuthCheck(1);
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);

        $result = simulateAuthCheck(42);
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);
    }

    public function testProperty6AuthMiddlewareExists(): void
    {
        $authFile = __DIR__ . '/../middleware/auth.php';
        $this->assertFileExists($authFile, 'auth.php middleware must exist');
    }

    public function testProperty6AuthMiddlewareContent(): void
    {
        $authContent = file_get_contents(__DIR__ . '/../middleware/auth.php');
        $this->assertStringContainsString('session_start()', $authContent, 'auth.php must call session_start()');
        $this->assertStringContainsString('$_SESSION[\'user_id\']', $authContent, 'auth.php must check user_id');
        $this->assertStringContainsString('401', $authContent, 'auth.php must return 401');
        $this->assertStringContainsString('Sesi tidak valid', $authContent, 'auth.php must have Indonesian error message');
    }

    public function testProperty6AllProtectedEndpointsRequireAuth(): void
    {
        $baseDir = __DIR__ . '/../api';

        $apiFiles = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir)
        );

        $skipped    = ['login.php', 'check.php']; // login and check handle their own session
        $checkedCount = 0;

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
                "Protected endpoint {$file->getFilename()} must require auth middleware"
            );
            $checkedCount++;
        }

        $this->assertGreaterThan(0, $checkedCount, "Should have checked at least one protected endpoint");
    }
}
