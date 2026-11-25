<?php

namespace Tests\Unit;

use App\Database\Seeds\InitialSetupSeeder;
use App\Services\AuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class OrganizationTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';
    protected $seed = InitialSetupSeeder::class;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $auth = new AuthService();
        $this->token = $auth->generateToken([
            'sub'   => 'test-admin-uuid',
            'email' => 'admin@corpo.com',
            'role'  => 'Administrador',
        ]);
    }

    public function testListModulesReturnsSeededModules(): void
    {
        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/modules');

        $result->assertStatus(200);
        $result->assertJSONFragment([
            'status'  => 'success',
            'message' => 'Módulos obtenidos exitosamente',
        ]);
    }

    public function testCreateModuleSucceeds(): void
    {
        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Finanzas y Contabilidad',
        ]))->post('api/v1/modules');

        $result->assertStatus(201);
        $result->assertJSONFragment([
            'status'  => 'success',
            'message' => 'Módulo creado exitosamente',
        ]);
    }

    public function testCreateDuplicateModuleNameFails(): void
    {
        // 'Sistemas' is seeded by InitialSetupSeeder
        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Sistemas',
        ]))->post('api/v1/modules');

        $result->assertStatus(400);
        $result->assertJSONFragment([
            'status' => 'error',
        ]);
    }

    public function testDeleteModuleWithChildDepartmentsIsBlocked(): void
    {
        // Retrieve seeded 'Sistemas' module which has children
        $list = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/modules');

        $data = json_decode($list->getJSON(), true);
        $sistemasModule = null;
        foreach ($data['data'] as $mod) {
            if ($mod['name'] === 'Sistemas') {
                $sistemasModule = $mod;
                break;
            }
        }

        $this->assertNotNull($sistemasModule);

        // Attempt deletion
        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/modules/' . $sistemasModule['uuid']);

        $result->assertStatus(409);
        $result->assertJSONFragment([
            'status'  => 'error',
            'message' => 'No se pudo eliminar el módulo',
        ]);
    }

    public function testDepartmentsAndCoordinationsFlow(): void
    {
        // 1. Create independent module
        $modRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Operaciones',
        ]))->post('api/v1/modules');
        $modRes->assertStatus(201);
        $modData = json_decode($modRes->getJSON(), true)['data'];

        // 2. Create department under module
        $deptRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'      => 'Logística',
            'module_fk' => $modData['uuid'],
        ]))->post('api/v1/departments');
        $deptRes->assertStatus(201);
        $deptData = json_decode($deptRes->getJSON(), true)['data'];

        // 3. Create coordination under department
        $coordRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'          => 'Almacén Central',
            'department_fk' => $deptData['uuid'],
        ]))->post('api/v1/coordinations');
        $coordRes->assertStatus(201);
        $coordData = json_decode($coordRes->getJSON(), true)['data'];

        // 4. Verify coordination shows joined parent names
        $coordGet = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/coordinations/' . $coordData['uuid']);
        $coordGet->assertStatus(200);
        $fetchedCoord = json_decode($coordGet->getJSON(), true)['data'];
        $this->assertEquals('Almacén Central', $fetchedCoord['name']);
        $this->assertEquals('Logística', $fetchedCoord['department_name']);
        $this->assertEquals('Operaciones', $fetchedCoord['module_name']);

        // 5. Attempt deleting parent department (must fail because child coordination exists)
        $delDept = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/departments/' . $deptData['uuid']);
        $delDept->assertStatus(409);

        // 6. Delete child coordination (should succeed)
        $delCoord = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/coordinations/' . $coordData['uuid']);
        $delCoord->assertStatus(200);

        // 7. Delete department now that child is gone (should succeed)
        $delDeptNow = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/departments/' . $deptData['uuid']);
        $delDeptNow->assertStatus(200);

        // 8. Delete module (should succeed)
        $delModNow = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete('api/v1/modules/' . $modData['uuid']);
        $delModNow->assertStatus(200);
    }
}
