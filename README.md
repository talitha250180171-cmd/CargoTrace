# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel-based logistics visibility and shipment tracking web application and REST API built for a Web Programming 2 (UAS) final assignment. It models end-to-end shipment lifecycles, append-only tracking history, deterministic ETA and delay severity evaluation, operational exception workflows, and strict role-based access control (RBAC).

---

## 1. Project Overview & Objectives

Traditional shipment CRUD demos often allow unrestricted status changes, overwrite tracking history, or enforce permissions only in the UI. CargoTrace is structured around service-layer domain rules and server-side authorization:

- **Enforced Shipment Lifecycle**: Status transitions follow a strict state machine (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`, plus `CANCELLED` from `CREATED` or `BOOKED`), with `DELIVERED` and `CANCELLED` locked as terminal states.
- **Immutable Historical Records**: `tracking_events` are strictly append-only, and `shipment_exceptions` cannot be deleted or have historical fields altered after creation.
- **Deterministic ETA & Delay Evaluation**: Delay duration and severity (`LOW`, `MEDIUM`, `HIGH`) are calculated cleanly in `EtaService`, separated from configurable scenario alert thresholds.
- **Server-Side RBAC & Ownership Isolation**: Every web route, API endpoint, and model action is guarded by middleware, Form Requests, query scopes, and Laravel Policies.

---

## 2. Technology Stack & Versions

Verified against `composer.json`, `package.json`, and the local Laragon environment:

- **PHP**: `^8.3` (verified on PHP `8.3.36`)
- **Framework**: Laravel Framework `^13.17` (`13.43.0`)
- **API Authentication**: Laravel Sanctum `^4.5`
- **Database**: MySQL `8.4.3` (local development via Laragon)
- **Templating & Styling**: Laravel Blade + Tailwind CSS (Tailwind CDN fallback in Blade layouts; `@tailwindcss/vite` `^4.0.0` and Vite `^8.0.0` configured in `package.json`)
- **Testing**: PHPUnit `^12.5.12` (running safely on SQLite `:memory:` via `phpunit.xml`)
- **API Documentation**: Postman Collection v2.1 (`docs/CargoTrace.postman_collection.json`)

> **Note**: Interactive maps (Leaflet/OpenStreetMap), dashboard charts (Chart.js), and external Weather/Geocoding HTTP services are outlined in `SPEC.md` and `config/cargotrace.php`, but are **not yet implemented** in the current codebase (see [Known Limitations](#12-known-limitations--future-improvements)).

---

## 3. Implemented Features

- **Authentication (Web & REST API)**
  - Web session login, registration, logout, and role-aware dashboard (`/login`, `/register`, `/logout`, `/dashboard`) with rate-limited login (`throttle:login`, 5 requests/minute per email + IP).
  - Sanctum Bearer token API authentication (`/api/register`, `/api/login`, `/api/logout`, `/api/user`).
  - Public registration (Web and API) always forces the `customer` role.
- **Role-Based Access Control (RBAC)**
  - Custom `RoleMiddleware` (`role:...`) and registered policies (`ShipmentPolicy`, `TrackingEventPolicy`, `ShipmentExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `UserPolicy`).
  - Customer query isolation via `Shipment::scopeVisibleTo()` so customers can only view their own shipments, tracking events, and exceptions.
- **Master Data Management (Carriers & Locations)**
  - Web listing for `admin` and `operator`, plus full Web CRUD for `admin` (`/admin/carriers/*`, `/admin/locations/*`).
  - REST API endpoints to list (`GET /api/carriers`, `GET /api/locations`) and create (`POST /api/carriers`, `POST /api/locations`).
  - Deletion is blocked with validation errors (and MySQL `ON DELETE RESTRICT`) when referenced by shipments or tracking events.
- **Shipment Management**
  - Automatic unique shipment number generation (`CT-YYYYMMDD-XXXXXX`) in `ShipmentService`.
  - Web and REST API CRUD with server-side search, filtering (`search`, `status`, `carrier_id`, `origin_id`, `destination_id`, `date_from`, `date_to`, `is_delayed`), sorting (`created_at`, `expected_arrival`, `shipment_number`, `current_status`), and pagination.
  - Shipment deletion is restricted to `admin` and blocked if historical `tracking_events` or `shipment_exceptions` exist.
- **Append-Only Tracking & Status Transitions**
  - `TrackingService` records tracking events inside database transactions with pessimistic row locking (`lockForUpdate()`).
  - Enforces chronological order (`occurred_at` cannot precede the latest event), configurable future timestamp tolerance (`cargotrace.tracking.future_tolerance_minutes`), and `ShipmentStatus::canTransitionTo()`.
  - Transitioning to `DELIVERED` automatically records `actual_arrival`.
  - Model-level `booted()` hooks on `TrackingEvent` throw `DomainException` on any update or delete attempt.
