<?php

namespace App\Models\Inventory;

use App\Models\BaseModel;

class DeviceDetailModel extends BaseModel
{
    protected $table = 'inventory.device_detail';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    protected $allowedFields = [
        'uuid',
        'processor',
        'memory_ram',
        'storage_size',
        'ip_address',
        'mac_ethernet',
        'mac_wifi',
        'input_port',
        'input_video',
        'device_fk',
    ];

    protected $validationRules = [
        'device_fk' => 'required',
    ];
}
