<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Inventory\CategoryService;
use CodeIgniter\HTTP\ResponseInterface;

class CategoryController extends BaseController
{
    protected CategoryService $categoryService;

    public function __construct()
    {
        $this->categoryService = new CategoryService();
    }

    /**
     * List all active categories.
     */
    public function index(): ResponseInterface
    {
        $categories = $this->categoryService->list();

        return $this->success($categories, 'Categorías obtenidas exitosamente');
    }

    /**
     * Show a category by UUID.
     */
    public function show(string $uuid): ResponseInterface
    {
        $category = $this->categoryService->getById($uuid);
        if (! $category) {
            return $this->error('Categoría no encontrada', ResponseInterface::HTTP_NOT_FOUND, $this->categoryService->getErrors());
        }

        return $this->success($category, 'Categoría obtenida exitosamente');
    }

    /**
     * Create a category.
     */
    public function create(): ResponseInterface
    {
        $rules = [
            'name' => 'required|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getPost();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en los datos de la categoría', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $category = $this->categoryService->create($json);
        if (! $category) {
            return $this->error('No se pudo crear la categoría', ResponseInterface::HTTP_BAD_REQUEST, $this->categoryService->getErrors());
        }

        return $this->success($category, 'Categoría creada exitosamente', ResponseInterface::HTTP_CREATED);
    }

    /**
     * Update a category.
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
            return $this->error('Error de validación en los datos de la categoría', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $category = $this->categoryService->update($uuid, $json);
        if (! $category) {
            $status = in_array('Categoría no encontrada', $this->categoryService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_BAD_REQUEST;

            return $this->error('No se pudo actualizar la categoría', $status, $this->categoryService->getErrors());
        }

        return $this->success($category, 'Categoría actualizada exitosamente');
    }

    /**
     * Delete a category.
     */
    public function delete(string $uuid): ResponseInterface
    {
        if (! $this->categoryService->delete($uuid)) {
            $status = in_array('Categoría no encontrada', $this->categoryService->getErrors(), true)
                ? ResponseInterface::HTTP_NOT_FOUND
                : ResponseInterface::HTTP_CONFLICT;

            return $this->error('No se pudo eliminar la categoría', $status, $this->categoryService->getErrors());
        }

        return $this->success(null, 'Categoría eliminada exitosamente');
    }
}
