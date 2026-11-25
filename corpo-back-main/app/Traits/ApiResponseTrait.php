<?php

namespace App\Traits;

use CodeIgniter\HTTP\ResponseInterface;

/**
 * Trait ApiResponseTrait
 *
 * Standardizes API responses with consistent JSON envelope across all endpoints.
 */
trait ApiResponseTrait
{
    /**
     * Return a standardized success response.
     *
     * @param mixed $data Data payload
     * @param string $message Descriptive short message
     * @param int $statusCode HTTP status code (default: 200)
     */
    protected function success(mixed $data = null, string $message = 'Operación exitosa', int $statusCode = ResponseInterface::HTTP_OK): ResponseInterface
    {
        $response = [
            'status'  => 'success',
            'message' => $message,
            'data'    => $data ?? new \stdClass(),
            'errors'  => null,
        ];

        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON($response);
    }

    /**
     * Return a standardized error response.
     *
     * @param string $message Descriptive short error message
     * @param int $statusCode HTTP status code (default: 400)
     * @param array|null $errors Key-value validation or error details
     */
    protected function error(string $message = 'Error en la solicitud', int $statusCode = ResponseInterface::HTTP_BAD_REQUEST, ?array $errors = null): ResponseInterface
    {
        $response = [
            'status'  => 'error',
            'message' => $message,
            'data'    => null,
            'errors'  => $errors,
        ];

        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON($response);
    }

    /**
     * Return a standardized paginated response.
     *
     * @param array $items List of records for the current page
     * @param array $pagination Pagination metadata (e.g., currentPage, perPage, total, pageCount)
     * @param string $message Descriptive short message
     * @param int $statusCode HTTP status code (default: 200)
     */
    protected function paginated(array $items, array $pagination, string $message = 'Datos obtenidos exitosamente', int $statusCode = ResponseInterface::HTTP_OK): ResponseInterface
    {
        $response = [
            'status'  => 'success',
            'message' => $message,
            'data'    => [
                'items'      => $items,
                'pagination' => $pagination,
            ],
            'errors'  => null,
        ];

        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON($response);
    }
}
