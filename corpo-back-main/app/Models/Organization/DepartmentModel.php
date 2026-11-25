<?php

namespace App\Models\Organization;

use App\Models\BaseModel;

class DepartmentModel extends BaseModel
{
    protected $table = 'organization.department';
    protected $allowedFields = [
        'uuid',
        'name',
        'module_fk',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $validationRules = [
        'name'      => 'required|max_length[255]',
        'module_fk' => 'required',
    ];
}
