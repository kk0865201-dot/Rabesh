# Data dictionary

The 14 domain tables of the Rabesh database, as in Milestone 3 (Figure 3.7). The diagram is in [`ERD.png`](ERD.png).

- **NN** not null, **UQ** unique, **PK** primary key, **FK** foreign key.
- Every table also has `created_at` and `updated_at`.
- Soft delete (`deleted_at`) exists only on `users` and `parts`.
- Money is `DECIMAL(10,3)` Libyan dinars in the database. The API sends whole dirhams (1 LYD = 1000).
- One column is **added to the Milestone 3 ERD**: `users.locale`, for notifications in the user's language.

The database also holds two framework tables, `personal_access_tokens` (login tokens) and `migrations`.

> This describes the schema built in Phase 2.

## users

One table for all four roles (single-table inheritance).

| Column | Type | Rules | Notes |
|---|---|---|---|
| `id` | BIGINT | PK | |
| `role` | ENUM `customer`, `merchant`, `driver`, `admin` | NN | |
| `name` | VARCHAR(100) | NN | |
| `phone` | VARCHAR(20) | NN, UQ | Login identifier, `^09[1-5]\d{7}$` |
| `password` | VARCHAR(255) | NN | Hashed |
| `city` | VARCHAR(60) | NN | |
| `status` | ENUM `active`, `pending`, `suspended` | NN | Merchants start `pending` |
| `locale` | VARCHAR(5) | NN, default `ar` | Added: `ar` or `en` |
| `delivery_address` | VARCHAR(255) | | Customer's address; merchant's pickup address |
| `store_name` | VARCHAR(120) | | Merchants |
| `commercial_reg_no` | VARCHAR(40) | UQ | Merchants |
| `rating` | DECIMAL(2,1) | | Merchants, from reviews |
| `is_available` | BOOLEAN | | Drivers |
| `device_token` | VARCHAR(255) | | Firebase push token |
| `deleted_at` | TIMESTAMP | | |

## categories

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `name` | VARCHAR(80) | NN, UQ |

## vehicles

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `make` | VARCHAR(60) | NN |
| `model` | VARCHAR(60) | NN |
| `model_year` | SMALLINT | NN |
| `engine` | VARCHAR(60) | NN |
| `trim` | VARCHAR(60) | NN |
| `fuel_type` | ENUM `petrol`, `diesel`, `hybrid`, `electric`, `lpg` | NN |

Unique together: `make`, `model`, `model_year`, `engine`, `trim`, `fuel_type`.

## parts

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `merchant_id` | BIGINT | NN, FK users |
| `category_id` | BIGINT | NN, FK categories |
| `name` | VARCHAR(150) | NN |
| `oem_number` | VARCHAR(60) | |
| `description` | TEXT | NN |
| `condition_grade` | ENUM `excellent`, `good`, `fair`, `for_repair` | NN |
| `price` | DECIMAL(10,3) | NN |
| `quantity` | INT | NN |
| `status` | ENUM `published`, `withdrawn`, `suspended` | NN |
| `deleted_at` | TIMESTAMP | |

## part_photos

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `part_id` | BIGINT | NN, FK parts |
| `file_path` | VARCHAR(255) | NN |

## compatibilities

Which parts fit which vehicles.

| Column | Type | Rules |
|---|---|---|
| `part_id` | BIGINT | PK, FK parts |
| `vehicle_id` | BIGINT | PK, FK vehicles |

## favourites

| Column | Type | Rules |
|---|---|---|
| `customer_id` | BIGINT | PK, FK users |
| `part_id` | BIGINT | PK, FK parts |

## consultations

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `customer_id` | BIGINT | NN, FK users |
| `merchant_id` | BIGINT | NN, FK users |
| `part_id` | BIGINT | FK parts, optional |

## messages

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `consultation_id` | BIGINT | NN, FK consultations |
| `sender_id` | BIGINT | NN, FK users |
| `body` | TEXT | |
| `photo_path` | VARCHAR(255) | |
| `is_read` | BOOLEAN | NN, default 0 |

## orders

One order per merchant.

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `order_number` | VARCHAR(20) | NN, UQ |
| `customer_id` | BIGINT | NN, FK users |
| `merchant_id` | BIGINT | NN, FK users |
| `status` | ENUM `pending`, `accepted`, `prepared`, `out_for_delivery`, `delivered`, `rejected`, `cancelled`, `returned` | NN |
| `subtotal` | DECIMAL(10,3) | NN |
| `delivery_fee` | DECIMAL(10,3) | NN |
| `total` | DECIMAL(10,3) | NN |
| `delivery_address` | VARCHAR(255) | NN |
| `reject_reason` | VARCHAR(255) | |

## order_items

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `order_id` | BIGINT | NN, FK orders |
| `part_id` | BIGINT | NN, FK parts |
| `quantity` | INT | NN |
| `unit_price` | DECIMAL(10,3) | NN |

Unique together: `order_id`, `part_id`.

## deliveries

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `order_id` | BIGINT | NN, UQ, FK orders |
| `driver_id` | BIGINT | NN, FK users |
| `assigned_by` | BIGINT | NN, FK users |
| `status` | ENUM `assigned`, `out_for_delivery`, `delivered`, `failed_attempt`, `returned` | NN |
| `cash_collected` | DECIMAL(10,3) | |
| `failure_reason` | VARCHAR(255) | |
| `delivered_at` | TIMESTAMP | |

## reviews

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `order_id` | BIGINT | NN, UQ, FK orders |
| `customer_id` | BIGINT | NN, FK users |
| `rating` | TINYINT | NN, 1 to 5 |
| `comment` | TEXT | |
| `is_hidden` | BOOLEAN | NN, default 0 |

## audit_logs

| Column | Type | Rules |
|---|---|---|
| `id` | BIGINT | PK |
| `user_id` | BIGINT | NN, FK users |
| `action` | VARCHAR(60) | NN |
| `target_type` | VARCHAR(60) | NN |
| `target_id` | BIGINT | NN |
