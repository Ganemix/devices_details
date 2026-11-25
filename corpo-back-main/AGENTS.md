# AGENTS.md — Contrato de Arquitectura y Reglas de Desarrollo (corpo-back)

Este repositorio contiene el backend API REST para **corpo-back**, construido sobre **CodeIgniter 4**, **PostgreSQL** y autenticación **JWT**.

---

## 1. Filosofía y Principios No Negociables

1. **KISS & DRY Pragmático**:
   - No crear abstracciones especulativas. Si una clase, interfaz o método no tiene al menos dos usos reales hoy, no se crea.
   - Si una función o método no se puede explicar en una línea simple, hace más de una cosa y debe dividirse.
2. **Arquitectura por Capas Estricta**:
   - `Controllers` → `Services` → `Models`.
   - **Controladores delgados**: Reciben el request, validan la entrada, invocan al servicio correspondiente y devuelven la respuesta HTTP formateada mediante el trait. Cero lógica de negocio, cero consultas directas a la base de datos.
   - **Servicios**: Contienen toda la lógica de negocio, orquestan uno o varios modelos y devuelven datos puros o lanzan excepciones/errores. Cero dependencias de respuestas HTTP (`ResponseInterface`).
   - **Modelos**: Único punto de acceso a la base de datos. Heredan de `App\Models\BaseModel`. Definen `$table` calificado (`schema.table`), `$primaryKey = 'uuid'`, `$allowedFields`, `$validationRules` y `$returnType = 'array'`.
3. **Idiomas y Nomenclatura**:
   - Código, nombres de clases, métodos, variables, archivos, tablas y columnas: **Inglés**.
   - Mensajes para el cliente (respuestas JSON, validaciones de usuario): **Español**.
   - Rutas API: Plural y kebab-case (ej. `/api/v1/user-profiles`).

---

## 2. Esquemas de Base de Datos (PostgreSQL)

El sistema opera sobre tres esquemas de dominio aislados con `search_path = 'security, organization, inventory, public'`:

1. **`organization`**:
   - `module`: Módulos de alto nivel de la empresa.
   - `department`: Departamentos dependientes de un módulo (`module_fk`).
   - `coordination`: Coordinaciones dependientes de un departamento (`department_fk`).
2. **`security`**:
   - `rol`: Roles de usuario en el sistema.
   - `permission`: Permisos granulares CRUD por rol (`rol_fk`).
   - `app_user`: Usuarios de la aplicación con contraseñas en Bcrypt y rol asignado (`fk_rol`).
   - `preference`: Preferencias de interfaz de usuario (`app_user_fk`).
   - `user_audit`: Bitácora inmutable de eventos HTTP y mutaciones (`app_user_fk`).
3. **`inventory`**:
   - `brand`: Marcas de equipos y componentes.
   - `category`: Categorías de equipos.
   - `device`: Equipos físicos asociados a marca, categoría y coordinación organizacional.
   - `device_detail`: Especificaciones técnicas (procesador, RAM, almacenamiento, IP, MAC).

---

## 3. Contrato de Respuesta de la API

Todas las respuestas sin excepción deben utilizar `App\Traits\ApiResponseTrait`. Nunca construir respuestas JSON o arrays a mano en los controladores.

### Éxito
```json
{
  "status": "success",
  "message": "Texto corto y descriptivo",
  "data": {},
  "errors": null
}
```

### Error
```json
{
  "status": "error",
  "message": "Texto corto y descriptivo",
  "data": null,
  "errors": {
    "field": "Detalle del error de validación o causa"
  }
}
```

### Reglas HTTP
- Códigos HTTP semánticos: `200 OK`, `201 Created`, `204 No Content`, `400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `422 Unprocessable Entity`, `500 Internal Server Error`.
- La API **nunca** devuelve HTML bajo ningún escenario. Los errores no capturados son interceptados por `App\Libraries\ApiExceptionExceptionHandler`.

---

## 4. Estado de Fases

- **Fase 1 (Completada)**:
  - Base limpia de CodeIgniter 4.
  - Conexión e infraestructura de PostgreSQL con Docker Compose.
  - JWT base (`AuthService` + `JwtAuthFilter`).
  - Endpoint de salud `GET /api/v1/health` y CORS habilitado.
- **Fase 2 (Completada)**:
  - Creación de esquemas `organization`, `security`, `inventory` y 5 migraciones en orden de dependencia.
  - 12 Modelos de datos heredando de `BaseModel` con generación automática de UUID v4 y soporte de soft deletes.
  - `InitialSetupSeeder` con rol `Administrador`, permisos y usuario inicial `admin@corpo.com` / `Admin123*`.
  - Autenticación real contra base de datos: `POST /api/v1/auth/login` y `GET /api/v1/auth/me`.
- **Fase 3 Core (Completada)**:
  - **Hito 1 (Completado)**: Módulo de Organización (`ModuleService`, `DepartmentService`, `CoordinationService`), controladores delgados, guardas de integridad referencial y rutas protegidas (`/api/v1/modules`, `/api/v1/departments`, `/api/v1/coordinations`).
  - **Hito 2 (Completado)**: Módulo de Seguridad y Usuarios (`RoleService`, `UserService`, `PreferenceService`, `UserAuditService`, filtro global de auditoría de mutaciones, endpoints `/api/v1/roles`, `/api/v1/users`, `/api/v1/preferences`, `/api/v1/audit-logs`).
  - **Hito 3 (Completado)**: Módulo de Inventario (`BrandService`, `CategoryService`, `DeviceService`, transacciones atómicas `device` + `device_detail`, endpoints `/api/v1/brands`, `/api/v1/categories`, `/api/v1/devices`).

---

## 5. Entorno y Comandos Útiles

```bash
# Levantar base de datos PostgreSQL 16 y API CI4
docker compose up -d

# Ver estado de migraciones
docker compose exec app php spark migrate:status

# Ejecutar migraciones
docker compose exec app php spark migrate

# Ejecutar seeders
docker compose exec app php spark db:seed InitialSetupSeeder

# Correr suite de pruebas automatizadas
docker compose exec app vendor/bin/phpunit tests/unit/
```
