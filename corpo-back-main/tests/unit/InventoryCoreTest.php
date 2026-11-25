<?php

namespace Tests\Unit;

use App\Database\Seeds\InitialSetupSeeder;
use App\Models\Organization\CoordinationModel;
use App\Models\Organization\DepartmentModel;
use App\Models\Organization\ModuleModel;
use App\Models\Security\UserModel;
use App\Services\AuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class InventoryCoreTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';
    protected $seed = InitialSetupSeeder::class;

    protected string $token;
    protected string $adminUuid;
    protected string $coordinationUuid;
    protected string $coordinationName;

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

        $coordModel = new CoordinationModel();
        $existingCoord = $coordModel->first();
        if (! $existingCoord) {
            $moduleModel = new ModuleModel();
            $deptModel = new DepartmentModel();
            $moduleUuid = $moduleModel->insert(['name' => 'Sede Central ' . bin2hex(random_bytes(4))]);
            $deptUuid = $deptModel->insert(['name' => 'Tecnología ' . bin2hex(random_bytes(4)), 'module_fk' => $moduleUuid]);
            $this->coordinationUuid = $coordModel->insert(['name' => 'Infraestructura ' . bin2hex(random_bytes(4)), 'department_fk' => $deptUuid]);
            $coord = $coordModel->where('uuid', $this->coordinationUuid)->first();
            $this->coordinationName = $coord['name'];
        } else {
            $this->coordinationUuid = $existingCoord['uuid'];
            $this->coordinationName = $existingCoord['name'];
        }
    }

    public function testBrandCrudFlow(): void
    {
        // 1. Create brand
        $createRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Dell Technologies',
        ]))->post('api/v1/brands');

        $createRes->assertStatus(201);
        $brand = json_decode($createRes->getJSON(), true)['data'];
        $brandUuid = $brand['uuid'];
        $this->assertSame('Dell Technologies', $brand['name']);

        // 2. Prevent duplicate brand name
        $dupRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'dell technologies',
        ]))->post('api/v1/brands');
        $dupRes->assertStatus(400);

        // 3. List brands
        $listRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get('api/v1/brands');
        $listRes->assertStatus(200);
        $brands = json_decode($listRes->getJSON(), true)['data'];
        $this->assertNotEmpty($brands);

        // 4. Update brand
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Dell Inc.',
        ]))->put("api/v1/brands/{$brandUuid}");
        $updateRes->assertStatus(200);
        $this->assertSame('Dell Inc.', json_decode($updateRes->getJSON(), true)['data']['name']);

        // 5. Delete brand
        $delRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/brands/{$brandUuid}");
        $delRes->assertStatus(200);
    }

    public function testCategoryCrudFlow(): void
    {
        // 1. Create category
        $createRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Servidores Rack',
        ]))->post('api/v1/categories');

        $createRes->assertStatus(201);
        $category = json_decode($createRes->getJSON(), true)['data'];
        $categoryUuid = $category['uuid'];
        $this->assertSame('Servidores Rack', $category['name']);

        // 2. Prevent duplicate category name
        $dupRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'servidores rack',
        ]))->post('api/v1/categories');
        $dupRes->assertStatus(400);

        // 3. Update category
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name' => 'Servidores Enterprise',
        ]))->put("api/v1/categories/{$categoryUuid}");
        $updateRes->assertStatus(200);
        $this->assertSame('Servidores Enterprise', json_decode($updateRes->getJSON(), true)['data']['name']);

        // 4. Delete category
        $delRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/categories/{$categoryUuid}");
        $delRes->assertStatus(200);
    }

    public function testDeviceAtomicCreationWithDetailAndFilters(): void
    {
        // Setup Brand & Category
        $brandRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode(['name' => 'HP Enterprise']))->post('api/v1/brands');
        $brandUuid = json_decode($brandRes->getJSON(), true)['data']['uuid'];

        $catRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode(['name' => 'Laptops']))->post('api/v1/categories');
        $catUuid = json_decode($catRes->getJSON(), true)['data']['uuid'];

        // 1. Create Device with detail
        $payload = [
            'name'                => 'Laptop HP EliteBook 840',
            'model'               => 'EliteBook 840 G8',
            'brand_fk'            => $brandUuid,
            'category_fk'         => $catUuid,
            'coordination_fk'     => $this->coordinationUuid,
            'serial_number'       => '5CG1234567',
            'government_property' => 'BN-2026-9901',
            'status'              => 'operativo',
            'observation'         => 'Equipo asignado al jefe de infraestructura',
            'detail'              => [
                'processor'    => 'Intel Core i7-1185G7',
                'memory_ram'   => '32GB DDR4',
                'storage_size' => '1TB NVMe SSD',
                'ip_address'   => '192.168.10.45',
                'mac_ethernet' => '00:1A:2B:3C:4D:5E',
                'mac_wifi'     => '00:1A:2B:3C:4D:5F',
                'input_port'   => 'Thunderbolt 4, USB 3.2',
                'input_video'  => 'HDMI 2.0',
            ],
        ];

        $createRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode($payload))->post('api/v1/devices');

        $createRes->assertStatus(201);
        $device = json_decode($createRes->getJSON(), true)['data'];
        $deviceUuid = $device['uuid'];

        $this->assertSame('Laptop HP EliteBook 840', $device['name']);
        $this->assertSame('HP Enterprise', $device['brand_name']);
        $this->assertSame('Laptops', $device['category_name']);
        $this->assertSame($this->coordinationName, $device['coordination_name']);
        $this->assertNotNull($device['detail']);
        $this->assertSame('Intel Core i7-1185G7', $device['detail']['processor']);
        $this->assertSame('32GB DDR4', $device['detail']['memory_ram']);
        $this->assertSame('192.168.10.45', $device['detail']['ip_address']);

        // 2. Referential integrity guard: Brand cannot be deleted while assigned to device
        $delBrandRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/brands/{$brandUuid}");
        $delBrandRes->assertStatus(409);

        // 3. Referential integrity guard: Category cannot be deleted while assigned to device
        $delCatRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/categories/{$catUuid}");
        $delCatRes->assertStatus(409);

        // 4. Duplicate serial number rejection
        $dupSerialRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'name'            => 'Otra Laptop',
            'category_fk'     => $catUuid,
            'coordination_fk' => $this->coordinationUuid,
            'serial_number'   => '5CG1234567',
        ]))->post('api/v1/devices');
        $dupSerialRes->assertStatus(400);

        // 5. Query filters: by category and search
        $listRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->get("api/v1/devices?category_fk={$catUuid}&search=EliteBook");
        $listRes->assertStatus(200);
        $items = json_decode($listRes->getJSON(), true)['data'];
        $this->assertCount(1, $items);
        $this->assertSame($deviceUuid, $items[0]['uuid']);

        // 6. Update device and detail
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
            'Content-Type'  => 'application/json',
        ])->withBody(json_encode([
            'status' => 'en_mantenimiento',
            'detail' => [
                'processor'  => 'Intel Core i7-1185G7',
                'memory_ram' => '64GB DDR4',
                'ip_address' => '192.168.10.99',
            ],
        ]))->put("api/v1/devices/{$deviceUuid}");
        $updateRes->assertStatus(200);
        $updatedDevice = json_decode($updateRes->getJSON(), true)['data'];
        $this->assertSame('en_mantenimiento', $updatedDevice['status']);
        $this->assertSame('64GB DDR4', $updatedDevice['detail']['memory_ram']);
        $this->assertSame('192.168.10.99', $updatedDevice['detail']['ip_address']);

        // 7. Delete device
        $delDevRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/devices/{$deviceUuid}");
        $delDevRes->assertStatus(200);

        // After device is deleted, Brand can now be deleted
        $delBrandRes2 = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->token,
        ])->delete("api/v1/brands/{$brandUuid}");
        $delBrandRes2->assertStatus(200);
    }
}
