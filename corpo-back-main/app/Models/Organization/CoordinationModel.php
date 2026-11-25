<?php

namespace App\Models\Organization;

use App\Models\BaseModel;

class CoordinationModel extends BaseModel
{
    protected $table = 'organization.coordination';
    protected $allowedFields = [
        'uuid',
        'name',
        'department_fk',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $validationRules = [
        'name'          => 'required|max_length[255]',
        'department_fk' => 'required',
    ];
}
