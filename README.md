# CargoTrace — Global Shipment Visibility & Tracking Platform

CargoTrace is a Laravel-based logistics visibility and shipment tracking web application and REST API built as a Web Programming 2 (UAS) project. It models end-to-end shipment lifecycles, append-only tracking history, deterministic ETA and delay severity evaluation, operational exception workflows, interactive map & chart analytics, informational destination/position weather context, user notifications, immutable audit logging, and strict server-side role-based access control (RBAC).

---

## 1. Project Overview & Core Principles

CargoTrace is structured around service-layer domain rules and server-side authorization rather than unrestricted CRUD operations:

- **Enforced Shipment Lifecycle**: Status transitions follow a strict state machine (`CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED`, plus `CANCELLED` from `CREATED` or `BOOKED`), with `DELIVERED` and `CANCELLED` locked as terminal states.
- **Immutable Historical Records**: `tracking_events` are strictly append-only (`TrackingEvent` blocks updates and deletes at the model layer), `shipment_exceptions` cannot be deleted or have historical fields modified, and `audit_logs` are read-only for administrators.
- **Deterministic ETA & Delay Evaluation**: Delay duration and severity (`LOW`, `MEDIUM`, `HIGH`) are computed deterministically in `EtaService` and separated from informational weather data (`WeatherService`).
- **Server-Side RBAC & Ownership Isolation**: Every web route, API endpoint, and domain action is protected by middleware, Form Requests, Laravel Policies, and `Shipment::scopeVisibleTo($user)`.

---

## 2. Technology Stack

Verified against `composer.json`, `package.json`, Blade templates, and the deployment setup:

- **Backend**: PHP `^8.3`, Laravel Framework `^13.17`, Laravel Sanctum `^4.5`
- **Database**: MySQL (local development via Laragon and production deployment on Railway)
- **Frontend & UI**: Laravel Blade, Tailwind CSS (Tailwind CDN in Blade layouts; `@tailwindcss/vite` `^4.0.0` and Vite `^8.0.0` configured in `package.json`), Google Fonts (`Plus Jakarta Sans`)
- **Maps & Charts**: Leaflet.js (`1.9.4`) with OpenStreetMap tile layers, Chart.js (`v4`)
- **External APIs**:
  - Open-Meteo (`https://api.open-meteo.com/v1/forecast`, CC BY 4.0) via `WeatherService`
  - OpenStreetMap Nominatim (`https://nominatim.openstreetmap.org`, optional admin coordinate lookup) via `GeocodingService`
- **Testing**: PHPUnit `^12.5.12` (running in isolation on SQLite `:memory:` via `phpunit.xml`)
- **API Collection**: Postman Collection v2.1 (`docs/CargoTrace.postman_collection.json`)
- **Cloud Hosting**: Railway (deployed with MySQL)

---

## 3. Implemented Features

- **Authentication (Web & REST API)**
  - Web session authentication (`/login`, `/register`, `/logout`) with login rate limiting (`throttle:login`, 5 attempts/minute per email + IP).
  - Sanctum Bearer token API authentication (`/api/register`, `/api/login`, `/api/logout`, `/api/user`).
  - Public registration (Web and API) always assigns the `customer` role.
