<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Inventory\DeviceService;
use CodeIgniter\HTTP\ResponseInterface;

class DeviceController extends BaseController
{
    protected DeviceService $deviceService;

    public function __construct()
    {
        $this->deviceService = new DeviceService();
    }

    /**
     * List devices with optional query filters (?category_fk=, ?brand_fk=, ?coordination_fk=, ?status=, ?search=).
     */
    public function index(): ResponseInterface
    {
        $filters = [
            'category_fk'     => $this->request->getGet('category_fk'),
            'brand_fk'        => $this->request->getGet('brand_fk'),
            'coordination_fk' => $this->request->getGet('coordination_fk'),
            'status'          => $this->request->getGet('status'),
            'search'          => $this->request->getGet('search'),
        ];

        $devices = $this->deviceService->list(array_filter($filters, static fn ($v) => $v !== null && $v !== ''));

        return $this->success($devices, 'Equipos obtenidos exitosamente');
    }

    /**
     * Show a device with technical specifications by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $device = $this->deviceService->getById($uuid);
        if (! $device) {
            return $this->error('Equipo no encontrado', ResponseInterface::HTTP_NOT_FOUND, $this->deviceService->getErrors());
        }

        return $this->success($device, 'Equipo obtenido exitosamente');
    }

    /**
     * Atomically create a new device and its technical specification.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name'                => 'required|max_length[255]',
            'category_fk'         => 'required',
            'coordination_fk'     => 'required',
            'brand_fk'            => 'permit_empty',
            'model'               => 'permit_empty|max_length[255]',
            'serial_number'       => 'permit_empty|max_length[255]',
            'government_property' => 'permit_empty|max_length[255]',
            'status'              => 'permit_empty|max_length[255]',
            'observation'         => 'permit_empty',
            'date_register'       => 'permit_empty|valid_date[Y-m-d]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del equipo', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $device = $this->deviceService->create($json);
        if (! $device) {
            return $this->error('No se pudo registrar el equipo', ResponseInterface::HTTP_BAD_REQUEST, $this->deviceService->getErrors());
        }

        return $this->success($device, 'Equipo registrado exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Atomically update a device and its technical specification.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name'                => 'permit_empty|max_length[255]',
            'category_fk'         => 'permit_empty',
            'coordination_fk'     => 'permit_empty',
            'brand_fk'            => 'permit_empty',
            'model'               => 'permit_empty|max_length[255]',
            'serial_number'       => 'permit_empty|max_length[255]',
            'government_property' => 'permit_empty|max_length[255]',
            'status'              => 'permit_empty|max_length[255]',
            'observation'         => 'permit_empty',
            'date_register'       => 'permit_empty|valid_date[Y-m-d]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! is_array($json) || empty($json)) {
            $json = $this->request->getPost();
        }
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del equipo', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $device = $this->deviceService->update($uuid, $json);
        if (! $device) {
            $status = in_array('Equipo no encontrado', $this->deviceService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar el equipo', $status, $this->deviceService->getErrors());
        }

        return $this->success($device, 'Equipo actualizado exitosamente');
    }

    /**
     * Soft delete a device.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->deviceService->delete($uuid)) {
            $status = in_array('Equipo no encontrado', $this->deviceService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo eliminar el equipo', $status, $this->deviceService->getErrors());
        }

        return $this->success(null, 'Equipo eliminado exitosamente');
    }
}
