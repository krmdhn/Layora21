<?php
/**
 * AdminUnitTest.php — Unit tests for Kelola Admin module (task 16.3)
 *
 * Covers:
 *  - Test akses dengan role bukan superadmin → HTTP 403          (Req 8.3)
 *  - Test tambah admin sukses → HTTP 201, password tidak dikembalikan (Req 8.6)
 *  - Test tambah admin dengan username duplikat → HTTP 409        (Req 8.8)
 *  - Test hapus akun diri sendiri → HTTP 403                      (Req 8.13)
 *  - Test update password baru → di-hash bcrypt sebelum disimpan  (Req 8.10)
 *
 * Feature: layora21-logistics-system
 * Requirements: 8.3, 8.6, 8.8, 8.10, 8.13
 */

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

// ────────────────────────────────────────────────────────────
// Simulation helpers specific to Admin CRUD (no DB, no HTTP)
// ────────────────────────────────────────────────────────────

/**
 * Simulate the role guard check used by admin_only.php.
 * Property 7 — re-used here for admin endpoint access control.
 *
 * @param string|null $role Session role of the requester
 * @return array{ http_code: int, success: bool, message: string }
 */
function simulateAdminAccess(?string $role): array
{
    if ($role !== 'superadmin') {
        return [
            'http_code' => 403,
            'success'   => false,
            'message'   => 'Anda tidak memiliki akses ke modul ini.',
        ];
    }
    return ['http_code' => 200, 'success' => true, 'message' => ''];
}

/**
 * Simulate POST /api/admin/create.php
 *
 * Validates input, checks for duplicate username, hashes password with bcrypt,
 * and returns a response array. The response NEVER includes the raw password.
 *
 * @param array  $data          Request payload (username, password, nama, role)
 * @param array  $existingUsers In-memory table of existing admin rows keyed by username
 * @return array{ http_code: int, success: bool, data: array|null, message: string }
 */
function simulateAdminCreate(array $data, array $existingUsers): array
{
    // --- Required field validation (Req 8.7) ---
    foreach (['username', 'password', 'nama', 'role'] as $field) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            return [
                'http_code' => 400,
                'success'   => false,
                'data'      => null,
                'message'   => "Field wajib tidak boleh kosong: $field",
            ];
        }
    }

    $username = trim((string) $data['username']);
    $password = (string) $data['password'];
    $nama     = trim((string) $data['nama']);
    $role     = trim((string) $data['role']);

    // --- Length validation (Req 8.6) ---
    if (strlen($username) > 50) {
        return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'username melebihi panjang maksimum.'];
    }
    if (strlen($password) < 8) {
        return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'Password minimal 8 karakter.'];
    }
    if (strlen($nama) > 100) {
        return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'nama melebihi panjang maksimum.'];
    }
    if (!in_array($role, ['admin', 'superadmin'], true)) {
        return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'Peran tidak valid.'];
    }

    // --- Duplicate username check (Req 8.8) ---
    if (isset($existingUsers[$username])) {
        return [
            'http_code' => 409,
            'success'   => false,
            'data'      => null,
            'message'   => 'Username sudah digunakan.',
        ];
    }

    // --- Hash password with bcrypt (Req 8.6) ---
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // --- Build response: NEVER include raw or hashed password (Req 8.5) ---
    $newId   = count($existingUsers) + 1;
    $responseData = [
        'id_admin' => $newId,
        'username' => $username,
        'nama'     => $nama,
        'role'     => $role,
        // password intentionally omitted
    ];

    return [
        'http_code'      => 201,
        'success'        => true,
        'data'           => $responseData,
        'message'        => 'Admin berhasil ditambahkan.',
        '_hashed_pw_for_test' => $hashedPassword, // exposed only for hash verification tests
    ];
}

/**
 * Simulate DELETE /api/admin/delete.php
 *
 * @param int   $idToDelete   ID of the admin to delete
 * @param int   $sessionUserId ID of the currently logged-in user ($_SESSION['user_id'])
 * @param array $adminTable   In-memory table of existing admins [id_admin => [...]]
 * @return array{ http_code: int, success: bool, message: string }
 */
