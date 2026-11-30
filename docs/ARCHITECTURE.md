# CargoTrace System Architecture

This document describes the actual implemented architecture of **CargoTrace** based on `routes/`, `bootstrap/app.php`, `app/Http/`, `app/Policies/`, `app/Services/`, `app/Models/`, `app/Enums/`, and `database/migrations/`.

---

## 1. Architecture Diagram

```mermaid
flowchart TD
    subgraph Actors["User Roles (App\\Enums\\UserRole)"]
        ADMIN["Admin (admin)"]
        OPERATOR["Logistics Operator (operator)"]
        CUSTOMER["Customer (customer)"]
    end

    subgraph Channels["Entry Channels"]
        WEB["Laravel Web UI (Blade Views + routes/web.php)"]
        API["REST API (JSON + routes/api.php)"]
    end

    subgraph Security["Authentication, Rate Limiting & Role Middleware"]
        AUTH_WEB["Session Auth (auth / guest)"]
        AUTH_API["Sanctum Bearer Auth (auth:sanctum)"]
        THROTTLE["Login Rate Limiter (throttle:login)"]
        ROLE_MW["RoleMiddleware (role:admin)"]
    end

    subgraph ValidationAuthz["Validation & Authorization"]
        REQUESTS["Form Requests (app/Http/Requests/*)"]
        POLICIES["Policies (User, Carrier, Location, Shipment, TrackingEvent, ShipmentException)"]
    end

    subgraph Controllers["Thin Controllers & API Serialization"]
        WEB_CTRL["Web Controllers (Auth, Admin\\User, Carrier, Location, Shipment, ShipmentEta, Tracking, ShipmentException)"]
        API_CTRL["API Controllers + Resources (Auth, Admin\\User, Carrier, Location, Shipment, Tracking, ShipmentException)"]
    end

    subgraph Services["Business Logic Layer (app/Services)"]
        SHIP_SVC["ShipmentService"]
        TRACK_SVC["TrackingService"]
        ETA_SVC["EtaService"]
        EXC_SVC["ExceptionService"]
        CAR_SVC["CarrierService"]
        LOC_SVC["LocationService"]
    end

    subgraph Domain["Domain Models & Enums (app/Models & app/Enums)"]
        MODELS["Eloquent Models: User, Carrier, Location, Shipment, ShipmentItem, TrackingEvent, ShipmentException"]
        GUARDS["Model Guards: TrackingEvent (append-only), ShipmentException (no delete, immutable history)"]
        AUDIT_NOTIF_MODELS["AuditLog & Notification Models"]
    end

    subgraph Storage["MySQL 8.4 Database (cargotrace)"]
        MYSQL_CORE[("Core Tables: users, personal_access_tokens, carriers, locations, shipments, shipment_items, tracking_events, shipment_exceptions")]
        MYSQL_HIST[("Audit & Notification Tables: audit_logs, notifications")]
    end

    ADMIN --> WEB
    ADMIN --> API
    OPERATOR --> WEB
    OPERATOR --> API
    CUSTOMER --> WEB
    CUSTOMER --> API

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

    WEB_CTRL --> SHIP_SVC
    WEB_CTRL --> TRACK_SVC
    WEB_CTRL --> ETA_SVC
    WEB_CTRL --> EXC_SVC
    WEB_CTRL --> CAR_SVC
    WEB_CTRL --> LOC_SVC

    API_CTRL --> SHIP_SVC
    API_CTRL --> TRACK_SVC
    API_CTRL --> EXC_SVC
    API_CTRL --> CAR_SVC
    API_CTRL --> LOC_SVC

    SHIP_SVC --> ETA_SVC
    TRACK_SVC --> ETA_SVC

    SHIP_SVC --> MODELS
    TRACK_SVC --> MODELS
    ETA_SVC --> MODELS
    CAR_SVC --> MODELS
    LOC_SVC --> MODELS
    EXC_SVC --> MODELS
    EXC_SVC --> AUDIT_NOTIF_MODELS

    MODELS --> GUARDS
    GUARDS --> MYSQL_CORE
    AUDIT_NOTIF_MODELS --> MYSQL_HIST
```

---

## 2. End-to-End Request Flow

