# Mini SaaS / POS Backend System

A Multi-Tenant POS / Inventory Management Backend System built with Laravel 12.

## Project Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com/hannanmiah/mini-saas-pos-backend.git
   cd mini-saas-pos-backend
   ```

2. **Install dependencies:**
   ```bash
   composer install
   ```

3. **Configure environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Update `.env` with your database credentials.

4. **Run migrations and seeders:**
   ```bash
   php artisan migrate --seed
   ```

5. **Serve the application:**
   ```bash
   php artisan serve
   ```

6. **Run Tests:**
   ```bash
   php artisan test
   ```

## Docker Setup (Optional)

This project includes a Docker configuration using Laravel Sail.

1. **Start Docker:**
   Ensure Docker Desktop is running.

2. **Start Sail:**
   ```bash
   ./vendor/bin/sail up -d
   ```

3. **Run Migrations (inside Docker):**
   ```bash
   ./vendor/bin/sail artisan migrate --seed
   ```

4. **Access the application:**
   The API will be available at `http://localhost`.
   Mailpit (Email testing) is at `http://localhost:8025`.

## Architecture Overview

This project follows an API-first approach using Laravel. It utilizes:
- **Authentication:** Laravel Sanctum (Tokens).
- **Authorization:** Laravel Policies (Role-based: Owner, Staff).
- **Multi-Tenancy:** Single database, shared schema with tenant isolation.

## Multi-Tenancy Strategy

Multi-tenancy is implemented using a "Shared Database, Shared Schema" approach where every tenant-specific record has a `tenant_id`.

**Key Components:**
- **Middleware (`ResolveTenantMiddleware`):** Intercepts requests, reads `X-Tenant-ID` header, validates the tenant, and injects it into the request attributes. It runs *before* route binding to ensure correct model resolution.
- **Global Scope (`TenantScope`):** Automatically applies `where('tenant_id', $currentTenantId)` to all queries on tenant-scoped models. This ensures data isolation at the deepest level.
- **Trait (`BelongsToTenant`):** applied to models (`Product`, `Order`, `Customer`). It boots the Global Scope and automatically sets `tenant_id` when creating new records.
- **Validation:** Custom validation rules ensure that foreign keys (like `customer_id` in orders) belong to the current tenant.

## Key Design Decisions & Trade-offs

- **Global Scopes vs Manual Scoping:** I chose Global Scopes for safety. It minimizes the risk of a developer forgetting to add `->where('tenant_id', ...)` in a controller. The trade-off is that "Admin" or "Superuser" features that need cross-tenant access would need `withoutGlobalScope`.
- **API Resources:** Used for consistent JSON responses and to decouple the database schema from the API contract.
- **Database Transactions:** Used in `OrderController` to ensure data integrity when creating orders (order + items) and deducting stock.

## Performance Considerations

- **Eager Loading:** Used extensively (e.g., `Order::with(['customer', 'items.product'])`) to prevent N+1 query problems.
- **Database Indexing:**
  - `tenant_id`: Indexed on all tenant-scoped tables to speed up the Global Scope query.
  - `sku` + `tenant_id`: Composite unique index on products.
  - `status`, `created_at`: Indexed for reporting queries.
- **Optimized Reporting:**
  - `dailySales`: Uses database aggregation (`SUM`, `COUNT`) instead of processing in PHP.
  - `topProducts`: Uses `withSum` and `whereHas` to filter and aggregate efficiently in the database.

- **Background Jobs:**
  - `SendDailySalesReports`: A scheduled job that emails a daily sales summary to tenant owners every morning at 08:00.
  - Implemented using Laravel Queues and Scheduler.

## API Usage

- **Headers:** All requests must include `X-Tenant-ID: <id>` and `Authorization: Bearer <token>`.
- **Endpoints:**
  - `POST /login`
  - `GET /products`
  - `POST /orders`
  - `GET /reports/daily-sales`
  ... (See Postman collection for details)