<?php

namespace App\Filters;

use App\Services\Security\UserAuditService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class UserAuditFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        return $request;
    }

    /**
     * Inspect response and record mutating activities in user_audit table.
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $method = strtoupper($request->getMethod());
        // Only audit mutating actions (POST, PUT, PATCH, DELETE)
        if (! in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return $response;
        }

        $userUuid = $request->jwtClaims['sub'] ?? null;
        if (! $userUuid) {
            return $response;
        }

        try {
            $path = $request->getUri()->getPath();
            $statusCode = (string) $response->getStatusCode();
            $ip = $request->getIPAddress();

            // Extract table or resource name from path
            $segments = explode('/', trim($path, '/'));
            $tableName = $segments[2] ?? ($segments[1] ?? 'unknown');

            $action = match ($method) {
                'POST'   => 'CREATE',
                'PUT', 'PATCH' => 'UPDATE',
                'DELETE' => 'DELETE',
                default  => $method,
            };

            $auditService = new UserAuditService();
            $auditService->log(
                (string) $userUuid,
                $action,
                $method,
                $ip,
                $statusCode,
                $tableName,
                $path
            );
        } catch (Throwable $e) {
            log_message('error', 'UserAuditFilter failed: ' . $e->getMessage());
        }

        return $response;
    }
}
