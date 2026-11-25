<?php

namespace App\Services\Security;

use App\Models\Security\PermissionModel;
use App\Models\Security\RoleModel;
use App\Models\Security\UserModel;
use App\Services\BaseService;
use Config\Database;
use Throwable;

class RoleService extends BaseService
{
    protected RoleModel $roleModel;
    protected PermissionModel $permissionModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->roleModel = new RoleModel();
        $this->permissionModel = new PermissionModel();
        $this->userModel = new UserModel();
    }

    /**
     * Normalize PostgreSQL boolean values ('t'/'f' or true/false) to PHP booleans.
     */
    protected function toBool(mixed $val): bool
    {
        return in_array($val, [true, 't', 'true', '1', 1], true);
    }

    /**
     * Retrieve all active roles with their associated permissions.
     */
    public function list(): array
    {
        $roles = $this->roleModel
            ->orderBy('name', 'ASC')
            ->findAll();

        foreach ($roles as &$role) {
            $permission = $this->permissionModel
                ->where('rol_fk', $role['uuid'])
                ->first();

            $role['permissions'] = [
                'create' => $this->toBool($permission['create'] ?? false),
                'update' => $this->toBool($permission['update'] ?? false),
                'delete' => $this->toBool($permission['delete'] ?? false),
            ];
        }

        return $roles;
    }

    /**
     * Retrieve a single role by UUID with permissions.
     */
    public function getById(string $uuid): ?array
    {
        $role = $this->roleModel->find($uuid);
        if (! $role) {
            $this->setError('Rol no encontrado', 'role');
            return null;
        }

        $permission = $this->permissionModel
            ->where('rol_fk', $uuid)
            ->first();

        $role['permissions'] = [
            'create' => $this->toBool($permission['create'] ?? false),
            'update' => $this->toBool($permission['update'] ?? false),
            'delete' => $this->toBool($permission['delete'] ?? false),
        ];

        return $role;
    }

    /**
     * Create a new role with its permissions atomically.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $this->setError('El nombre del rol es requerido', 'name');
            return null;
        }

        $existing = $this->roleModel->where('name', $name)->first();
        if ($existing) {
            $this->setError('Ya existe un rol con este nombre', 'name');
            return null;
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            $uuid = $this->roleModel->createUuidV4();
            $this->roleModel->insert([
                'uuid' => $uuid,
                'name' => $name,
            ]);

            $permissions = $data['permissions'] ?? [];
            $this->permissionModel->insert([
                'create' => ! empty($permissions['create']),
                'update' => ! empty($permissions['update']),
                'delete' => ! empty($permissions['delete']),
                'rol_fk' => $uuid,
            ]);

            $db->transCommit();
            return $this->getById($uuid);
        } catch (Throwable $e) {
            $db->transRollback();
            $this->setError($e->getMessage(), 'database');
            return null;
        }
    }

    /**
     * Update an existing role and its permissions atomically.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $role = $this->roleModel->find($uuid);
        if (! $role) {
            $this->setError('Rol no encontrado', 'role');
            return null;
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            if (isset($data['name'])) {
                $name = trim((string) $data['name']);
                if ($name === '') {
                    $this->setError('El nombre del rol no puede estar vacío', 'name');
                    $db->transRollback();
                    return null;
                }

                $duplicate = $this->roleModel
                    ->where('name', $name)
                    ->where('uuid !=', $uuid)
                    ->first();

                if ($duplicate) {
                    $this->setError('Ya existe otro rol con este nombre', 'name');
                    $db->transRollback();
                    return null;
                }

                $this->roleModel->update($uuid, ['name' => $name]);
            }

            if (isset($data['permissions']) && is_array($data['permissions'])) {
                $permData = [
                    'create' => ! empty($data['permissions']['create']),
                    'update' => ! empty($data['permissions']['update']),
                    'delete' => ! empty($data['permissions']['delete']),
                ];

                $permission = $this->permissionModel->where('rol_fk', $uuid)->first();
                if ($permission) {
                    $this->permissionModel->update($permission['id'], $permData);
                } else {
                    $permData['rol_fk'] = $uuid;
                    $this->permissionModel->insert($permData);
                }
            }

            $db->transCommit();
            return $this->getById($uuid);
        } catch (Throwable $e) {
            $db->transRollback();
            $this->setError($e->getMessage(), 'database');
            return null;
        }
    }

    /**
     * Soft delete a role if no active users are assigned.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $role = $this->roleModel->find($uuid);
        if (! $role) {
            $this->setError('Rol no encontrado', 'role');
            return false;
        }

        $userCount = $this->userModel
            ->where('fk_rol', $uuid)
            ->countAllResults();

        if ($userCount > 0) {
            $this->setError('No se puede eliminar el rol porque tiene usuarios asignados', 'role');
            return false;
        }

        return (bool) $this->roleModel->delete($uuid);
    }
}
