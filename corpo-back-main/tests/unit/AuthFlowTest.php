<?php

namespace Tests\Unit;

use App\Database\Seeds\InitialSetupSeeder;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class AuthFlowTest extends CIUnitTestCase
{
    use FeatureTestTrait;
    use DatabaseTestTrait;

    protected $migrate = true;
    protected $migrateOnce = true;
    protected $namespace = 'App';
    protected $seed = InitialSetupSeeder::class;

    public function testLoginWithValidCredentialsReturnsTokenAndUser(): void
    {
        $result = $this->withBody(json_encode([
            'email'    => 'admin@corpo.com',
            'password' => 'Admin123*',
        ]))->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/v1/auth/login');

        $result->assertStatus(200);
        $result->assertJSONFragment([
            'status'  => 'success',
            'message' => 'Inicio de sesión exitoso',
        ]);
    }

    public function testLoginWithInvalidPasswordReturns401(): void
    {
        $result = $this->withBody(json_encode([
            'email'    => 'admin@corpo.com',
            'password' => 'WrongPassword',
        ]))->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/v1/auth/login');

        $result->assertStatus(401);
        $result->assertJSONFragment([
            'status' => 'error',
            'data'   => null,
        ]);
    }

    public function testLoginWithInvalidEmailReturns422(): void
    {
        $result = $this->withBody(json_encode([
            'email'    => 'invalid-email',
            'password' => '123456',
        ]))->withHeaders([
            'Content-Type' => 'application/json',
        ])->post('api/v1/auth/login');

        $result->assertStatus(422);
        $result->assertJSONFragment([
            'status' => 'error',
            'data'   => null,
        ]);
    }
}
