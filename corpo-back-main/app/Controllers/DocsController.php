<?php

namespace App\Controllers;

use CodeIgniter\HTTP\ResponseInterface;

class DocsController extends BaseController
{
    /**
     * Render the Swagger UI HTML page.
     */
    public function index(): string|ResponseInterface
    {
        $filePath = FCPATH . 'docs/index.html';

        if (is_file($filePath)) {
            return $this->response
                ->setContentType('text/html')
                ->setBody(file_get_contents($filePath));
        }

        return $this->response->setStatusCode(404)->setJSON([
            'status'  => 'error',
            'message' => 'Swagger documentation not found',
        ]);
    }

    /**
     * Serve the OpenAPI JSON schema with CORS headers.
     */
    public function openapi(): ResponseInterface
    {
        $filePath = FCPATH . 'docs/openapi.json';

        if (! is_file($filePath)) {
            $filePath = ROOTPATH . 'docs/openapi.json';
        }

        if (is_file($filePath)) {
            return $this->response
                ->setHeader('Access-Control-Allow-Origin', '*')
                ->setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS')
                ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization')
                ->setContentType('application/json')
                ->setBody(file_get_contents($filePath));
        }

        return $this->response->setStatusCode(404)->setJSON([
            'status'  => 'error',
            'message' => 'OpenAPI schema file not found',
        ]);
    }
}
