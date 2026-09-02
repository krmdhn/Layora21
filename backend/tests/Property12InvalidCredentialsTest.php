<?php
/**
 * Property12InvalidCredentialsTest.php
 *
 * Feature: layora21-logistics-system, Property 12: invalid credentials rejected
 * Validates: Requirements 1.4
 *
 * For any invalid username/password combination, the login endpoint
 * SHALL return HTTP 401 and SHALL NOT create a session.
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/helpers/TestHelpers.php';

class Property12InvalidCredentialsTest extends TestCase
{
    /** @var array<int, array{username: string, password_hash: string}> */
    private array $adminTable = [];

    protected function setUp(): void
    {
        $this->adminTable = [
            ['username' => 'admin',    'password_hash' => password_hash('password123', PASSWORD_BCRYPT)],
            ['username' => 'karyawan', 'password_hash' => password_hash('secret456',   PASSWORD_BCRYPT)],
        ];
    }

    /**
     * Tag: Feature: layora21-logistics-system, Property 12: invalid credentials rejected
     * Validates: Requirements 1.4
     * Runs 100 iterations — all invalid credentials must return 401 with no session.
     */
    public function testProperty12InvalidCredentialRejection(): void
    {
        $iterations = 100;

        $invalidUsernamePatterns = [
            'nonexistent', 'admin_fake', 'ADMIN', 'root', 'user',
            '', 'admin123', 'test', 'hacker', 'superadmin_bad',
        ];

        $invalidPasswordPatterns = [
            'wrong', 'PASSWORD123', '123456', '', 'password',
            'admin', 'hackedpassword', 'wrongpass99', 'notright', 'fakepass',
        ];

        for ($i = 0; $i < $iterations; $i++) {
            if ($i % 2 === 0) {
                // Nonexistent username
                $username = $invalidUsernamePatterns[$i % count($invalidUsernamePatterns)];
                $password = $invalidPasswordPatterns[$i % count($invalidPasswordPatterns)];

                // Ensure username doesn't accidentally exist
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

            $this->assertSame(401, $result['http_code'],
                "Invalid credentials for '$username' must return 401 (iteration $i)");
            $this->assertFalse($result['session_created'],
                "No session must be created for invalid credentials (iteration $i)");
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

    /**
     * Verify login.php uses password_verify() against bcrypt hash.
     * Validates: Requirements 1.4, 1.6
     */
    public function testProperty12LoginEndpointUsesPasswordVerify(): void
    {
        $loginContent = file_get_contents(__DIR__ . '/../api/auth/login.php');
        $this->assertStringContainsString(
            'password_verify',
            $loginContent,
            'login.php must use password_verify() to check credentials (Requirement 1.6)'
        );
        $this->assertStringContainsString(
            '401',
            $loginContent,
            'login.php must return HTTP 401 for invalid credentials (Requirement 1.4)'
        );
    }
}
