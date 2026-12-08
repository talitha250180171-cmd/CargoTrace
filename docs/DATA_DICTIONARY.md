# CargoTrace Data Dictionary

This document details every database table, MySQL data type, constraint, index, and Eloquent relationship based on the actual migration files in `database/migrations/` and model definitions in `app/Models/`.

---

## 1. Domain & Authentication Tables

### 1.1 `users`
Migration sources: `0001_01_01_000000_create_users_table.php`, `2026_11_27_200001_add_role_to_users_table.php`
Model: `App\Models\User`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Unique user identifier |
| `name` | `VARCHAR(255)` | No | - | - | User full name |
| `email` | `VARCHAR(255)` | No | - | `UNIQUE` (`users_email_unique`) | Login email address |
| `role` | `ENUM('admin','operator','customer')` | No | `'customer'` | `INDEX` (`users_role_index`) | User role (`App\Enums\UserRole`) |
| `email_verified_at` | `TIMESTAMP` | Yes | `NULL` | - | Email verification timestamp |
| `password` | `VARCHAR(255)` | No | - | - | Hashed password (`hashed` cast) |
| `remember_token` | `VARCHAR(100)` | Yes | `NULL` | - | Session remember-me token |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `hasMany` `Shipment` (`customer_id` and `created_by`), `hasMany` `TrackingEvent` (`created_by`), `hasMany` `ShipmentException` (`created_by`), `hasMany` `Notification`, `hasMany` `AuditLog`, `morphMany` Sanctum tokens (`HasApiTokens`).

---

### 1.2 `personal_access_tokens`
Migration source: `2026_11_27_194528_create_personal_access_tokens_table.php`
Model: Laravel Sanctum `Laravel\Sanctum\PersonalAccessToken`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Token identifier |
| `tokenable_type` | `VARCHAR(255)` | No | - | Composite `INDEX` (`tokenable_type`, `tokenable_id`) | Token owner model class (`App\Models\User`) |
| `tokenable_id` | `BIGINT UNSIGNED` | No | - | Composite `INDEX` (`tokenable_type`, `tokenable_id`) | Token owner user ID |
| `name` | `TEXT` | No | - | - | Device or token label |
| `token` | `VARCHAR(64)` | No | - | `UNIQUE` | SHA-256 hash of API token |
| `abilities` | `TEXT` | Yes | `NULL` | - | Token permission scopes |
| `last_used_at` | `TIMESTAMP` | Yes | `NULL` | - | Timestamp when token was last used |
| `expires_at` | `TIMESTAMP` | Yes | `NULL` | `INDEX` | Token expiration timestamp |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

---

### 1.3 `carriers`
Migration source: `2026_11_27_200002_create_carriers_table.php`
Model: `App\Models\Carrier`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Carrier identifier |
| `name` | `VARCHAR(255)` | No | - | - | Carrier company name |
| `code` | `VARCHAR(50)` | No | - | `UNIQUE` (`carriers_code_unique`) | Unique carrier code (e.g., `MAEU`, `NOL`) |
| `contact_email` | `VARCHAR(255)` | No | - | - | Carrier operations contact email |
| `is_active` | `TINYINT(1)` | No | `1` | `INDEX` (`carriers_is_active_index`) | Whether the carrier is active |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `hasMany` `Shipment`.

---

### 1.4 `locations`
Migration source: `2026_11_27_200003_create_locations_table.php`
Model: `App\Models\Location`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Location / port / hub identifier |
| `name` | `VARCHAR(255)` | No | - | - | Location or port name |
| `city` | `VARCHAR(255)` | No | - | - | City name |
| `country` | `VARCHAR(255)` | No | - | - | Country name |
| `latitude` | `DECIMAL(10,7)` | No | - | - | Latitude coordinate (`-90` to `90`) |
| `longitude` | `DECIMAL(10,7)` | No | - | - | Longitude coordinate (`-180` to `180`) |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `hasMany` `Shipment` (`origin_id` and `destination_id`), `hasMany` `TrackingEvent`.

