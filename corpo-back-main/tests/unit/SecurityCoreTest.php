<?php

namespace Tests\Unit;

use App\Database\Seeds\InitialSetupSeeder;
use App\Models\Security\UserModel;
use App\Services\AuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SecurityCoreTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';
    protected $seed = InitialSetupSeeder::class;

    protected string $token;
    protected string $adminUuid;

    protected function setUp(): void
    {
        parent::setUp();

        $userModel = new UserModel();
        $admin = $userModel->where('email', 'admin@corpo.com')->first();
        $this->adminUuid = $admin['uuid'];

        $auth = new AuthService();
        $this->token = $auth->generateToken([
            'sub'   => $this->adminUuid,
            'email' => 'admin@corpo.com',
            'role'  => 'Administrador',
        ]);
    }

    public function testListRolesReturnsPermissionsArray(): void
    {
        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/roles');

        $result->assertStatus(200);
        $data = json_decode($result->getJSON(), true)['data'];
        $this->assertNotEmpty($data);
        $this->assertArrayHasKey('permissions', $data[0]);
        $this->assertTrue($data[0]['permissions']['create']);
    }

    public function testCreateAndUpdateRole(): void
    {
        // 1. Create role with specific permissions
        $createRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'        => 'Auditor',
            'permissions' => [
                'create' => false,
                'update' => false,
                'delete' => false,
            ],
        ]))->post('api/v1/roles');

        $createRes->assertStatus(201);
        $role = json_decode($createRes->getJSON(), true)['data'];
        $this->assertEquals('Auditor', $role['name']);
        $this->assertFalse($role['permissions']['create']);

        // 2. Update role
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'        => 'Auditor Senior',
            'permissions' => [
                'create' => true,
            ],
        ]))->put('api/v1/roles/' . $role['uuid']);

        $updateRes->assertStatus(200);
        $updated = json_decode($updateRes->getJSON(), true)['data'];
        $this->assertEquals('Auditor Senior', $updated['name']);
        $this->assertTrue($updated['permissions']['create']);
    }

    public function testUserLifecycleAndAuditLog(): void
    {
        // Get Admin role UUID
        $rolesRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/roles');
        $roles = json_decode($rolesRes->getJSON(), true)['data'];
        $roleUuid = $roles[0]['uuid'];

        // 1. Create operator user
        $userRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'     => 'Carlos Operador',
            'email'    => 'carlos@corpo.com',
            'password' => 'Carlos2026*',
            'fk_rol'   => $roleUuid,
        ]))->post('api/v1/users');

        $userRes->assertStatus(201);
        $userData = json_decode($userRes->getJSON(), true)['data'];
        $this->assertEquals('Carlos Operador', $userData['name']);
        $this->assertEquals('carlos@corpo.com', $userData['email']);
        $this->assertArrayNotHasKey('password', $userData);
        $this->assertNotNull($userData['preference']);

        // 2. Reject duplicate email
        $dupRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'     => 'Otro Carlos',
            'email'    => 'carlos@corpo.com',
            'password' => 'Otro123*',
            'fk_rol'   => $roleUuid,
        ]))->post('api/v1/users');
        $dupRes->assertStatus(400);

        // 3. Update user
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Carlos Supervisor',
        ]))->put('api/v1/users/' . $userData['uuid']);
        $updateRes->assertStatus(200);

        // 4. Update UI preferences
        $prefRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'layout_type' => 'compact',
            'theme_color' => 'dark',
        ]))->put('api/v1/preferences');
        $prefRes->assertStatus(200);
        $prefData = json_decode($prefRes->getJSON(), true)['data'];
        $this->assertEquals('compact', $prefData['layout_type']);
        $this->assertEquals('dark', $prefData['theme_color']);

        // 5. Delete created user
        $delUser = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/users/' . $userData['uuid']);
        $delUser->assertStatus(200);

        // 6. Verify audit logs recorded the actions
        $auditRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/audit-logs');
        $auditRes->assertStatus(200);
        $auditLogs = json_decode($auditRes->getJSON(), true)['data'];
        $this->assertNotEmpty($auditLogs);
    }
}
