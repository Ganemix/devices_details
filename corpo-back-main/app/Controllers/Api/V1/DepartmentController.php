<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Organization\DepartmentService;
use CodeIgniter\HTTP\ResponseInterface;

class DepartmentController extends BaseController
{
    protected DepartmentService $departmentService;

    public function __construct()
    {
        $this->departmentService = new DepartmentService();
    }

    /**
     * List all departments, optionally filtered by ?module_fk=.
     */
    public function index(): ResponseInterface
    {
        $moduleFk = $this->request->getGet('module_fk');
        $departments = $this->departmentService->list($moduleFk);

        return $this->success($departments, 'Departamentos obtenidos exitosamente');
    }

    /**
     * Show a single department by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $department = $this->departmentService->getById($uuid);
        if (! $department) {
            return $this->error('Departamento no encontrado', ResponseInterface::HTTP_NOT_FOUND, $this->departmentService->getErrors());
        }

        return $this->success($department, 'Departamento obtenido exitosamente');
    }

    /**
     * Create a new department.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name'      => 'required|max_length[255]',
            'module_fk' => 'required',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del departamento', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $department = $this->departmentService->create($json);
        if (! $department) {
            return $this->error('No se pudo crear el departamento', ResponseInterface::HTTP_BAD_REQUEST, $this->departmentService->getErrors());
        }

        return $this->success($department, 'Departamento creado exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update an existing department.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name'      => 'permit_empty|max_length[255]',
            'module_fk' => 'permit_empty',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del departamento', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $department = $this->departmentService->update($uuid, $json);
        if (! $department) {
            $status = in_array('Departamento no encontrado', $this->departmentService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar el departamento', $status, $this->departmentService->getErrors());
        }

        return $this->success($department, 'Departamento actualizado exitosamente');
    }

    /**
     * Delete a department.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->departmentService->delete($uuid)) {
            $status = in_array('Departamento no encontrado', $this->departmentService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar el departamento', $status, $this->departmentService->getErrors());
        }

        return $this->success(null, 'Departamento eliminado exitosamente');
    }
}
