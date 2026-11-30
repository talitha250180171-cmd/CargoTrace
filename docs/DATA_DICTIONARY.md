# CargoTrace Data Dictionary

Dokumen ini merinci seluruh tabel, tipe data MySQL, constraint, index, dan relasi berdasarkan file migrasi aktual di `database/migrations/` dan model di `app/Models/`.

---

## 1. Tabel Domain & Autentikasi

### 1.1 `users`
Sumber migrasi: `0001_01_01_000000_create_users_table.php`, `2026_11_27_200001_add_role_to_users_table.php`
Model: `App\Models\User`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID unik pengguna |
| `name` | `VARCHAR(255)` | Tidak | - | - | Nama lengkap pengguna |
| `email` | `VARCHAR(255)` | Tidak | - | `UNIQUE` (`users_email_unique`) | Alamat email login |
| `role` | `ENUM('admin','operator','customer')` | Tidak | `'customer'` | `INDEX` (`users_role_index`) | Peran pengguna (`App\Enums\UserRole`) |
| `email_verified_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu verifikasi email |
| `password` | `VARCHAR(255)` | Tidak | - | - | Password ter-hash (`hashed` cast) |
| `remember_token` | `VARCHAR(100)` | Ya | `NULL` | - | Token sesi remember me |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `hasMany` `Shipment` (`customer_id` dan `created_by`), `hasMany` `TrackingEvent` (`created_by`), `hasMany` `ShipmentException` (`created_by`), `hasMany` `Notification`, `hasMany` `AuditLog`, `morphMany` token Sanctum (`HasApiTokens`).

---

### 1.2 `personal_access_tokens`
Sumber migrasi: `2026_11_27_194528_create_personal_access_tokens_table.php`
Model: Laravel Sanctum `Laravel\Sanctum\PersonalAccessToken`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID token |
| `tokenable_type` | `VARCHAR(255)` | Tidak | - | Composite `INDEX` (`tokenable_type`, `tokenable_id`) | Class pemilik token (`App\Models\User`) |
| `tokenable_id` | `BIGINT UNSIGNED` | Tidak | - | Composite `INDEX` (`tokenable_type`, `tokenable_id`) | ID pemilik token |
| `name` | `TEXT` | Tidak | - | - | Nama device/token |
| `token` | `VARCHAR(64)` | Tidak | - | `UNIQUE` | Hash SHA-256 token API |
| `abilities` | `TEXT` | Ya | `NULL` | - | Hak akses token |
| `last_used_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu terakhir token dipakai |
| `expires_at` | `TIMESTAMP` | Ya | `NULL` | `INDEX` | Waktu kedaluwarsa token |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

---

### 1.3 `carriers`
Sumber migrasi: `2026_11_27_200002_create_carriers_table.php`
Model: `App\Models\Carrier`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID carrier |
| `name` | `VARCHAR(255)` | Tidak | - | - | Nama perusahaan pengangkut |
| `code` | `VARCHAR(50)` | Tidak | - | `UNIQUE` (`carriers_code_unique`) | Kode unik carrier (mis. `MAEU`) |
| `contact_email` | `VARCHAR(255)` | Tidak | - | - | Email kontak operasional carrier |
| `is_active` | `TINYINT(1)` | Tidak | `1` | `INDEX` (`carriers_is_active_index`) | Status aktif carrier |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `hasMany` `Shipment`.

---

### 1.4 `locations`
Sumber migrasi: `2026_11_27_200003_create_locations_table.php`
Model: `App\Models\Location`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID lokasi / pelabuhan / hub |
| `name` | `VARCHAR(255)` | Tidak | - | - | Nama lokasi/pelabuhan |
| `city` | `VARCHAR(255)` | Tidak | - | - | Nama kota |
| `country` | `VARCHAR(255)` | Tidak | - | - | Nama negara |
| `latitude` | `DECIMAL(10,7)` | Tidak | - | - | Garis lintang (`-90` s.d. `90`) |
| `longitude` | `DECIMAL(10,7)` | Tidak | - | - | Garis bujur (`-180` s.d. `180`) |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `hasMany` `Shipment` (`origin_id` dan `destination_id`), `hasMany` `TrackingEvent`.

