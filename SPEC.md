# CargoTrace: Project Specification

> Context file for AI coding assistants. Read this fully before writing any code.
> Always follow this spec. If something is unclear, ask before assuming.

## 1. Project Summary

**CargoTrace** is a Global Shipment Visibility & Tracking Platform for logistics companies and their customers. It is a university final project (Web Programming 2, UAS) that must be a real software portfolio project, not just a CRUD site.

Core capabilities:
- Manage shipments, carriers, locations, tracking events
- Timeline and map of the shipment journey
- Deterministic ETA/delay detection and exception management
- Role-based access control (RBAC), REST API, external API, dashboard
- Automated tests and deployment

**Out of scope:** real port/customs/carrier integration, real payments, real-time GPS hardware, machine learning, microservices.
Demo data may be synthetic but must be consistent and realistic.

## 2. Tech Stack

- PHP 8.3+, Laravel 12+
- MySQL 8 (Laragon locally)
- Blade templates, Tailwind CSS, Vanilla JS + Fetch API
- Laravel Sanctum (API tokens), Laravel HTTP Client (external APIs)
- Leaflet.js + OpenStreetMap (map), Chart.js (charts)
- PHPUnit or Pest (tests), Postman (API collection)
- Git + GitHub

No extra frontend framework (no React/Vue).

## 3. Group/Individual Scenario Parameters

> Fill in with the parameters given by the lecturer. These MUST be configurable (config file or database), never hardcoded in logic.

```
DELAY_THRESHOLD_HOURS = 12          # <- replace with assigned value
ROUTE_FOCUS           = Southeast Asia -> Europe   # <- replace
MAIN_EXCEPTION        = CUSTOMS_HOLD               # <- replace
KPI                   = on-time delivery rate      # <- replace
```

Implementation hint: put values in `config/cargotrace.php`, read from `.env`.

## 4. User Roles & Permissions

Authorization MUST be enforced on the server (policies/middleware/gates) for every route, page, and API endpoint. Hiding buttons in the UI is not enough.

| Role | Permissions |
|---|---|
| `admin` | Manage users and configuration; manage carriers and locations; view all shipments and the dashboard; view audit log |
| `operator` | Create and update shipments; add tracking events; manage exceptions; view operational shipments |
| `customer` | View ONLY own shipments (status, ETA, timeline, map); view own notifications and relevant exceptions |

Rules:
- Customer accessing another customer's shipment returns **403** (or 404).
- Customer cannot create/update/delete shipments, add tracking events, or manage exceptions.
- Only admin can manage carriers, locations, users, and view audit logs.

## 5. Database Design (ERD)

Use migrations, seeders, foreign keys, unique constraints, indexes, timestamps. Use soft delete only where needed.

### users
`id, name, email (unique), password (hashed), role (enum: admin|operator|customer), timestamps`

### carriers
`id, name, code (unique), contact_email, is_active (bool), timestamps`

### locations
`id, name, city, country, latitude (decimal 10,7), longitude (decimal 10,7), timestamps`

### shipments
`id, shipment_number (unique), customer_id -> users, carrier_id -> carriers, origin_id -> locations, destination_id -> locations, cargo_type, weight_kg, volume_cbm, expected_departure, expected_arrival, estimated_arrival (nullable), actual_arrival (nullable), current_status (enum), is_delayed (bool), delay_hours (nullable), delay_severity (nullable: LOW|MEDIUM|HIGH), created_by -> users, timestamps`
Indexes: `current_status`, `carrier_id`, `customer_id`, `expected_arrival`, `is_delayed`.

### shipment_items
`id, shipment_id -> shipments (cascade), description, quantity, weight_kg, timestamps`

### tracking_events (historical, append-only)
`id, shipment_id -> shipments, event_type, status (nullable), location_id -> locations (nullable), latitude (nullable), longitude (nullable), description, occurred_at, is_exception (bool), created_by -> users, timestamps`
- NEVER update or overwrite old events. Corrections are new events.
- Index: `(shipment_id, occurred_at)`.

