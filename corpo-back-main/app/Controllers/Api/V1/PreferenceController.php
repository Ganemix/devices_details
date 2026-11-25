<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Security\PreferenceService;
use CodeIgniter\HTTP\ResponseInterface;

class PreferenceController extends BaseController
{
    protected PreferenceService $preferenceService;

    public function __construct()
    {
        $this->preferenceService = new PreferenceService();
    }

    /**
     * Get preferences for the currently authenticated user.
     */
    public function show(): ResponseInterface
    {
        $userUuid = (string) ($this->request->jwtClaims['sub'] ?? '');
        if (empty($userUuid)) {
            return $this->error('No autenticado', ResponseInterface::HTTP_UNAUTHORIZED);
        }

        $preferences = $this->preferenceService->getByUser($userUuid);
        return $this->success($preferences, 'Preferencias obtenidas exitosamente');
    }

    /**
     * Update preferences for the currently authenticated user.
     */
    public function update(): ResponseInterface
    {
        $userUuid = (string) ($this->request->jwtClaims['sub'] ?? '');
        if (empty($userUuid)) {
            return $this->error('No autenticado', ResponseInterface::HTTP_UNAUTHORIZED);
        }

        $rules = [
            'layout_type' => 'permit_empty|max_length[255]',
            'theme_color' => 'permit_empty|max_length[255]',
        ];

        $json = $this->request->getJSON(true) ?? $this->request->getRawInput();
        if (! $this->validateData($json, $rules)) {
            return $this->error('Error de validación en las preferencias', ResponseInterface::HTTP_UNPROCESSABLE_ENTITY, $this->validator->getErrors());
        }

        $preferences = $this->preferenceService->updateForUser($userUuid, $json);
        if (! $preferences) {
            return $this->error('No se pudieron actualizar las preferencias', ResponseInterface::HTTP_BAD_REQUEST, $this->preferenceService->getErrors());
        }

        return $this->success($preferences, 'Preferencias actualizadas exitosamente');
    }
}
