<?php

namespace App\Models\Security;

use App\Models\BaseModel;

class UserModel extends BaseModel
{
    protected $table = 'security.app_user';
    protected $allowedFields = [
        'uuid',
        'name',
        'email',
        'password',
        'fk_rol',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $validationRules = [
        'name'     => 'required|max_length[255]',
        'email'    => 'required|valid_email|max_length[255]',
        'password' => 'required|min_length[6]',
        'fk_rol'   => 'required',
    ];

    protected $beforeInsert = ['generateUuid', 'hashPassword'];
    protected $beforeUpdate = ['hashPassword'];

    protected function hashPassword(array $data): array
    {
        if (isset($data['data']['password']) && ! empty($data['data']['password'])) {
            // Hash password using BCRYPT if not already hashed
            $info = password_get_info($data['data']['password']);
            if ($info['algo'] === null || $info['algo'] === 0) {
                $data['data']['password'] = password_hash($data['data']['password'], PASSWORD_BCRYPT);
            }
        }

        return $data;
    }
}