1. **Routing & Channel Selection (`routes/web.php`, `routes/api.php`, `bootstrap/app.php`)**:
   - Browser requests enter `routes/web.php` using session cookies and CSRF protection.
   - REST API clients enter `routes/api.php` under `/api/*`, where `bootstrap/app.php` configures `shouldRenderJsonWhen` so API exceptions and auth failures render as JSON rather than HTML redirects.
2. **Authentication, Rate Limiting & Role Middleware**:
   - Public endpoints `/login` and `/api/login` pass through `throttle:login` (configured in `AppServiceProvider` at 5 attempts per minute keyed by `email|ip`).
   - Protected Web routes require `auth`; protected API routes require `auth:sanctum` (Sanctum personal access tokens).
   - Admin-only route groups (`/admin/*` and `/api/admin/*`) enforce `RoleMiddleware` (`role:admin`), returning `403` for `operator` or `customer` users.
3. **Input Validation (`Form Requests`) & Authorization (`Policies`)**:
   - Controllers validate incoming payloads with dedicated `FormRequest` classes (`app/Http/Requests/*`), except `Web\ShipmentEtaController::update()`, which validates `estimated_arrival` inline against `expected_departure`.
   - Controllers check action-level and record-level permissions using Laravel Policies (`ShipmentPolicy`, `TrackingEventPolicy`, `ShipmentExceptionPolicy`, `CarrierPolicy`, `LocationPolicy`, `UserPolicy`) registered in `AppServiceProvider`.
   - Customer ownership isolation is enforced on queries via `Shipment::scopeVisibleTo($user)` (used by `ShipmentService::findVisible()` and `ShipmentExceptionController`), ensuring customers cannot view another customer's shipments, tracking events, or exceptions.
4. **Business Service Layer (`app/Services`)**:
   - Controllers delegate state changes, transactions, and domain rules to dedicated services rather than putting business logic in routes or controllers.
5. **Eloquent Models, Model Guards & MySQL Persistence**:
   - Services read and persist data through Eloquent models (`app/Models/*`) backed by PHP backed enums (`app/Enums/*`).
   - Database integrity is reinforced by MySQL foreign key constraints (`ON DELETE RESTRICT` on `shipments`, `tracking_events`, and `shipment_exceptions`), preventing deletion of shipments or master records with dependent history.
6. **Audit Logs & Notifications**:
   - Currently, `ExceptionService` creates `AuditLog` and customer `Notification` records inside the same `DB::transaction` whenever a `ShipmentException` is created or transitions status.

---

## 3. Layer Responsibilities

### 3.1 Entry Channels & Controllers
- **Web Controllers (`app/Http/Controllers/Web/`)**:
  - `AuthController`: session login, customer-only registration, logout, and role-aware `/dashboard`.
  - `Admin\UserController`: read-only paginated user list for `admin`.
  - `CarrierController` & `LocationController`: index view (`admin` + `operator`) and create/edit/delete actions (`admin`).
  - `ShipmentController`: paginated shipment search/filter/sort index, create/edit forms, detail view, and safe delete.
  - `ShipmentEtaController`: updates `estimated_arrival` on non-terminal shipments and invokes `EtaService`.
  - `TrackingController`: appends tracking events from the shipment detail page.
  - `ShipmentExceptionController`: lists shipment exceptions, records new exceptions, and updates exception status.
- **API Controllers (`app/Http/Controllers/Api/`)**:
  - `AuthController`: Sanctum token issuance (`register`, `login`), token revocation (`logout`), and current user (`user` via `UserResource`).
  - `Admin\UserController`: paginated `UserResource` collection (`role:admin`).
  - `CarrierController` & `LocationController`: `index` (`CarrierResource`/`LocationResource`) and `store` endpoints.
  - `ShipmentController`: full REST CRUD (`index`, `store`, `show`, `update`, `destroy`) returning `ShipmentResource`.
  - `TrackingController`: `index` and `store` returning `TrackingEventResource`.
  - `ShipmentExceptionController`: `index`, `store`, and `update` returning serialized JSON exception payloads.

