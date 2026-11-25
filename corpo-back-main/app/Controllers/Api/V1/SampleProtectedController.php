<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\AuthService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Class SampleProtectedController
 *
 * Temporary sample controller to test and demonstrate the JWT authentication pipeline.
 * Can be safely removed once business authentication is implemented in Phase 2.
 */
class SampleProtectedController extends BaseController
{
    /**
     * Generate a sample JWT token for testing purposes during Phase 1.
     */
    public function issueSampleToken(): ResponseInterface
    {
        $authService = new AuthService();

        $sampleClaims = [
            'sub'   => 'user-demo-123',
            'email' => 'developer@example.com',
            'role'  => 'developer',
        ];

        $token = $authService->generateToken($sampleClaims);

        return $this->success([
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => $authService->getTtl(),
            'claims'     => $sampleClaims,
        ], 'Token de prueba generado correctamente');
    }

    /**
     * Protected endpoint that requires a valid Authorization: Bearer <token>.
     */
    public function protectedResource(): ResponseInterface
    {
        $jwtClaims = $this->request->jwtClaims ?? null;

        return $this->success([
            'message' => 'Acceso concedido exitosamente a la ruta protegida',
            'user'    => $jwtClaims,
        ], 'Autorización exitosa');
    }
}