function simulateAdminDelete(int $idToDelete, int $sessionUserId, array $adminTable): array
{
    // --- Check ID exists (Req 8.11) ---
    if (!isset($adminTable[$idToDelete])) {
        return ['http_code' => 404, 'success' => false, 'message' => 'Admin tidak ditemukan.'];
    }

    // --- Prevent self-deletion (Req 8.13) ---
    if ($idToDelete === $sessionUserId) {
        return [
            'http_code' => 403,
            'success'   => false,
            'message'   => 'Akun yang sedang aktif tidak dapat dihapus.',
        ];
    }

    return ['http_code' => 200, 'success' => true, 'message' => 'Admin berhasil dihapus.'];
}

/**
 * Simulate PUT /api/admin/update.php
 *
 * @param int   $idToUpdate ID of admin to update
 * @param array $data       Request payload (may include password, nama, role)
 * @param array $adminTable In-memory table [id_admin => ['password_hash' => ..., ...]]
 * @return array{ http_code: int, success: bool, message: string, data: array|null,
 *                _new_hash_for_test?: string }
 */
function simulateAdminUpdate(int $idToUpdate, array $data, array $adminTable): array
{
    if (!isset($adminTable[$idToUpdate])) {
        return ['http_code' => 404, 'success' => false, 'data' => null, 'message' => 'Admin tidak ditemukan.'];
    }

    $fields = [];
    $result = $adminTable[$idToUpdate];

    // --- Validate and apply nama ---
    if (!empty($data['nama'])) {
        $nama = trim((string) $data['nama']);
        if (strlen($nama) > 100) {
            return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'nama melebihi panjang maksimum.'];
        }
        $fields[] = 'nama';
        $result['nama'] = $nama;
    }

    // --- Validate and apply role ---
    if (!empty($data['role'])) {
        $role = trim((string) $data['role']);
        if (!in_array($role, ['admin', 'superadmin'], true)) {
            return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'Peran tidak valid.'];
        }
        $fields[] = 'role';
        $result['role'] = $role;
    }

    // --- Hash new password if provided (Req 8.10) ---
    $newHash = null;
    if (isset($data['password']) && $data['password'] !== '') {
        $password = (string) $data['password'];
        if (strlen($password) < 8) {
            return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'Password minimal 8 karakter.'];
        }
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $fields[] = 'password';
        $result['password_hash'] = $newHash;
    }

    if (empty($fields)) {
        return ['http_code' => 400, 'success' => false, 'data' => null, 'message' => 'Tidak ada data yang diubah.'];
    }

    // Response must not include password/hash
    $responseData = [
        'id_admin'   => $idToUpdate,
        'username'   => $result['username'],
        'nama'       => $result['nama'],
        'role'       => $result['role'],
        'created_at' => $result['created_at'] ?? '2024-01-01 00:00:00',
    ];

    $response = [
        'http_code' => 200,
        'success'   => true,
        'data'      => $responseData,
        'message'   => 'Admin berhasil diperbarui.',
    ];

    if ($newHash !== null) {
        $response['_new_hash_for_test'] = $newHash;
    }

    return $response;
}


// ════════════════════════════════════════════════════════════
// TEST CLASS
// ════════════════════════════════════════════════════════════

/**
 * Unit tests for Kelola Admin module — task 16.3
 * Requirements: 8.3, 8.6, 8.8, 8.10, 8.13
 */
class AdminUnitTest extends TestCase
{
    // ── Shared fixtures ─────────────────────────────────────

    /** @var array<int, array> In-memory admin table */
    private array $adminTable;

    /** @var array<string, array> In-memory admin map keyed by username (for create) */
    private array $existingUsers;

    protected function setUp(): void
    {
        $this->adminTable = [
            1 => [
                'id_admin'      => 1,
                'username'      => 'superadmin_user',
                'nama'          => 'Super Administrator',
                'role'          => 'superadmin',
                'password_hash' => password_hash('adminpass123', PASSWORD_BCRYPT),
                'created_at'    => '2024-01-01 08:00:00',
            ],
            2 => [
                'id_admin'      => 2,
                'username'      => 'staff_user',
                'nama'          => 'Staff Gudang',
                'role'          => 'admin',
                'password_hash' => password_hash('staffpass123', PASSWORD_BCRYPT),
                'created_at'    => '2024-01-02 08:00:00',
            ],
        ];

        $this->existingUsers = [
            'superadmin_user' => $this->adminTable[1],
            'staff_user'      => $this->adminTable[2],
        ];
    }


