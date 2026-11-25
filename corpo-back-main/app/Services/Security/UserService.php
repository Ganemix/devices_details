<?php

namespace App\Services\Security;

use App\Models\Security\PreferenceModel;
use App\Models\Security\RoleModel;
use App\Models\Security\UserModel;
use App\Services\BaseService;
use Config\Database;
use Throwable;

class UserService extends BaseService
{
    protected UserModel $userModel;
    protected RoleModel $roleModel;
    protected PreferenceModel $preferenceModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
        $this->preferenceModel = new PreferenceModel();
    }

    /**
     * Retrieve all active users with their role, sanitizing sensitive credentials.
     */
    public function list(?string $roleUuid = null): array
    {
        $builder = $this->userModel
            ->select('security.app_user.uuid, security.app_user.name, security.app_user.email, security.app_user.fk_rol, security.app_user.created_at, security.app_user.updated_at, security.rol.name as role_name')
            ->join('security.rol', 'security.rol.uuid = security.app_user.fk_rol', 'left')
            ->where('security.app_user.deleted_at', null)
            ->orderBy('security.app_user.name', 'ASC');

        if (! empty($roleUuid)) {
            $builder->where('security.app_user.fk_rol', $roleUuid);
        }

        return $builder->findAll();
    }

    /**
     * Retrieve user by UUID with role and preferences.
     */
    public function getById(string $uuid): ?array
    {
        $user = $this->userModel
            ->select('security.app_user.uuid, security.app_user.name, security.app_user.email, security.app_user.fk_rol, security.app_user.created_at, security.app_user.updated_at, security.rol.name as role_name')
            ->join('security.rol', 'security.rol.uuid = security.app_user.fk_rol', 'left')
            ->where('security.app_user.uuid', $uuid)
            ->first();

        if (! $user) {
            $this->setError('Usuario no encontrado', 'user');
            return null;
        }

        $preference = $this->preferenceModel
            ->where('app_user_fk', $uuid)
            ->first();

        $user['preference'] = $preference ? [
            'layout_type' => $preference['layout_type'],
            'theme_color' => $preference['theme_color'],
        ] : null;

        return $user;
    }

    /**
     * Create a new user with default preferences.
     */
    public function create(array $data): ?array
    {
        $this->clearErrors();

        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $roleUuid = trim((string) ($data['fk_rol'] ?? ''));

        if ($name === '') {
            $this->setError('El nombre del usuario es requerido', 'name');
            return null;
        }

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setError('Debe proporcionar un correo electrónico válido', 'email');
            return null;
        }

        if (strlen($password) < 6) {
            $this->setError('La contraseña debe tener al menos 6 caracteres', 'password');
            return null;
        }

        $role = $this->roleModel->find($roleUuid);
        if (! $role) {
            $this->setError('El rol especificado no existe', 'fk_rol');
            return null;
        }

        $existing = $this->userModel->where('email', $email)->first();
        if ($existing) {
            $this->setError('Ya existe un usuario con este correo electrónico', 'email');
            return null;
        }

        $db = Database::connect();
        $db->transBegin();

        try {
            $uuid = $this->userModel->createUuidV4();
            $this->userModel->insert([
                'uuid'     => $uuid,
                'name'     => $name,
                'email'    => $email,
                'password' => $password, // Auto-hashed by UserModel
                'fk_rol'   => $roleUuid,
            ]);

            // Create initial default UI preferences
            $this->preferenceModel->insert([
                'uuid'        => $this->preferenceModel->createUuidV4(),
                'layout_type' => 'default',
                'theme_color' => 'blue',
                'app_user_fk' => $uuid,
            ]);

            $db->transCommit();
            return $this->getById($uuid);
        } catch (Throwable $e) {
            $db->transRollback();
            $this->setError($e->getMessage(), 'database');
            return null;
        }
    }

    /**
     * Update an existing user.
     */
    public function update(string $uuid, array $data): ?array
    {
        $this->clearErrors();

        $user = $this->userModel->find($uuid);
        if (! $user) {
            $this->setError('Usuario no encontrado', 'user');
            return null;
        }

        $updateData = [];

        if (isset($data['name'])) {
            $name = trim((string) $data['name']);
            if ($name === '') {
                $this->setError('El nombre del usuario no puede estar vacío', 'name');
                return null;
            }
            $updateData['name'] = $name;
        }

        if (isset($data['email'])) {
            $email = strtolower(trim((string) $data['email']));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->setError('Debe proporcionar un correo electrónico válido', 'email');
                return null;
            }

            $duplicate = $this->userModel
                ->where('email', $email)
                ->where('uuid !=', $uuid)
                ->first();

            if ($duplicate) {
                $this->setError('Ya existe otro usuario con este correo electrónico', 'email');
                return null;
            }

            $updateData['email'] = $email;
        }

        if (isset($data['fk_rol'])) {
            $roleUuid = trim((string) $data['fk_rol']);
            $role = $this->roleModel->find($roleUuid);
            if (! $role) {
                $this->setError('El rol especificado no existe', 'fk_rol');
                return null;
            }
            $updateData['fk_rol'] = $roleUuid;
        }

        if (isset($data['password']) && ! empty($data['password'])) {
            if (strlen((string) $data['password']) < 6) {
                $this->setError('La nueva contraseña debe tener al menos 6 caracteres', 'password');
                return null;
            }
            $updateData['password'] = (string) $data['password'];
        }

        if (empty($updateData)) {
            return $this->getById($uuid);
        }

        if (! $this->userModel->update($uuid, $updateData)) {
            $this->setError($this->userModel->errors());
            return null;
        }

        return $this->getById($uuid);
    }

    /**
     * Soft delete a user.
     */
    public function delete(string $uuid): bool
    {
        $this->clearErrors();

        $user = $this->userModel->find($uuid);
        if (! $user) {
            $this->setError('Usuario no encontrado', 'user');
            return false;
        }

        return (bool) $this->userModel->delete($uuid);
    }
}
