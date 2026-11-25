<?php

namespace App\Services;

use App\Models\Security\PermissionModel;
use App\Models\Security\RoleModel;
use App\Models\Security\UserModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

/**
 * Class AuthService
 *
 * Handles JWT token generation, cryptographic validation, and user authentication against database.
 */
class AuthService extends BaseService
{
    protected string $secretKey;
    protected int $ttl;
    protected string $algorithm;

    protected UserModel $userModel;
    protected RoleModel $roleModel;
    protected PermissionModel $permissionModel;

    public function __construct()
    {
        $this->secretKey = (string) (env('JWT_SECRET', ''));
        if (empty($this->secretKey)) {
            $this->secretKey = 'corpo-back-default-dev-secret-change-in-production';
        }

        $this->ttl = (int) env('JWT_TTL', 3600);
        $this->algorithm = (string) env('JWT_ALGORITHM', 'HS256');

        $this->userModel = new UserModel();
        $this->roleModel = new RoleModel();
        $this->permissionModel = new PermissionModel();
    }

    protected function toBool(mixed $val): bool
    {
        return in_array($val, [true, 't', 'true', '1', 1], true);
    }

    /**
     * Authenticate user credentials and return signed JWT with profile data.
     *
     * @return array{token: string, token_type: string, expires_in: int, user: array}|null
     */
    public function attempt(string $email, string $password): ?array
    {
        $this->clearErrors();

        $user = $this->userModel->where('email', $email)->first();
        if (! $user) {
            $this->setError('Credenciales inválidas', 'auth');
            return null;
        }

        if (! password_verify($password, $user['password'])) {
            $this->setError('Credenciales inválidas', 'auth');
            return null;
        }

        $role = $this->roleModel->find($user['fk_rol']);
        $permission = $role ? $this->permissionModel->where('rol_fk', $role['uuid'])->first() : null;

        $claims = [
            'sub'         => $user['uuid'],
            'email'       => $user['email'],
            'name'        => $user['name'],
            'role'        => $role['name'] ?? null,
            'permissions' => [
                'create' => $this->toBool($permission['create'] ?? false),
                'update' => $this->toBool($permission['update'] ?? false),
                'delete' => $this->toBool($permission['delete'] ?? false),
            ],
        ];

        $token = $this->generateToken($claims);

        return [
            'token'      => $token,
            'token_type' => 'Bearer',
            'expires_in' => $this->ttl,
            'user'       => [
                'uuid'        => $user['uuid'],
                'name'        => $user['name'],
                'email'       => $user['email'],
                'role'        => $role['name'] ?? null,
                'permissions' => $claims['permissions'],
            ],
        ];
    }

    /**
     * Retrieve authenticated user details by UUID.
     */
    public function getUserProfile(string $userUuid): ?array
    {
        $user = $this->userModel->find($userUuid);
        if (! $user) {
            return null;
        }

        $role = $this->roleModel->find($user['fk_rol']);
        $permission = $role ? $this->permissionModel->where('rol_fk', $role['uuid'])->first() : null;

        return [
            'uuid'        => $user['uuid'],
            'name'        => $user['name'],
            'email'       => $user['email'],
            'role'        => $role['name'] ?? null,
            'permissions' => [
                'create' => $this->toBool($permission['create'] ?? false),
                'update' => $this->toBool($permission['update'] ?? false),
                'delete' => $this->toBool($permission['delete'] ?? false),
            ],
            'created_at'  => $user['created_at'],
        ];
    }

    /**
     * Generate a new JWT token with standard and custom claims.
     *
     * @param array $payload Custom claims
     * @return string Signed JWT token string
     */
    public function generateToken(array $payload = []): string
    {
        $issuedAt = time();
        $expire = $issuedAt + $this->ttl;

        $tokenPayload = array_merge($payload, [
            'iss' => env('app.baseURL', 'http://localhost:8080/'),
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expire,
        ]);

        return JWT::encode($tokenPayload, $this->secretKey, $this->algorithm);
    }

    /**
     * Validate and decode a JWT token.
     *
     * @param string $token JWT token string
     * @return array Decoded token payload as associative array
     * @throws RuntimeException If token is invalid or expired
     */
    public function validateToken(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secretKey, $this->algorithm));
            return (array) $decoded;
        } catch (Throwable $e) {
            $this->setError($e->getMessage(), 'jwt');
            throw new RuntimeException($e->getMessage(), 401, $e);
        }
    }

    /**
     * Get configured token time-to-live in seconds.
     */
    public function getTtl(): int
    {
        return $this->ttl;
    }
}