    // ── 1. Akses dengan role bukan superadmin → HTTP 403 ────
    // Validates: Requirement 8.3

    /**
     * Any non-superadmin role must receive HTTP 403 when accessing /api/admin/*.
     */
    public function testNonSuperadminRoleReturns403(): void
    {
        $nonSuperadminRoles = ['admin', 'user', 'guest', 'manager', null, '', 'SUPERADMIN', 'Admin'];

        foreach ($nonSuperadminRoles as $role) {
            $result = simulateAdminAccess($role);
            $this->assertSame(
                403,
                $result['http_code'],
                "Role '$role' must be denied with HTTP 403 on admin endpoints"
            );
            $this->assertFalse($result['success'], "Non-superadmin must not succeed");
            $this->assertStringContainsString(
                'tidak memiliki akses',
                $result['message'],
                "Error message must explain lack of access"
            );
        }
    }

    /**
     * Only the exact string 'superadmin' must be allowed — case-sensitive.
     */
    public function testOnlySuperadminRoleIsAllowed(): void
    {
        $result = simulateAdminAccess('superadmin');
        $this->assertSame(200, $result['http_code']);
        $this->assertTrue($result['success']);
    }

    /**
     * Verify the actual admin_only.php middleware checks role and returns 403.
     * This ensures the file-level implementation matches the tested logic.
     * Validates: Requirement 8.3
     */
    public function testAdminOnlyMiddlewareFileEnforces403(): void
    {
        $content = file_get_contents(__DIR__ . '/../middleware/admin_only.php');
        $this->assertStringContainsString('superadmin', $content,  'admin_only.php must check for superadmin role');
        $this->assertStringContainsString('403',        $content,  'admin_only.php must return HTTP 403');
        $this->assertStringContainsString('$_SESSION[\'role\']', $content, 'admin_only.php must read role from $_SESSION');
        $this->assertStringContainsString('exit',       $content,  'admin_only.php must exit after rejection');
    }

    /**
     * All admin endpoint PHP files must require admin_only middleware.
     * Validates: Requirement 8.3
     */
    public function testAllAdminEndpointsRequireAdminOnlyMiddleware(): void
    {
        $adminDir   = __DIR__ . '/../api/admin';
        $iterator   = new DirectoryIterator($adminDir);
        $filesFound = 0;

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $this->assertStringContainsString(
                'admin_only.php',
                $content,
                "Admin endpoint {$file->getFilename()} must require admin_only.php middleware"
            );
            $filesFound++;
        }

