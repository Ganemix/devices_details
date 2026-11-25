<?php

namespace App\Libraries;

use CodeIgniter\Debug\BaseExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Class ApiExceptionExceptionHandler
 *
 * Ensures all API errors and exceptions always return standard JSON envelopes
 * with appropriate HTTP status codes, never HTML.
 */
class ApiExceptionExceptionHandler extends BaseExceptionHandler implements ExceptionHandlerInterface
{
    public function handle(
        Throwable $exception,
        RequestInterface $request,
        ResponseInterface $response,
        int $statusCode,
        int $exitCode,
    ): void {
        // Normalize status code if needed
        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = ResponseInterface::HTTP_INTERNAL_SERVER_ERROR;
        }

        if ($exception instanceof PageNotFoundException) {
            $statusCode = ResponseInterface::HTTP_NOT_FOUND;
        }

        $message = match ($statusCode) {
            ResponseInterface::HTTP_NOT_FOUND => 'Ruta o recurso no encontrado',
            ResponseInterface::HTTP_METHOD_NOT_ALLOWED => 'Método HTTP no permitido para este recurso',
            ResponseInterface::HTTP_UNAUTHORIZED => 'No autenticado',
            ResponseInterface::HTTP_FORBIDDEN => 'No autorizado para acceder a este recurso',
            ResponseInterface::HTTP_UNPROCESSABLE_ENTITY => 'Error de validación en los datos enviados',
            ResponseInterface::HTTP_INTERNAL_SERVER_ERROR => 'Error interno en el servidor',
            default => ! empty($exception->getMessage()) ? $exception->getMessage() : 'Ocurrió un error inesperado',
        };

        // Determine errors payload
        $errors = null;
        if (ENVIRONMENT !== 'production') {
            $errors = [
                'exception' => get_class($exception),
                'message'   => $exception->getMessage(),
                'file'      => $exception->getFile(),
                'line'      => $exception->getLine(),
            ];
        } else {
            if ($statusCode === ResponseInterface::HTTP_INTERNAL_SERVER_ERROR) {
                $errors = ['server' => 'Por favor contacte al administrador del sistema'];
            }
        }

        $payload = [
            'status'  => 'error',
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ];

        if (! headers_sent()) {
            header(
                sprintf(
                    'HTTP/%s %s %s',
                    $request->getProtocolVersion(),
                    $statusCode,
                    $response->getReasonPhrase(),
                ),
                true,
                $statusCode,
            );
            header('Content-Type: application/json; charset=UTF-8');
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (ENVIRONMENT !== 'testing') {
            exit($exitCode);
        }
    }
}
