<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;

class DeviceModel extends BaseModel
{
    protected $table = 'inventory.device';
    protected $allowedFields = [
        'uuid',
        'model',
        'name',
        'date_register',
        'status',
        'government_property',
        'serial_number',
        'observation',
        'brand_fk',
        'category_fk',
        'coordination_fk',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    protected $validationRules = [
        'name'            => 'required|max_length[255]',
        'category_fk'     => 'required',
        'coordination_fk' => 'required',
    ];
}
