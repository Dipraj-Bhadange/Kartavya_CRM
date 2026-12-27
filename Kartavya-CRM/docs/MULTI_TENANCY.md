# Multi-Tenancy Strategy & Isolation Rules

Kartavya CRM uses a **shared-database, discriminator-column (`bureau_id`) multi-tenant architecture** with strict backend enforcement across middleware, Eloquent global scopes, model hooks, Policies, and validation checks.

## Core Components

1. **`App\Services\TenantContext`** (singleton per request)
   - Holds active `bureauId`, `enforced` flag, and explicit `bypassed` flag.
   - Provides `runForBureau($id, $callback)` and `bypass($callback)` for isolated CLI/seeder/admin operations.

2. **`App\Http\Middleware\ResolveTenant`**
   - Registered in `bootstrap/app.php` middleware priority **before** `SubstituteBindings` so route-model binding (`/api/v1/clients/{client}`) ALWAYS runs under tenant scope.
   - Regular users: derives `bureauId` strictly from `$request->user()->bureau_id`. Any mismatched `X-Bureau-Id` header returns **403**. Inactive users or suspended bureaus are blocked with **403**.
   - Super Admin: platform-wide unless explicitly scoping into a valid bureau via `X-Bureau-Id`.

3. **`App\Models\Concerns\BelongsToBureau`**
   - Global scope filters `WHERE <table>.bureau_id = <activeBureauId>`.
   - Fails closed (`WHERE 1 = 0`) if enforcement is enabled without a `bureauId`.
   - `creating` hook auto-assigns `bureau_id` and throws `403` on cross-tenant `bureau_id` attempts.
   - `updating` hook blocks mutating `bureau_id`.

4. **Foreign Key & Payload Isolation**
   - Services explicitly verify that related IDs (`assigned_staff_id`, `client_id`, `match_id`, `invoice_id`, `membership_plan_id`, `message_template_id`) belong to the authenticated user's bureau before linking.
   - Cross-tenant direct resource URLs return **404** (never confirming existence of another bureau's IDs).

5. **File Storage Isolation**
   - Private files are partitioned under `bureaus/{bureau_id}/{category}/{YYYY}/{MM}/{uuid}.{ext}` and streamed exclusively via short-lived signed URLs.

6. **Super Admin Authorization**
   - Dedicated `/api/v1/super-admin/*` routes enforce `super.admin` middleware; non-super-admins receive **403**.