- **Deterministic ETA & Delay Severity (`EtaService`)**
  - Updates `estimated_arrival` via `PATCH /shipments/{id}/eta` (Web) and recalculates automatically on shipment updates and tracking events.
  - Compares `actual_arrival` (when `DELIVERED`) or `estimated_arrival` against `expected_arrival`.
  - Classifies `delay_severity` using configurable thresholds in `config/cargotrace.php`:
    - `0 < delay <= 6h`: `LOW`
    - `> 6h` to `24h`: `MEDIUM`
    - `> 24h`: `HIGH`
  - Scenario parameters (`DELAY_THRESHOLD_HOURS`, `ROUTE_FOCUS`, `MAIN_EXCEPTION`, `CARGOTRACE_KPI`) remain configurable via `.env` as provisional defaults until confirmed.
- **Exception Management (`ExceptionService`)**
  - Create shipment exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) via Web and API.
  - Controlled status lifecycle (`OPEN -> INVESTIGATING -> RESOLVED`, automatically setting `resolved_at` when `RESOLVED`).
  - Model-level protection prevents deleting `ShipmentException` records or modifying historical fields (`shipment_id`, `type`, `severity`, `description`, `detected_at`, `created_by`, and `resolved_at` once set).
  - Automatically writes `AuditLog` entries and customer `Notification` records in the same database transaction when exceptions are created or transition status.

---

## 4. User Roles & Permissions

| Role (`App\Enums\UserRole`) | Permissions (Verified in Middleware, Routes & Policies) |
|---|---|
| `admin` | Full administrative access: view user list (`/admin/users`, `/api/admin/users`), full Carrier & Location CRUD, create/view/update/delete Shipments (deletion blocked if historical records exist), update ETA, add tracking events, create/transition exceptions. |
| `operator` | View Carriers & Locations; create/view/update Shipments; update ETA; add tracking events; create and transition Shipment Exceptions. Blocked (`403`) from Admin user/carrier/location management and shipment deletion. |
| `customer` | Self-register via public registration; view **only their own** Shipments, Tracking Events, and Shipment Exceptions. Blocked (`403`/`404`) from other customers' shipments and all write/admin operations. |

---

## 5. Installation & Setup (Windows / Laragon)

### Prerequisites
- **Laragon** on Windows with **PHP 8.3+** (`8.3.36` verified) and **MySQL 8.x** (`8.4.3` verified).
- **Composer** (`2.x`).

> **Windows PHP Path Tip**: If another PHP version (such as PHP 8.2 from XAMPP) is listed first in your Windows `PATH`, invoke Laragon's PHP 8.3 binary directly when running Artisan/Composer commands:
> `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`

### Setup Steps

1. **Open the project folder** in Laragon (`C:\laragon\www\CargoTrace`).
2. **Install PHP dependencies**:
   ```powershell
   composer install
   ```
   *(If `php` in PATH is `< 8.3`, run `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe C:\ProgramData\ComposerSetup\bin\composer.phar install`.)*
3. **Create environment file & generate app key**:
   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```
4. **Configure `.env`** with your local MySQL connection and scenario parameters (without committing `.env` to Git):
   ```dotenv
   APP_NAME=CargoTrace
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=

   # Provisional Group A defaults (update once confirmed by lecturer)
   DELAY_THRESHOLD_HOURS=12
   ROUTE_FOCUS="Southeast Asia -> Europe"
   MAIN_EXCEPTION=CUSTOMS_HOLD
   CARGOTRACE_KPI="on-time delivery rate"
   ```

---

## 6. Database Configuration & Safe Migrations

1. Start **MySQL** in Laragon and ensure an empty database named `cargotrace` exists.
2. Preview pending SQL statements safely before applying:
   ```powershell
   php artisan migrate --pretend
   ```
3. Run additive migrations:
   ```powershell
   php artisan migrate
   ```
4. Verify migration status:
   ```powershell
   php artisan migrate:status
   ```

> **Safety Warning**: Never run `php artisan migrate:fresh`, `migrate:refresh`, or `db:wipe` against a database containing data you want to keep. All CargoTrace migrations are additive, and `tracking_events` / `shipment_exceptions` use `ON DELETE RESTRICT` foreign keys to protect historical records.

For full schema details, see [docs/ERD.md](docs/ERD.md) and [docs/DATA_DICTIONARY.md](docs/DATA_DICTIONARY.md).

---

## 7. Running the Application

1. Start **MySQL** (and Apache/Nginx if using Laragon virtual hosts) in Laragon.
2. Alternatively, run Laravel's built-in development server:
   ```powershell
   php artisan serve
   ```
   *(Or with explicit Laragon PHP 8.3: `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan serve`)*
3. Open `http://127.0.0.1:8000` (or `http://cargotrace.test` if Laragon auto virtual hosts are enabled) in your browser:
   - Landing page: `/`
   - Login: `/login`
   - Customer Registration: `/register`
   - Dashboard: `/dashboard`
   - Shipments: `/shipments`

