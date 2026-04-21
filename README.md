# BestWeb Product Manager

A full-featured **Product CRUD Admin Dashboard** with a RESTful API built on **Laravel 13**, secured with Laravel Sanctum, documented with Swagger (L5-Swagger), and tested with PHPUnit.

---

## Table of Contents

- [Features](#features)
- [Tech Stack](#tech-stack)
- [Project Setup (Local)](#project-setup-local)
- [Project Setup (Docker)](#project-setup-docker)
- [Default Admin Credentials](#default-admin-credentials)
- [API Endpoints](#api-endpoints)
- [Swagger Documentation](#swagger-documentation)
- [Running Tests](#running-tests)
- [Design Choices & Assumptions](#design-choices--assumptions)
- [Security Notes](#security-notes)

---

## Features

### Admin Dashboard (Web)
- Login / Logout with session-based authentication
- Product listing with **search**, **status** filter, **category** filter, and **pagination**
- Create, Read, Update, Delete products (with **soft delete**)
- **Bulk delete** selected products via AJAX
- **Export** products to Excel (`.xlsx`) via `maatwebsite/excel`
- Responsive UI built with Tailwind CSS + Alpine.js

### RESTful API
- Token-based authentication via **Laravel Sanctum** (15-minute access tokens)
- List products (filter by category, status, paginate)
- Create product
- Get product detail
- Soft-delete single product
- Bulk-delete products
- Full **Swagger/OpenAPI 3.0** documentation at `/api/documentation`

### Data Model
- `categories` — id, name, timestamps
- `products` — id, name, category_id (FK), description, price, stock, enabled, soft_deleted_at, timestamps
- `users` — standard Laravel user + `is_admin` flag

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 13 (PHP 8.3) |
| Database | MySQL 8.0 |
| Authentication | Laravel Sanctum (API tokens) + Session (web) |
| Validation | Laravel Form Requests |
| API Docs | darkaonline/l5-swagger (OpenAPI 3.0) |
| Excel Export | maatwebsite/excel 3.1 |
| Testing | PHPUnit 12 (SQLite in-memory) |
| Frontend | Tailwind CSS (CDN) + Alpine.js |
| Containerisation | Docker + Docker Compose |

---

## Project Setup (Local)

### Prerequisites
- PHP 8.3+
- Composer 2+
- MySQL 8.0+
- Node.js 20+ (for asset builds, optional)

### Steps

```bash
# 1. Clone the repository
git clone <repo-url>
cd bestweb

# 2. Install PHP dependencies
composer install

# 3. Copy and configure environment
cp .env.example .env
php artisan key:generate

# 4. Edit .env — set your database credentials:
#    DB_DATABASE=bestweb
#    DB_USERNAME=root
#    DB_PASSWORD=yourpassword

# 5. Create the database (in MySQL)
#    CREATE DATABASE bestweb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# 6. Run migrations and seed
php artisan migrate --seed

# 7. Generate Swagger documentation
php artisan l5-swagger:generate

# 8. Start the development server
php artisan serve
```

The application will be available at `http://localhost:8000`.

---

## Project Setup (Docker)

### Prerequisites
- Docker Desktop 4.x+
- Docker Compose v2+

### Steps

```bash
# 1. Clone the repository
git clone <repo-url>
cd bestweb

# 2. Copy environment file
cp .env.example .env

# 3. Set required secrets in .env:
#    APP_KEY=          (will be generated below)
#    DB_DATABASE=bestweb
#    DB_USERNAME=bestweb
#    DB_PASSWORD=SecureDBPass@2024
#    DB_ROOT_PASSWORD=SecureRootPass@2024

# 4. Build and start containers
docker compose up -d --build

# 5. Generate app key (first run only)
docker compose exec app php artisan key:generate

# 6. Run migrations and seed
docker compose exec app php artisan migrate --seed

# 7. Generate Swagger docs
docker compose exec app php artisan l5-swagger:generate
```

The application will be available at `http://localhost:8000`.

| Container | Purpose |
|---|---|
| `bestweb_app` | PHP 8.3-FPM |
| `bestweb_nginx` | Nginx 1.25 reverse proxy |
| `bestweb_db` | MySQL 8.0 database |

---

## Default Admin Credentials

| Field | Value |
|---|---|
| Email | `admin@bestweb.test` |
| Password | `AdminPass@2024!` |

> **Change the password after first login in a production environment.**

---

## API Endpoints

All API routes are prefixed with `/api`. Protected routes require a `Bearer` token in the `Authorization` header.

### Authentication

| Method | URL | Auth | Description |
|---|---|---|---|
| `POST` | `/api/login` | Public | Login and receive Bearer token |
| `POST` | `/api/logout` | Required | Revoke current token |

**Login request body:**
```json
{
  "email": "admin@bestweb.test",
  "password": "AdminPass@2024!"
}
```

**Login response:**
```json
{
  "token": "1|abc123...",
  "token_type": "Bearer",
  "expires_in": 900
}
```

### Products

| Method | URL | Auth | Description |
|---|---|---|---|
| `GET` | `/api/products` | Required | List products (filterable, paginated) |
| `POST` | `/api/products` | Required | Create a product |
| `GET` | `/api/products/{id}` | Required | Get product detail |
| `DELETE` | `/api/products/{id}` | Required | Soft-delete a product |
| `DELETE` | `/api/products` | Required | Bulk soft-delete products |

#### GET `/api/products` — Query Parameters

| Parameter | Type | Description |
|---|---|---|
| `category_id` | integer | Filter by category |
| `status` | `enabled` \| `disabled` | Filter by status |
| `per_page` | integer (max 100) | Items per page (default 15) |
| `page` | integer | Page number |

#### GET `/api/products` — Response

```json
{
  "data": [
    {
      "id": 1,
      "name": "Wireless Keyboard",
      "description": "Ergonomic keyboard",
      "price": 49.99,
      "stock": 100,
      "enabled": true,
      "category": {
        "id": 2,
        "name": "Electronics"
      },
      "created_at": "2024-01-01T00:00:00+00:00",
      "updated_at": "2024-01-01T00:00:00+00:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 4,
    "per_page": 15,
    "total": 50
  }
}
```

#### POST `/api/products` — Request Body

```json
{
  "name": "Wireless Keyboard",
  "category_id": 2,
  "description": "Ergonomic keyboard",
  "price": 49.99,
  "stock": 100,
  "enabled": true
}
```

#### DELETE `/api/products` — Bulk Delete Body

```json
{
  "ids": [1, 2, 3]
}
```

---

## Swagger Documentation

Interactive API documentation is available at:

```
http://localhost:8000/api/documentation
```

Generated from OpenAPI 3.0 annotations in:
- `app/Http/Controllers/Api/AuthController.php`
- `app/Http/Controllers/Api/ProductController.php`

Regenerate after code changes:
```bash
php artisan l5-swagger:generate
```

---

## Running Tests

Tests use an **in-memory SQLite** database — no external database required.

```bash
# Run all tests
php artisan test

# Run with coverage (requires Xdebug or PCOV)
php artisan test --coverage

# Run a specific test suite
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature

# Run a specific test file
php artisan test tests/Feature/Api/ProductApiTest.php
```

### Test Coverage

| Suite | File | Coverage |
|---|---|---|
| Unit | `tests/Unit/Models/ProductModelTest.php` | Product model: fillable, casts, soft delete, relationships |
| Unit | `tests/Unit/Models/CategoryModelTest.php` | Category model: fillable, has-many products |
| Feature | `tests/Feature/Api/AuthApiTest.php` | API login/logout, rate limiting, validation |
| Feature | `tests/Feature/Api/ProductApiTest.php` | Full CRUD, filtering, pagination, bulk delete |
| Feature | `tests/Feature/Admin/AdminAuthTest.php` | Web login/logout, guest redirects |
| Feature | `tests/Feature/Admin/AdminProductTest.php` | Admin CRUD, export, bulk delete, auth guards |

---

## Design Choices & Assumptions

### Authentication
- **Web (session-based):** Standard Laravel `Auth::attempt` with CSRF protection. Session ID regenerated on login to prevent session fixation.
- **API (token-based):** Laravel Sanctum issues short-lived tokens (15 min) with the `admin` ability scope. Each logout revokes only the current token.
- **Rate limiting:** 5 attempts per minute per IP+email combination on both web and API login endpoints.

### Admin Role
- Added an `is_admin` boolean column to the `users` table rather than a polymorphic roles system, keeping the implementation simple for this scope.
- Every protected route enforces the `EnsureUserIsAdmin` middleware, which checks `$user->isAdmin()` — a role check that happens **after** authentication, not as a substitute for it.

### Soft Deletes
- Products are soft-deleted (the `deleted_at` timestamp is set) rather than permanently removed. This preserves referential integrity and allows potential future restore functionality.
- Bulk delete uses the same soft-delete mechanism.

### Product Filtering
- Status and category filters are applied at the query level for efficiency.
- Search (admin web only) uses a `LIKE` query with `addcslashes` to safely escape `%` and `_` characters.

### Excel Export
- Uses `maatwebsite/excel`'s `FromQuery` concern so only filtered rows stream through memory.
- Column headers are bold via `WithStyles`.
- Columns auto-size via `ShouldAutoSize`.

### API Response Shape
- All product responses include `category.id` and `category.name` as a nested object.
- Pagination metadata is included in a `meta` key alongside `data`.

### Validation
- All validation is handled by dedicated `FormRequest` classes.
- API form requests override `failedValidation` and `failedAuthorization` to always return JSON (never a redirect).

### Database Indexes
- Composite index on `(enabled, deleted_at)` on products table for efficient status filtering.
- Index on `category_id` for category filtering and joins.

---

## Security Notes

- Zero hardcoded secrets — all sensitive values sourced from environment variables.
- Passwords hashed with bcrypt, cost factor 12 (configurable via `BCRYPT_ROUNDS`).
- CSRF protection on all web forms.
- Generic error messages on auth failure to prevent user enumeration.
- API tokens scoped to `admin` ability and expire after 15 minutes.
- Security headers (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) set at the Nginx layer.
- Parameterised queries throughout (Laravel's Eloquent ORM and query builder).