---

### 1.5 `shipments`
Migration source: `2026_11_27_200004_create_shipments_table.php`
Model: `App\Models\Shipment`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Shipment identifier |
| `shipment_number` | `VARCHAR(50)` | No | - | `UNIQUE` (`shipments_shipment_number_unique`) | Unique tracking number (format `CT-YYYYMMDD-XXXXXX`) |
| `customer_id` | `BIGINT UNSIGNED` | No | - | `FK -> users(id) ON DELETE RESTRICT`, `INDEX` | Customer who owns the shipment |
| `carrier_id` | `BIGINT UNSIGNED` | No | - | `FK -> carriers(id) ON DELETE RESTRICT`, `INDEX` | Assigned carrier |
| `origin_id` | `BIGINT UNSIGNED` | No | - | `FK -> locations(id) ON DELETE RESTRICT`, `INDEX` | Origin location |
| `destination_id` | `BIGINT UNSIGNED` | No | - | `FK -> locations(id) ON DELETE RESTRICT`, `INDEX` | Destination location |
| `cargo_type` | `VARCHAR(100)` | No | - | - | Cargo category or description |
| `weight_kg` | `DECIMAL(10,2)` | No | - | - | Total cargo weight in kilograms |
| `volume_cbm` | `DECIMAL(10,2)` | No | - | - | Total cargo volume in cubic meters (CBM) |
| `expected_departure` | `DATETIME` | No | - | - | Planned departure timestamp |
| `expected_arrival` | `DATETIME` | No | - | `INDEX` (`shipments_expected_arrival_index`) | Planned arrival timestamp |
| `estimated_arrival` | `DATETIME` | Yes | `NULL` | - | Current estimated time of arrival (ETA) |
| `actual_arrival` | `DATETIME` | Yes | `NULL` | - | Actual delivery timestamp (set on `DELIVERED`) |
| `current_status` | `ENUM('CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED','CANCELLED')` | No | `'CREATED'` | `INDEX` (`shipments_current_status_index`) | Current lifecycle status (`App\Enums\ShipmentStatus`) |
| `is_delayed` | `TINYINT(1)` | No | `0` | `INDEX` (`shipments_is_delayed_index`) | Delay flag (`estimated_arrival` or `actual_arrival` > `expected_arrival`) |
| `delay_hours` | `DECIMAL(8,2)` | Yes | `NULL` | - | Delay duration in hours |
| `delay_severity` | `ENUM('LOW','MEDIUM','HIGH')` | Yes | `NULL` | - | Calculated delay severity (`App\Enums\Severity`) |
| `created_by` | `BIGINT UNSIGNED` | No | - | `FK -> users(id) ON DELETE RESTRICT`, `INDEX` | User who created the shipment record |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `belongsTo` `User` (`customer` & `creator`), `belongsTo` `Carrier`, `belongsTo` `Location` (`origin` & `destination`), `hasMany` `ShipmentItem`, `hasMany` `TrackingEvent` (ordered chronologically by `occurred_at`), `hasMany` `ShipmentException`, `hasMany` `Notification`.

---

### 1.6 `shipment_items`
Migration source: `2026_11_27_200005_create_shipment_items_table.php`
Model: `App\Models\ShipmentItem`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Cargo item identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | - | `FK -> shipments(id) ON DELETE CASCADE` | Parent shipment reference |
| `description` | `VARCHAR(255)` | No | - | - | Item description |
| `quantity` | `INT UNSIGNED` | No | - | - | Number of units or packages |
| `weight_kg` | `DECIMAL(10,2)` | No | - | - | Item weight in kilograms |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `belongsTo` `Shipment`.

---

