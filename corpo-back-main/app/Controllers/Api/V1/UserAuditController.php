<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Services\Security\UserAuditService;
use CodeIgniter\HTTP\ResponseInterface;

class UserAuditController extends BaseController
{
    protected UserAuditService $auditService;

    public function __construct()
    {
        $this->auditService = new UserAuditService();
    }

    /**
     * List recent audit logs, optionally filtered by ?user_uuid=.
     */
    public function index(): ResponseInterface
    {
        $userUuid = $this->request->getGet('user_uuid');
        $limit = (int) ($this->request->getGet('limit') ?? 50);

        $logs = $this->auditService->list($userUuid, $limit);
        return $this->success($logs, 'Bitácora de auditoría obtenida exitosamente');
    }
}
