<?php

namespace App\Services\Security;

use App\Models\Security\PreferenceModel;
use App\Models\Security\UserModel;
use App\Services\BaseService;

class PreferenceService extends BaseService
{
    protected PreferenceModel $preferenceModel;
    protected UserModel $userModel;

    public function __construct()
    {
        $this->preferenceModel = new PreferenceModel();
        $this->userModel = new UserModel();
    }

    /**
     * Retrieve or initialize preferences for a specific user.
     */
    public function getByUser(string $userUuid): array
    {
        $preference = $this->preferenceModel
            ->where('app_user_fk', $userUuid)
            ->first();

        if (! $preference) {
            $uuid = $this->preferenceModel->createUuidV4();
            $this->preferenceModel->insert([
                'uuid'        => $uuid,
                'layout_type' => 'default',
                'theme_color' => 'blue',
                'app_user_fk' => $userUuid,
            ]);

            return [
                'layout_type' => 'default',
                'theme_color' => 'blue',
            ];
        }

        return [
            'layout_type' => $preference['layout_type'],
            'theme_color' => $preference['theme_color'],
        ];
    }

    /**
     * Update user preferences.
     */
    public function updateForUser(string $userUuid, array $data): ?array
    {
        $this->clearErrors();

        $user = $this->userModel->find($userUuid);
        if (! $user) {
            $this->setError('Usuario no encontrado', 'user');
            return null;
        }

        $preference = $this->preferenceModel
            ->where('app_user_fk', $userUuid)
            ->first();

        $updateData = [];
        if (isset($data['layout_type'])) {
            $updateData['layout_type'] = trim((string) $data['layout_type']);
        }
        if (isset($data['theme_color'])) {
            $updateData['theme_color'] = trim((string) $data['theme_color']);
        }

        if (empty($updateData)) {
            return $this->getByUser($userUuid);
        }

        if ($preference) {
            $this->preferenceModel->update($preference['uuid'], $updateData);
        } else {
            $updateData['uuid'] = $this->preferenceModel->createUuidV4();
            $updateData['app_user_fk'] = $userUuid;
            if (! isset($updateData['layout_type'])) {
                $updateData['layout_type'] = 'default';
            }
            if (! isset($updateData['theme_color'])) {
                $updateData['theme_color'] = 'blue';
            }
            $this->preferenceModel->insert($updateData);
        }

        return $this->getByUser($userUuid);
    }
}
