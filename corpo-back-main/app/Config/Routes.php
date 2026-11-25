<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Global root redirect or simple ping
$routes->get('/', 'Api\V1\HealthController::index');

// Direct /api/health alias
$routes->get('api/health', 'Api\V1\HealthController::index');

// Interactive Swagger UI & OpenAPI Specification
$routes->get('docs', 'DocsController::index');
$routes->get('docs/openapi.json', 'DocsController::openapi');
$routes->get('api/docs', 'DocsController::index');
$routes->get('api/docs/openapi.json', 'DocsController::openapi');

// Group all v1 API endpoints
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1'], static function (RouteCollection $routes): void {
    // Health check endpoint
    $routes->get('health', 'HealthController::index');

    // Authentication endpoints (Phase 2 real DB auth)
    $routes->group('auth', static function (RouteCollection $routes): void {
        $routes->post('login', 'AuthController::login');
        $routes->get('me', 'AuthController::me', ['filter' => 'jwt']);

        // Sample token testing route (Phase 1 legacy test helper)
        $routes->post('sample-token', 'SampleProtectedController::issueSampleToken');
    });

    // Organization module resources (Phase 3 Core - Hito 1)
    $routes->group('modules', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'ModuleController::index');
        $routes->post('', 'ModuleController::create');
        $routes->get('(:segment)', 'ModuleController::show/$1');
        $routes->put('(:segment)', 'ModuleController::update/$1');
        $routes->delete('(:segment)', 'ModuleController::delete/$1');
    });

    $routes->group('departments', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'DepartmentController::index');
        $routes->post('', 'DepartmentController::create');
        $routes->get('(:segment)', 'DepartmentController::show/$1');
        $routes->put('(:segment)', 'DepartmentController::update/$1');
        $routes->delete('(:segment)', 'DepartmentController::delete/$1');
    });

    $routes->group('coordinations', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'CoordinationController::index');
        $routes->post('', 'CoordinationController::create');
        $routes->get('(:segment)', 'CoordinationController::show/$1');
        $routes->put('(:segment)', 'CoordinationController::update/$1');
        $routes->delete('(:segment)', 'CoordinationController::delete/$1');
    });

    // Security & User Management resources (Phase 3 Core - Hito 2)
    $routes->group('roles', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'RoleController::index');
        $routes->post('', 'RoleController::create');
        $routes->get('(:segment)', 'RoleController::show/$1');
        $routes->put('(:segment)', 'RoleController::update/$1');
        $routes->delete('(:segment)', 'RoleController::delete/$1');
    });

    $routes->group('users', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'UserController::index');
        $routes->post('', 'UserController::create');
        $routes->get('(:segment)', 'UserController::show/$1');
        $routes->put('(:segment)', 'UserController::update/$1');
        $routes->delete('(:segment)', 'UserController::delete/$1');
    });

    $routes->group('preferences', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'PreferenceController::show');
        $routes->put('', 'PreferenceController::update');
    });

    $routes->get('audit-logs', 'UserAuditController::index', ['filter' => 'jwt']);

    // Inventory resources (Phase 3 Core - Hito 3)
    $routes->group('brands', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'BrandController::index');
        $routes->post('', 'BrandController::create');
        $routes->get('(:segment)', 'BrandController::show/$1');
        $routes->put('(:segment)', 'BrandController::update/$1');
        $routes->delete('(:segment)', 'BrandController::delete/$1');
    });

    $routes->group('categories', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'CategoryController::index');
        $routes->post('', 'CategoryController::create');
        $routes->get('(:segment)', 'CategoryController::show/$1');
        $routes->put('(:segment)', 'CategoryController::update/$1');
        $routes->delete('(:segment)', 'CategoryController::delete/$1');
    });

    $routes->group('devices', ['filter' => ['jwt', 'audit']], static function (RouteCollection $routes): void {
        $routes->get('', 'DeviceController::index');
        $routes->post('', 'DeviceController::create');
        $routes->get('(:segment)', 'DeviceController::show/$1');
        $routes->put('(:segment)', 'DeviceController::update/$1');
        $routes->delete('(:segment)', 'DeviceController::delete/$1');
    });

    // Sample protected route guarded by JWT filter
    $routes->get('protected-sample', 'SampleProtectedController::protectedResource', ['filter' => 'jwt']);
});
