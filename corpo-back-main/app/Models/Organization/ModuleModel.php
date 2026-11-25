<?php

namespace App\Models\Organization;

use App\Models\BaseModel;

class ModuleModel extends BaseModel
{
    protected $table = 'organization.module';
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