### 1.7 `tracking_events`
Migration source: `2026_11_27_200006_create_tracking_events_table.php`
Model: `App\Models\TrackingEvent` *(append-only: `updating` and `deleting` are blocked at the model layer)*

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Tracking event identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | - | `FK -> shipments(id) ON DELETE RESTRICT`, Composite `INDEX` (`shipment_id`, `occurred_at`) | Associated shipment |
| `event_type` | `VARCHAR(50)` | No | - | - | Event category (e.g., `STATUS_UPDATE`, `CHECKPOINT`, `EXCEPTION`) |
| `status` | `ENUM('CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED','CANCELLED')` | Yes | `NULL` | - | Optional shipment status associated with the event |
| `location_id` | `BIGINT UNSIGNED` | Yes | `NULL` | `FK -> locations(id) ON DELETE RESTRICT` | Optional reference to a master location |
| `latitude` | `DECIMAL(10,7)` | Yes | `NULL` | - | Event latitude coordinate |
| `longitude` | `DECIMAL(10,7)` | Yes | `NULL` | - | Event longitude coordinate |
| `description` | `TEXT` | No | - | - | Tracking milestone details |
| `occurred_at` | `DATETIME` | No | - | Composite `INDEX` (`shipment_id`, `occurred_at`) | Timestamp when the event occurred |
| `is_exception` | `TINYINT(1)` | No | `0` | - | Indicates whether the event represents an exception |
| `created_by` | `BIGINT UNSIGNED` | No | - | `FK -> users(id) ON DELETE RESTRICT` | Admin or operator who recorded the event |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Last update timestamp (unchanged due to append-only rule) |

**Eloquent Relationships**: `belongsTo` `Shipment`, `belongsTo` `Location`, `belongsTo` `User` (`creator`).

---

### 1.8 `shipment_exceptions`
Migration source: `2026_11_27_200007_create_shipment_exceptions_table.php`
Model: `App\Models\ShipmentException` *(deletion blocked; historical fields immutable; status transitions restricted to `OPEN -> INVESTIGATING -> RESOLVED`)*

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Exception identifier |
| `shipment_id` | `BIGINT UNSIGNED` | No | - | `FK -> shipments(id) ON DELETE RESTRICT`, Composite `INDEX` (`shipment_id`, `status`) | Affected shipment |
| `type` | `ENUM('CUSTOMS_HOLD','WEATHER_DELAY','PORT_CONGESTION','DAMAGED','MISROUTED','DOCUMENTATION_ISSUE')` | No | - | - | Exception classification (`App\Enums\ExceptionType`) |
| `severity` | `ENUM('LOW','MEDIUM','HIGH')` | No | - | - | Exception severity (`App\Enums\Severity`) |
| `status` | `ENUM('OPEN','INVESTIGATING','RESOLVED')` | No | `'OPEN'` | `INDEX` (`shipment_exceptions_status_index`), Composite `INDEX` (`shipment_id`, `status`) | Workflow resolution status (`App\Enums\ExceptionStatus`) |
| `description` | `TEXT` | No | - | - | Detailed description of the issue |
| `detected_at` | `DATETIME` | No | - | - | Timestamp when the exception was detected |
| `resolved_at` | `DATETIME` | Yes | `NULL` | - | Timestamp when the exception was marked `RESOLVED` |
| `created_by` | `BIGINT UNSIGNED` | No | - | `FK -> users(id) ON DELETE RESTRICT` | Admin or operator who reported the exception |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `belongsTo` `Shipment`, `belongsTo` `User` (`creator`).

---

### 1.9 `notifications`
Migration source: `2026_11_27_200008_create_notifications_table.php`
Model: `App\Models\Notification`

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Notification identifier |
| `user_id` | `BIGINT UNSIGNED` | No | - | `FK -> users(id) ON DELETE CASCADE`, Composite `INDEX` (`user_id`, `read_at`) | Recipient user |
| `shipment_id` | `BIGINT UNSIGNED` | Yes | `NULL` | `FK -> shipments(id) ON DELETE SET NULL` | Related shipment reference |
| `type` | `VARCHAR(60)` | No | - | - | Notification type identifier |
| `message` | `TEXT` | No | - | - | Notification message text |
| `read_at` | `DATETIME` | Yes | `NULL` | Composite `INDEX` (`user_id`, `read_at`) | Timestamp when marked as read (`NULL` if unread) |
| `created_at` | `TIMESTAMP` | Yes | `NULL` | - | Record creation timestamp |
| `updated_at` | `TIMESTAMP` | Yes | `NULL` | - | Record last update timestamp |

