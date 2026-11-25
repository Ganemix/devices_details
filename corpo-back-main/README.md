# corpo-back

API REST construida con CodeIgniter 4, PostgreSQL y autenticación JWT con arquitectura por capas (Controllers → Services → Models), esquemas de dominio aislados y respuestas JSON estandarizadas.

---

## Requisitos Previos

### Con Docker Compose (Recomendado)
- Docker Desktop o Docker Engine con Docker Compose.

### Ejecución Local en Host
- PHP 8.1 o superior con extensiones activas (`pgsql`, `pdo_pgsql`, `intl`, `mbstring`, `curl`, `zip`).
- PostgreSQL 15+ local o remoto.

---

## Instalación y Puesta en Marcha

### 1. Clonar y configurar variables de entorno
```bash
cp .env.example .env
```
Ajusta en `.env` las credenciales de tu base de datos PostgreSQL y la clave secreta de JWT (`JWT_SECRET`).

### 2. Levantar con Docker Compose
```bash
# Iniciar base de datos PostgreSQL 16 y contenedor de la API
docker compose up -d --build

# Ejecutar migraciones en orden de dependencias
docker compose exec app php spark migrate

# Cargar usuario y roles semilla iniciales
docker compose exec app php spark db:seed InitialSetupSeeder
```
La API quedará disponible en `http://localhost:8080/`.

---

## Credenciales Semilla por Defecto
- **Email**: `admin@corpo.com`
- **Contraseña**: `Admin123*`
- **Rol**: `Administrador` (permisos de `create`, `update`, `delete`).

---

## Documentación Interactiva (Swagger / OpenAPI)

Para facilitar la integración del frontend y pruebas de endpoints:
- **Swagger UI interactivo**: `http://localhost:8080/docs` (o `http://localhost:8080/api/docs`)
- **Especificación OpenAPI 3.0 (JSON)**: `http://localhost:8080/docs/openapi.json`

Permite autenticarse mediante `Authorize` usando `Bearer <token>` y probar cada endpoint directamente desde el navegador o importar la especificación en herramientas como Postman, Bruno o generadores de clientes TypeScript (`openapi-typescript`, `orval`).

---

## Endpoints Principales

### 1. Salud del Sistema
- `GET /api/v1/health` (alias: `GET /api/health`): Verifica disponibilidad del servicio y conexión a PostgreSQL.

### 2. Autenticación de Usuarios
- `POST /api/v1/auth/login`: Autentica credenciales y emite token JWT con perfil y permisos.
- `GET /api/v1/auth/me` (`Bearer <token>`): Obtiene perfil del usuario activo.

### 3. Módulo Organización (Core - Hito 1)
Todos los endpoints requieren cabecera `Authorization: Bearer <token>`.

| Recurso | Método | Ruta | Descripción |
| --- | --- | --- | --- |
| **Módulos** | `GET` | `/api/v1/modules` | Listar todos los módulos activos |
| | `POST` | `/api/v1/modules` | Crear un nuevo módulo (`name`) |
| | `GET` | `/api/v1/modules/{uuid}` | Obtener detalle de un módulo |
| | `PUT` | `/api/v1/modules/{uuid}` | Actualizar nombre del módulo |
| | `DELETE` | `/api/v1/modules/{uuid}` | Soft delete (bloqueado si tiene departamentos) |
| **Departamentos** | `GET` | `/api/v1/departments` | Listar departamentos (filtro opcional `?module_fk=`) |
| | `POST` | `/api/v1/departments` | Crear departamento (`name`, `module_fk`) |
| | `GET` | `/api/v1/departments/{uuid}` | Obtener departamento con datos de módulo |
| | `PUT` | `/api/v1/departments/{uuid}` | Actualizar departamento |
| | `DELETE` | `/api/v1/departments/{uuid}` | Soft delete (bloqueado si tiene coordinaciones) |
| **Coordinaciones** | `GET` | `/api/v1/coordinations` | Listar coordinaciones (filtro opcional `?department_fk=`) |
| | `POST` | `/api/v1/coordinations` | Crear coordinación (`name`, `department_fk`) |
| | `GET` | `/api/v1/coordinations/{uuid}` | Obtener coordinación con departamento y módulo |
| | `PUT` | `/api/v1/coordinations/{uuid}` | Actualizar coordinación |
| | `DELETE` | `/api/v1/coordinations/{uuid}` | Soft delete (bloqueado si tiene equipos asociados) |

