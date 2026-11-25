<?php

namespace App\Database\Seeds;

use App\Models\Organization\CoordinationModel;
use App\Models\Organization\DepartmentModel;
use App\Models\Organization\ModuleModel;
use App\Models\Security\PermissionModel;
use App\Models\Security\RoleModel;
use App\Models\Security\UserModel;
use CodeIgniter\Database\Seeder;

class InitialSetupSeeder extends Seeder
{
    public function run(): void
    {
        $roleModel = new RoleModel();
        $permissionModel = new PermissionModel();
        $userModel = new UserModel();
        $moduleModel = new ModuleModel();
        $departmentModel = new DepartmentModel();
        $coordinationModel = new CoordinationModel();

        // 1. Roles
        $adminRole = $roleModel->where('name', 'Administrador')->first();
        if (! $adminRole) {
            $roleId = $roleModel->createUuidV4();
            $roleModel->insert([
                'uuid' => $roleId,
                'name' => 'Administrador',
            ]);
            $adminRole = $roleModel->find($roleId);
        }

        // 2. Permissions for Admin
        if ($adminRole && ! $permissionModel->where('rol_fk', $adminRole['uuid'])->first()) {
            $permissionModel->insert([
                'create' => true,
                'update' => true,
                'delete' => true,
                'rol_fk' => $adminRole['uuid'],
            ]);
        }

        // 3. Admin User
        $adminUser = $userModel->where('email', 'admin@corpo.com')->first();
        if (! $adminUser && $adminRole) {
            $userModel->insert([
                'uuid'     => $userModel->createUuidV4(),
                'name'     => 'Administrador General',
                'email'    => 'admin@corpo.com',
                'password' => 'Admin123*', // Auto-hashed by UserModel
                'fk_rol'   => $adminRole['uuid'],
            ]);
        }

        // 4. Base Organization Structure
        $module = $moduleModel->where('name', 'Sistemas')->first();
        if (! $module) {
            $moduleId = $moduleModel->createUuidV4();
            $moduleModel->insert([
                'uuid' => $moduleId,
                'name' => 'Sistemas',
            ]);
            $module = $moduleModel->find($moduleId);
        }

        $department = $departmentModel->where('name', 'Tecnología e Información')->first();
        if (! $department && $module) {
            $departmentId = $departmentModel->createUuidV4();
            $departmentModel->insert([
                'uuid'      => $departmentId,
                'name'      => 'Tecnología e Información',
                'module_fk' => $module['uuid'],
            ]);
            $department = $departmentModel->find($departmentId);
        }

        $coordination = $coordinationModel->where('name', 'Infraestructura y Redes')->first();
        if (! $coordination && $department) {
            $coordinationModel->insert([
                'uuid'          => $coordinationModel->createUuidV4(),
                'name'          => 'Infraestructura y Redes',
                'department_fk' => $department['uuid'],
            ]);
        }
    }
}
