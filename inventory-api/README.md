# Inventory Management REST API

![Swagger UI](docs/images/swagger-ui-preview.png)

A lightweight REST API for product and stock management built with **vanilla PHP** (no frameworks, no Composer). Demonstrates clean OOP architecture, PDO with prepared statements, regex-based routing, and proper HTTP semantics.

---

## Project Structure

```
inventory-api/
├── config/
│   └── database.php          # DB credentials (reads env vars)
├── src/
│   ├── Core/
│   │   ├── Database.php      # PDO singleton
│   │   ├── Router.php        # Regex-based HTTP router
│   │   └── Response.php      # JSON response helper
│   ├── Models/
│   │   ├── Product.php       # Product CRUD
│   │   └── Inventory.php     # Stock adjustment + history
│   └── Controllers/
│       ├── ProductController.php
│       └── InventoryController.php
├── public/
│   └── index.php             # Front controller / entry point
├── sql/
│   └── schema.sql            # DDL for all tables
└── README.md
```

---

## Requirements

- PHP 8.1+
- MySQL 8.0+
- A web server that rewrites all requests to `public/index.php` (Apache or Nginx — see below)

---

## How to Run Locally

### 1. Create the database

```bash
mysql -u root -p < sql/schema.sql
```

### 2. Configure credentials

Set environment variables **or** edit `config/database.php` directly:

```bash
export DB_HOST=localhost
export DB_PORT=3306
export DB_NAME=inventory_db
export DB_USER=root
export DB_PASS=secret
```

### 3a. PHP built-in server (quickest)

```bash
php -S localhost:8080 -t public
```

All routes are served from `public/index.php`, so the built-in server works without any rewrite config.

### 3b. Apache (`.htaccess`)

Place an `.htaccess` file inside `public/`:

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^(.*)$ index.php [QSA,L]
```

### 3c. Nginx

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

---

## API Endpoints

> **Swagger UI로 대화형 문서 보기:** 서버 실행 후 [http://localhost:8080/docs](http://localhost:8080/docs) 접속

Base URL: `http://localhost:8080`

All responses wrap data in a `data` key. Errors use an `error` key (and optionally `errors` for field-level validation).

### Products

#### `GET /products`

List all products.

```bash
curl http://localhost:8080/products
```

```json
{
  "data": [
    { "id": 1, "name": "Widget Pro", "sku": "WGT-001", "price": "29.99", "created_at": "2026-05-06 10:00:00" }
  ]
}
```

---

#### `GET /products/{id}`

Fetch a single product.

```bash
curl http://localhost:8080/products/1
```

```json
{
  "data": { "id": 1, "name": "Widget Pro", "sku": "WGT-001", "price": "29.99", "created_at": "2026-05-06 10:00:00" }
}
```

---

#### `POST /products`

Create a product. All fields are required.

```bash
curl -X POST http://localhost:8080/products \
  -H "Content-Type: application/json" \
  -d '{"name": "Widget Pro", "sku": "WGT-001", "price": 29.99}'
```

**201 Created**

```json
{
  "data": { "id": 1, "name": "Widget Pro", "sku": "WGT-001", "price": "29.99", "created_at": "2026-05-06 10:00:00" }
}
```

**422 Unprocessable** (validation failure)

```json
{
  "error": "Validation failed",
  "errors": { "sku": "SKU already exists" }
}
```

---

#### `PUT /products/{id}`

Partial or full update. Only send the fields you want to change.

```bash
curl -X PUT http://localhost:8080/products/1 \
  -H "Content-Type: application/json" \
  -d '{"price": 24.99}'
```

```json
{
  "data": { "id": 1, "name": "Widget Pro", "sku": "WGT-001", "price": "24.99", "created_at": "2026-05-06 10:00:00" }
}
```

---

#### `DELETE /products/{id}`

Delete a product (cascades to `inventory` and `stock_logs`).

```bash
curl -X DELETE http://localhost:8080/products/1
```

**204 No Content** — empty body on success.

---

### Inventory

#### `GET /products/{id}/inventory`

Get the current stock level.

```bash
curl http://localhost:8080/products/1/inventory
```

```json
{
  "data": { "product_id": 1, "quantity": 100, "updated_at": "2026-05-06 11:00:00" }
}
```

---

#### `PUT /products/{id}/inventory`

Adjust stock. Use a positive `change` to add stock, negative to remove.

| Field    | Type   | Required | Description                     |
|----------|--------|----------|---------------------------------|
| `change` | int    | yes      | Units to add (`+`) or remove (`-`) |
| `reason` | string | no       | Human-readable reason for change |

```bash
# Add 50 units
curl -X PUT http://localhost:8080/products/1/inventory \
  -H "Content-Type: application/json" \
  -d '{"change": 50, "reason": "Initial stock"}'

# Remove 10 units
curl -X PUT http://localhost:8080/products/1/inventory \
  -H "Content-Type: application/json" \
  -d '{"change": -10, "reason": "Sale order #42"}'
```

**200 OK**

```json
{
  "data": { "product_id": 1, "quantity": 40, "updated_at": "2026-05-06 12:00:00" }
}
```

**422 Unprocessable** — when the adjustment would push quantity below zero:

```json
{
  "error": "Insufficient stock"
}
```

---

#### `GET /products/{id}/inventory/history`

Full audit log for all stock movements, newest first.

```bash
curl http://localhost:8080/products/1/inventory/history
```

```json
{
  "data": [
    { "id": 2, "product_id": 1, "change": -10, "reason": "Sale order #42", "created_at": "2026-05-06 12:00:00" },
    { "id": 1, "product_id": 1, "change": 50,  "reason": "Initial stock",   "created_at": "2026-05-06 11:00:00" }
  ]
}
```

---

## HTTP Status Codes Used

| Code | Meaning                                              |
|------|------------------------------------------------------|
| 200  | OK — successful GET or PUT                           |
| 201  | Created — successful POST                            |
| 204  | No Content — successful DELETE                       |
| 400  | Bad Request — malformed JSON or invalid id           |
| 404  | Not Found — resource does not exist                  |
| 405  | Method Not Allowed                                   |
| 422  | Unprocessable — validation error or business rule violation |
| 500  | Internal Server Error                                |

---

## Design Decisions

### Why vanilla PHP?

This project is intentionally framework-free to demonstrate that solid API design does not require heavy dependencies. It keeps the deployment footprint minimal (no `vendor/` directory, no autoloader toolchain) and makes every abstraction layer explicit and auditable.

### OOP structure without Composer

Classes are loaded via `require_once` in `public/index.php`. Namespaces are still used (`Core`, `Models`, `Controllers`) to avoid global namespace pollution and to mirror the directory layout — the same convention Composer's PSR-4 autoloader enforces.

### PDO singleton

`Database::getInstance()` returns a single `PDO` connection per request lifecycle. This avoids the overhead of opening a new connection for every model instantiation while remaining simple enough that no DI container is needed.

### Regex router

`Router` converts `{param}` placeholders into named regex capture groups. The dispatch loop tests method first (cheap string compare) then pattern, keeping routing O(n) over registered routes with minimal overhead.

### Transactional stock updates

`Inventory::adjustStock()` wraps the read → validate → write → log sequence in a single database transaction with a `SELECT … FOR UPDATE` row lock. This prevents two concurrent requests from double-spending the same stock units.

### Append-only audit log

`stock_logs` is never updated or deleted (cascade delete on product removal excepted). This provides a reliable, tamper-resistant history of every stock movement and makes it trivial to reconstruct the stock level at any point in time.