        $this->assertGreaterThanOrEqual(
            4,
            $filesFound,
            'Should have found at least 4 admin endpoint files (list, create, update, delete)'
        );
    }


    // ── 2. Tambah admin sukses → HTTP 201, password tidak dikembalikan ──
    // Validates: Requirements 8.6, 8.5

    /**
     * A valid create request must return HTTP 201 with user data but WITHOUT password.
     * Validates: Requirements 8.6, 8.5
     */
    public function testCreateAdminSuccessReturns201WithoutPassword(): void
    {
        $payload = [
            'username' => 'new_staff',
            'password' => 'securepassword99',
            'nama'     => 'Staff Baru',
            'role'     => 'admin',
        ];

        $result = simulateAdminCreate($payload, $this->existingUsers);

        $this->assertSame(201, $result['http_code'], 'Successful create must return HTTP 201');
        $this->assertTrue($result['success']);
        $this->assertSame('Admin berhasil ditambahkan.', $result['message']);

        // Verify response data fields present
        $this->assertArrayHasKey('id_admin',  $result['data']);
        $this->assertArrayHasKey('username',  $result['data']);
        $this->assertArrayHasKey('nama',      $result['data']);
        $this->assertArrayHasKey('role',      $result['data']);

        // CRITICAL: password must NOT be in the response (Req 8.5)
        $this->assertArrayNotHasKey('password',        $result['data'], 'Response must not contain raw password');
        $this->assertArrayNotHasKey('password_hash',   $result['data'], 'Response must not contain hashed password');

        // Verify returned values match input
        $this->assertSame('new_staff', $result['data']['username']);
        $this->assertSame('Staff Baru', $result['data']['nama']);
        $this->assertSame('admin',     $result['data']['role']);
    }

    /**
     * Both 'admin' and 'superadmin' are valid roles for creation.
     */
    public function testCreateAdminWithSuperadminRoleSucceeds(): void
    {
        $payload = [
            'username' => 'new_superadmin',
            'password' => 'supersecure123',
            'nama'     => 'Super Baru',
            'role'     => 'superadmin',
        ];

        $result = simulateAdminCreate($payload, $this->existingUsers);

        $this->assertSame(201, $result['http_code']);
        $this->assertSame('superadmin', $result['data']['role']);
        $this->assertArrayNotHasKey('password', $result['data']);
    }

    /**
     * The list endpoint must not return the password field.
     * Validates: Requirement 8.5
     */
    public function testListAdminEndpointExcludesPasswordField(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/list.php');
        // The SELECT query should NOT include 'password' column
        $this->assertStringNotContainsString(
            'SELECT *',
            $content,
            'list.php must not use SELECT * (which would expose password)'
        );
        $this->assertStringContainsString(
            'password',
            strtolower($content),
            'list.php should explicitly avoid password in SELECT'
        );
        // Verify it selects specific columns without password
        $this->assertMatchesRegularExpression(
            '/SELECT\s+id_admin.*username.*nama.*role.*created_at/s',
            $content,
            'list.php must explicitly select id_admin, username, nama, role, created_at (no password)'
        );
    }

    /**
     * create.php must hash with bcrypt and not store plaintext.
     * Validates: Requirement 8.6
     */
    public function testCreateEndpointFileUsesPasswordHash(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/create.php');
        $this->assertStringContainsString(
            'password_hash',
            $content,
            'create.php must call password_hash() to hash the password'
        );
        $this->assertStringContainsString(
            'PASSWORD_BCRYPT',
            $content,
            'create.php must use PASSWORD_BCRYPT algorithm'
        );
        // Verify the hashed value is used in the INSERT (not raw password)
        $this->assertStringContainsString(
            '$hashedPassword',
            $content,
            'create.php must use the hashed variable in INSERT'
        );
    }


    // ── 3. Tambah admin dengan username duplikat → HTTP 409 ──
    // Validates: Requirement 8.8

    /**
     * Creating an admin with a username that already exists must return HTTP 409.
     * Validates: Requirement 8.8
     */
    public function testCreateAdminWithDuplicateUsernameReturns409(): void
    {
        $payload = [
            'username' => 'superadmin_user',  // already exists
            'password' => 'newpassword123',
            'nama'     => 'Duplicate Name',
            'role'     => 'admin',
        ];

        $result = simulateAdminCreate($payload, $this->existingUsers);

        $this->assertSame(409, $result['http_code'], 'Duplicate username must return HTTP 409');
        $this->assertFalse($result['success']);
        $this->assertNull($result['data'], 'No data should be returned on duplicate error');
        $this->assertStringContainsString('sudah digunakan', $result['message']);
    }

    /**
     * Duplicate check is case-sensitive (matches the backend VARCHAR UNIQUE constraint).
     * 'Staff_User' is different from 'staff_user'.
     */
    public function testDuplicateUsernameCheckIsCaseSensitiveInSimulation(): void
    {
        // 'staff_user' exists; 'Staff_User' (different case) should not conflict
        $payload = [
            'username' => 'Staff_User',  // different case from 'staff_user'
            'password' => 'anotherpass99',
            'nama'     => 'Different Case',
            'role'     => 'admin',
        ];

        $result = simulateAdminCreate($payload, $this->existingUsers);
        // In PHP simulation (strict string match), this should succeed
        $this->assertSame(201, $result['http_code'], 'Different-case username should be allowed in PHP simulation');
    }

    /**
     * The create.php file must implement the duplicate-username check and return 409.
     * Validates: Requirement 8.8
     */
    public function testCreateEndpointFileChecksForDuplicateUsername(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/create.php');
        $this->assertStringContainsString('409', $content, 'create.php must return HTTP 409 for duplicate username');
        $this->assertStringContainsString('username', $content, 'create.php must check username field');
        $this->assertStringContainsString(
            'sudah digunakan',
            $content,
            'create.php must return an appropriate duplicate error message'
        );
    }


    // ── 4. Hapus akun diri sendiri → HTTP 403 ───────────────
    // Validates: Requirement 8.13

    /**
     * Deleting the currently logged-in account must be rejected with HTTP 403.
     * Validates: Requirement 8.13
     */
    public function testDeleteOwnAccountReturns403(): void
    {
        $sessionUserId = 1; // user is logged in as admin ID 1
        $result = simulateAdminDelete($sessionUserId, $sessionUserId, $this->adminTable);

        $this->assertSame(403, $result['http_code'], 'Self-deletion must return HTTP 403');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('tidak dapat dihapus', $result['message']);
    }

    /**
     * Deleting a different admin's account must succeed.
     */
    public function testDeleteOtherAccountSucceeds(): void
    {
        $sessionUserId   = 1; // logged in as ID 1
        $targetId        = 2; // deleting ID 2

        $result = simulateAdminDelete($targetId, $sessionUserId, $this->adminTable);

        $this->assertSame(200, $result['http_code'], 'Deleting another admin should return HTTP 200');
        $this->assertTrue($result['success']);
    }

    /**
     * Deleting a non-existent admin ID must return 404.
     */
    public function testDeleteNonExistentAdminReturns404(): void
    {
        $result = simulateAdminDelete(9999, 1, $this->adminTable);
        $this->assertSame(404, $result['http_code']);
        $this->assertFalse($result['success']);
    }

    /**
     * The self-deletion check applies regardless of which admin is the session owner.
     */
    public function testSelfDeletionProtectionWorksForAnyAdminId(): void
    {
        foreach (array_keys($this->adminTable) as $id) {
            $result = simulateAdminDelete($id, $id, $this->adminTable);
            $this->assertSame(
                403,
                $result['http_code'],
                "Admin $id must not be able to delete their own account"
            );
        }
    }

    /**
     * delete.php must have the self-deletion guard that returns 403.
     * Validates: Requirement 8.13
     */
    public function testDeleteEndpointFileHasSelfDeletionGuard(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/delete.php');
        $this->assertStringContainsString(
            '403',
            $content,
            'delete.php must return HTTP 403 for self-deletion'
        );
        $this->assertStringContainsString(
            '$_SESSION[\'user_id\']',
            $content,
            'delete.php must compare against $_SESSION[\'user_id\']'
        );
        $this->assertStringContainsString(
            'tidak dapat dihapus',
            $content,
            'delete.php must include appropriate self-deletion error message'
        );
    }


    // ── 5. Update password baru → di-hash bcrypt sebelum disimpan ──
    // Validates: Requirement 8.10

    /**
     * When a new password is provided on update, it must be stored as a bcrypt hash.
     * Validates: Requirement 8.10
     */
    public function testUpdatePasswordIsHashedWithBcrypt(): void
    {
        $newPlainPassword = 'newSecurePass99';

        $result = simulateAdminUpdate(2, ['password' => $newPlainPassword], $this->adminTable);

        $this->assertSame(200, $result['http_code'], 'Password update must return HTTP 200');
        $this->assertTrue($result['success']);

        // Verify the hash was generated (exposed via _new_hash_for_test in simulation)
        $this->assertArrayHasKey('_new_hash_for_test', $result, 'Test helper must expose the new hash');
        $newHash = $result['_new_hash_for_test'];

        // The hash must verify correctly against the plaintext
        $this->assertTrue(
            password_verify($newPlainPassword, $newHash),
            'Bcrypt hash must verify against the original plaintext password'
        );

        // Ensure it's actually a bcrypt hash (cost-10 prefix)
        $this->assertStringStartsWith(
            '$2y$',
            $newHash,
            'Stored hash must use bcrypt algorithm ($2y$ prefix)'
        );
    }

    /**
     * The update response must not expose the hashed password.
     * Validates: Requirement 8.5 (applied to update as well)
     */
    public function testUpdateResponseDoesNotExposePassword(): void
    {
        $result = simulateAdminUpdate(2, ['password' => 'freshpass99'], $this->adminTable);

        $this->assertSame(200, $result['http_code']);
        $this->assertArrayNotHasKey('password',      $result['data'], 'Update response must not contain raw password');
        $this->assertArrayNotHasKey('password_hash', $result['data'], 'Update response must not contain hashed password');
    }

    /**
     * If password field is empty/absent in update payload, password must not be changed.
     * Validates: Requirement 8.10 (only if provided and non-empty)
     */
    public function testUpdateWithNoPasswordDoesNotChangePassword(): void
    {
        // Update only the nama — no password field
        $result = simulateAdminUpdate(2, ['nama' => 'Nama Baru'], $this->adminTable);

        $this->assertSame(200, $result['http_code']);
        $this->assertArrayNotHasKey('_new_hash_for_test', $result, 'No new hash should be generated when password not provided');
        $this->assertSame('Nama Baru', $result['data']['nama']);
    }

    /**
     * update.php must use password_hash with PASSWORD_BCRYPT for new passwords.
     * Validates: Requirement 8.10
     */
    public function testUpdateEndpointFileHashesNewPassword(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/update.php');
        $this->assertStringContainsString(
            'password_hash',
            $content,
            'update.php must call password_hash() when updating the password'
        );
        $this->assertStringContainsString(
            'PASSWORD_BCRYPT',
            $content,
            'update.php must use PASSWORD_BCRYPT algorithm'
        );
    }

    /**
     * A short password (< 8 chars) must be rejected with HTTP 400 on update.
     */
    public function testUpdateRejectsPasswordShorterThan8Characters(): void
    {
        $result = simulateAdminUpdate(2, ['password' => 'short'], $this->adminTable);
        $this->assertSame(400, $result['http_code']);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('minimal 8 karakter', $result['message']);
    }

    /**
     * update.php must NOT store plaintext — it must only store the hashed value.
     */
    public function testUpdateEndpointFileStoresHashNotPlaintext(): void
    {
        $content = file_get_contents(__DIR__ . '/../api/admin/update.php');
        // The raw $password variable must not be passed into the SQL directly
        // Instead, the hash result should be stored
        $this->assertStringContainsString(
            'password_hash(',
            $content,
            'update.php must call password_hash() to produce the stored value'
        );
        // Ensure the hashed value (not raw) is used in UPDATE
        // The pattern: `$fields[] = 'password = ?'; $params[] = password_hash(...)`
        $this->assertMatchesRegularExpression(
            '/password_hash\s*\(\s*\$password/',
            $content,
            'update.php must hash the $password variable before storing'
        );
    }


    // ── Additional validation edge cases ────────────────────

    /**
     * Create must reject if password is shorter than 8 characters.
     * Validates: Requirement 8.6
     */
    public function testCreateRejectsShortPassword(): void
    {
        $payload = ['username' => 'user_new', 'password' => 'short', 'nama' => 'Name', 'role' => 'admin'];
        $result  = simulateAdminCreate($payload, $this->existingUsers);
        $this->assertSame(400, $result['http_code']);
        $this->assertStringContainsString('minimal 8 karakter', $result['message']);
    }

    /**
     * Create must reject missing required fields.
     * Validates: Requirement 8.7
     */
    public function testCreateRejectsMissingRequiredFields(): void
    {
        // Missing password
        $result = simulateAdminCreate(['username' => 'x', 'nama' => 'X', 'role' => 'admin'], $this->existingUsers);
        $this->assertSame(400, $result['http_code']);

        // Missing username
        $result = simulateAdminCreate(['password' => 'pass12345', 'nama' => 'X', 'role' => 'admin'], $this->existingUsers);
        $this->assertSame(400, $result['http_code']);

        // Missing role
        $result = simulateAdminCreate(['username' => 'y', 'password' => 'pass12345', 'nama' => 'X'], $this->existingUsers);
        $this->assertSame(400, $result['http_code']);
    }

    /**
     * Create must reject an invalid role value.
     * Validates: Requirement 8.7
     */
    public function testCreateRejectsInvalidRole(): void
    {
        $payload = ['username' => 'user2', 'password' => 'pass12345', 'nama' => 'Name', 'role' => 'superuser'];
        $result  = simulateAdminCreate($payload, $this->existingUsers);
        $this->assertSame(400, $result['http_code']);
        $this->assertStringContainsString('tidak valid', $result['message']);
    }
}