### shipment_exceptions
`id, shipment_id -> shipments, type (enum), severity (LOW|MEDIUM|HIGH), status (OPEN|INVESTIGATING|RESOLVED), description, detected_at, resolved_at (nullable), created_by -> users, timestamps`
Types: `CUSTOMS_HOLD, WEATHER_DELAY, PORT_CONGESTION, DAMAGED, MISROUTED, DOCUMENTATION_ISSUE`.

### notifications
`id, user_id -> users, shipment_id -> shipments (nullable), type, message, read_at (nullable), timestamps`

### audit_logs
`id, user_id -> users (nullable), action, entity_type, entity_id, old_values (json, nullable), new_values (json, nullable), ip_address (nullable), created_at`

### Relationships (Eloquent)
- User hasMany Shipment (as customer); User hasMany TrackingEvent (as creator)
- Carrier hasMany Shipment
- Location hasMany Shipment (as origin) and hasMany Shipment (as destination)
- Shipment belongsTo customer, carrier, origin, destination
- Shipment hasMany ShipmentItem, TrackingEvent, ShipmentException
- TrackingEvent belongsTo Shipment, Location, User
- ShipmentException belongsTo Shipment

Use `$fillable` on every model (mass-assignment protection).

## 6. Business Rules

### 6.1 Shipment status lifecycle

```
CREATED -> BOOKED -> PICKED_UP -> IN_TRANSIT -> DELIVERED
```

Allowed transitions (enforced in `ShipmentService`/`TrackingService`, NOT only in validation):

| From | Allowed to |
|---|---|
| CREATED | BOOKED, CANCELLED |
| BOOKED | PICKED_UP, CANCELLED |
| PICKED_UP | IN_TRANSIT |
| IN_TRANSIT | DELIVERED |
| DELIVERED | (terminal, none) |
| CANCELLED | (terminal, none) |

- Invalid transition throws a domain exception, API returns **422** with a clear message.
- DELIVERED and CANCELLED cannot go back without a special procedure (not implemented in MVP; document as future work).
- Setting DELIVERED sets `actual_arrival`.
- Use a PHP backed Enum `ShipmentStatus` with a `canTransitionTo()` method.

### 6.2 Tracking events
- Each event belongs to a valid shipment.
- `occurred_at` must not be before the previous event of that shipment (chronological validation) and not in the far future.
- Adding an event with a status runs the status transition check and updates `shipments.current_status` inside a DB transaction.
- Timeline: sorted chronologically, shows status, time, location, description; visually distinguishes normal vs exception events.
- Current location = latest valid event that has a location/coordinates.

### 6.3 ETA & delay (deterministic, testable) in `EtaService`
- Compare `estimated_arrival` with `expected_arrival`.
- If `estimated_arrival > expected_arrival` then `is_delayed = true`.
- `delay_hours = hours between estimated_arrival and expected_arrival`.
- Severity (thresholds configurable, defaults below):
  - `0 < delay <= 6h` -> LOW
  - `> 6h and <= 24h` -> MEDIUM
  - `> 24h` -> HIGH
- The group delay threshold (`DELAY_THRESHOLD_HOURS`) defines when a shipment is flagged as "delayed" for dashboard/notification purposes. Make it easy to change.
- Expose the reason and values used (expected, estimated, delay hours, threshold, severity) in the UI and API.
- Recalculate when `estimated_arrival` changes or a new event is added.
- Delayed shipments create an in-app notification for the customer and operators.

### 6.4 Exception management in `ExceptionService`
- Operator/admin can create exceptions with type, severity, description. `detected_at` is stored.
- Status flow: `OPEN -> INVESTIGATING -> RESOLVED`. `resolved_at` is set when RESOLVED.
- Creating an exception can also create a tracking event with `is_exception = true` and a notification.

### 6.5 Audit log
Log actor, action, entity, time, old/new values for: shipment create/update/delete, status changes, exception create/update, carrier/location/user changes.

## 7. REST API