---

## 8. Demo Accounts (Seeder)

The development seeder `Database\Seeders\UserSeeder` creates non-production demo accounts using `firstOrCreate` (so existing accounts are never overwritten) and automatically skips execution when `APP_ENV=production`.

Run the seeder locally with:
```powershell
php artisan db:seed --class=UserSeeder
```

Seeded accounts verified in `database/seeders/UserSeeder.php`:

| Role | Email | Name |
|---|---|---|
| `admin` | `admin@cargotrace.test` | CargoTrace Demo Admin |
| `operator` | `operator@cargotrace.test` | CargoTrace Demo Operator |
| `customer` | `customer@cargotrace.test` | CargoTrace Demo Customer |

The local development demo password is defined in `Database\Seeders\UserSeeder::DEMO_PASSWORD` inside `database/seeders/UserSeeder.php`. Do not use demo credentials in production.

*(Note: Seeders for sample carriers, locations, shipments, and tracking events are not yet implemented.)*

---

## 9. API Documentation & Postman Collection

All API routes are defined in `routes/api.php` under the `/api` prefix and return JSON responses (configured via `shouldRenderJsonWhen` in `bootstrap/app.php`).

### Endpoint Summary

| Group | Method & URI | Access |
|---|---|---|
| **Auth** | `POST /api/register` | Public (registers `customer` only) |
| **Auth** | `POST /api/login` | Public (rate-limited `throttle:login`) |
| **Auth** | `POST /api/logout`, `GET /api/user` | Authenticated (`auth:sanctum`) |
| **Shipments** | `GET /api/shipments`, `GET /api/shipments/{id}` | Authenticated (customers see own only) |
| **Shipments** | `POST /api/shipments`, `PUT\|PATCH /api/shipments/{id}` | `admin`, `operator` |
| **Shipments** | `DELETE /api/shipments/{id}` | `admin` (blocked if history exists) |
| **Tracking** | `GET /api/shipments/{id}/tracking` | Authenticated (visible shipment) |
| **Tracking** | `POST /api/shipments/{id}/tracking` | `admin`, `operator` |
| **Carriers** | `GET /api/carriers` | `admin`, `operator` |
| **Carriers** | `POST /api/carriers` | `admin` |
| **Locations** | `GET /api/locations` | `admin`, `operator` |
| **Locations** | `POST /api/locations` | `admin` |
| **Exceptions** | `GET /api/shipments/{shipmentId}/exceptions` | Authenticated (visible shipment) |
| **Exceptions** | `POST /api/shipments/{shipmentId}/exceptions`, `PATCH /api/exceptions/{exceptionId}` | `admin`, `operator` |
| **Admin** | `GET /api/admin/users` | `admin` (`role:admin`) |

### Importing the Postman Collection

1. Open **Postman** and click **Import**.
2. Select `docs/CargoTrace.postman_collection.json`.
3. Verify the collection variable `base_url` matches your local URL (default `http://localhost:8000`).
4. Run **Authentication -> Login** with a valid local account.
5. Copy the `token` returned in the JSON response into the collection's `{{token}}` variable (Bearer Auth is pre-configured on protected requests).

---

## 10. Running Automated Tests

`phpunit.xml` is configured to run all tests against an isolated **SQLite `:memory:`** database (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), so running tests never modifies your MySQL `cargotrace` database.

Run the full test suite:
```powershell
php artisan test
```
*(Or using Laragon PHP 8.3.36 directly: `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test`)*

Verified test suite status at time of documentation:
- **43 tests passing (164 assertions)** across `tests/Unit/` and `tests/Feature/`, covering:
  - Configuration loading & runtime overrides (`CargoTraceConfigTest`)
  - Enum transitions (`CargoTraceEnumsTest`)
  - Schema, model relationships, and restrictive foreign keys (`DatabaseSchemaAndModelsTest`)
  - Web/API auth, RBAC, customer ownership, user seeding, and append-only historical protections (`PhaseThreeAuthTest`)
  - Tracking chronology & status transition rules (`TrackingTest`)
  - Deterministic ETA delay calculation & boundary checks (`EtaServiceTest`, `ShipmentEtaPageTest`)

