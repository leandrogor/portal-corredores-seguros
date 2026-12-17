# CLAUDE.md — Guía de Arquitectura y Reglas del Proyecto (Portal de Corredores de Seguros)

Este repositorio es un proyecto full-stack educativo para el sector seguros:
- `/backend`: API REST en **Laravel 11** (PHP 8.2+) con **SQLite** y **Laravel Sanctum**.
- `/frontend`: SPA en **React + TypeScript + Vite** con tipado estricto.

Toda contribución o cambio generado en este proyecto **debe cumplir estrictamente** las siguientes reglas arquitectónicas.

---

## 1. Reglas de Backend (`/backend` — Laravel 11)

### 1.1 Controladores delgados (Thin Controllers)
- Los controladores en `app/Http/Controllers/Api/` **no contienen lógica de negocio ni consultas directas a Eloquent**.
- Su única responsabilidad es:
  1. Recibir la petición validada (`FormRequest`).
  2. Verificar autorización (`Gate::authorize(...)` / Policies).
  3. Delegar la operación a un **Service** inyectado por constructor.
  4. Devolver la respuesta serializada mediante **API Resources** (`JsonResource`) con el código HTTP adecuado (`200`, `201`, `204`).

### 1.2 Lógica de negocio en Services + Inyección de Dependencias
- Toda la lógica de negocio vive en `app/Services/` (`AuthService`, `PolicyService`).
- Los Services **no acoplan directamente** el acceso a datos: inyectan interfaces de repositorio (`UserRepositoryInterface`, `PolicyRepositoryInterface`) por constructor.
- Los bindings interfaz → implementación concreta (`EloquentUserRepository`, `EloquentPolicyRepository`) se registran siempre en `AppServiceProvider::register()`.

### 1.3 Validación exclusiva en FormRequests y manejo seguro de errores
- Nunca validar con `$request->validate(...)` dentro de un controlador.
- Cada endpoint de entrada usa su propia clase en `app/Http/Requests/` (`LoginRequest`, `StoreInsurancePolicyRequest`, `UpdateInsurancePolicyRequest`, `StoreClaimRequest`).
- Los errores de validación deben responder automáticamente `422 Unprocessable Entity` con estructura estándar `{ message, errors }`.
- La ruta `POST /api/login` aplica limitación de tasa (`throttle:10,1`) y `bootstrap/app.php` renderiza excepciones de persistencia en JSON sin exponer stacktraces ni detalles internos.

### 1.4 Autorización en Policies y prevención de IDOR
- Toda operación sobre un recurso perteneciente a un corredor (`InsurancePolicy`) debe autorizarse mediante `app/Policies/InsurancePolicyPolicy.php`.
- **Regla anti-IDOR:** solo el corredor propietario (`$policy->user_id === $user->id`) puede ver (`view`), actualizar (`update`), eliminar (`delete`) o registrar siniestros (`addClaim`) en esa póliza. Cualquier intento de otro usuario autenticado debe devolver `403 Forbidden`.
- Nunca confiar en un `user_id` enviado desde el cuerpo del cliente; asignar siempre `$request->user()->id`.

### 1.5 Transacciones ACID (`DB::transaction`)
- Cualquier flujo compuesto que escriba en más de una tabla (por ejemplo, crear una `InsurancePolicy` junto con su primer `Claim` / nota de apertura) **debe ejecutarse dentro de `DB::transaction()`**.
- Si cualquiera de las operaciones falla, se hace rollback automático para evitar pólizas huérfanas o estados inconsistentes.

### 1.6 Seguridad en Eloquent y prevención de N+1
- Todos los modelos deben declarar explícitamente `$fillable` (nunca `$guarded = []`).
- Usar casts explícitos (`casts()`) para fechas, importes decimales y tipos escalares.
- **Prevención de N+1:**
  - En listados y lecturas que expongan relaciones, usar siempre Eager Loading explícito (`InsurancePolicy::with('claims')`).
  - Mantener `Model::preventLazyLoading(! $this->app->isProduction())` activo en `AppServiceProvider` para detectar cualquier N+1 accidental en desarrollo y tests.
- Todas las claves foráneas (`user_id`, `insurance_policy_id`) deben definirse en migraciones con `foreignId()->constrained()->cascadeOnDelete()` e índices sobre columnas filtradas/únicas (`policy_number`, `(user_id, status)`, `(insurance_policy_id, status)`).

### 1.7 Testing obligatorio
- Todo flujo crítico de la API debe cubrirse con **Feature Tests** en `tests/Feature/` usando `RefreshDatabase` sobre SQLite en memoria.
- Como mínimo verificar: camino feliz (`201`/`200`), errores de validación (`422`) y protección anti-IDOR (`403`).

---

## 2. Reglas de Frontend (`/frontend` — React + TypeScript + Vite)

### 2.1 Tipado estricto (Cero `any`)
- `tsconfig.json` debe mantener `strict: true`.
- **Prohibido usar `any`**. Todos los contratos de la API, payloads de formularios y errores `422` se tipan en `src/types/insurance.ts`.

### 2.2 Separación de estado y presentación
- La comunicación HTTP, el estado `loading`, la autenticación (`useAuth`), el manejo de expiración `401`, los errores generales y los errores de validación por campo (`422`) se encapsulan en Custom Hooks (`src/hooks/useAuth.ts`, `src/hooks/usePolicies.ts`).
- Los componentes (`LoginForm`, `PolicyList`, `PolicyForm`) se enfocan en renderizado, interacción de usuario y validación de formulario.

### 2.3 Manejo de errores 422
- Los errores `422` devueltos por Laravel (`errors: Record<string, string[]>`) deben mostrarse asociados al campo correspondiente en `PolicyForm`, manteniendo feedback claro sin perder lo escrito por el usuario.
