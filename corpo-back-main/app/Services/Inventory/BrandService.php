<?php

namespace App\Services\Inventory;

use App\Models\Inventory\BrandModel;
use App\Models\Inventory\DeviceModel;
use App\Services\BaseService;

class BrandService extends BaseService
{
    protected BrandModel $brandModel;
    protected DeviceModel $deviceModel;

    public function __construct()
    {
        $this->brandModel = new BrandModel();
        $this->deviceModel = new DeviceModel();
    }

    /**
     * Retrieve all active brands.
     */
    public function list(): array
    {
        return $this->brandModel
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Retrieve a brand by UUID.
     */
    public function getById(string $uuid): ?array
    {
        $brand = $this->brandModel->where('uuid', $uuid)->first();
        if (! $brand) {
            $this->setError('Marca no encontrada', 'brand');
            return null;
        }

        return $brand;
    }

    /**
     * Create a new brand.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $this->setError('El nombre de la marca es requerido', 'name');
            return null;
        }

        // Verify name uniqueness among active brands
        $existing = $this->brandModel
            ->where('LOWER(name)', strtolower($name))
            ->where('deleted_at', null)
            ->first();

        if ($existing) {
            $this->setError('Ya existe una marca con este nombre', 'name');
            return null;
        }

        $created = $this->brandModel->insert([
            'name' => $name,
        ]);

        if (! $created) {
            $this->setError('No se pudo registrar la marca', 'general');
            return null;
        }

        return $this->brandModel->where('uuid', $created)->first();
    }

    /**
     * Update an existing brand.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $brand = $this->brandModel->where('uuid', $uuid)->first();
        if (! $brand) {
            $this->setError('Marca no encontrada', 'brand');
            return null;
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $this->setError('El nombre de la marca no puede estar vacío', 'name');
            return null;
        }

        $existing = $this->brandModel
            ->where('LOWER(name)', strtolower($name))
            ->where('uuid !=', $uuid)
            ->where('deleted_at', null)
            ->first();

        if ($existing) {
            $this->setError('Ya existe otra marca con este nombre', 'name');
            return null;
        }

        $this->brandModel->update($uuid, [
            'name' => $name,
        ]);

        return $this->brandModel->where('uuid', $uuid)->first();
    }

    /**
     * Soft delete a brand if not referenced by devices.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $brand = $this->brandModel->where('uuid', $uuid)->first();
        if (! $brand) {
            $this->setError('Marca no encontrada', 'brand');
            return false;
        }

        // Check if referenced by active devices
        $associatedDevices = $this->deviceModel
            ->where('brand_fk', $uuid)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($associatedDevices > 0) {
            $this->setError(
                "No se puede eliminar la marca porque tiene {$associatedDevices} equipo(s) asociado(s)",
                'brand'
            );
            return false;
        }

        return (bool) $this->brandModel->delete($uuid);
    }
}
