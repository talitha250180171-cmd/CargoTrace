# CargoTrace System Architecture

This document describes the actual implemented architecture of **CargoTrace** based on `routes/`, `bootstrap/app.php`, `app/Providers/AppServiceProvider.php`, `app/Http/`, `app/Policies/`, `app/Services/`, `app/Models/`, `app/Enums/`, `database/`, and `resources/views/`.

---

## 1. Architecture Diagram

```mermaid
flowchart TD
    subgraph Actors["User Roles (App\\Enums\\UserRole)"]
        ADMIN["Admin (admin)"]
        OPERATOR["Logistics Operator (operator)"]
        CUSTOMER["Customer (customer)"]
    end

    subgraph Frontend["Web UI & Client Libraries (resources/views)"]
        BLADE["Blade Views + Tailwind CSS + Plus Jakarta Sans"]
        CHARTS["Chart.js v4 (Dashboard Status & Carrier Charts)"]
        MAPS["Leaflet 1.9.4 + OpenStreetMap Tiles (Dashboard & Shipment Maps)"]
        WEATHER_UI["Weather Card JS (GET /shipments/{id}/weather)"]
    end

    subgraph Channels["Entry Channels"]
        WEB["Web Routes (routes/web.php)"]
        API["REST API Routes (routes/api.php)"]
    end

    subgraph Security["Authentication, Rate Limiting & Role Middleware"]
        AUTH_WEB["Session Auth (auth / guest)"]
        AUTH_API["Sanctum Bearer Auth (auth:sanctum)"]
        THROTTLE["Login Rate Limiter (throttle:login)"]
        ROLE_MW["RoleMiddleware (role:admin, role:admin,operator)"]
    end

    subgraph ValidationAuthz["Validation & Authorization"]
        REQUESTS["Form Requests (app/Http/Requests/*)"]
        POLICIES["Policies (User, Carrier, Location, Shipment, TrackingEvent, ShipmentException, Notification, AuditLog)"]
    end

    subgraph Controllers["Thin Controllers & API Serialization"]
        WEB_CTRL["Web Controllers (Auth, Dashboard, Notification, Admin\\User, Admin\\AuditLog, Carrier, Location, Shipment, ShipmentEta, ShipmentWeather, Tracking, ShipmentException)"]
        API_CTRL["API Controllers + Resources (Auth, Dashboard, Admin\\User, Carrier, Location, Shipment, Tracking, ShipmentException)"]
    end

    subgraph Services["Business Logic Layer (app/Services)"]
        DASH_SVC["DashboardService"]
        SHIP_SVC["ShipmentService"]
        TRACK_SVC["TrackingService"]
        ETA_SVC["EtaService"]
        EXC_SVC["ExceptionService"]
        CAR_SVC["CarrierService"]
        LOC_SVC["LocationService"]
        WX_SVC["WeatherService"]
        GEO_SVC["GeocodingService"]
        AUDIT_SVC["AuditLogService"]
    end

    subgraph External["External APIs & Cloud Infrastructure"]
        OPEN_METEO["Open-Meteo API (CC BY 4.0 Weather)"]
        NOMINATIM["OpenStreetMap Nominatim (Geocoding)"]
        OSM_TILES["OpenStreetMap Tile Servers"]
        RAILWAY["Railway Hosting Platform"]
    end

    subgraph Domain["Domain Models & Enums (app/Models & app/Enums)"]
        MODELS["Eloquent Models: User, Carrier, Location, Shipment, ShipmentItem, TrackingEvent, ShipmentException"]
        GUARDS["Model Guards: TrackingEvent (append-only), ShipmentException (no delete, immutable history)"]
        AUDIT_NOTIF_MODELS["AuditLog & Notification Models"]
    end

    subgraph Storage["MySQL Database (Local Laragon / Railway MySQL)"]
        MYSQL_CORE[("Core Tables: users, personal_access_tokens, carriers, locations, shipments, shipment_items, tracking_events, shipment_exceptions")]
        MYSQL_HIST[("Audit, Notification & Infra Tables: audit_logs, notifications, cache, sessions, jobs")]
    end

    ADMIN --> BLADE
    OPERATOR --> BLADE
    CUSTOMER --> BLADE
    ADMIN --> API
    OPERATOR --> API
    CUSTOMER --> API

    BLADE --> CHARTS
    BLADE --> MAPS
    BLADE --> WEATHER_UI
    MAPS --> OSM_TILES

    BLADE --> WEB
    WEATHER_UI --> WEB

    WEB --> AUTH_WEB
    WEB --> THROTTLE
    WEB --> ROLE_MW

    API --> AUTH_API
    API --> THROTTLE
    API --> ROLE_MW

    AUTH_WEB --> WEB_CTRL
    THROTTLE --> WEB_CTRL
    ROLE_MW --> WEB_CTRL

    AUTH_API --> API_CTRL
    THROTTLE --> API_CTRL
    ROLE_MW --> API_CTRL

    WEB_CTRL --> REQUESTS
    WEB_CTRL --> POLICIES
    API_CTRL --> REQUESTS
    API_CTRL --> POLICIES

    WEB_CTRL --> DASH_SVC
    WEB_CTRL --> SHIP_SVC
    WEB_CTRL --> TRACK_SVC
    WEB_CTRL --> ETA_SVC
    WEB_CTRL --> EXC_SVC
    WEB_CTRL --> CAR_SVC
    WEB_CTRL --> LOC_SVC
    WEB_CTRL --> WX_SVC
    WEB_CTRL --> GEO_SVC
    WEB_CTRL --> AUDIT_SVC
    WEB_CTRL --> AUDIT_NOTIF_MODELS

    API_CTRL --> DASH_SVC
    API_CTRL --> SHIP_SVC
    API_CTRL --> TRACK_SVC
    API_CTRL --> EXC_SVC
    API_CTRL --> CAR_SVC
    API_CTRL --> LOC_SVC
    API_CTRL --> AUDIT_SVC

    SHIP_SVC --> ETA_SVC
    TRACK_SVC --> ETA_SVC
    SHIP_SVC --> AUDIT_SVC
    TRACK_SVC --> AUDIT_SVC
    CAR_SVC --> AUDIT_SVC
    LOC_SVC --> AUDIT_SVC
    WX_SVC --> OPEN_METEO
    GEO_SVC --> NOMINATIM

    DASH_SVC --> MODELS
    SHIP_SVC --> MODELS
    TRACK_SVC --> MODELS
    ETA_SVC --> MODELS
    ETA_SVC --> AUDIT_NOTIF_MODELS
    CAR_SVC --> MODELS
    LOC_SVC --> MODELS
    EXC_SVC --> MODELS
    EXC_SVC --> AUDIT_NOTIF_MODELS
    AUDIT_SVC --> AUDIT_NOTIF_MODELS

    MODELS --> GUARDS
    GUARDS --> MYSQL_CORE
    AUDIT_NOTIF_MODELS --> MYSQL_HIST
    WX_SVC --> MYSQL_HIST
    GEO_SVC --> MYSQL_HIST
```

