# Warehouse Inventory API

A RESTful API built with **Laravel 11** and **Laravel Sanctum** for managing inventory across multiple warehouses.

---

## Table of Contents

- [Requirements](#requirements)
- [Setup](#setup)
- [Architecture](#architecture)
- [Authentication](#authentication)
- [Error Format](#error-format)
- [Endpoints](#endpoints)
  - [Auth](#auth)
  - [Warehouses](#warehouses)
  - [Inventory Items](#inventory-items)
  - [Stocks](#stocks)
  - [Stock Transfers](#stock-transfers)
  - [Inventory (Cross-Warehouse View)](#inventory-cross-warehouse-view)
- [Events & Notifications](#events--notifications)
- [Caching](#caching)
- [Running Tests](#running-tests)

---

## Requirements

- PHP 8.2+
- MySQL 8+
- Composer

---

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate

# Configure DB_* variables in .env, then:
php artisan migrate

# Optional — configure low-stock notifications and cache TTL:
# LOW_STOCK_THRESHOLD=5
# INVENTORY_ADMIN_EMAIL=admin@example.com
# INVENTORY_CACHE_TTL=300
```

Start the development server:

```bash
php artisan serve
```

---

## Architecture

| Layer | Location | Responsibility |
|---|---|---|
| Controllers | `app/Http/Controllers/Api/` | HTTP in/out only — delegate to services |
| Form Requests | `app/Http/Requests/` | Validation and authorisation |
| Services | `app/Services/` | Business logic (SRP) |
| API Resources | `app/Http/Resources/` | Response envelope and field shaping |
| Filters | `app/Filters/` | Query-builder filter objects (OCP) |
| Events / Listeners | `app/Events/`, `app/Listeners/` | Async low-stock side-effects |

---

## Authentication

All **write** endpoints (`POST`, `PUT`, `PATCH`, `DELETE`) require a Bearer token obtained from
`POST /api/auth/register` or `POST /api/auth/login`.

```
Authorization: Bearer <token>
```

All **read** endpoints (`GET`) are **public** — no token required.

---

## Error Format

Every error response is JSON.

#### `422` Validation
```json
{
  "message": "The name field is required.",
  "errors": {
    "name": ["The name field is required."]
  }
}
```

#### `404` Not found
```json
{ "message": "Resource not found." }
```

#### `401` Unauthenticated
```json
{ "message": "Unauthenticated." }
```

---

## Endpoints

**Base URL:** `http://localhost:8000/api`

🔒 = requires `Authorization: Bearer <token>`

---

### Auth

#### `POST /api/auth/register`

Create an account and receive an API token.

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255 |
| `email` | string | required, valid email, unique |
| `password` | string | required, min 8, confirmed |
| `password_confirmation` | string | required |

```json
// 201 Created
{
  "token": "1|abc123...",
  "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com" }
}
```

---

#### `POST /api/auth/login`

| Field | Type | Rules |
|---|---|---|
| `email` | string | required |
| `password` | string | required |

```json
// 200 OK
{
  "token": "2|xyz789...",
  "user": { "id": 1, "name": "Jane Smith", "email": "jane@example.com" }
}
```

---

#### `POST /api/auth/logout` 🔒

Revoke the current token. Returns `200 { "message": "Logged out successfully." }`.

---

#### `GET /api/auth/me` 🔒

Return the authenticated user object.

---

### Warehouses

#### `GET /api/warehouses`

Paginated list of warehouses.

```json
// 200 OK
{
  "data": [
    { "id": 1, "name": "London Hub", "location": "London, UK", "created_at": "...", "updated_at": "..." }
  ],
  "links": { ... },
  "meta": { "current_page": 1, "total": 1, ... }
}
```

#### `GET /api/warehouses/{id}`

Single warehouse — `200` or `404`.

#### `POST /api/warehouses` 🔒

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255 |
| `location` | string | required, max 255 |

Returns `201` with the created warehouse wrapped in `{ "data": { ... } }`.

#### `PUT /api/warehouses/{id}` 🔒 / `PATCH /api/warehouses/{id}` 🔒

Update a warehouse. `PATCH` accepts any subset of fields. Returns `200`.

#### `DELETE /api/warehouses/{id}` 🔒

Delete a warehouse. Returns `204` (no body).

---

#### `GET /api/warehouses/{id}/inventory`

All stock records for a specific warehouse. Results are **cached** (see [Caching](#caching)).
Any query filter bypasses the cache and returns a live paginated result.

Supported query params:

| Param | Type | Description |
|---|---|---|
| `search` | string | Partial match on item name |
| `sku` | string | Exact SKU match |
| `min_quantity` | integer | Minimum quantity |
| `max_quantity` | integer | Maximum quantity |
| `sort_by` | string | `quantity` \| `created_at` \| `updated_at` |
| `sort_dir` | string | `asc` \| `desc` |
| `per_page` | integer | 1–100 (default 15) |

---

### Inventory Items

Product definitions (SKU catalogue). Quantity per warehouse lives in [Stocks](#stocks).

#### `GET /api/inventory-items`

| Param | Type | Description |
|---|---|---|
| `search` | string | Partial match on `name` |
| `sku` | string | Exact SKU match |
| `min_price` | number | Minimum `unit_price` |
| `max_price` | number | Maximum `unit_price` |
| `sort_by` | string | `name` \| `sku` \| `unit_price` \| `created_at` |
| `sort_dir` | string | `asc` \| `desc` |
| `per_page` | integer | 1–100 (default 15) |

#### `GET /api/inventory-items/{id}`

Single item — `200` or `404`.

#### `POST /api/inventory-items` 🔒

| Field | Type | Rules |
|---|---|---|
| `name` | string | required, max 255 |
| `sku` | string | required, max 100, unique |
| `description` | string | optional |
| `unit_price` | number | optional, ≥ 0 |

```json
// 201 Created
{
  "data": {
    "id": 3,
    "name": "Widget Pro",
    "sku": "WG-0042",
    "description": "Industrial widget",
    "unit_price": "9.99",
    "created_at": "...",
    "updated_at": "..."
  }
}
```

#### `PUT /api/inventory-items/{id}` 🔒 / `PATCH /api/inventory-items/{id}` 🔒

SKU uniqueness check ignores the current record. Returns `200`.

#### `DELETE /api/inventory-items/{id}` 🔒

Returns `204`.

---

### Stocks

A **stock** record is the junction of a `Warehouse` and an `InventoryItem`, holding the current `quantity`.

#### `GET /api/stocks`

Paginated list of all stock records (with nested warehouse + inventory item).

#### `GET /api/stocks/{id}`

```json
// 200 OK
{
  "data": {
    "id": 1,
    "quantity": 42,
    "warehouse": { "id": 1, "name": "London Hub", "location": "London, UK", ... },
    "inventory_item": { "id": 3, "name": "Widget Pro", "sku": "WG-0042", ... },
    "created_at": "...",
    "updated_at": "..."
  }
}
```

#### `POST /api/stocks` 🔒

| Field | Type | Rules |
|---|---|---|
| `warehouse_id` | integer | required, exists in `warehouses` |
| `inventory_item_id` | integer | required, exists in `inventory_items` |
| `quantity` | integer | required, ≥ 0 |

Returns `201`. Fires `LowStockDetected` if `quantity ≤ LOW_STOCK_THRESHOLD`.

#### `PUT /api/stocks/{id}` 🔒 / `PATCH /api/stocks/{id}` 🔒

Returns `200`. Fires `LowStockDetected` if updated quantity is at or below the threshold.

#### `DELETE /api/stocks/{id}` 🔒

Returns `204`.

---

### Stock Transfers

Atomically moves quantity from one warehouse to another inside a database transaction (`SELECT … FOR UPDATE`).

#### `GET /api/stock-transfers`

Paginated list (latest `transferred_at` first).

#### `GET /api/stock-transfers/{id}`

```json
// 200 OK
{
  "data": {
    "id": 1,
    "quantity": 10,
    "notes": "Monthly restock",
    "transferred_at": "2026-02-20T10:00:00.000000Z",
    "inventory_item": { ... },
    "from_warehouse": { ... },
    "to_warehouse": { ... },
    "created_at": "...",
    "updated_at": "..."
  }
}
```

#### `POST /api/stock-transfers` 🔒

| Field | Type | Rules |
|---|---|---|
| `inventory_item_id` | integer | required, exists |
| `from_warehouse_id` | integer | required, exists |
| `to_warehouse_id` | integer | required, exists, **different** from `from_warehouse_id` |
| `quantity` | integer | required, ≥ 1 |
| `notes` | string | optional |
| `transferred_at` | datetime | required, valid date |

Returns `201` with the transfer resource.

Returns `422` if insufficient source stock:
```json
{
  "errors": { "quantity": ["Insufficient stock in the source warehouse."] }
}
```

**Side-effects:**
- Decrements source stock, increments destination (created with `quantity = 0` if absent).
- Invalidates warehouse inventory cache for both warehouses.
- Fires `LowStockDetected` if source quantity drops to/below `LOW_STOCK_THRESHOLD`.

---

### Inventory (Cross-Warehouse View)

#### `GET /api/inventory`

Shows every stock record across all warehouses, filterable and paginated.

Supports the same query params as `GET /api/warehouses/{id}/inventory` plus:

| Param | Type | Description |
|---|---|---|
| `warehouse_id` | integer | Restrict to one warehouse |

---

## Events & Notifications

| Event | Trigger | Listener | Effect |
|---|---|---|---|
| `LowStockDetected` | Stock quantity ≤ `LOW_STOCK_THRESHOLD` after create / update / transfer | `SendLowStockNotification` *(queued)* | Sends `LowStockAlert` markdown email to `INVENTORY_ADMIN_EMAIL` |

Configure in `.env`:

```
LOW_STOCK_THRESHOLD=5
INVENTORY_ADMIN_EMAIL=admin@example.com
```

Start a queue worker to process notifications:

```bash
php artisan queue:work
```

---

## Caching

`GET /api/warehouses/{id}/inventory` (no filters) is cached per warehouse.

| Config | Env variable | Default |
|---|---|---|
| `inventory.cache_ttl` | `INVENTORY_CACHE_TTL` | `300` s |

Cache key: `warehouse:{id}:inventory`

The entry is **automatically invalidated** when any stock record for that warehouse is created, updated, deleted, or involved in a transfer.

---

## Running Tests

Tests run against a dedicated MySQL database. Create it once:

```bash
php artisan test   # ensure DB_* in .env points to your dev DB
# then in MySQL:
CREATE DATABASE IF NOT EXISTS warehouses_test;
```

Run the full suite:

```bash
php artisan test
```

Expected output:

```
PASS  Tests\Unit\ExampleTest          ✓ that true is true
PASS  Tests\Unit\OverTransferTest     ✓ transfer throws ValidationException…
                                      ✓ transfer does not modify stock…
PASS  Tests\Feature\ExampleTest       ✓ the application returns a successful response
PASS  Tests\Feature\LowStockDetectedTest  ✓ LowStockDetected is dispatched…
                                          ✓ LowStockDetected is not dispatched…
                                          ✓ SendLowStockNotification implements ShouldQueue…
                                          ✓ dispatching LowStockDetected causes LowStockAlert mail…
PASS  Tests\Feature\StockTransferTest  ✓ authenticated user can perform a successful transfer
                                       ✓ unauthenticated user cannot create a transfer
                                       ✓ stock transfer fails with 422…
PASS  Tests\Feature\WarehouseTest      ✓ (list, show, create, update, delete, auth guards, validation)
PASS  Tests\Feature\InventoryItemTest  ✓ (list with filters, show, create, update, delete, duplicate SKU)
```

### Test file map

| File | Suite | Coverage |
|---|---|---|
| `tests/Unit/OverTransferTest.php` | Unit | Service-level over-transfer throws `ValidationException`; transaction rollback leaves DB unchanged |
| `tests/Feature/StockTransferTest.php` | Feature | `POST /api/stock-transfers` happy path (201); unauthenticated 401; over-transfer 422 via HTTP |
| `tests/Feature/LowStockDetectedTest.php` | Feature | Event fired / not fired; listener is `ShouldQueue`; `LowStockAlert` mail queued end-to-end |
| `tests/Feature/WarehouseTest.php` | Feature | Full CRUD via HTTP; auth guards; duplicate-name 422 |
| `tests/Feature/InventoryItemTest.php` | Feature | Full CRUD via HTTP; filter params; duplicate-SKU 422 |