---

### 1.5 `shipments`
Sumber migrasi: `2026_11_27_200004_create_shipments_table.php`
Model: `App\Models\Shipment`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID pengiriman |
| `shipment_number` | `VARCHAR(50)` | Tidak | - | `UNIQUE` (`shipments_shipment_number_unique`) | Nomor resi unik (format `CT-YYYYMMDD-XXXXXX`) |
| `customer_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users(id) ON DELETE RESTRICT`, `INDEX` | Pelanggan pemilik shipment |
| `carrier_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> carriers(id) ON DELETE RESTRICT`, `INDEX` | Carrier pengangkut |
| `origin_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> locations(id) ON DELETE RESTRICT`, `INDEX` | Lokasi asal |
| `destination_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> locations(id) ON DELETE RESTRICT`, `INDEX` | Lokasi tujuan |
| `cargo_type` | `VARCHAR(100)` | Tidak | - | - | Jenis kargo |
| `weight_kg` | `DECIMAL(10,2)` | Tidak | - | - | Berat total dalam kilogram |
| `volume_cbm` | `DECIMAL(10,2)` | Tidak | - | - | Volume dalam kubik meter (CBM) |
| `expected_departure` | `DATETIME` | Tidak | - | - | Jadwal keberangkatan yang diharapkan |
| `expected_arrival` | `DATETIME` | Tidak | - | `INDEX` (`shipments_expected_arrival_index`) | Jadwal kedatangan yang diharapkan |
| `estimated_arrival` | `DATETIME` | Ya | `NULL` | - | Perkiraan kedatangan terkini (ETA) |
| `actual_arrival` | `DATETIME` | Ya | `NULL` | - | Waktu tiba aktual (diisi saat `DELIVERED`) |
| `current_status` | `ENUM('CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED','CANCELLED')` | Tidak | `'CREATED'` | `INDEX` (`shipments_current_status_index`) | Status pengiriman terkini (`App\Enums\ShipmentStatus`) |
| `is_delayed` | `TINYINT(1)` | Tidak | `0` | `INDEX` (`shipments_is_delayed_index`) | Penanda keterlambatan (`estimated_arrival > expected_arrival`) |
| `delay_hours` | `DECIMAL(8,2)` | Ya | `NULL` | - | Selisih keterlambatan dalam jam |
| `delay_severity` | `ENUM('LOW','MEDIUM','HIGH')` | Ya | `NULL` | - | Tingkat keparahan delay (`App\Enums\Severity`) |
| `created_by` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users(id) ON DELETE RESTRICT`, `INDEX` | Pembuat record shipment |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `belongsTo` `User` (`customer` & `creator`), `belongsTo` `Carrier`, `belongsTo` `Location` (`origin` & `destination`), `hasMany` `ShipmentItem`, `hasMany` `TrackingEvent` (urut kronologis `occurred_at`), `hasMany` `ShipmentException`, `hasMany` `Notification`.

---

### 1.6 `shipment_items`
Sumber migrasi: `2026_11_27_200005_create_shipment_items_table.php`
Model: `App\Models\ShipmentItem`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID item kargo |
| `shipment_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> shipments(id) ON DELETE CASCADE` | Induk shipment |
| `description` | `VARCHAR(255)` | Tidak | - | - | Deskripsi item muatan |
| `quantity` | `INT UNSIGNED` | Tidak | - | - | Jumlah unit/koli |
| `weight_kg` | `DECIMAL(10,2)` | Tidak | - | - | Berat item dalam kg |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `belongsTo` `Shipment`.

---

### 1.7 `tracking_events`
Sumber migrasi: `2026_11_27_200006_create_tracking_events_table.php`
Model: `App\Models\TrackingEvent` *(append-only: `updating` dan `deleting` diblokir pada model)*

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID tracking event |
| `shipment_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> shipments(id) ON DELETE RESTRICT`, Composite `INDEX` (`shipment_id`, `occurred_at`) | Shipment terkait |
| `event_type` | `VARCHAR(50)` | Tidak | - | - | Jenis event (mis. `STATUS_UPDATE`, `CHECKPOINT`, `EXCEPTION`) |
| `status` | `ENUM('CREATED','BOOKED','PICKED_UP','IN_TRANSIT','DELIVERED','CANCELLED')` | Ya | `NULL` | - | Status pengiriman terkait event (opsional) |
| `location_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> locations(id) ON DELETE RESTRICT` | Referensi lokasi master (opsional) |
| `latitude` | `DECIMAL(10,7)` | Ya | `NULL` | - | Koordinat lintang event |
| `longitude` | `DECIMAL(10,7)` | Ya | `NULL` | - | Koordinat bujur event |
| `description` | `TEXT` | Tidak | - | - | Keterangan aktivitas pelacakan |
| `occurred_at` | `DATETIME` | Tidak | - | Composite `INDEX` (`shipment_id`, `occurred_at`) | Waktu terjadinya event |
| `is_exception` | `TINYINT(1)` | Tidak | `0` | - | Menandakan apakah event merupakan kendala/exception |
| `created_by` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users(id) ON DELETE RESTRICT` | Operator/admin pencatat event |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui (tidak berubah karena append-only) |

