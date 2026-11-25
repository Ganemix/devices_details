<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;

class BrandModel extends BaseModel
{
    protected $table = 'inventory.brand';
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
