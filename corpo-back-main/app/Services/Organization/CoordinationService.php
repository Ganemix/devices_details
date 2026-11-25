<?php

namespace App\Services\Organization;

use App\Models\Inventory\DeviceModel;
use App\Models\Organization\CoordinationModel;
use App\Models\Organization\DepartmentModel;
use App\Services\BaseService;

class CoordinationService extends BaseService
{
    protected CoordinationModel $coordinationModel;
    protected DepartmentModel $departmentModel;
    protected DeviceModel $deviceModel;

    public function __construct()
    {
        $this->coordinationModel = new CoordinationModel();
        $this->departmentModel = new DepartmentModel();
        $this->deviceModel = new DeviceModel();
    }

    /**
     * Retrieve all active coordinations, optionally filtered by department.
     */
    public function list(?string $departmentUuid = null): array
    {
        $builder = $this->coordinationModel
            ->select('organization.coordination.*, organization.department.name as department_name, organization.module.name as module_name')
            ->join('organization.department', 'organization.department.uuid = organization.coordination.department_fk', 'left')
            ->join('organization.module', 'organization.module.uuid = organization.department.module_fk', 'left')
            ->where('organization.coordination.deleted_at', null)
            ->orderBy('organization.coordination.name', 'ASC');

        if (! empty($departmentUuid)) {
            $builder->where('organization.coordination.department_fk', $departmentUuid);
        }

        return $builder->findAll();
    }

    /**
     * Retrieve a coordination by UUID with department and module details.
     */
    public function getById(string $uuid): ?array
    {
        $coordination = $this->coordinationModel
            ->select('organization.coordination.*, organization.department.name as department_name, organization.module.name as module_name')
            ->join('organization.department', 'organization.department.uuid = organization.coordination.department_fk', 'left')
            ->join('organization.module', 'organization.module.uuid = organization.department.module_fk', 'left')
            ->where('organization.coordination.uuid', $uuid)
            ->first();

        if (! $coordination) {
            $this->setError('Coordinación no encontrada', 'coordination');
            return null;
        }

        return $coordination;
    }

    /**
     * Create a new coordination under an existing department.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        $departmentFk = trim((string) ($data['department_fk'] ?? ''));

        if ($name === '') {
            $this->setError('El nombre de la coordinación es requerido', 'name');
            return null;
        }

        if ($departmentFk === '') {
            $this->setError('El identificador del departamento es requerido', 'department_fk');
            return null;
        }

        $department = $this->departmentModel->find($departmentFk);
        if (! $department) {
            $this->setError('El departamento especificado no existe', 'department_fk');
            return null;
        }

        $existing = $this->coordinationModel->where('name', $name)->first();
        if ($existing) {
            $this->setError('Ya existe una coordinación con este nombre', 'name');
            return null;
        }

        $uuid = $this->coordinationModel->createUuidV4();
        $record = [
            'uuid'          => $uuid,
            'name'          => $name,
            'department_fk' => $departmentFk,
        ];

        if (! $this->coordinationModel->insert($record)) {
            $this->setError($this->coordinationModel->errors());
            return null;
        }

        return $this->getById($uuid);
    }

    /**
     * Update an existing coordination.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $coordination = $this->coordinationModel->find($uuid);
        if (! $coordination) {
            $this->setError('Coordinación no encontrada', 'coordination');
            return null;
        }

        $updateData = [];

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                $this->setError('El nombre de la coordinación no puede estar vacío', 'name');
                return null;
            }

            $duplicate = $this->coordinationModel
                ->where('name', $name)
                ->where('uuid !=', $uuid)
                ->first();

            if ($duplicate) {
                $this->setError('Ya existe otra coordinación con este nombre', 'name');
                return null;
            }

            $updateData['name'] = $name;
        }

        if (isset($data['department_fk'])) {
            $departmentFk = trim((string) $data['department_fk']);
            $department = $this->departmentModel->find($departmentFk);
            if (! $department) {
                $this->setError('El departamento especificado no existe', 'department_fk');
                return null;
            }
            $updateData['department_fk'] = $departmentFk;
        }

        if (empty($updateData)) {
            return $this->getById($uuid);
        }

        if (! $this->coordinationModel->update($uuid, $updateData)) {
            $this->setError($this->coordinationModel->errors());
            return null;
        }

        return $this->getById($uuid);
    }

    /**
     * Soft delete a coordination if it has no active associated devices.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $coordination = $this->coordinationModel->find($uuid);
        if (! $coordination) {
            $this->setError('Coordinación no encontrada', 'coordination');
            return false;
        }

        $deviceCount = $this->deviceModel
            ->where('coordination_fk', $uuid)
            ->countAllResults();

        if ($deviceCount > 0) {
            $this->setError('No se puede eliminar la coordinación porque tiene equipos de inventario asignados', 'coordination');
            return false;
        }

        return (bool) $this->coordinationModel->delete($uuid);
    }
}