- **Role-Based Access Control (RBAC)**
  - Custom `RoleMiddleware` (`role:admin`) and eight policies registered in `AppServiceProvider` (`ShipmentPolicy`, `TrackingEventPolicy`, `ShipmentExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `UserPolicy`, `NotificationPolicy`, `AuditLogPolicy`).
  - Customer isolation via `Shipment::scopeVisibleTo($user)` ensures customers only see their own shipments, dashboard metrics, tracking events, exceptions, weather lookups, and notifications.
- **Role-Aware Analytics Dashboard (`/dashboard` & `GET /api/dashboard/summary`)**
  - Powered by `Web\DashboardController`, `Api\DashboardController`, and `DashboardService`, all scoped through `visibleTo($user)`.
  - Displays live database KPIs (`total_shipments`, `in_transit_shipments`, `delivered_shipments`, `delayed_shipments`, `threshold_delayed_shipments`, `open_exceptions`), safely calculated rates (`delay_rate`, `exception_rate`, `on_time_delivery_rate`), Chart.js status and carrier breakdowns, an interactive Leaflet + OpenStreetMap Logistics Overview Map, recent/delayed shipments, and open exceptions.
- **Master Data Management (Carriers & Locations)**
  - Web listing for `admin` and `operator` (`/carriers`, `/locations`), plus full Web CRUD for `admin` (`/admin/carriers/*`, `/admin/locations/*`).
  - Optional Admin coordinate lookup (`GET /admin/locations/geocode`) powered by `GeocodingService` (OpenStreetMap Nominatim with identifiable `User-Agent`, request throttling, 24h caching, timeout handling, and manual coordinate fallback).
  - REST API listing (`GET /api/carriers`, `GET /api/locations`) and creation (`POST /api/carriers`, `POST /api/locations`).
  - Deletion is blocked cleanly when referenced by shipments or tracking events (`ON DELETE RESTRICT`).
- **Shipment Management**
  - Automatic unique shipment number generation (`CT-YYYYMMDD-XXXXXX`) in `ShipmentService`.
  - Web and REST API CRUD with search, filtering (`search`, `status`, `carrier_id`, `origin_id`, `destination_id`, `date_from`, `date_to`, `is_delayed`), sorting, and pagination.
  - `UpdateShipmentRequest` prevents partial `PATCH` updates from setting `origin_id` and `destination_id` to the same location even when only one field is submitted.
  - `ShipmentResource` exposes `delay_threshold_hours`, `delay_reason`, and eager-loaded `exceptions` on shipment detail responses (`GET /api/shipments/{id}`).
  - Deletion is restricted to `admin` and blocked if historical `tracking_events` or `shipment_exceptions` exist.
- **Append-Only Tracking & Interactive Shipment Map**
  - `TrackingService` records tracking events inside `DB::transaction` with `lockForUpdate()`, validating chronological `occurred_at`, configurable future tolerance (`cargotrace.tracking.future_tolerance_minutes`), and `ShipmentStatus::canTransitionTo()`.
  - Transitioning to `DELIVERED` automatically sets `actual_arrival`.
  - `resources/views/shipments/show.blade.php` renders a Leaflet + OpenStreetMap route and tracking timeline map.
- **Deterministic ETA, Delay Severity & Automatic Delay Notifications (`EtaService`)**
  - Updates `estimated_arrival` via `PATCH /shipments/{id}/eta` (Web) and recalculates automatically on shipment updates and tracking events.
  - Compares `actual_arrival` (for `DELIVERED`) or `estimated_arrival` against `expected_arrival`, classifying `delay_severity` (`LOW`, `MEDIUM`, `HIGH`) using configurable thresholds in `config/cargotrace.php`.
  - When a shipment reaches `DELAY_THRESHOLD_HOURS`, `EtaService` creates duplicate-safe `SHIPMENT_DELAYED` in-app notifications for the owning customer and operators without notifying unrelated customers or triggering on page refreshes.
- **Informational Weather Context (`WeatherService`)**
  - `GET /shipments/{id}/weather` (`ShipmentWeatherController`) fetches current weather at the shipment's latest tracked coordinates (falling back to the origin port) from Open-Meteo (`WeatherService`), reading `cargotrace.external_apis.open_meteo` settings (`base_url`, `timeout_seconds`, `cache_ttl_seconds`) without duplicating `/v1` or `/forecast`, caching responses, handling outages gracefully, and presenting weather strictly as informational context rather than a delay calculation input.
- **Exception Management (`ExceptionService`)**
  - Centralized Global Exceptions page (`/exceptions`) for `admin` and `operator` with search (shipment number or description), status filter, severity filter, pagination, and links to shipment/exception management, alongside per-shipment pages (`/shipments/{shipmentId}/exceptions`).
  - Records operational exceptions (`CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`) via Web and API.
  - Enforces `OPEN -> INVESTIGATING -> RESOLVED` transitions (`resolved_at` set automatically when resolved), returns `422` JSON errors on invalid API transitions and safe validation redirects on invalid Web transitions, and atomically creates `AuditLog` and customer `Notification` records in the same database transaction.
- **Notifications & Broader Audit Logging (`AuditLogService`)**
  - **Notifications** (`/notifications`, `PATCH /notifications/{notification}/read`): Authenticated users view their own notifications (exception alerts and automatic `SHIPMENT_DELAYED` alerts) and mark their own notifications as read.
  - **Audit Logs** (`/admin/audit-logs`): Admin-only read-only viewer displaying recorded actions across shipment CRUD, tracking additions, shipment status changes, ETA updates, exception create/transition, carrier/location CRUD, and user registrations (`AuditLogService` strips sensitive keys such as passwords, tokens, and API secrets).

---

## 4. User Roles & Permissions

| Role (`App\Enums\UserRole`) | Permissions (Verified in Routes, Middleware & Policies) |
|---|---|
| `admin` | Full administrative access: view users (`/admin/users`, `/api/admin/users`) and read-only audit logs (`/admin/audit-logs`), full Carrier & Location CRUD (including Nominatim lookup `/admin/locations/geocode`), create/view/update/delete Shipments (deletion blocked when history exists), update ETA, add tracking events, view Global Exceptions (`/exceptions`) and create/transition exceptions, view Dashboard (`/dashboard`, `/api/dashboard/summary`), and view own notifications. |
| `operator` | View Carriers & Locations; create/view/update Shipments; update ETA; add tracking events; view Global Exceptions (`/exceptions`) and create/transition Shipment Exceptions; view Dashboard (`/dashboard`, `/api/dashboard/summary`) and own notifications. Blocked (`403`) from Admin user/audit-log/carrier/location write/geocode routes and shipment deletion. |
| `customer` | Self-register via `/register` or `/api/register`; view **only their own** Shipments, Dashboard metrics (`/dashboard`, `/api/dashboard/summary`), Tracking Events, Shipment Exceptions, Weather card, and Notifications (plus mark own notifications as read). Blocked (`403`/`404`) from other customers' records, `/exceptions`, and all write/admin operations. |

---

## 5. Local Installation & Setup

### Prerequisites
- **PHP 8.3+** (`8.3.36` verified in Laragon on Windows)
- **Composer 2.x**
- **MySQL 8.x** (e.g., via Laragon)

> **Windows PHP Path Note**: If an older PHP binary appears earlier in your `PATH`, invoke Laragon's PHP 8.3 executable directly when running Composer or Artisan commands (e.g., `C:\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan ...`).

### Setup Steps
1. Install PHP dependencies:
   ```powershell
   composer install
   ```
2. Copy the environment template and generate an application key:
   ```powershell
   copy .env.example .env
   php artisan key:generate
   ```
3. Configure `.env` with your MySQL credentials (`DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`) and scenario settings (`DELAY_THRESHOLD_HOURS`, `ROUTE_FOCUS`, `MAIN_EXCEPTION`, `CARGOTRACE_KPI`).
4. Run additive database migrations (for a fresh local development database, you can also append `--seed` to run `DatabaseSeeder`):
   ```powershell
   php artisan migrate
   ```
   *(On a fresh local database: `php artisan migrate:fresh --seed` — never run `migrate:fresh` against a database whose data you want to keep.)*
5. Start the application locally:
   ```powershell
   php artisan serve
   ```
   Open `http://127.0.0.1:8000` in your browser (`/`, `/login`, `/register`, `/dashboard`, `/shipments`, `/notifications`).

> **Database Safety Note**: Never run `migrate:fresh`, `migrate:refresh`, or `db:wipe` against a database whose data you want to preserve.

---

## 6. Seeders & Demo Accounts

CargoTrace separates local/testing default seeding from explicit production-demo seeding, while keeping every seeder idempotent via `firstOrCreate`:

1. **`DatabaseSeeder`** (local/testing only; automatically skips when `APP_ENV=production`):
   ```powershell
   php artisan db:seed
   # or on a fresh local database:
   php artisan migrate:fresh --seed
   ```
   Calls `UserSeeder` (3 base role accounts) followed by `DemoDataSeeder` (full synthetic dataset) in non-production environments only.
2. **`UserSeeder`** (local/testing only; automatically skips when `APP_ENV=production`):
   Creates the 3 base demo users (`admin@cargotrace.test`, `operator@cargotrace.test`, `customer@cargotrace.test`) without creating carriers, locations, or shipments. Can be invoked alone via `php artisan db:seed --class=UserSeeder`.
3. **`DemoDataSeeder`** (idempotent Southeast Asia -> Europe demo dataset; allowed in production when invoked explicitly):
   ```powershell
   php artisan db:seed --class=DemoDataSeeder --force
   ```
   Creates 5 demo user accounts, 4 synthetic carriers (`NOL`, `SFC`, `AUM`, `HCL`), 9 real maritime ports (`SIN`, `JKT`, `PKG`, `LCH`, `CMB`, `PSD`, `RTM`, `HAM`, `ANR`), and 16 synthetic shipments (`CT-DEMO-0001` through `CT-DEMO-0016`) along with tracking timelines, exceptions, notifications, and audit logs generated through `TrackingService` and `ExceptionService`. Existing records keyed by email, carrier code, location name, or shipment number are skipped so re-running never duplicates data.

| Role | Email | Notes |
|---|---|---|
| `admin` | `admin@cargotrace.test` | Full admin demo account |
| `operator` | `operator@cargotrace.test` | Logistics operator demo account |
| `customer` | `customer@cargotrace.test` | Primary customer demo account |
| `customer` | `customer2@cargotrace.test` | Borneo Electronics Ltd (`DemoDataSeeder`) |
| `customer` | `customer3@cargotrace.test` | Alpine Retail GmbH (`DemoDataSeeder`) |

*(The shared development demo password is defined in `Database\Seeders\UserSeeder::DEMO_PASSWORD` inside `database/seeders/UserSeeder.php`. Do not use demo credentials for real production accounts.)*

---

## 7. Railway Deployment Overview

CargoTrace is deployed on **Railway** connected to a managed **MySQL** database service:

- **Application Configuration**: Configured via Railway environment variables (`APP_ENV=production`, `APP_KEY`, `APP_URL`, `DB_CONNECTION=mysql`, and MySQL connection credentials from the Railway MySQL service).
- **Schema & Demo Seeding**:
  - Migrations in `database/migrations/` are additive and safe to apply with `php artisan migrate --force`.
  - `DemoDataSeeder` is idempotent (`firstOrCreate` keyed by email, carrier code, location name, and shipment number) and can be run explicitly with `php artisan db:seed --class=DemoDataSeeder --force` to populate or refresh missing demo records without duplicating existing data.
- **Verified Live Checks**: MySQL connectivity and Web logins for the `admin`, `operator`, and `customer` demo roles have been tested on the live Railway deployment.

---

## 8. REST API & Postman Collection

All REST API endpoints are defined in `routes/api.php` under `/api` and return JSON responses via `shouldRenderJsonWhen` in `bootstrap/app.php`.

| Group | Method & URI | Access |
|---|---|---|
| **Auth** | `POST /api/register` | Public (assigns `customer` role) |
| **Auth** | `POST /api/login` | Public (`throttle:login`) |
| **Auth** | `POST /api/logout`, `GET /api/user` | Authenticated (`auth:sanctum`) |
| **Dashboard** | `GET /api/dashboard/summary` | Authenticated (role-scoped via `visibleTo`) |
| **Shipments** | `GET /api/shipments`, `GET /api/shipments/{id}` | Authenticated (`visibleTo` scope) |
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
| **Admin** | `GET /api/admin/users` (supports optional `?per_page=`, clamped `1–100`) | `admin` (`role:admin`) |

To use the Postman collection:
1. Import [docs/CargoTrace.postman_collection.json](docs/CargoTrace.postman_collection.json) into Postman.
2. Set `{{base_url}}` to your local URL (`http://localhost:8000`) or deployed Railway URL.
3. Send **Authentication -> Login**, then store the returned `token` in `{{token}}`.

---

## 9. Automated Testing

`phpunit.xml` isolates tests using SQLite `:memory:` (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), leaving local and production MySQL databases untouched.

Run the suite with:
```powershell
php artisan test
```

Verified full-suite result (recorded in [docs/TEST_RESULTS.md](docs/TEST_RESULTS.md)):
- **153 tests passed, 701 assertions, 0 failures** across 18 Feature test suites (`tests/Feature/`) and 3 Unit test suites (`tests/Unit/`).

---

## 10. Documentation Index

- [System Architecture & Diagrams](docs/ARCHITECTURE.md)
- [Entity Relationship Diagram (ERD)](docs/ERD.md)
- [Database Data Dictionary](docs/DATA_DICTIONARY.md)
- [Postman API Collection (v2.1)](docs/CargoTrace.postman_collection.json)
- [Automated Test Results](docs/TEST_RESULTS.md)

---

## 11. Known Scope Boundaries

- **API Parity**: Carrier/Location update & delete actions, ETA updates (`PATCH /shipments/{id}/eta`), weather lookups (`GET /shipments/{id}/weather`), global/per-shipment Web notification pages, and admin audit log browsing are exposed as Web routes rather than `/api/*` endpoints.
- **Frontend Assets**: Blade views use Tailwind CSS CDN, Chart.js CDN, and Leaflet CDN (`unpkg`) directly; Vite (`package.json`) is available in the repo but not required at runtime by the current views.
- **`ShipmentItem`**: Modeled in Eloquent and database schema (`shipment_items`), without dedicated Web/API CRUD endpoints.
- **Map & Geocoding Design**: Leaflet maps display stored database coordinates (not live GPS telemetry), and Nominatim geocoding (`GeocodingService`) is an optional admin helper with manual coordinate fallback.

---

## 12. Credits & Attribution

- **Laravel Framework**: [laravel.com](https://laravel.com) — MIT License (as declared in `composer.json`).
- **Laravel Sanctum**: [laravel.com/docs/sanctum](https://laravel.com/docs/sanctum) — API token authentication.
- **Tailwind CSS**: [tailwindcss.com](https://tailwindcss.com) — Utility-first CSS framework.
- **PHPUnit**: [phpunit.de](https://phpunit.de) — PHP unit and feature testing framework.
- **Leaflet.js**: [leafletjs.com](https://leafletjs.com) — Interactive web maps used on the dashboard and shipment detail view.
- **OpenStreetMap**: [openstreetmap.org](https://www.openstreetmap.org) — Map tiles attributed in the UI (`© OpenStreetMap contributors`).
- **Chart.js**: [chartjs.org](https://www.chartjs.org) — Dashboard shipment status and carrier charts.
- **Open-Meteo**: [open-meteo.com](https://open-meteo.com) — Current weather data licensed under **CC BY 4.0** (attributed in `resources/views/shipments/partials/weather-card.blade.php`).
- **Google Fonts (`Plus Jakarta Sans`)**: [fonts.google.com/specimen/Plus+Jakarta+Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans) — Typography loaded in Blade layouts.
- **Railway**: [railway.app](https://railway.app) — Cloud application hosting and managed MySQL database platform.
- **AI Assistance Disclosure**: AI coding assistance was used during iterative development, code reviews, test authoring, and documentation preparation, with all outputs verified against the project codebase and automated test suite.
