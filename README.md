# Portal de Corredores de Seguros

Aplicación full-stack para la gestión de carteras de pólizas y siniestros por parte de corredores de seguros. Cada corredor accede únicamente a sus propias pólizas y siniestros con aislamiento estricto anti-IDOR, alta atómica de póliza + nota/siniestro inicial en transacción ACID y manejo completo de errores de validación `422`.

> Reglas arquitectónicas y guardrails del repositorio: consultar [CLAUDE.md](./CLAUDE.md).

---

## Stack Tecnológico

- **Backend (`/backend`)**: Laravel 11 (PHP 8.2+), Laravel Sanctum, SQLite, PHPUnit, Laravel Pint.
- **Frontend (`/frontend`)**: React 19, TypeScript (modo estricto), Vite 8, Oxlint.

---

## Decisiones Técnicas Clave

1. **Controladores delgados + Services + Inyección de Dependencias (DIP)**
   - `AuthController` e `InsurancePolicyController` no contienen lógica de negocio ni consultas directas a Eloquent: validan con `FormRequest`, autorizan mediante `Gate`/Policies, delegan en `AuthService`/`PolicyService` y serializan respuestas mediante API Resources (`BrokerResource`, `InsurancePolicyResource`, `ClaimResource`).
   - El acceso a datos está desacoplado detrás de contratos (`PolicyRepositoryInterface` → `EloquentPolicyRepository`, `UserRepositoryInterface` → `EloquentUserRepository`) registrados en `AppServiceProvider::register()`.

2. **Seguridad, Autorización y Prevención de IDOR**
   - `InsurancePolicyPolicy` garantiza que únicamente el corredor propietario (`$policy->user_id === $user->id`) pueda consultar (`view`), editar (`update`), eliminar (`delete`) o registrar siniestros (`addClaim`) sobre una póliza; cualquier intento sobre recursos ajenos responde `403 Forbidden`.
   - Nunca se confía en un `user_id` recibido del cliente: la propiedad se asigna siempre desde `$request->user()->id`.
   - `POST /api/login` aplica limitación de tasa (`throttle:10,1`), y las excepciones de persistencia se renderizan en JSON controlado sin exponer stacktraces ni detalles internos.

3. **Transacciones ACID (`DB::transaction`)**
   - La emisión de una nueva póliza junto con su primer siniestro / nota de apertura (`PolicyService::createPolicyWithInitialClaim`) se ejecuta dentro de una única transacción `DB::transaction()`. Si falla la creación del siniestro, se revierte automáticamente la póliza evitando estados inconsistentes.

4. **Optimización de Consultas y Seguridad en Eloquent**
   - Prevención de N+1 con Eager Loading explícito (`InsurancePolicy::with('claims')`) y `Model::preventLazyLoading(! App::isProduction())` activo en desarrollo y testing (verificado en test contando exactamente 2 consultas SQL).
   - Todos los modelos declaran `$fillable` explícito (sin `$guarded = []`) y `casts()`. Las migraciones definen claves foráneas con `cascadeOnDelete()` e índices compuestos sobre `(user_id, status)`, `expiration_date`, `(insurance_policy_id, status)` y `reported_at`.

5. **Frontend React + TypeScript Estricto (Cero `any`)**
   - `tsconfig.app.json` mantiene `strict: true`, `noImplicitAny: true` y `noUnusedLocals: true`.
   - El estado HTTP, autenticación (`useAuth`), expiración de sesión `401`, carga y errores de validación `422` por campo (separados para pólizas y siniestros) están encapsulados en Custom Hooks (`useAuth`, `usePolicies`), manteniendo los componentes (`LoginForm`, `PolicyForm`, `PolicyList`) enfocados en presentación e interacción.

6. **Testing Automatizado**
   - 15 Feature y Unit Tests (`RefreshDatabase` sobre SQLite en memoria) cubriendo autenticación Sanctum (`login`, `me`, `logout`, `401`, `422`), creación atómica (`201`), rollback ACID ante fallo simulado vía DI, validación (`422`), prevención de IDOR (`403` en `GET`/`PATCH`/`DELETE`/`POST claims`), aislamiento de cartera, conteo exacto de queries sin N+1 y ciclo completo CRUD.

