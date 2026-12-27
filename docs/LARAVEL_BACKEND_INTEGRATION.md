# Laravel 13+ Backend Integration Guide

This guide describes how to connect an independently developed Laravel 13+ (PHP 8.3+) REST API backend to this Next.js frontend without rewriting UI components.

## 1. Environment Switch

Update `.env.local` (or deployment environment variables):

```env
NEXT_PUBLIC_API_BASE_URL=https://api.yourdomain.com/api/v1
NEXT_PUBLIC_APP_NAME=Kartavya Matrimony CRM
NEXT_PUBLIC_USE_MOCK_API=false
NEXT_PUBLIC_SANCTUM_AUTH_MODE=cookie
NEXT_PUBLIC_SANCTUM_CSRF_URL=https://api.yourdomain.com/sanctum/csrf-cookie
```

No component changes are required. `src/services/api/api-client.ts` switches automatically from `MockApiAdapter` to `LaravelApiAdapter`.

## 2. API Versioning

Prefix all REST routes with `/api/v1`. Return `Accept: application/json` compatible responses and standard HTTP status codes (`200`, `201`, `204`, `401`, `403`, `404`, `409`, `422`, `429`, `500`).

## 3. Multi-Tenancy & Authorization

The frontend displays the active bureau name and adapts sidebar links based on `user.role` and `user.permissions` for usability only.

The Laravel backend must enforce:

- Tenant resolution from authenticated session/context (never trust a `bureau_id` sent blindly from the browser).
- Global query scoping or tenant database isolation.
- Policy/Gate authorization for every action listed in `src/mock-data/seed.ts` (`PERMISSION_MATRIX`).

## 4. CORS & Sanctum Configuration

For cookie-based SPA auth (`NEXT_PUBLIC_SANCTUM_AUTH_MODE=cookie`):

- Add the Next.js frontend origin to `SANCTUM_STATEFUL_DOMAINS`.
- Configure `config/cors.php` with `supports_credentials => true`, explicit `allowed_origins` (never `*`), and allow `X-XSRF-TOKEN`, `Content-Type`, `Accept`, `X-Requested-With`.
- Ensure `SESSION_DOMAIN` matches the shared top-level domain when deploying on sibling subdomains (e.g. `.yourdomain.com`).

## 5. Matching Engine

The mock matcher (`src/mock-data/matching-helper.ts`) exists strictly to display sample scores in mock mode. Replace it with real compatibility logic behind `GET /api/v1/matches/{clientId}`.

## 6. Queued Notifications

Use Laravel queues for outbound WhatsApp, email, verification alerts, and renewal reminders triggered by proposal updates, payments, and scheduled follow-ups.

## 7. Billing Separation

Keep two distinct tables, prefixes, and permission gates:

- **Client Membership Billing**: fees paid by matrimonial clients to a specific bureau.
- **SaaS Platform Billing**: subscriptions paid by bureaus to the CRM platform operator.

## 8. Integration Checklist

1. Configure CORS, Sanctum stateful domains, and CSRF cookie endpoint.
2. Implement endpoints listed in `API_ENDPOINT_REQUIREMENTS.md`.
3. Verify paginated lists return Laravel Resource `data` / `links` / `meta`.
4. Verify validation failures return `422` with `{ message, errors }`.
5. Set `NEXT_PUBLIC_USE_MOCK_API=false` and test login, client CRUD, file upload, proposals, payments, and super admin flows.
