<?php

namespace App\Filters;

use App\Services\AuthService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Class JwtAuthFilter
 *
 * Validates incoming Authorization Bearer JWT tokens.
 */
class JwtAuthFilter implements FilterInterface
{
    /**
     * Inspect authorization header, decode JWT, and reject unauthenticated requests.
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getServer('HTTP_AUTHORIZATION')
            ?? $request->getHeaderLine('Authorization');

        if (empty($header) || ! preg_match('/Bearer\s+(.+)$/i', $header, $matches)) {
            $response = service('response');
            return $response
                ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                ->setContentType('application/json')
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Token de autorización no proporcionado o formato inválido',
                    'data'    => null,
                    'errors'  => [
                        'auth' => 'Encabezado Authorization: Bearer <token> requerido',
                    ],
                ]);
        }

        $token = trim($matches[1]);
        $authService = new AuthService();

        try {
            $claims = $authService->validateToken($token);
            // Attach token claims to request attribute for downstream controllers
            $request->jwtClaims = $claims;
        } catch (Throwable $e) {
            $response = service('response');
            return $response
                ->setStatusCode(ResponseInterface::HTTP_UNAUTHORIZED)
                ->setContentType('application/json')
                ->setJSON([
                    'status'  => 'error',
                    'message' => 'Token de autenticación inválido o expirado',
                    'data'    => null,
                    'errors'  => [
                        'auth' => $e->getMessage(),
                    ],
                ]);
        }

        return $request;
    }

    /**
     * After filter execution (no modifications needed).
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
