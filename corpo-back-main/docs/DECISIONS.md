# Architecture Decisions & Changelog (ADR)

## ADR-001: Standard Response Wrapper
- **Context**: The API must provide consistent response structures for Astro SSG and future clients.
- **Decision**: Implemented `App\Traits\ApiResponseTrait` returning:
  - Success: `{"status": "success", "message": "...", "data": {...}, "errors": null}`
  - Error: `{"status": "error", "message": "...", "data": null, "errors": {...}}`
  - Paginated: wraps list in `data.items` and pagination metadata in `data.pagination`.
- **Consequences**: Controllers never manually format response arrays; standard HTTP codes (200, 201, 400, 401, 403, 404, 422, 500) are enforced.

## ADR-002: Global Strict JSON Exception Handling
- **Context**: Framework defaults in CI4 can return HTML error views when requested by certain browsers (`Accept: text/html`).
- **Decision**: Created `App\Libraries\ApiExceptionExceptionHandler` implementing `CodeIgniter\Debug\ExceptionHandlerInterface` and registered it in `Config\Exceptions::handler`.
- **Consequences**: Uncaught exceptions, 404 routes, 405 methods, and 500 server crashes are intercepted and serialized into standard JSON error envelopes. HTML is never returned by the API.

## ADR-003: JWT Authentication with firebase/php-jwt
- **Context**: Stateless token authentication is required for API access without external session stores.
- **Decision**: Used `firebase/php-jwt` (^7.2) with HMAC-SHA256 (`HS256`). Configuration is externalized via `JWT_SECRET`, `JWT_TTL`, and `JWT_ALGORITHM`.
- **Consequences**: Token generation and verification are encapsulated in `App\Services\AuthService`. Guarding routes is handled by `App\Filters\JwtAuthFilter` reading the `Authorization: Bearer <token>` header.

## ADR-004: PostgreSQL as Primary Database
- **Context**: PostgreSQL is the required engine for persistent data.
- **Decision**: Configured `Config\Database::$default` with `DBDriver = 'Postgre'`, default port 5432, schema `public`, and connection parameters bound to environment variables (`database.default.*`).
- **Consequences**: No hardcoded database credentials in source code.

## ADR-005: CORS Configurable via Environment
- **Context**: Astro SSG client will interact with this API across origins during development and production.
- **Decision**: Customized `Config\Cors` to parse `CORS_ALLOWED_ORIGINS` from environment variables, supporting multiple origins and credentials. Registered `cors` filter in `Config\Filters::$globals` and `Config\Filters::$required`.

## ADR-006: Containerized Local Environment Parity
- **Context**: Development environments might lack local PostgreSQL or PHP PostgreSQL drivers (`ext-pgsql`/`ext-pdo_pgsql`).
- **Decision**: Added `Dockerfile` and `compose.yaml` with PostgreSQL 16 Alpine and PHP 8.3 CLI with all needed extensions (`pgsql`, `pdo_pgsql`, `intl`, `mbstring`, `zip`).
- **Consequences**: Works out-of-the-box with `docker compose up -d` or natively on any machine with PHP + PostgreSQL installed.

## ADR-007: Domain Schemas with search_path Isolation in PostgreSQL
- **Context**: The database dump defined 3 separate domain schemas: `organization`, `security`, and `inventory`.
- **Decision**: Maintained the 3 domain schemas and configured PostgreSQL `search_path` to `security, organization, inventory, public`. Tables are explicitly namespaced in models (`schema.table`) while framework migration tracking stays isolated in `public.migrations`.
- **Consequences**: Clean domain boundaries in PostgreSQL without naming collisions, while CI4 query builder seamlessly queries models with full qualified names.

## ADR-008: Automatic UUID v4 Primary Keys in BaseModel
- **Context**: All domain tables use UUID primary keys without database default functions.
- **Decision**: Added automatic UUID v4 generation to `App\Models\BaseModel` via a `beforeInsert` callback when `$primaryKey === 'uuid'` and no value is supplied.
- **Consequences**: Controllers and services do not need to manually generate UUIDs before saving entities.

## ADR-009: Database-Backed User Authentication & Role Permissions Binding
- **Context**: Phase 2 introduced `security.app_user`, `security.rol`, and `security.permission`.
- **Decision**: Updated `App\Services\AuthService::attempt()` to verify Bcrypt password hashes against `security.app_user`, load user roles and permissions, and embed them as claims in the issued JWT token.
- **Consequences**: Full end-to-end authentication with `POST /api/v1/auth/login` and `GET /api/v1/auth/me`.

## ADR-010: Organization Domain Layer & Referential Hierarchy Guardrails
- **Context**: The enterprise organizational structure (`module` → `department` → `coordination`) is the core parent hierarchy required before inventory devices can be linked.
- **Decision**: Implemented `ModuleService`, `DepartmentService`, and `CoordinationService` with thin controllers, input validation, and business deletion guardrails (e.g. preventing module deletion if departments exist, and preventing department deletion if coordinations exist). Joined parent entity names on retrieval for consumer UI convenience.
- **Consequences**: Clean CRUD operations across `/api/v1/modules`, `/api/v1/departments`, and `/api/v1/coordinations`, protected by `jwt` filter and validated by integration tests.

## ADR-011: Security & User Management Layer with Audit Filter and Postgre Boolean Normalization
- **Context**: Operator user management, role permissions, and immutable audit logs (`security.user_audit`) are required for compliance and system security.
- **Decision**: Implemented `RoleService` (managing roles and permissions atomically), `UserService` (with Bcrypt password hashing and default preferences), `PreferenceService`, and `UserAuditFilter` that intercepts mutating HTTP actions (`POST`, `PUT`, `PATCH`, `DELETE`) to append audit trail records into `security.user_audit`. Added `toBool` normalization to handle PostgreSQL string boolean representations (`'t'`/`'f'`).
- **Consequences**: Complete CRUD for roles and users, user UI preferences, and automated background audit logging without cluttering controller code.

## ADR-012: Inventory Core with Atomic Device and Technical Detail Transactions
- **Context**: Physical assets (`inventory.device`) must be associated with brands, categories, organizational coordinations, and technical specifications (`inventory.device_detail`: processor, RAM, storage, IP, MAC, ports).
- **Decision**: Implemented `BrandService`, `CategoryService`, and `DeviceService`. For devices, atomic database transactions create and update `device` and `device_detail` records together. Referential integrity guardrails prevent deleting brands or categories while devices are assigned to them. Queries perform joins with brands, categories, coordinations, and technical specs, structuring the response with nested `detail` objects.
- **Consequences**: Robust inventory management under `/api/v1/brands`, `/api/v1/categories`, and `/api/v1/devices` with full transactional integrity, uniqueness enforcement on serial numbers and government asset codes, and complete test suite coverage.

## ADR-013: Interactive Swagger UI & OpenAPI 3.0 Documentation for Frontend Readiness
- **Context**: Frontend developers and consumer clients need a unified, interactive, and machine-readable contract of all available endpoints, payloads, JWT authentication headers, and response formats.
- **Decision**: Generated a comprehensive OpenAPI 3.0.3 specification (`docs/openapi.json` and `public/docs/openapi.json`) detailing all domain modules (Health, Auth, Organization, Security, Inventory). Implemented `App\Controllers\DocsController` and served a customized Swagger UI bundle at `/docs` (and `/api/docs`) supporting token authorization persistence and direct request execution.
- **Consequences**: Zero friction for frontend developers to inspect schemas, generate client types, and execute authenticated test requests. Verified with unit and feature tests.