Rules: JSON only; status codes 200/201 success, 401 unauthenticated, 403 forbidden, 404 not found, 422 validation; consistent error format; server-side pagination and filters; no stack traces in responses (set `APP_DEBUG=false` in production); use Form Requests and API Resources.

Consistent error format:
```json
{ "message": "Validation failed", "errors": { "field": ["reason"] } }
```

### Auth (Sanctum)
- `POST /api/register` (registers as `customer` only)
- `POST /api/login`
- `POST /api/logout` (auth)
- `GET /api/user` (auth)

### Shipments (auth + role-based)
- `GET /api/shipments` (filters: `search`, `status`, `carrier_id`, `origin_id`, `destination_id`, `date_from`, `date_to`, `is_delayed`, `sort`, `direction`, `per_page`; customers only see own)
- `POST /api/shipments` (operator/admin)
- `GET /api/shipments/{id}`
- `PUT|PATCH /api/shipments/{id}` (operator/admin)
- `DELETE /api/shipments/{id}` (admin, or restricted by rule)
- `GET /api/shipments/{id}/tracking`
- `POST /api/shipments/{id}/tracking` (operator/admin)

### Related
- `GET|POST /api/carriers` (GET all authenticated staff; POST admin)
- `GET|POST /api/locations` (GET all authenticated staff; POST admin)
- `GET /api/shipments/{id}/exceptions`
- `POST /api/shipments/{id}/exceptions` (operator/admin)
- `PATCH /api/exceptions/{id}` (operator/admin)
- Extra (optional): `GET /api/dashboard/summary`, `GET /api/notifications`, `PATCH /api/notifications/{id}/read`

Deliver a **Postman collection** (`docs/CargoTrace.postman_collection.json`).

## 8. Web UI (Blade + Tailwind)

Pages (all protected by auth + role middleware):
- Login / Register
- Dashboard (role-aware)
- Shipments: list (search, filter, sort, server-side pagination), create/edit, detail
- Shipment detail: info, ETA/delay card with reason and values, timeline, Leaflet map, exceptions, add tracking event form (operator/admin)
- Carriers and Locations management (admin)
- Exceptions list/management (operator/admin)
- Notifications (in-app)
- Audit log (admin)
- Users management (admin)

UI must be responsive. Forms use CSRF tokens. Escape all output (Blade `{{ }}`).

### Dashboard (real data from DB, no static numbers)
- Total shipments; in transit; delivered; delayed; open exceptions
- Shipments by status and by carrier (Chart.js)
- Delay rate and exception rate
- Group KPI (see section 3)

### Map (Leaflet + OpenStreetMap)
- Markers: origin, destination, tracking points; polyline for the route
- Popup: status, time, location
- Show OSM attribution; follow the tile usage policy
- Coordinates stored consistently as decimal lat/lng

## 9. External API Integration

Implement at least one (two recommended):
- **Open-Meteo** (weather, no API key) or **Nominatim** (geocoding, no key; send a proper User-Agent, respect rate limit)

Requirements:
- Use Laravel HTTP Client inside a dedicated service class (e.g. `WeatherService`, `GeocodingService`)
- Set a timeout, handle HTTP errors, empty data, and exceptions; fall back gracefully (UI shows "data unavailable")
- Cache results where sensible
- API keys (if any) only in `.env`, never committed
- Do NOT present weather as proof or prediction of delay; show it as informational context only
- Business use: geocode a location name to lat/lng when admin creates a location; show weather at the current location on the shipment detail page

## 10. Architecture

```
Browser -> Routes + Middleware -> Controllers -> Service Layer -> Models/Eloquent -> MySQL
                                                      \-> External APIs via HTTP Client
```

- Controllers stay thin (validate via Form Request, authorize via Policy, call service, return view/resource).
- Services: `ShipmentService`, `TrackingService`, `EtaService`, `ExceptionService`, `WeatherService`/`GeocodingService`, `AuditLogService`, `NotificationService`.
- Policies: `ShipmentPolicy`, `TrackingEventPolicy`, `ExceptionPolicy`, etc.
- Middleware: `role:admin,operator` style role check.
- Use DB transactions for multi-step writes (event + status update + notification + audit log).

