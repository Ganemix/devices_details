<?php

namespace App\Services\Security;

use App\Models\Security\UserAuditModel;
use App\Services\BaseService;
use Throwable;

class UserAuditService extends BaseService
{
    protected UserAuditModel $auditModel;

    public function __construct()
    {
        $this->auditModel = new UserAuditModel();
    }

    /**
     * Record an audit event.
     */
    public function log(
        string $userUuid,
        string $action,
        string $method,
        string $ipAddress,
        string $httpStatus,
        string $tableName,
        string $path,
    ): bool {
        try {
            $uuid = $this->auditModel->createUuidV4();
            return (bool) $this->auditModel->insert([
                'uuid'        => $uuid,
                'action'      => $action,
                'method'      => $method,
                'ip_address'  => $ipAddress,
                'http_status' => (string) $httpStatus,
                'table_name'  => $tableName,
                'path'        => $path,
                'app_user_fk' => $userUuid,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'Audit log error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * List recent audit entries, optionally filtered by user.
     */
    public function list(?string $userUuid = null, int $limit = 50): array
    {
        $builder = $this->auditModel
            ->select('security.user_audit.*, security.app_user.name as user_name, security.app_user.email as user_email')
            ->join('security.app_user', 'security.app_user.uuid = security.user_audit.app_user_fk', 'left')
            ->orderBy('security.user_audit.created_at', 'DESC')
            ->limit($limit);

        if (! empty($userUuid)) {
            $builder->where('security.user_audit.app_user_fk', $userUuid);
        }

        return $builder->findAll();
    }
}
