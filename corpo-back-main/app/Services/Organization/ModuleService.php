<?php

namespace App\Services\Organization;

use App\Models\Organization\DepartmentModel;
use App\Models\Organization\ModuleModel;
use App\Services\BaseService;

class ModuleService extends BaseService
{
    protected ModuleModel $moduleModel;
    protected DepartmentModel $departmentModel;

    public function __construct()
    {
        $this->moduleModel = new ModuleModel();
        $this->departmentModel = new DepartmentModel();
    }

    /**
     * Retrieve all active modules.
     */
    public function list(): array
    {
        return $this->moduleModel
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Retrieve a single module by UUID.
     */
    public function getById(string $uuid): ?array
    {
        $module = $this->moduleModel->find($uuid);
        if (! $module) {
            $this->setError('Módulo no encontrado', 'module');
            return null;
        }

        return $module;
    }

    /**
     * Create a new module.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            $this->setError('El nombre del módulo es requerido', 'name');
            return null;
        }

        $existing = $this->moduleModel->where('name', $name)->first();
        if ($existing) {
            $this->setError('Ya existe un módulo con este nombre', 'name');
            return null;
        }

        $uuid = $this->moduleModel->createUuidV4();
        $record = [
            'uuid' => $uuid,
            'name' => $name,
        ];

        if (! $this->moduleModel->insert($record)) {
            $this->setError($this->moduleModel->errors());
            return null;
        }

        return $this->moduleModel->find($uuid);
    }

    /**
     * Update an existing module.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $module = $this->moduleModel->find($uuid);
        if (! $module) {
            $this->setError('Módulo no encontrado', 'module');
            return null;
        }

        $updateData = [];
        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                $this->setError('El nombre del módulo no puede estar vacío', 'name');
                return null;
            }

            $duplicate = $this->moduleModel
                ->where('name', $name)
                ->where('uuid !=', $uuid)
                ->first();

            if ($duplicate) {
                $this->setError('Ya existe otro módulo con este nombre', 'name');
                return null;
            }

            $updateData['name'] = $name;
        }

        if (empty($updateData)) {
            return $module;
        }

        if (! $this->moduleModel->update($uuid, $updateData)) {
            $this->setError($this->moduleModel->errors());
            return null;
        }

        return $this->moduleModel->find($uuid);
    }

    /**
     * Soft delete a module if it has no active child departments.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $module = $this->moduleModel->find($uuid);
        if (! $module) {
            $this->setError('Módulo no encontrado', 'module');
            return false;
        }

        $childCount = $this->departmentModel
            ->where('module_fk', $uuid)
            ->countAllResults();

        if ($childCount > 0) {
            $this->setError('No se puede eliminar el módulo porque contiene departamentos asociados', 'module');
            return false;
        }

        return (bool) $this->moduleModel->delete($uuid);
    }
}