Suggested structure:
```
app/
  Enums/ (ShipmentStatus, ExceptionType, ExceptionStatus, Severity, UserRole)
  Http/Controllers/ (Web + Api)
  Http/Requests/
  Http/Resources/
  Http/Middleware/
  Models/
  Policies/
  Services/
config/cargotrace.php
database/migrations, factories, seeders
tests/Feature, tests/Unit
docs/ (ERD, data dictionary, architecture diagram, Postman)
```

## 11. Security Requirements

- Password hashing (Laravel default bcrypt), auth middleware
- Authorization in backend for every route/endpoint
- Form Request validation on all inputs
- CSRF (web), XSS (Blade escaping), SQL injection (Eloquent/query builder, no raw string concatenation)
- Mass-assignment protection (`$fillable`)
- `.env` and secrets NOT in Git; provide `.env.example`
- No stack traces in API errors; `APP_DEBUG=false` in production
- Rate limiting on login

## 12. Testing Requirements

Automated tests (PHPUnit or Pest), runnable with `php artisan test`:
- **Auth:** valid login, invalid login, access without login (401/redirect)
- **Shipment CRUD:** create/read/update/delete, validation errors (422), authorization (customer blocked from write, customer cannot see others' shipments)
- **Tracking:** add event, chronological validation, **invalid status transition returns 422**, valid transition updates `current_status`
- **ETA/delay:** not delayed, LOW/MEDIUM/HIGH boundaries (6h, 24h), configurable threshold
- **Exceptions:** create, status flow OPEN -> INVESTIGATING -> RESOLVED, `resolved_at` set
- Use factories and `RefreshDatabase`

## 13. Seed / Demo Data

Seeders must run with `php artisan migrate:fresh --seed` and create:
- Users: `admin@cargotrace.test`, `operator@cargotrace.test`, `customer@cargotrace.test` (and one more customer), documented demo password
- 3 to 5 carriers, 8 to 10 locations with real coordinates fitting the assigned route
- 15 to 25 shipments across all statuses, some delayed (all severities), some with exceptions, with realistic chronological tracking events
- Data must be consistent (event times logical, locations on the route)

## 14. Deliverables Checklist

- [ ] Public GitHub repo with meaningful commit history
- [ ] Live deployed app + demo accounts
- [ ] English README: problem, features, setup, running tests, deployment
- [ ] `.env.example`, migrations, seeders
- [ ] ERD + data dictionary
- [ ] Architecture diagram
- [ ] Postman collection / API docs
- [ ] Automated test suite + test evidence (screenshot of passing tests)
- [ ] Known limitations & future work
- [ ] Attribution for libraries, templates, external code, and AI assistance (if allowed)

## 15. Build Order (vertical slices)

Do one slice at a time: migration -> model -> service -> controller -> view/API -> test -> commit.

1. Setup: Laravel, MySQL connection, `.env.example`, Tailwind, Sanctum
2. Enums, migrations, models + relations, factories
3. Auth + roles + role middleware + seeders for users
4. Carriers and Locations CRUD (admin)
5. Shipments CRUD + `ShipmentService` + status transition rules + policies
6. Tracking events + timeline + transition enforcement
7. `EtaService` + delay/severity + notifications
8. `ExceptionService` + exception endpoints/UI
9. Remaining REST API endpoints + API Resources + consistent errors
10. Dashboard + Chart.js
11. Search / filter / sort / server-side pagination
12. Leaflet map + external API service
13. Audit log
14. Tests (write alongside, finish here)
15. Security review, README, Postman, ERD docs, deploy

## 16. Instructions for the AI Assistant

- Follow this spec; do not invent extra features.
- Keep business logic in services, not controllers.
- Explain each design decision briefly so the student can explain it in the oral code-ownership interview.
- Write clear, simple, readable code with comments on non-obvious rules (status transitions, delay calculation).
- After each slice, list the files changed and how to run/test it.
- Never put secrets in code or commit `.env`.
- Make delay thresholds easy to change (the lecturer may ask for a change live).