**Relasi Eloquent**: `belongsTo` `Shipment`, `belongsTo` `Location`, `belongsTo` `User` (`creator`).

---

### 1.8 `shipment_exceptions`
Sumber migrasi: `2026_11_27_200007_create_shipment_exceptions_table.php`
Model: `App\Models\ShipmentException` *(penghapusan diblokir; field historis immutable; hanya transisi status `OPEN -> INVESTIGATING -> RESOLVED`)*

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID exception |
| `shipment_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> shipments(id) ON DELETE RESTRICT`, Composite `INDEX` (`shipment_id`, `status`) | Shipment yang mengalami kendala |
| `type` | `ENUM('CUSTOMS_HOLD','WEATHER_DELAY','PORT_CONGESTION','DAMAGED','MISROUTED','DOCUMENTATION_ISSUE')` | Tidak | - | - | Kategori kendala (`App\Enums\ExceptionType`) |
| `severity` | `ENUM('LOW','MEDIUM','HIGH')` | Tidak | - | - | Tingkat keparahan (`App\Enums\Severity`) |
| `status` | `ENUM('OPEN','INVESTIGATING','RESOLVED')` | Tidak | `'OPEN'` | `INDEX` (`shipment_exceptions_status_index`), Composite `INDEX` (`shipment_id`, `status`) | Status penanganan (`App\Enums\ExceptionStatus`) |
| `description` | `TEXT` | Tidak | - | - | Penjelasan kendala |
| `detected_at` | `DATETIME` | Tidak | - | - | Waktu kendala terdeteksi |
| `resolved_at` | `DATETIME` | Ya | `NULL` | - | Waktu kendala selesai (`RESOLVED`) |
| `created_by` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users(id) ON DELETE RESTRICT` | Operator/admin pelapor |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `belongsTo` `Shipment`, `belongsTo` `User` (`creator`).

---

### 1.9 `notifications`
Sumber migrasi: `2026_11_27_200008_create_notifications_table.php`
Model: `App\Models\Notification`

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID notifikasi |
| `user_id` | `BIGINT UNSIGNED` | Tidak | - | `FK -> users(id) ON DELETE CASCADE`, Composite `INDEX` (`user_id`, `read_at`) | Penerima notifikasi |
| `shipment_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> shipments(id) ON DELETE SET NULL` | Referensi shipment terkait |
| `type` | `VARCHAR(60)` | Tidak | - | - | Jenis notifikasi |
| `message` | `TEXT` | Tidak | - | - | Isi pesan notifikasi |
| `read_at` | `DATETIME` | Ya | `NULL` | Composite `INDEX` (`user_id`, `read_at`) | Waktu notifikasi dibaca |
| `created_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | Ya | `NULL` | - | Waktu diperbarui |