### 3.2 Middleware, Requests & Policies
- **`RoleMiddleware`** (`app/Http/Middleware/RoleMiddleware.php`): verifies authenticated role via `User::hasRole(...)`, returning `401` if unauthenticated on API/JSON or `403` when lacking the required role.
- **Form Requests (`app/Http/Requests/`)**: enforce type, enum, existence, uniqueness, and date rules (`StoreShipmentRequest`, `UpdateShipmentRequest`, `StoreTrackingEventRequest`, `StoreCarrierRequest`, `UpdateCarrierRequest`, `StoreLocationRequest`, `UpdateLocationRequest`, `StoreShipmentExceptionRequest`, `UpdateShipmentExceptionStatusRequest`, `LoginRequest`, `RegisterRequest`).
- **Policies (`app/Policies/`)**:
  - `ShipmentPolicy`: `admin`/`operator` can create/update; `customer` can only view own shipments; only `admin` can delete.
  - `TrackingEventPolicy`: `admin`/`operator` can create; `update` and `delete` always return `false`.
  - `ShipmentExceptionPolicy`: `admin`/`operator` can create/update; `delete` always returns `false`.
  - `CarrierPolicy` & `LocationPolicy`: `admin`/`operator` can view; only `admin` can create/update/delete.
  - `UserPolicy`: `admin` manages users; users can view self.

### 3.3 Business Services (`app/Services/`)
- **`ShipmentService`**: generates unique `CT-YYYYMMDD-XXXXXX` numbers, creates/updates shipments in `DB::transaction`, delegates delay recalculation to `EtaService`, filters/paginates visible shipments, and prevents deletion if `trackingEvents` or `exceptions` exist.
- **`TrackingService`**: uses `DB::transaction` + `lockForUpdate()`, validates chronological `occurred_at` and configurable future tolerance (`cargotrace.tracking.future_tolerance_minutes`), validates transitions via `ShipmentStatus::canTransitionTo()`, sets `actual_arrival` when `DELIVERED`, and recalculates delay via `EtaService`.
- **`EtaService`**: compares `actual_arrival` (for `DELIVERED`) or `estimated_arrival` against `expected_arrival`, calculates `delay_hours` and `is_delayed`, and classifies `delay_severity` (`LOW`, `MEDIUM`, `HIGH`) from `config/cargotrace.php` thresholds.
- **`ExceptionService`**: creates exceptions in `OPEN` status, executes locked status transitions (`OPEN -> INVESTIGATING -> RESOLVED`, setting `resolved_at`), and writes `AuditLog` + customer `Notification` records atomically inside `DB::transaction`.
- **`CarrierService` & `LocationService`**: provide paginated listing, creation, updates, and reference-checked deletion before hitting database FK restrictions.

### 3.4 Models, Guards & Persistence (`app/Models/`, `database/migrations/`)
- **Core Models**: `User`, `Carrier`, `Location`, `Shipment`, `ShipmentItem`, `TrackingEvent`, `ShipmentException`, `Notification`, `AuditLog`.
- **Application-Level Immutability Guards**:
  - `TrackingEvent::booted()` throws `DomainException` on `updating` and `deleting` (strictly append-only).
  - `ShipmentException::booted()` throws `DomainException` on `deleting`, blocks changes to historical fields (`shipment_id`, `type`, `severity`, `description`, `detected_at`, `created_by`, and `resolved_at` once set), and validates `ExceptionStatus::canTransitionTo()`.
- **Database (`cargotrace` on MySQL 8.4)**: stores all domain tables plus `personal_access_tokens` and Laravel infrastructure tables (`sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`).

---

## 4. Architectural Scope & Current Limitations

- **Audit Logs & Notifications Scope**: `AuditLog` and `Notification` are currently generated only by `ExceptionService`. There are no dedicated `AuditLogService` or `NotificationService` classes yet, no audit log entries from `ShipmentService`/`TrackingService`/`CarrierService`/`LocationService`, and no Web/API endpoints for viewing notifications or audit logs.
- **Unimplemented Planned Components**: External API services (`WeatherService`, `GeocodingService`), interactive map rendering (Leaflet), dashboard charts (Chart.js), and live deployment setup are referenced in `SPEC.md` and `config/cargotrace.php`, but do not exist in the current codebase.