### 4. Módulo Seguridad y Usuarios (Core - Hito 2)
Todos los endpoints requieren cabecera `Authorization: Bearer <token>`. Las mutaciones (`POST`, `PUT`, `DELETE`) se registran automáticamente en `security.user_audit`.

| Recurso | Método | Ruta | Descripción |
| --- | --- | --- | --- |
| **Roles** | `GET` | `/api/v1/roles` | Listar roles con sus permisos asociados |
| | `POST` | `/api/v1/roles` | Crear rol con permisos atómicos (`name`, `description`, `can_create`, etc.) |
| | `GET` | `/api/v1/roles/{uuid}` | Detalle de rol y permisos |
| | `PUT` | `/api/v1/roles/{uuid}` | Actualizar rol y permisos |
| | `DELETE` | `/api/v1/roles/{uuid}` | Soft delete (bloqueado si hay usuarios asignados) |
| **Usuarios** | `GET` | `/api/v1/users` | Listar usuarios operadores (con rol y datos seguros) |
| | `POST` | `/api/v1/users` | Registrar usuario (crea preferencias iniciales por defecto) |
| | `GET` | `/api/v1/users/{uuid}` | Detalle completo de usuario |
| | `PUT` | `/api/v1/users/{uuid}` | Actualizar perfil o rol |
| | `DELETE` | `/api/v1/users/{uuid}` | Soft delete de usuario |
| **Preferencias** | `GET` | `/api/v1/preferences` | Obtener preferencias del usuario autenticado |
| | `PUT` | `/api/v1/preferences` | Actualizar layout, tema o navegación |
| **Auditoría** | `GET` | `/api/v1/audit-logs` | Consultar bitácora de auditoría (filtro por `user_fk` o `action`) |

### 5. Módulo Inventario y Equipos (Core - Hito 3)
Todos los endpoints requieren cabecera `Authorization: Bearer <token>`. Las mutaciones quedan registradas en la auditoría.

| Recurso | Método | Ruta | Descripción |
| --- | --- | --- | --- |
| **Marcas** | `GET` | `/api/v1/brands` | Listar marcas activas |
| | `POST` | `/api/v1/brands` | Registrar nueva marca (`name`) |
| | `GET` | `/api/v1/brands/{uuid}` | Obtener marca por UUID |
| | `PUT` | `/api/v1/brands/{uuid}` | Actualizar nombre de marca |
| | `DELETE` | `/api/v1/brands/{uuid}` | Soft delete (bloqueado si tiene equipos asignados) |
| **Categorías** | `GET` | `/api/v1/categories` | Listar categorías activas |
| | `POST` | `/api/v1/categories` | Registrar nueva categoría (`name`) |
| | `GET` | `/api/v1/categories/{uuid}` | Obtener categoría por UUID |
| | `PUT` | `/api/v1/categories/{uuid}` | Actualizar nombre de categoría |
| | `DELETE` | `/api/v1/categories/{uuid}` | Soft delete (bloqueado si tiene equipos asignados) |
| **Equipos** | `GET` | `/api/v1/devices` | Listar equipos con specs (`?category_fk=`, `?brand_fk=`, `?coordination_fk=`, `?search=`) |
| | `POST` | `/api/v1/devices` | Registro atómico de equipo y especificaciones técnicas (`detail`) |
| | `GET` | `/api/v1/devices/{uuid}` | Detalle completo de equipo con relaciones y especificaciones |
| | `PUT` | `/api/v1/devices/{uuid}` | Actualización atómica de equipo y especificaciones (`detail`) |
| | `DELETE` | `/api/v1/devices/{uuid}` | Soft delete de equipo |

---

## Esquemas de Base de Datos (PostgreSQL)

| Esquema | Tablas |
| --- | --- |
| `organization` | `module`, `department`, `coordination` |
| `security` | `rol`, `permission`, `app_user`, `preference`, `user_audit` |
| `inventory` | `brand`, `category`, `device`, `device_detail` |

---

## Pruebas Automatizadas

```bash
docker compose exec app vendor/bin/phpunit tests/unit/
```

---

## Documentación de Referencia
- [AGENTS.md](AGENTS.md): Contrato arquitectónico, reglas de desarrollo e invariantes.
- [docs/DECISIONS.md](docs/DECISIONS.md): Registro de decisiones arquitectónicas (ADR).
