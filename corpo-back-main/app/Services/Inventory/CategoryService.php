<?php

namespace App\Services\Inventory;

use App\Models\Inventory\CategoryModel;
use App\Models\Inventory\DeviceModel;
use App\Services\BaseService;

class CategoryService extends BaseService
{
    protected CategoryModel $categoryModel;
    protected DeviceModel $deviceModel;

    public function __construct()
    {
        $this->categoryModel = new CategoryModel();
        $this->deviceModel = new DeviceModel();
    }

    /**
     * Retrieve all active categories.
     */
    public function list(): array
    {
        return $this->categoryModel
            ->where('deleted_at', null)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Retrieve a category by UUID.
     */
    public function getById(string $uuid): ?array
    {
        $category = $this->categoryModel->where('uuid', $uuid)->first();
        if (! $category) {
            $this->setError('Categoría no encontrada', 'category');
            return null;
        }

        return $category;
    }

    /**
     * Create a new category.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $this->setError('El nombre de la categoría es requerido', 'name');
            return null;
        }

        // Verify name uniqueness among active categories
        $existing = $this->categoryModel
            ->where('LOWER(name)', strtolower($name))
            ->where('deleted_at', null)
            ->first();

        if ($existing) {
            $this->setError('Ya existe una categoría con este nombre', 'name');
            return null;
        }

        $created = $this->categoryModel->insert([
            'name' => $name,
        ]);

        if (! $created) {
            $this->setError('No se pudo registrar la categoría', 'general');
            return null;
        }

        return $this->categoryModel->where('uuid', $created)->first();
    }

    /**
     * Update an existing category.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $category = $this->categoryModel->where('uuid', $uuid)->first();
        if (! $category) {
            $this->setError('Categoría no encontrada', 'category');
            return null;
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $this->setError('El nombre de la categoría no puede estar vacío', 'name');
            return null;
        }

        $existing = $this->categoryModel
            ->where('LOWER(name)', strtolower($name))
            ->where('uuid !=', $uuid)
            ->where('deleted_at', null)
            ->first();

        if ($existing) {
            $this->setError('Ya existe otra categoría con este nombre', 'name');
            return null;
        }

        $this->categoryModel->update($uuid, [
            'name' => $name,
        ]);

        return $this->categoryModel->where('uuid', $uuid)->first();
    }

    /**
     * Soft delete a category if not referenced by devices.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $category = $this->categoryModel->where('uuid', $uuid)->first();
        if (! $category) {
            $this->setError('Categoría no encontrada', 'category');
            return false;
        }

        // Check if referenced by active devices
        $associatedDevices = $this->deviceModel
            ->where('category_fk', $uuid)
            ->where('deleted_at', null)
            ->countAllResults();

        if ($associatedDevices > 0) {
            $this->setError(
                "No se puede eliminar la categoría porque tiene {$associatedDevices} equipo(s) asociado(s)",
                'category'
            );
            return false;
        }

        return (bool) $this->categoryModel->delete($uuid);
    }
}
