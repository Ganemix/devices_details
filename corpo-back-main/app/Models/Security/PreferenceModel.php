<?php

namespace App\Models\Security;

use App\Models\BaseModel;

class PreferenceModel extends BaseModel
{
    protected $table = 'security.preference';
    protected $useSoftDeletes = false;
    protected $useTimestamps = false;

    protected $allowedFields = [
        'uuid',
        'layout_type',
        'theme_color',
        'app_user_fk',
    ];

    protected $validationRules = [
        'layout_type' => 'required|max_length[255]',
        'theme_color' => 'required|max_length[255]',
        'app_user_fk' => 'required',
    ];
}
