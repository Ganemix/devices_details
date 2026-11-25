<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Inventory\BrandService;
use CodeIgniter\HTTP\ResponseInterface;

class BrandController extends BaseController
{
    protected BrandService $brandService;

    public function __construct()
    {
        $this->brandService = new BrandService();
    }

    /**
     * List all active brands.
     */
    public function index(): ResponseInterface
    {
        $brands = $this->brandService->list();

        return $this->success($brands, 'Marcas obtenidas exitosamente');
    }

    /**
     * Show a brand by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $brand = $this->brandService->getById($uuid);
        if (! $brand) {
            return $this->error('Marca no encontrada', ResponseInterface::HTTP_NOT_FOUND, $this->brandService->getErrors());
        }

        return $this->success($brand, 'Marca obtenida exitosamente');
    }

    /**
     * Create a brand.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name' => 'required|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos de la marca', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $brand = $this->brandService->create($json);
        if (! $brand) {
            return $this->error('No se pudo crear la marca', ResponseInterface::HTTP_BAD_REQUEST, $this->brandService->getErrors());
        }

        return $this->success($brand, 'Marca creada exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update a brand.
     */
    public function update(string $uuid): ResponseInterface
    {
        $rules = [
            'name' => 'permit_empty|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! is_array($json) || empty($json)) {
            $json = $this->request->getPost();
        }
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos de la marca', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $brand = $this->brandService->update($uuid, $json);
        if (! $brand) {
            $status = in_array('Marca no encontrada', $this->brandService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar la marca', $status, $this->brandService->getErrors());
        }

        return $this->success($brand, 'Marca actualizada exitosamente');
    }

    /**
     * Delete a brand.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->brandService->delete($uuid)) {
            $status = in_array('Marca no encontrada', $this->brandService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar la marca', $status, $this->brandService->getErrors());
        }

        return $this->success(null, 'Marca eliminada exitosamente');
    }
}
