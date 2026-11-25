<?php

namespace App\Models\Security;

use App\Models\BaseModel;

class UserAuditModel extends BaseModel
{
    protected $table = 'security.user_audit';
    protected $useSoftDeletes = false;
    protected $useTimestamps = true;
    protected $updatedField = ''; // Append-only audit log, no updated_at

    protected $allowedFields = [
        'uuid',
        'action',
        'method',
        'ip_address',
        'http_status',
        'table_name',
        'path',
        'created_at',
        'app_user_fk',
    ];

    protected $validationRules = [
        'action'      => 'required|max_length[255]',
        'method'      => 'required|max_length[255]',
        'ip_address'  => 'required|max_length[255]',
        'http_status' => 'required|max_length[255]',
        'table_name'  => 'required|max_length[255]',
        'path'        => 'required|max_length[255]',
        'app_user_fk' => 'required',
    ];
}
