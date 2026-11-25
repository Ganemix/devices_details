<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Security\RoleService;
use CodeIgniter\HTTP\ResponseInterface;

class RoleController extends BaseController
{
    protected RoleService $roleService;

    public function __construct()
    {
        $this->roleService = new RoleService();
    }

    /**
     * List all roles with permissions.
     */
    public function index(): ResponseInterface
    {
        $roles = $this->roleService->list();
        return $this->success($roles, 'Roles obtenidos exitosamente');
    }

    /**
     * Show a single role with permissions.
     */
    public function show(string $uuid): ResponseInterface
    {
        $role = $this->roleService->getById($uuid);
        if (! $role) {
            return $this->error('Rol no encontrado', ResponseInterface::HTTP_NOT_FOUND, $this->roleService->getErrors());
        }

        return $this->success($role, 'Rol obtenido exitosamente');
    }

    /**
     * Create a new role with permissions.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name'                  => 'required|max_length[255]',
            'permissions'           => 'permit_empty',
            'permissions.create'    => 'permit_empty',
            'permissions.update'    => 'permit_empty',
            'permissions.delete'    => 'permit_empty',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del rol', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $role = $this->roleService->create($json);
        if (! $role) {
            return $this->error('No se pudo crear el rol', ResponseInterface::HTTP_BAD_REQUEST, $this->roleService->getErrors());
        }

        return $this->success($role, 'Rol creado exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update an existing role.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name'                  => 'permit_empty|max_length[255]',
            'permissions'           => 'permit_empty',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del rol', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $role = $this->roleService->update($uuid, $json);
        if (! $role) {
            $status = in_array('Rol no encontrado', $this->roleService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar el rol', $status, $this->roleService->getErrors());
        }

        return $this->success($role, 'Rol actualizado exitosamente');
    }

    /**
     * Soft delete a role.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->roleService->delete($uuid)) {
            $status = in_array('Rol no encontrado', $this->roleService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar el rol', $status, $this->roleService->getErrors());
        }

        return $this->success(null, 'Rol eliminado exitosamente');
    }
}
