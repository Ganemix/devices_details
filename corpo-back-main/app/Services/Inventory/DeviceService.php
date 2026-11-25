<?php

namespace App\Services\Inventory;

use App\Models\Inventory\BrandModel;
use App\Models\Inventory\CategoryModel;
use App\Models\Inventory\DeviceDetailModel;
use App\Models\Inventory\DeviceModel;
use App\Models\Organization\CoordinationModel;
use App\Services\BaseService;
use Config\Database;

class DeviceService extends BaseService
{
    protected DeviceModel $deviceModel;
    protected DeviceDetailModel $detailModel;
    protected BrandModel $brandModel;
    protected CategoryModel $categoryModel;
    protected CoordinationModel $coordinationModel;

    public function __construct()
    {
        $this->deviceModel = new DeviceModel();
        $this->detailModel = new DeviceDetailModel();
        $this->brandModel = new BrandModel();
        $this->categoryModel = new CategoryModel();
        $this->coordinationModel = new CoordinationModel();
    }

    /**
     * List devices with joined domain names and technical details, supporting filters.
     */
    public function list(array $filters = []): array
    {
        $builder = $this->deviceModel
            ->select('
                inventory.device.*,
                inventory.brand.name as brand_name,
                inventory.category.name as category_name,
                organization.coordination.name as coordination_name,
                organization.department.name as department_name,
                inventory.device_detail.uuid as detail_uuid,
                inventory.device_detail.processor,
                inventory.device_detail.memory_ram,
                inventory.device_detail.storage_size,
                inventory.device_detail.ip_address,
                inventory.device_detail.mac_ethernet,
                inventory.device_detail.mac_wifi,
                inventory.device_detail.input_port,
                inventory.device_detail.input_video
            ')
            ->join('inventory.brand', 'inventory.brand.uuid = inventory.device.brand_fk', 'left')
            ->join('inventory.category', 'inventory.category.uuid = inventory.device.category_fk', 'left')
            ->join('organization.coordination', 'organization.coordination.uuid = inventory.device.coordination_fk', 'left')
            ->join('organization.department', 'organization.department.uuid = organization.coordination.department_fk', 'left')
            ->join('inventory.device_detail', 'inventory.device_detail.device_fk = inventory.device.uuid', 'left')
            ->where('inventory.device.deleted_at', null)
            ->orderBy('inventory.device.created_at', 'DESC');

        if (! empty($filters['category_fk'])) {
            $builder->where('inventory.device.category_fk', $filters['category_fk']);
        }

        if (! empty($filters['brand_fk'])) {
            $builder->where('inventory.device.brand_fk', $filters['brand_fk']);
        }

        if (! empty($filters['coordination_fk'])) {
            $builder->where('inventory.device.coordination_fk', $filters['coordination_fk']);
        }

        if (! empty($filters['status'])) {
            $builder->where('inventory.device.status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = '%' . strtolower(trim($filters['search'])) . '%';
            $builder->groupStart()
                ->like('LOWER(inventory.device.name)', $search)
                ->orLike('LOWER(inventory.device.model)', $search)
                ->orLike('LOWER(inventory.device.serial_number)', $search)
                ->orLike('LOWER(inventory.device.government_property)', $search)
                ->groupEnd();
        }

        $rows = $builder->findAll();

        return array_map([$this, 'formatDeviceRecord'], $rows);
    }

    /**
     * Retrieve a device by UUID with all relations and technical specifications.
     */
    public function getById(string $uuid): ?array
    {
        $row = $this->deviceModel
            ->select('
                inventory.device.*,
                inventory.brand.name as brand_name,
                inventory.category.name as category_name,
                organization.coordination.name as coordination_name,
                organization.department.name as department_name,
                inventory.device_detail.uuid as detail_uuid,
                inventory.device_detail.processor,
                inventory.device_detail.memory_ram,
                inventory.device_detail.storage_size,
                inventory.device_detail.ip_address,
                inventory.device_detail.mac_ethernet,
                inventory.device_detail.mac_wifi,
                inventory.device_detail.input_port,
                inventory.device_detail.input_video
            ')
            ->join('inventory.brand', 'inventory.brand.uuid = inventory.device.brand_fk', 'left')
            ->join('inventory.category', 'inventory.category.uuid = inventory.device.category_fk', 'left')
            ->join('organization.coordination', 'organization.coordination.uuid = inventory.device.coordination_fk', 'left')
            ->join('organization.department', 'organization.department.uuid = organization.coordination.department_fk', 'left')
            ->join('inventory.device_detail', 'inventory.device_detail.device_fk = inventory.device.uuid', 'left')
            ->where('inventory.device.uuid', $uuid)
            ->first();

        if (! $row) {
            $this->setError('Equipo no encontrado', 'device');
            return null;
        }

        return $this->formatDeviceRecord($row);
    }

    /**
     * Atomically create a new device and its technical specification.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        // 1. Validation
        $name = trim((string) ($data['name'] ?? ''));
        $categoryFk = trim((string) ($data['category_fk'] ?? ''));
        $coordinationFk = trim((string) ($data['coordination_fk'] ?? ''));
        $brandFk = ! empty($data['brand_fk']) ? trim((string) $data['brand_fk']) : null;
        $serialNumber = ! empty($data['serial_number']) ? trim((string) $data['serial_number']) : null;
        $governmentProperty = ! empty($data['government_property']) ? trim((string) $data['government_property']) : null;

        if ($name === '') {
            $this->setError('El nombre del equipo es requerido', 'name');
            return null;
        }

        if ($categoryFk === '') {
            $this->setError('La categoría es requerida', 'category_fk');
            return null;
        }

        $category = $this->categoryModel->where('uuid', $categoryFk)->first();
        if (! $category) {
            $this->setError('La categoría seleccionada no existe', 'category_fk');
            return null;
        }

        if ($coordinationFk === '') {
            $this->setError('La coordinación es requerida', 'coordination_fk');
            return null;
        }

        $coordination = $this->coordinationModel->where('uuid', $coordinationFk)->first();
        if (! $coordination) {
            $this->setError('La coordinación seleccionada no existe', 'coordination_fk');
            return null;
        }

        if ($brandFk !== null) {
            $brand = $this->brandModel->where('uuid', $brandFk)->first();
            if (! $brand) {
                $this->setError('La marca seleccionada no existe', 'brand_fk');
                return null;
            }
        }

        // Uniqueness checks
        if ($serialNumber !== null) {
            $existingSerial = $this->deviceModel
                ->where('serial_number', $serialNumber)
                ->where('deleted_at', null)
                ->first();

            if ($existingSerial) {
                $this->setError('El número de serie ya está registrado en otro equipo', 'serial_number');
                return null;
            }
        }

        if ($governmentProperty !== null) {
            $existingGov = $this->deviceModel
                ->where('government_property', $governmentProperty)
                ->where('deleted_at', null)
                ->first();

            if ($existingGov) {
                $this->setError('El bien nacional / código patrimonial ya está registrado', 'government_property');
                return null;
            }
        }

        // 2. Transaction Execution
        $db = Database::connect();
        $db->transBegin();

        try {
            $deviceInsertData = [
                'name'                => $name,
                'model'               => ! empty($data['model']) ? trim((string) $data['model']) : null,
                'category_fk'         => $categoryFk,
                'coordination_fk'     => $coordinationFk,
                'brand_fk'            => $brandFk,
                'serial_number'       => $serialNumber,
                'government_property' => $governmentProperty,
                'observation'         => ! empty($data['observation']) ? trim((string) $data['observation']) : null,
                'status'              => ! empty($data['status']) ? trim((string) $data['status']) : 'operativo',
                'date_register'       => ! empty($data['date_register']) ? trim((string) $data['date_register']) : date('Y-m-d'),
            ];

            $deviceUuid = $this->deviceModel->insert($deviceInsertData);
            if (! $deviceUuid) {
                $db->transRollback();
                $this->setError('Error al registrar el equipo', 'general');
                return null;
            }

            // Extract detail fields (supports both nested 'detail' array or flat properties)
            $detailInput = is_array($data['detail'] ?? null) ? $data['detail'] : $data;
            $detailData = [
                'device_fk'     => $deviceUuid,
                'processor'     => ! empty($detailInput['processor']) ? trim((string) $detailInput['processor']) : null,
                'memory_ram'    => ! empty($detailInput['memory_ram']) ? trim((string) $detailInput['memory_ram']) : null,
                'storage_size'  => ! empty($detailInput['storage_size']) ? trim((string) $detailInput['storage_size']) : null,
                'ip_address'    => ! empty($detailInput['ip_address']) ? trim((string) $detailInput['ip_address']) : null,
                'mac_ethernet'  => ! empty($detailInput['mac_ethernet']) ? trim((string) $detailInput['mac_ethernet']) : null,
                'mac_wifi'      => ! empty($detailInput['mac_wifi']) ? trim((string) $detailInput['mac_wifi']) : null,
                'input_port'    => ! empty($detailInput['input_port']) ? trim((string) $detailInput['input_port']) : null,
                'input_video'   => ! empty($detailInput['input_video']) ? trim((string) $detailInput['input_video']) : null,
            ];

            $this->detailModel->insert($detailData);

            $db->transCommit();

            return $this->getById($deviceUuid);
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->setError('Error en la transacción de guardado del equipo: ' . $e->getMessage(), 'general');
            return null;
        }
    }

    /**
     * Atomically update a device and its technical specification.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $existing = $this->deviceModel->where('uuid', $uuid)->first();
        if (! $existing) {
            $this->setError('Equipo no encontrado', 'device');
            return null;
        }

        $deviceUpdate = [];

        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                $this->setError('El nombre del equipo no puede estar vacío', 'name');
                return null;
            }
            $deviceUpdate['name'] = $name;
        }

        if (array_key_exists('category_fk', $data)) {
            $category = $this->categoryModel->where('uuid', $data['category_fk'])->first();
            if (! $category) {
                $this->setError('La categoría especificada no existe', 'category_fk');
                return null;
            }
            $deviceUpdate['category_fk'] = $data['category_fk'];
        }

        if (array_key_exists('coordination_fk', $data)) {
            $coordination = $this->coordinationModel->where('uuid', $data['coordination_fk'])->first();
            if (! $coordination) {
                $this->setError('La coordinación especificada no existe', 'coordination_fk');
                return null;
            }
            $deviceUpdate['coordination_fk'] = $data['coordination_fk'];
        }

        if (array_key_exists('brand_fk', $data)) {
            if (! empty($data['brand_fk'])) {
                $brand = $this->brandModel->where('uuid', $data['brand_fk'])->first();
                if (! $brand) {
                    $this->setError('La marca especificada no existe', 'brand_fk');
                    return null;
                }
                $deviceUpdate['brand_fk'] = $data['brand_fk'];
            } else {
                $deviceUpdate['brand_fk'] = null;
            }
        }

        if (array_key_exists('serial_number', $data)) {
            $sn = ! empty($data['serial_number']) ? trim((string) $data['serial_number']) : null;
            if ($sn !== null) {
                $duplicate = $this->deviceModel
                    ->where('serial_number', $sn)
                    ->where('uuid !=', $uuid)
                    ->where('deleted_at', null)
                    ->first();

                if ($duplicate) {
                    $this->setError('El número de serie ya está en uso por otro equipo', 'serial_number');
                    return null;
                }
            }
            $deviceUpdate['serial_number'] = $sn;
        }

        if (array_key_exists('government_property', $data)) {
            $gp = ! empty($data['government_property']) ? trim((string) $data['government_property']) : null;
            if ($gp !== null) {
                $duplicate = $this->deviceModel
                    ->where('government_property', $gp)
                    ->where('uuid !=', $uuid)
                    ->where('deleted_at', null)
                    ->first();

                if ($duplicate) {
                    $this->setError('El código patrimonial ya está en uso por otro equipo', 'government_property');
                    return null;
                }
            }
            $deviceUpdate['government_property'] = $gp;
        }

        foreach (['model', 'status', 'observation', 'date_register'] as $field) {
            if (array_key_exists($field, $data)) {
                $deviceUpdate[$field] = $data[$field];
            }
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            if (! empty($deviceUpdate)) {
                $this->deviceModel->update($uuid, $deviceUpdate);
            }

            // Handle technical detail update
            $detailInput = is_array($data['detail'] ?? null) ? $data['detail'] : $data;
            $detailFields = [
                'processor', 'memory_ram', 'storage_size', 'ip_address',
                'mac_ethernet', 'mac_wifi', 'input_port', 'input_video'
            ];

            $detailUpdate = [];
            foreach ($detailFields as $f) {
                if (array_key_exists($f, $detailInput)) {
                    $detailUpdate[$f] = $detailInput[$f] !== '' ? $detailInput[$f] : null;
                }
            }

            if (! empty($detailUpdate)) {
                $existingDetail = $this->detailModel->where('device_fk', $uuid)->first();
                if ($existingDetail) {
                    $this->detailModel->update($existingDetail['uuid'], $detailUpdate);
                } else {
                    $detailUpdate['device_fk'] = $uuid;
                    $this->detailModel->insert($detailUpdate);
                }
            }

            $db->transCommit();

            return $this->getById($uuid);
        } catch (\Throwable $e) {
            $db->transRollback();
            $this->setError('Error al actualizar el equipo: ' . $e->getMessage(), 'general');
            return null;
        }
    }

    /**
     * Soft delete a device.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $device = $this->deviceModel->where('uuid', $uuid)->first();
        if (! $device) {
            $this->setError('Equipo no encontrado', 'device');
            return false;
        }

        return (bool) $this->deviceModel->delete($uuid);
    }

    /**
     * Format a flat database join row into a structured device entity with nested technical detail.
     */
    protected function formatDeviceRecord(array $row): array
    {
        $detail = null;
        if (! empty($row['detail_uuid']) || ! empty($row['processor']) || ! empty($row['memory_ram'])) {
            $detail = [
                'uuid'         => $row['detail_uuid'] ?? null,
                'processor'    => $row['processor'] ?? null,
                'memory_ram'   => $row['memory_ram'] ?? null,
                'storage_size' => $row['storage_size'] ?? null,
                'ip_address'   => $row['ip_address'] ?? null,
                'mac_ethernet' => $row['mac_ethernet'] ?? null,
                'mac_wifi'     => $row['mac_wifi'] ?? null,
                'input_port'   => $row['input_port'] ?? null,
                'input_video'  => $row['input_video'] ?? null,
            ];
        }

        // Clean out flat join fields from top-level
        unset(
            $row['detail_uuid'],
            $row['processor'],
            $row['memory_ram'],
            $row['storage_size'],
            $row['ip_address'],
            $row['mac_ethernet'],
            $row['mac_wifi'],
            $row['input_port'],
            $row['input_video']
        );

        $row['detail'] = $detail;

        return $row;
    }
}
