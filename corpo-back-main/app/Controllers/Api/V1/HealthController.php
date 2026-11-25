<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

/**
 * Class HealthController
 *
 * Verifies system availability and database connectivity.
 */
class HealthController extends BaseController
{
    /**
     * Check health status of the application and PostgreSQL database.
     */
    public function index(): ResponseInterface
    {
        $dbStatus = 'disconnected';
        $dbDetails = null;

        try {
            $db = Database::connect();
            if ($db->connect()) {
                $dbStatus = 'connected';
                $dbDetails = [
                    'driver'   => $db->DBDriver,
                    'database' => $db->getDatabase(),
                ];
            }
        } catch (Throwable $e) {
            $dbStatus = 'error';
            $dbDetails = [
                'error' => $e->getMessage(),
            ];
        }

        $data = [
            'app'       => 'corpo-back',
            'version'   => '1.0.0',
            'status'    => 'ok',
            'timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'database'  => [
                'status'  => $dbStatus,
                'details' => $dbDetails,
            ],
        ];

        return $this->success($data, 'Servicio operativo');
    }
}
