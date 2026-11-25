<?php

namespace App\Models\Security;

use App\Models\BaseModel;

class RoleModel extends BaseModel
{
    protected $table = 'security.rol';
    protected $allowedFields = [
        'uuid',
        'name',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $validationRules = [
        'name' => 'required|max_length[255]',
    ];
}