**Relasi Eloquent**: `belongsTo` `User`, `belongsTo` `Shipment`.

---

### 1.10 `audit_logs`
Sumber migrasi: `2026_11_27_200009_create_audit_logs_table.php`
Model: `App\Models\AuditLog` *(`UPDATED_AT = null`)*

| Kolom | Tipe Data | Nullable | Default | Constraint / Index | Keterangan |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Tidak | Auto Increment | `PRIMARY KEY` | ID audit log |
| `user_id` | `BIGINT UNSIGNED` | Ya | `NULL` | `FK -> users(id) ON DELETE SET NULL` | Aktor pengguna |
| `action` | `VARCHAR(100)` | Tidak | - | - | Nama aksi (mis. `shipment.created`) |
| `entity_type` | `VARCHAR(100)` | Tidak | - | Composite `INDEX` (`entity_type`, `entity_id`) | Nama kelas/entitas |
| `entity_id` | `BIGINT UNSIGNED` | Ya | `NULL` | Composite `INDEX` (`entity_type`, `entity_id`) | ID record entitas |
| `old_values` | `JSON` | Ya | `NULL` | - | Nilai sebelum perubahan |
| `new_values` | `JSON` | Ya | `NULL` | - | Nilai sesudah perubahan |
| `ip_address` | `VARCHAR(45)` | Ya | `NULL` | - | Alamat IP aktor (IPv4/IPv6) |
| `created_at` | `TIMESTAMP` | Tidak | `CURRENT_TIMESTAMP` | `INDEX` (`audit_logs_created_at_index`) | Waktu pencatatan log |

**Relasi Eloquent**: `belongsTo` `User`.

---

## 2. Tabel Infrastruktur Bawaan Laravel

1. **`password_reset_tokens`** (`0001_01_01_000000_create_users_table.php`): `email` (`VARCHAR(255) PK`), `token` (`VARCHAR(255)`), `created_at` (`TIMESTAMP NULL`).
2. **`sessions`** (`0001_01_01_000000_create_users_table.php`): `id` (`VARCHAR(255) PK`), `user_id` (`BIGINT UNSIGNED NULL INDEX`), `ip_address` (`VARCHAR(45) NULL`), `user_agent` (`TEXT NULL`), `payload` (`LONGTEXT`), `last_activity` (`INT INDEX`).
3. **`cache`** (`0001_01_01_000001_create_cache_table.php`): `key` (`VARCHAR(255) PK`), `value` (`MEDIUMTEXT`), `expiration` (`BIGINT INDEX`).
4. **`cache_locks`** (`0001_01_01_000001_create_cache_table.php`): `key` (`VARCHAR(255) PK`), `owner` (`VARCHAR(255)`), `expiration` (`BIGINT INDEX`).
5. **`jobs`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`BIGINT UNSIGNED PK`), `queue` (`VARCHAR(255) INDEX`), `payload` (`LONGTEXT`), `attempts` (`TINYINT UNSIGNED`), `reserved_at` (`INT UNSIGNED NULL`), `available_at` (`INT UNSIGNED`), `created_at` (`INT UNSIGNED`).
6. **`job_batches`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`VARCHAR(255) PK`), `name` (`VARCHAR(255)`), `total_jobs`, `pending_jobs`, `failed_jobs` (`INT`), `failed_job_ids` (`LONGTEXT`), `options` (`MEDIUMTEXT NULL`), `cancelled_at`, `created_at`, `finished_at` (`INT NULL`).
7. **`failed_jobs`** (`0001_01_01_000002_create_jobs_table.php`): `id` (`BIGINT UNSIGNED PK`), `uuid` (`VARCHAR(255) UNIQUE`), `connection` (`TEXT`), `queue` (`TEXT`), `payload` (`LONGTEXT`), `exception` (`LONGTEXT`), `failed_at` (`TIMESTAMP DEFAULT CURRENT_TIMESTAMP`).
