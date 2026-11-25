<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Organization\ModuleService;
use CodeIgniter\HTTP\ResponseInterface;

class ModuleController extends BaseController
{
    protected ModuleService $moduleService;

    public function __construct()
    {
        $this->moduleService = new ModuleService();
    }

    /**
     * List all modules.
     */
    public function index(): ResponseInterface
    {
        $modules = $this->moduleService->list();
        return $this->success($modules, 'Módulos obtenidos exitosamente');
    }

    /**
     * Show a single module by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $module = $this->moduleService->getById($uuid);
        if (! $module) {
            return $this->error('Módulo no encontrado', ResponseInterface::HTTP_NOT_FOUND, $this->moduleService->getErrors());
        }

        return $this->success($module, 'Módulo obtenido exitosamente');
    }

    /**
     * Create a new module.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name' => 'required|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del módulo', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $module = $this->moduleService->create($json);
        if (! $module) {
            return $this->error('No se pudo crear el módulo', ResponseInterface::HTTP_BAD_REQUEST, $this->moduleService->getErrors());
        }

        return $this->success($module, 'Módulo creado exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update an existing module.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name' => 'permit_empty|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del módulo', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $module = $this->moduleService->update($uuid, $json);
        if (! $module) {
            $status = in_array('Módulo no encontrado', $this->moduleService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar el módulo', $status, $this->moduleService->getErrors());
        }

        return $this->success($module, 'Módulo actualizado exitosamente');
    }

    /**
     * Delete a module.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->moduleService->delete($uuid)) {
            $status = in_array('Módulo no encontrado', $this->moduleService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar el módulo', $status, $this->moduleService->getErrors());
        }

        return $this->success(null, 'Módulo eliminado exitosamente');
    }
}