---

## 11. Project Structure & Architecture Overview

CargoTrace follows a layered architecture:

```text
HTTP Request (Web / API)
  -> Routes (routes/web.php, routes/api.php) + Middleware (auth, auth:sanctum, role, throttle)
  -> Controllers (thin orchestration, Policy checks)
  -> Form Requests (input validation)
  -> Services (business rules, DB::transaction)
  -> Eloquent Models + Enums (mass-assignment protection, casts, model guards)
  -> MySQL 8.4 (with RESTRICT / CASCADE / SET NULL foreign keys)
```

Key directories:
- `app/Enums/` — `UserRole`, `ShipmentStatus`, `ExceptionType`, `ExceptionStatus`, `Severity`
- `app/Http/Controllers/Web/` & `app/Http/Controllers/Api/` — Web & REST API controllers
- `app/Http/Middleware/` — `RoleMiddleware`
- `app/Http/Requests/` — Form Request validators for Auth, Carrier, Location, Shipment, Tracking, Exception
- `app/Http/Resources/` — JSON API Resources (`UserResource`, `CarrierResource`, `LocationResource`, `ShipmentResource`, `TrackingEventResource`)
- `app/Models/` — Eloquent models (`User`, `Carrier`, `Location`, `Shipment`, `ShipmentItem`, `TrackingEvent`, `ShipmentException`, `Notification`, `AuditLog`)
- `app/Policies/` — Authorization policies for all domain entities
- `app/Services/` — `CarrierService`, `LocationService`, `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`
- `config/cargotrace.php` — Provisional scenario parameters, severity thresholds, pagination, external API config, and tracking validation settings
- `database/migrations/` & `database/seeders/` — Additive schema migrations and `UserSeeder`
- `docs/` — `ERD.md`, `DATA_DICTIONARY.md`, `CargoTrace.postman_collection.json`
- `resources/views/` — Blade templates for auth, dashboard, users, carriers, locations, shipments, and exceptions
- `tests/` — Unit and Feature test suites

---

## 12. Known Limitations & Future Improvements

Based on inspection of the current codebase, the following items from `SPEC.md` are **not yet implemented** or remain provisional:

- **Provisional Scenario Defaults**: `DELAY_THRESHOLD_HOURS=12`, `ROUTE_FOCUS`, `MAIN_EXCEPTION`, and `CARGOTRACE_KPI` in `config/cargotrace.php` are provisional Group A examples pending final confirmation.
- **Interactive Map (Leaflet + OpenStreetMap)**: No Leaflet map integration or route polyline visualization is implemented on `resources/views/shipments/show.blade.php` yet.
- **External API Integrations**: `config/cargotrace.php` defines placeholders for Open-Meteo and Nominatim, but `WeatherService` and `GeocodingService` classes are not implemented yet.
- **Dashboard Metrics & Chart.js**: `resources/views/dashboard.blade.php` currently renders user role and provisional scenario settings rather than live database statistics, KPI metrics, or Chart.js charts.
- **Notifications & Audit Log Viewers**: `ExceptionService` persists `Notification` and `AuditLog` records in the database, but dedicated Web pages and REST API endpoints for viewing/marking notifications as read or browsing audit logs are not yet implemented.
- **Additional Seeders & Assets**: Only `UserSeeder` exists (no carrier, location, shipment, or tracking seeders yet), and `npm install` / Vite production build has not been compiled (`layouts` currently load Tailwind via CDN).
- **Incomplete API Endpoints**:
  - No `PUT/PATCH/DELETE` REST API routes for `/api/carriers` or `/api/locations` (Web CRUD exists).
  - No `PATCH /api/shipments/{id}/eta` API endpoint (Web route exists).
  - No `ShipmentItem` UI or API endpoints yet.
- **Architecture Diagram & Deployment**: A dedicated architecture diagram file in `docs/` and live deployment configuration have not been added yet.

---

## 13. Credits & Attribution

- **Framework & Core Packages**: [Laravel Framework](https://laravel.com) (MIT License) and [Laravel Sanctum](https://laravel.com/docs/sanctum).
- **Frontend Styling**: [Tailwind CSS](https://tailwindcss.com).
- **Testing**: [PHPUnit](https://phpunit.de).
- **AI Assistance Disclosure**: AI coding assistance was used during iterative development, audit reviews, test creation, and documentation drafting (`docs/ERD.md`, `docs/DATA_DICTIONARY.md`, `docs/CargoTrace.postman_collection.json`, and this `README.md`), with all requirements and outputs verified against the project source code.
