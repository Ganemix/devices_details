<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Security\UserService;
use CodeIgniter\HTTP\ResponseInterface;

class UserController extends BaseController
{
    protected UserService $userService;

    public function __construct()
    {
        $this->userService = new UserService();
    }

    /**
     * List all users, optionally filtered by ?role_uuid=.
     */
    public function index(): ResponseInterface
    {
        $roleUuid = $this->request->getGet('role_uuid');
        $users = $this->userService->list($roleUuid);

        return $this->success($users, 'Usuarios obtenidos exitosamente');
    }

    /**
     * Show a single user by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $user = $this->userService->getById($uuid);
        if (! $user) {
            return $this->error('Usuario no encontrado', ResponseInterface::HTTP_NOT_FOUND, $this->userService->getErrors());
        }

        return $this->success($user, 'Usuario obtenido exitosamente');
    }

    /**
     * Create a new user.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name'     => 'required|max_length[255]',
            'email'    => 'required|valid_email|max_length[255]',
            'password' => 'required|min_length[6]',
            'fk_rol'   => 'required',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del usuario', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $user = $this->userService->create($json);
        if (! $user) {
            return $this->error('No se pudo crear el usuario', ResponseInterface::HTTP_BAD_REQUEST, $this->userService->getErrors());
        }

        return $this->success($user, 'Usuario creado exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update an existing user.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name'     => 'permit_empty|max_length[255]',
            'email'    => 'permit_empty|valid_email|max_length[255]',
            'password' => 'permit_empty|min_length[6]',
            'fk_rol'   => 'permit_empty',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos del usuario', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $user = $this->userService->update($uuid, $json);
        if (! $user) {
            $status = in_array('Usuario no encontrado', $this->userService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar el usuario', $status, $this->userService->getErrors());
        }

        return $this->success($user, 'Usuario actualizado exitosamente');
    }

    /**
     * Soft delete a user.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->userService->delete($uuid)) {
            $status = in_array('Usuario no encontrado', $this->userService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo eliminar el usuario', $status, $this->userService->getErrors());
        }

        return $this->success(null, 'Usuario eliminado exitosamente');
    }
}
