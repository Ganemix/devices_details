<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class SwaggerDocsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testDocsHtmlIsServed(): void
    {
        $result = $this->get('docs');

        $result->assertStatus(200);
        $result->assertSee('corpo-back API');
        $result->assertSee('SwaggerUIBundle');
    }

    public function testOpenApiJsonSchemaIsServed(): void
    {
        $result = $this->get('docs/openapi.json');

        $result->assertStatus(200);
        $result->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        $data = json_decode($result->getJSON(), true);
        $this->assertIsArray($data);
        $this->assertEquals('3.0.3', $data['openapi']);
        $this->assertEquals('corpo-back API', $data['info']['title']);
        $this->assertArrayHasKey('/api/v1/auth/login', $data['paths']);
        $this->assertArrayHasKey('/api/v1/devices', $data['paths']);
        $this->assertArrayHasKey('BearerAuth', $data['components']['securitySchemes']);
    }

    public function testApiDocsAliasWorks(): void
    {
        $result = $this->get('api/docs');
        $result->assertStatus(200);
    }
}
