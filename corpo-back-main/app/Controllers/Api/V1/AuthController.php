<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\AuthService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Class AuthController
 *
 * Handles user authentication, token issuance, and profile verification.
 */
class AuthController extends BaseController
{
    protected AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    /**
     * Authenticate user credentials and return JWT token.
     */
    public function login(): ResponseInterface
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Datos de validación inválidos', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $email = trim((string) ($json['email'] ?? ''));
        $password = (string) ($json['password'] ?? '');

        $result = $this->authService->attempt($email, $password);
        if (! $result) {
            return $this->error('Correo o contraseña incorrectos', ResponseInterface::HTTP_UNAUTHORIZED, $this->authService->getErrors());
        }

        return $this->success($result, 'Inicio de sesión exitoso');
    }

    /**
     * Retrieve authenticated user profile from token claims.
     */
    public function me(): ResponseInterface
    {
        $claims = $this->request->jwtClaims ?? null;
        if (! $claims || empty($claims['sub'])) {
            return $this->error('No autenticado', ResponseInterface::HTTP_UNAUTHORIZED);
        }

        $userProfile = $this->authService->getUserProfile((string) $claims['sub']);
        if (! $userProfile) {
            return $this->error('Usuario no encontrado', ResponseInterface::HTTP_NOT_FOUND);
        }

        return $this->success($userProfile, 'Perfil de usuario obtenido');
    }
}
