<?php

namespace App\Models\Security;

use App\Models\BaseModel;

class PermissionModel extends BaseModel
{
    protected $table = 'security.permission';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    protected $allowedFields = [
        'id',
        'create',
        'update',
        'delete',
        'rol_fk',
    ];

    protected $validationRules = [
        'rol_fk' => 'permit_empty',
    ];
}
