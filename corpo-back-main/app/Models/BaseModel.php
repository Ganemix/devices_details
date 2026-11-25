<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Class BaseModel
 *
 * Base database model ensuring consistent return types, UTC timestamps,
 * UUID v4 generation, and standard configuration for all entity models.
 */
abstract class BaseModel extends Model
{
    /**
     * Default return type for query results.
     *
     * @var string
     */
    protected $returnType = 'array';

    /**
     * Primary key field name.
     *
     * @var string
     */
    protected $primaryKey = 'uuid';

    /**
     * Whether primary key is auto-incrementing.
     *
     * @var bool
     */
    protected $useAutoIncrement = false;

    /**
     * Whether to use soft deletes by default. Can be overridden in child models.
     *
     * @var bool
     */
    protected $useSoftDeletes = true;

    /**
     * Automatically manage timestamps on insert/update.
     *
     * @var bool
     */
    protected $useTimestamps = true;

    /**
     * Date format to use for timestamps in PostgreSQL.
     *
     * @var string
     */
    protected $dateFormat = 'datetime';

    /**
     * Created timestamp column name.
     *
     * @var string
     */
    protected $createdField = 'created_at';

    /**
     * Updated timestamp column name.
     *
     * @var string
     */
    protected $updatedField = 'updated_at';

    /**
     * Deleted timestamp column name for soft deletes.
     *
     * @var string
     */
    protected $deletedField = 'deleted_at';

    /**
     * Model callbacks.
     */
    protected $beforeInsert = ['generateUuid'];

    /**
     * Auto-generate UUID v4 on insert when primary key is uuid and not set.
     */
    protected function generateUuid(array $data): array
    {
        if ($this->primaryKey === 'uuid' && empty($data['data']['uuid'])) {
            $data['data']['uuid'] = $this->createUuidV4();
        }

        return $data;
    }

    /**
     * Generates a cryptographically secure RFC 4122 compliant UUID v4.
     */
    public function createUuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
