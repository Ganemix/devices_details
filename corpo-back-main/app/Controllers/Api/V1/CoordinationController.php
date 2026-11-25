<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Organization\CoordinationService;
use CodeIgniter\HTTP\ResponseInterface;

class CoordinationController extends BaseController
{
    protected CoordinationService $coordinationService;

    public function __construct()
    {
        $this->coordinationService = new CoordinationService();
    }

    /**
     * List all coordinations, optionally filtered by ?department_fk=.
     */
    public function index(): ResponseInterface
    {
        $departmentFk = $this->request->getGet('department_fk');
        $coordinations = $this->coordinationService->list($departmentFk);

        return $this->success($coordinations, 'Coordinaciones obtenidas exitosamente');
    }

    /**
     * Show a single coordination by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $coordination = $this->coordinationService->getById($uuid);
        if (! $coordination) {
            return $this->error('Coordinación no encontrada', ResponseInterface::HTTP_NOT_FOUND, $this->coordinationService->getErrors());
        }

        return $this->success($coordination, 'Coordinación obtenida exitosamente');
    }

    /**
     * Create a new coordination.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name'          => 'required|max_length[255]',
            'department_fk' => 'required',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos de la coordinación', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $coordination = $this->coordinationService->create($json);
        if (! $coordination) {
            return $this->error('No se pudo crear la coordinación', ResponseInterface::HTTP_BAD_REQUEST, $this->coordinationService->getErrors());
        }

        return $this->success($coordination, 'Coordinación creada exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update an existing coordination.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name'          => 'permit_empty|max_length[255]',
            'department_fk' => 'permit_empty',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos de la coordinación', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $coordination = $this->coordinationService->update($uuid, $json);
        if (! $coordination) {
            $status = in_array('Coordinación no encontrada', $this->coordinationService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar la coordinación', $status, $this->coordinationService->getErrors());
        }

        return $this->success($coordination, 'Coordinación actualizada exitosamente');
    }

    /**
     * Delete a coordination.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->coordinationService->delete($uuid)) {
            $status = in_array('Coordinación no encontrada', $this->coordinationService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar la coordinación', $status, $this->coordinationService->getErrors());
        }

        return $this->success(null, 'Coordinación eliminada exitosamente');
    }
}
