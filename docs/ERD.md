# CargoTrace Entity Relationship Diagram (ERD)

This document accurately depicts the **CargoTrace** database structure based on the migration files in `database/migrations/` and the Eloquent model relationships in `app/Models/`.

## 1. Core Entity Relationship Diagram (Domain & Authentication)

```mermaid
erDiagram
    users {
        bigint_unsigned id PK
        varchar_255 name
        varchar_255 email UK
        enum role "admin | operator | customer"
        timestamp email_verified_at "nullable"
        varchar_255 password
        varchar_100 remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    personal_access_tokens {
        bigint_unsigned id PK
        varchar_255 tokenable_type
        bigint_unsigned tokenable_id
        text name
        varchar_64 token UK
        text abilities "nullable"
        timestamp last_used_at "nullable"
        timestamp expires_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    carriers {
        bigint_unsigned id PK
        varchar_255 name
        varchar_50 code UK
        varchar_255 contact_email
        boolean is_active
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    locations {
        bigint_unsigned id PK
        varchar_255 name
        varchar_255 city
        varchar_255 country
        decimal_10_7 latitude
        decimal_10_7 longitude
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    shipments {
        bigint_unsigned id PK
        varchar_50 shipment_number UK
        bigint_unsigned customer_id FK
        bigint_unsigned carrier_id FK
        bigint_unsigned origin_id FK
        bigint_unsigned destination_id FK
        varchar_100 cargo_type
        decimal_10_2 weight_kg
        decimal_10_2 volume_cbm
        datetime expected_departure
        datetime expected_arrival
        datetime estimated_arrival "nullable"
        datetime actual_arrival "nullable"
        enum current_status "CREATED | BOOKED | PICKED_UP | IN_TRANSIT | DELIVERED | CANCELLED"
        boolean is_delayed
        decimal_8_2 delay_hours "nullable"
        enum delay_severity "LOW | MEDIUM | HIGH (nullable)"
        bigint_unsigned created_by FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    shipment_items {
        bigint_unsigned id PK
        bigint_unsigned shipment_id FK
        varchar_255 description
        int_unsigned quantity
        decimal_10_2 weight_kg
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    tracking_events {
        bigint_unsigned id PK
        bigint_unsigned shipment_id FK
        varchar_50 event_type
        enum status "ShipmentStatus (nullable)"
        bigint_unsigned location_id FK "nullable"
        decimal_10_7 latitude "nullable"
        decimal_10_7 longitude "nullable"
        text description
        datetime occurred_at
        boolean is_exception
        bigint_unsigned created_by FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    shipment_exceptions {
        bigint_unsigned id PK
        bigint_unsigned shipment_id FK
        enum type "CUSTOMS_HOLD | WEATHER_DELAY | PORT_CONGESTION | DAMAGED | MISROUTED | DOCUMENTATION_ISSUE"
        enum severity "LOW | MEDIUM | HIGH"
        enum status "OPEN | INVESTIGATING | RESOLVED"
        text description
        datetime detected_at
        datetime resolved_at "nullable"
        bigint_unsigned created_by FK
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    notifications {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        bigint_unsigned shipment_id FK "nullable"
        varchar_60 type
        text message
        datetime read_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }

    audit_logs {
        bigint_unsigned id PK
        bigint_unsigned user_id FK "nullable"
        varchar_100 action
        varchar_100 entity_type
        bigint_unsigned entity_id "nullable"
        json old_values "nullable"
        json new_values "nullable"
        varchar_45 ip_address "nullable"
        timestamp created_at
    }

    users ||--o{ personal_access_tokens : "owns API tokens (morphs tokenable)"
    users ||--o{ shipments : "customer_id (RESTRICT)"
    users ||--o{ shipments : "created_by (RESTRICT)"
    users ||--o{ tracking_events : "created_by (RESTRICT)"
    users ||--o{ shipment_exceptions : "created_by (RESTRICT)"
    users ||--o{ notifications : "user_id (CASCADE)"
    users |o--o{ audit_logs : "user_id (SET NULL)"

    carriers ||--o{ shipments : "carrier_id (RESTRICT)"

    locations ||--o{ shipments : "origin_id (RESTRICT)"
    locations ||--o{ shipments : "destination_id (RESTRICT)"
    locations |o--o{ tracking_events : "location_id (RESTRICT)"

    shipments ||--o{ shipment_items : "shipment_id (CASCADE)"
    shipments ||--o{ tracking_events : "shipment_id (RESTRICT)"
    shipments ||--o{ shipment_exceptions : "shipment_id (RESTRICT)"
    shipments |o--o{ notifications : "shipment_id (SET NULL)"
```

## 2. Laravel Default Infrastructure Tables

In addition to the 10 domain and authentication tables above, Laravel's initial migrations (`0001_01_01_*`) also create the following 7 infrastructure tables:

- `password_reset_tokens` (`email` PK, `token`, `created_at`)
- `sessions` (`id` PK, `user_id` indexed, `ip_address`, `user_agent`, `payload`, `last_activity` indexed)
- `cache` (`key` PK, `value`, `expiration` indexed)
- `cache_locks` (`key` PK, `owner`, `expiration` indexed)
- `jobs` (`id` PK, `queue` indexed, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`)
- `job_batches` (`id` PK, `name`, `total_jobs`, `pending_jobs`, `failed_jobs`, `failed_job_ids`, `options`, `cancelled_at`, `created_at`, `finished_at`)
- `failed_jobs` (`id` PK, `uuid` UK, `connection`, `queue`, `payload`, `exception`, `failed_at`)

## 3. Integrity Notes & Relationship Rules

- **Historical Data Protection**: `tracking_events.shipment_id` and `shipment_exceptions.shipment_id` use `ON DELETE RESTRICT` at the MySQL level and are further protected by `ShipmentService::delete()` and `booted()` model guards (`TrackingEvent` is strictly append-only; `ShipmentException` cannot be deleted and only transitions `OPEN -> INVESTIGATING -> RESOLVED`).
- **Master Data References**: `shipments` applies `ON DELETE RESTRICT` to `customer_id`, `carrier_id`, `origin_id`, `destination_id`, and `created_by` so referenced master or user records cannot be deleted accidentally while in use.
