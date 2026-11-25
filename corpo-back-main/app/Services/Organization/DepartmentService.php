<?php

namespace App\Services\Organization;

use App\Models\Organization\CoordinationModel;
use App\Models\Organization\DepartmentModel;
use App\Models\Organization\ModuleModel;
use App\Services\BaseService;

class DepartmentService extends BaseService
{
    protected DepartmentModel $departmentModel;
    protected ModuleModel $moduleModel;
    protected CoordinationModel $coordinationModel;

    public function __construct()
    {
        $this->departmentModel = new DepartmentModel();
        $this->moduleModel = new ModuleModel();
        $this->coordinationModel = new CoordinationModel();
    }

    /**
     * Retrieve all active departments, optionally filtered by module.
     */
    public function list(?string $moduleUuid = null): array
    {
        $builder = $this->departmentModel
            ->select('organization.department.*, organization.module.name as module_name')
            ->join('organization.module', 'organization.module.uuid = organization.department.module_fk', 'left')
            ->where('organization.department.deleted_at', null)
            ->orderBy('organization.department.name', 'ASC');

        if (! empty($moduleUuid)) {
            $builder->where('organization.department.module_fk', $moduleUuid);
        }

        return $builder->findAll();
    }

    /**
     * Retrieve a department by UUID with module details.
     */
    public function getById(string $uuid): ?array
    {
        $department = $this->departmentModel
            ->select('organization.department.*, organization.module.name as module_name')
            ->join('organization.module', 'organization.module.uuid = organization.department.module_fk', 'left')
            ->where('organization.department.uuid', $uuid)
            ->first();

        if (! $department) {
            $this->setError('Departamento no encontrado', 'department');
            return null;
        }

        return $department;
    }

    /**
     * Create a new department under an existing module.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        $moduleFk = trim((string) ($data['module_fk'] ?? ''));

        if ($name === '') {
            $this->setError('El nombre del departamento es requerido', 'name');
            return null;
        }

        if ($moduleFk === '') {
            $this->setError('El identificador del módulo es requerido', 'module_fk');
            return null;
        }

        $module = $this->moduleModel->find($moduleFk);
        if (! $module) {
            $this->setError('El módulo especificado no existe', 'module_fk');
            return null;
        }

        $existing = $this->departmentModel->where('name', $name)->first();
        if ($existing) {
            $this->setError('Ya existe un departamento con este nombre', 'name');
            return null;
        }

        $uuid = $this->departmentModel->createUuidV4();
        $record = [
            'uuid'      => $uuid,
            'name'      => $name,
            'module_fk' => $moduleFk,
        ];

        if (! $this->departmentModel->insert($record)) {
            $this->setError($this->departmentModel->errors());
            return null;
        }

        return $this->getById($uuid);
    }

    /**
     * Update an existing department.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $department = $this->departmentModel->find($uuid);
        if (! $department) {
            $this->setError('Departamento no encontrado', 'department');
            return null;
        }

        $updateData = [];

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                $this->setError('El nombre del departamento no puede estar vacío', 'name');
                return null;
            }

            $duplicate = $this->departmentModel
                ->where('name', $name)
                ->where('uuid !=', $uuid)
                ->first();

            if ($duplicate) {
                $this->setError('Ya existe otro departamento con este nombre', 'name');
                return null;
            }

            $updateData['name'] = $name;
        }

        if (isset($data['module_fk'])) {
            $moduleFk = trim((string) $data['module_fk']);
            $module = $this->moduleModel->find($moduleFk);
            if (! $module) {
                $this->setError('El módulo especificado no existe', 'module_fk');
                return null;
            }
            $updateData['module_fk'] = $moduleFk;
        }

        if (empty($updateData)) {
            return $this->getById($uuid);
        }

        if (! $this->departmentModel->update($uuid, $updateData)) {
            $this->setError($this->departmentModel->errors());
            return null;
        }

        return $this->getById($uuid);
    }

    /**
     * Soft delete a department if it has no active child coordinations.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $department = $this->departmentModel->find($uuid);
        if (! $department) {
            $this->setError('Departamento no encontrado', 'department');
            return false;
        }

        $childCount = $this->coordinationModel
            ->where('department_fk', $uuid)
            ->countAllResults();

        if ($childCount > 0) {
            $this->setError('No se puede eliminar el departamento porque contiene coordinaciones asociadas', 'department');
            return false;
        }

        return (bool) $this->departmentModel->delete($uuid);
    }
}