**Eloquent Relationships**: `belongsTo` `User`, `belongsTo` `Shipment`.

---

### 1.10 `audit_logs`
Migration source: `2026_11_27_200009_create_audit_logs_table.php`
Model: `App\Models\AuditLog` *(`UPDATED_AT = null`)*

| Column | Data Type | Nullable | Default | Constraint / Index | Description |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | No | Auto Increment | `PRIMARY KEY` | Audit log identifier |
| `user_id` | `BIGINT UNSIGNED` | Yes | `NULL` | `FK -> users(id) ON DELETE SET NULL` | Acting user (`NULL` if user is removed or system action) |
| `action` | `VARCHAR(100)` | No | - | - | Recorded action name (e.g., `exception.created`, `exception.status_updated`) |
| `entity_type` | `VARCHAR(100)` | No | - | Composite `INDEX` (`entity_type`, `entity_id`) | Target model or entity type name |
| `entity_id` | `BIGINT UNSIGNED` | Yes | `NULL` | Composite `INDEX` (`entity_type`, `entity_id`) | Target entity record ID |
| `old_values` | `JSON` | Yes | `NULL` | - | Previous state snapshot before the change |
| `new_values` | `JSON` | Yes | `NULL` | - | New state snapshot after the change |
| `ip_address` | `VARCHAR(45)` | Yes | `NULL` | - | Actor IP address (IPv4/IPv6) |
| `created_at` | `TIMESTAMP` | No | `CURRENT_TIMESTAMP` | `INDEX` (`audit_logs_created_at_index`) | Timestamp when the audit entry was recorded |

**Eloquent Relationships**: `belongsTo` `User`.

---

## 2. Laravel Default Infrastructure Tables

1. **`password_reset_tokens`** (`0001_01_01_000000_create_users_table.php`): `email` (`VARCHAR(255) PK`), `token` (`VARCHAR(255)`), `created_at` (`TIMESTAMP NULL`).
2. **`sessions`** (`0001_01_01_000000_create_users_table.php`): `id` (`VARCHAR(255) PK`), `user_id` (`BIGINT UNSIGNED NULL INDEX`), `ip_address` (`VARCHAR(45) NULL`), `user_agent` (`TEXT NULL`), `payload` (`LONGTEXT`), `last_activity` (`INT INDEX`).
3. **`cache`** (`0001_01_01_000001_create_cache_table.php`): `key` (`VARCHAR(255) PK`), `value` (`MEDIUMTEXT`), `expiration` (`BIGINT INDEX`).
4. **`cache_locks`** (`0001_01_01_000001_create_cache_table.php`): `key` (`VARCHAR(255) PK`), `owner` (`VARCHAR(255)`), `expiration` (`BIGINT INDEX`).
5. **`jobs`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`BIGINT UNSIGNED PK`), `queue` (`VARCHAR(255) INDEX`), `payload` (`LONGTEXT`), `attempts` (`TINYINT UNSIGNED`), `reserved_at` (`INT UNSIGNED NULL`), `available_at` (`INT UNSIGNED`), `created_at` (`INT UNSIGNED`).
6. **`job_batches`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`VARCHAR(255) PK`), `name` (`VARCHAR(255)`), `total_jobs`, `pending_jobs`, `failed_jobs` (`INT`), `failed_job_ids` (`LONGTEXT`), `options` (`MEDIUMTEXT NULL`), `cancelled_at`, `created_at`, `finished_at` (`INT NULL`).
7. **`failed_jobs`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`BIGINT UNSIGNED PK`), `uuid` (`VARCHAR(255) UNIQUE`), `connection` (`TEXT`), `queue` (`TEXT`), `payload` (`LONGTEXT`), `exception` (`LONGTEXT`), `failed_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`).