---

## Estructura del Proyecto

```text
lara-reac/
├── backend/
│   ├── app/
│   │   ├── Exceptions/       # ClaimPersistenceException
│   │   ├── Http/             # Thin Controllers, FormRequests, API Resources
│   │   ├── Models/           # User, InsurancePolicy, Claim
│   │   ├── Policies/         # InsurancePolicyPolicy (anti-IDOR)
│   │   ├── Repositories/     # Contracts + Eloquent implementations
│   │   └── Services/         # AuthService, PolicyService
│   ├── database/             # Migraciones con FKs/índices, Factories, DatabaseSeeder
│   └── tests/                # AuthApiTest, InsurancePolicyApiTest
├── frontend/
│   └── src/
│       ├── components/       # LoginForm, PolicyForm, PolicyList
│       ├── hooks/            # useAuth, usePolicies
│       ├── services/         # Cliente HTTP tipado (api.ts)
│       ├── types/            # Contratos TypeScript estrictos (insurance.ts)
│       └── utils/            # Formateadores (formatters.ts)
└── CLAUDE.md
```

---

## Instalación y Ejecución Local (desde cero)

### Prerrequisitos
- PHP 8.2+ con extensión SQLite (`pdo_sqlite`) y Composer
- Node.js 20+ y npm

### 1. Backend (Laravel API)

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Crea el archivo local de SQLite (PowerShell: `New-Item database/database.sqlite -ItemType File -Force`; macOS/Linux: `touch database/database.sqlite`), luego migra y carga los datos demo:

```bash
php artisan migrate --seed
php artisan serve
```

La API quedará escuchando en `http://127.0.0.1:8000`.

### 2. Frontend (React + Vite)

En una segunda terminal:

```bash
cd frontend
npm install
npm run dev
```

Abre `http://localhost:5173`. Vite redirige automáticamente `/api/*` hacia `http://127.0.0.1:8000`.

### Usuarios demo (creados por `DatabaseSeeder`)

| Corredor | Email | Contraseña | Cartera inicial |
|---|---|---|---|
| Ana García | `ana.corredora@seguros.test` | `password123` | 2 pólizas (`POL-2026-0001`, `POL-2026-0002`) |
| Carlos Méndez | `carlos.corredor@seguros.test` | `password123` | 1 póliza (`POL-2026-9001`) |

---

## Tests y Verificación

### Backend (PHPUnit & Pint)

```bash
cd backend
php artisan test
./vendor/bin/pint --test
```

### Frontend (Lint, TypeScript & Build)

```bash
cd frontend
npm run lint
npx tsc --noEmit
npm run build
```

---

## Endpoints de la API

| Método | Ruta | Auth | Descripción |
|---|---|---|---|
| `POST` | `/api/login` | Pública (`throttle:10,1`) | Autentica corredor y devuelve token Sanctum + perfil |
| `GET` | `/api/me` | Sanctum | Devuelve el corredor autenticado |
| `POST` | `/api/logout` | Sanctum | Revoca el token Sanctum actual |
| `GET` | `/api/policies` | Sanctum | Lista pólizas del corredor autenticado con `claims` precargados |
| `POST` | `/api/policies` | Sanctum | Emite póliza + siniestro/nota inicial en `DB::transaction()` |
| `GET` | `/api/policies/{policy}` | Sanctum + Policy | Detalle de póliza propia (`403` si pertenece a otro corredor) |
| `PATCH` | `/api/policies/{policy}` | Sanctum + Policy | Actualiza póliza propia (`403` anti-IDOR, `422` validación) |
| `DELETE` | `/api/policies/{policy}` | Sanctum + Policy | Elimina póliza propia y sus siniestros en cascada |
| `POST` | `/api/policies/{policy}/claims` | Sanctum + Policy | Registra un nuevo siniestro sobre una póliza propia |