---

## 2. End-to-End Request Flow

1. **Routing & Channel Selection (`routes/web.php`, `routes/api.php`, `bootstrap/app.php`)**:
   - Browser requests enter `routes/web.php` using session cookies and CSRF protection.
   - REST API clients enter `routes/api.php` under `/api/*`, where `bootstrap/app.php` configures `shouldRenderJsonWhen` so API validation, authorization, and authentication failures render JSON responses.
2. **Authentication, Rate Limiting & Role Middleware**:
   - `/login` and `/api/login` pass through `throttle:login` (configured in `AppServiceProvider` at 5 attempts per minute keyed by `email|ip`).
   - Protected Web routes require `auth`; protected API routes require `auth:sanctum`.
   - Admin-only route groups (`/admin/*` and `/api/admin/*`) enforce `RoleMiddleware` (`role:admin`), returning `403` to `operator` or `customer` accounts.
3. **Validation (`Form Requests`) & Authorization (`Policies`)**:
   - Controllers validate requests via dedicated `FormRequest` classes (`app/Http/Requests/*`), while `Web\ShipmentEtaController::update()` validates `estimated_arrival` directly against `expected_departure`.
   - Action-level and record-level authorization is enforced via the 8 policies registered in `AppServiceProvider` (`ShipmentPolicy`, `TrackingEventPolicy`, `ShipmentExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `UserPolicy`, `NotificationPolicy`, `AuditLogPolicy`).
   - Customer ownership isolation is enforced in queries using `Shipment::scopeVisibleTo($user)` across `DashboardService`, `ShipmentService::findVisible()`, `ShipmentController`, `ShipmentExceptionController`, and `ShipmentWeatherController`.
4. **Business Service Layer (`app/Services`)**:
   - Controllers delegate aggregation, transactions, deterministic ETA evaluation, exception side effects, and external weather retrieval to dedicated services.
5. **Presentation, Maps, Charts & Weather Context (`resources/views/`)**:
   - Blade layouts load Tailwind CSS (CDN) and `Plus Jakarta Sans` from Google Fonts.
   - `dashboard.blade.php` renders Chart.js v4 status and carrier charts plus a Leaflet 1.9.4 + OpenStreetMap Logistics Overview Map built from `DashboardService::getSummary()`.
   - `shipments/show.blade.php` renders a Leaflet 1.9.4 + OpenStreetMap tracking route map and includes `resources/views/shipments/partials/weather-card.blade.php`, which fetches `GET /shipments/{id}/weather` asynchronously.
6. **Eloquent Models, Guards & MySQL Persistence**:
   - Models (`app/Models/*`) and backed enums (`app/Enums/*`) persist to MySQL (local Laragon or managed Railway MySQL).
   - Database foreign keys use `ON DELETE RESTRICT` on `shipments`, `tracking_events`, and `shipment_exceptions` to protect historical records.

---

## 3. Layer Responsibilities

### 3.1 Entry Channels & Controllers
- **Web Controllers (`app/Http/Controllers/Web/`)**:
  - `AuthController`: session login, customer-only registration, and logout.
  - `DashboardController`: renders role-aware `/dashboard` using `DashboardService::getSummary($user)`.
  - `NotificationController`: lists notifications belonging to the authenticated user (`/notifications`) and marks individual owned notifications as read (`PATCH /notifications/{notification}/read`).
  - `Admin\UserController`: read-only paginated user directory (`admin` only).
  - `Admin\AuditLogController`: read-only paginated audit log viewer (`admin` only, `/admin/audit-logs`).
  - `CarrierController` & `LocationController`: listing (`admin` + `operator`), Admin-only create/edit/delete CRUD, and throttled Admin Nominatim lookup (`GET /admin/locations/geocode`).
  - `ShipmentController`: paginated shipment search/filter/sort index, create/edit views, detail view, and deletion guard.
  - `ShipmentEtaController`: updates `estimated_arrival` on non-terminal shipments, invokes `EtaService`, and records `SHIPMENT_ETA_UPDATED` audit logs.
  - `ShipmentWeatherController`: authorizes shipment visibility (`findVisible` + `view` policy), resolves latest tracked or origin coordinates, and returns JSON weather data from `WeatherService`.
  - `TrackingController`: appends tracking events via `TrackingService`.
  - `ShipmentExceptionController`: global filterable exception view (`/exceptions` for `admin`/`operator`), per-shipment exception listing/creation, and exception status transitions (converting invalid `DomainException` transitions into Web validation redirects).
- **API Controllers (`app/Http/Controllers/Api/`)**:
  - `AuthController`: Sanctum token issuance (`register` with `USER_REGISTERED` audit log, `login`), token revocation (`logout`), and current user (`user` via `UserResource`).
  - `DashboardController`: `GET /api/dashboard/summary` returning role-scoped real DB stats, rates, charts, lists (`ShipmentResource` + exception summaries), map shipments, and scenario parameters.
  - `Admin\UserController`: paginated `UserResource` collection (`role:admin`) honoring `?per_page=` (`1–100`, defaulting to `cargotrace.pagination.per_page`).
  - `CarrierController` & `LocationController`: `index` (`CarrierResource`/`LocationResource`) and `store`.
  - `ShipmentController`: REST CRUD (`index`, `store`, `show`, `update`, `destroy`) returning `ShipmentResource` (including `delay_threshold_hours`, `delay_reason`, and eager-loaded `exceptions` on detail responses).
  - `TrackingController`: `index` and `store` returning `TrackingEventResource`.
  - `ShipmentExceptionController`: `index`, `store`, and `update` returning JSON exception payloads.

### 3.2 Middleware, Requests & Policies
- **`RoleMiddleware`** (`app/Http/Middleware/RoleMiddleware.php`): checks `User::hasRole(...)`, returning `401` when unauthenticated on API/JSON requests or `403` when the role does not match.
- **Form Requests (`app/Http/Requests/`)**: enforce type, enum, existence, uniqueness, and date rules across Auth, Carrier, Location, Shipment, Tracking, and Exception inputs (including `UpdateShipmentRequest` cross-checking partial `PATCH` `origin_id`/`destination_id` updates against stored values).
- **Policies (`app/Policies/`)**:
  - `ShipmentPolicy`: `admin`/`operator` create and update; `customer` views own shipments only; `admin` only can delete.
  - `TrackingEventPolicy`: `admin`/`operator` create; `update` and `delete` always return `false`.
  - `ShipmentExceptionPolicy`: `admin`/`operator` create and update; `delete` always returns `false`.
  - `CarrierPolicy` & `LocationPolicy`: `admin`/`operator` view; `admin` only can create/update/delete.
  - `UserPolicy`: `admin` manages users; users can view self.
  - `NotificationPolicy`: authenticated users can view and mark only their own notifications (`user_id === $user->id`) as read.
  - `AuditLogPolicy`: `admin` only can `viewAny`/`view`; `update` and `delete` always return `false`.

### 3.3 Business Services (`app/Services/`)
- **`DashboardService`**: computes `visibleTo($user)` KPIs (`total_shipments`, `in_transit_shipments`, `delivered_shipments`, `delayed_shipments`, `threshold_delayed_shipments`, `open_exceptions`), safe zero-division rates (`delay_rate`, `exception_rate`, `on_time_delivery_rate`), Chart.js status/carrier series, recent/delayed shipment lists, open exceptions, and map shipment coordinates.
- **`ShipmentService`**: generates `CT-YYYYMMDD-XXXXXX` numbers, wraps create/update in `DB::transaction`, triggers `EtaService`, filters/paginates visible shipments, and blocks deletion when tracking history or exceptions exist.
- **`TrackingService`**: uses `DB::transaction` + `lockForUpdate()`, validates chronological `occurred_at` with configurable future tolerance, enforces `ShipmentStatus::canTransitionTo()`, sets `actual_arrival` on `DELIVERED`, and recalculates delay via `EtaService`.
- **`EtaService`**: evaluates `actual_arrival` (`DELIVERED`) or `estimated_arrival` against `expected_arrival` to compute `is_delayed`, `delay_hours`, and `delay_severity` (`LOW`, `MEDIUM`, `HIGH`), and creates duplicate-safe `SHIPMENT_DELAYED` notifications for the shipment owner and operators when delays meet `DELAY_THRESHOLD_HOURS`.
- **`ExceptionService`**: provides role-scoped global listing (`listVisible`) with search/status/severity filters, creates exceptions in `OPEN` status, executes locked transitions (`OPEN -> INVESTIGATING -> RESOLVED`, setting `resolved_at`), and records `AuditLog` and customer `Notification` rows atomically inside `DB::transaction`.
- **`AuditLogService`**: centralizes immutable `AuditLog` recording across shipment CRUD, tracking events, status transitions, ETA updates, carrier/location CRUD, and user registrations, recursively stripping sensitive keys (passwords, tokens, API secrets).
- **`WeatherService`**: validates coordinates, rounds to 2 decimal places, reads `cargotrace.external_apis.open_meteo` (`base_url`, `timeout_seconds`, `cache_ttl_seconds`) while normalizing `/forecast`, caches responses in Laravel's `Cache` store, queries Open-Meteo, and returns safe `unavailable` payloads on network, HTTP, or payload errors. Strictly informational and independent of `EtaService`.
- **`GeocodingService`**: resolves location queries through OpenStreetMap Nominatim (`cargotrace.external_apis.nominatim`) with an identifiable `User-Agent`, request timeout, response caching, coordinate validation, and graceful fallback so Location CRUD never depends on external geocoding uptime.
- **`CarrierService` & `LocationService`**: handle paginated listing, creation, updates, reference-checked deletion before hitting database FK constraints, and audit logging.

### 3.4 Models, Guards, Seeders & Deployment (`app/Models/`, `database/`, Railway)
- **Models**: `User`, `Carrier`, `Location`, `Shipment`, `ShipmentItem`, `TrackingEvent`, `ShipmentException`, `Notification`, `AuditLog`.
- **Model Guards**:
  - `TrackingEvent::booted()` throws `DomainException` on `updating` and `deleting`.
  - `ShipmentException::booted()` throws `DomainException` on `deleting`, prevents edits to historical fields (`shipment_id`, `type`, `severity`, `description`, `detected_at`, `created_by`, and `resolved_at` once set), and enforces `ExceptionStatus::canTransitionTo()`.
- **Seeders (`database/seeders/`)**:
  - `DatabaseSeeder` (non-production only; skips when `APP_ENV=production`) calls `UserSeeder` and `DemoDataSeeder` so `php artisan db:seed` or `php artisan migrate:fresh --seed` populates a complete local/testing dataset.
  - `UserSeeder` (non-production only) creates the 3 base demo users via `firstOrCreate`.
  - `DemoDataSeeder` idempotently seeds 5 demo users, 4 synthetic carriers, 9 real ports, and 16 Southeast Asia -> Europe shipments (`CT-DEMO-0001` through `CT-DEMO-0016`) using `TrackingService` and `ExceptionService`, and supports explicit production demo seeding via `php artisan db:seed --class=DemoDataSeeder --force`.
- **Deployment**: Running in production on **Railway** connected to a managed **MySQL** database, alongside additive schema migrations in `database/migrations/`.

---

## 4. Architectural Scope & Current Boundaries

- **Web vs. API Endpoint Parity**: Notifications (`/notifications`), admin audit logs (`/admin/audit-logs`), global exceptions (`/exceptions`), Carrier/Location edit & delete, shipment ETA updates (`PATCH /shipments/{id}/eta`), weather lookup (`GET /shipments/{id}/weather`), Nominatim geocoding lookup (`GET /admin/locations/geocode`), and `ShipmentItem` CRUD do not have `/api/*` endpoints.
- **External API Resilience**: Both `WeatherService` (Open-Meteo) and `GeocodingService` (Nominatim) cache responses, handle HTTP/network failures gracefully, and never block core shipment or location workflows.
- **Map Coordinates**: Interactive Leaflet maps render stored database coordinates from `locations` and `tracking_events` rather than live GPS telemetry.
