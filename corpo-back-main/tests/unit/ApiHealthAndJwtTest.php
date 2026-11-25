<?php

namespace Tests\Unit;

use App\Services\AuthService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use RuntimeException;

/**
 * @internal
 */
final class ApiHealthAndJwtTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testHealthEndpointReturnsStandardSuccessEnvelope(): void
    {
        $result = $this->get('api/v1/health');

        $result->assertStatus(200);
        $result->assertJSONFragment([
            'status'  => 'success',
            'message' => 'Servicio operativo',
            'errors'  => null,
        ]);
    }

    public function testAuthServiceIssuesAndValidatesValidJwt(): void
    {
        $auth = new AuthService();
        $token = $auth->generateToken(['uid' => 42, 'role' => 'admin']);

        $this->assertNotEmpty($token);

        $claims = $auth->validateToken($token);
        $this->assertEquals(42, $claims['uid']);
        $this->assertEquals('admin', $claims['role']);
    }

    public function testAuthServiceRejectsInvalidToken(): void
    {
        $this->expectException(RuntimeException::class);

        $auth = new AuthService();
        $auth->validateToken('invalid.token.structure');
    }

    public function testProtectedRouteWithoutTokenReturns401(): void
    {
        $result = $this->get('api/v1/protected-sample');

        $result->assertStatus(401);
        $result->assertJSONFragment([
            'status' => 'error',
            'data'   => null,
        ]);
    }

    public function testProtectedRouteWithValidTokenReturns200(): void
    {
        $auth = new AuthService();
        $token = $auth->generateToken(['sub' => 'test-user-1']);

        $result = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
        ])->get('api/v1/protected-sample');

        $result->assertStatus(200);
        $result->assertJSONFragment([
            'status'  => 'success',
            'message' => 'Autorización exitosa',
        ]);
    }
}
