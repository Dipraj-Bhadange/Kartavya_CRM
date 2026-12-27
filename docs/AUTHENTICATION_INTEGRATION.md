# Authentication Integration (Laravel Sanctum)

The frontend uses `src/services/auth/auth-service.ts` and `LaravelApiAdapter` (`src/services/api/adapters/laravel-adapter.ts`). Neither stores Sanctum tokens in `localStorage` by default.

## Option A: Same Top-Level Domain (Recommended)

Example: `https://app.kartavyacrm.com` (Next.js) and `https://api.kartavyacrm.com` (Laravel 13+).

1. Set `NEXT_PUBLIC_SANCTUM_AUTH_MODE=cookie`.
2. Set `NEXT_PUBLIC_SANCTUM_CSRF_URL=https://api.kartavyacrm.com/sanctum/csrf-cookie`.
3. Laravel sends `HttpOnly` session cookie + readable `XSRF-TOKEN` cookie on `Domain=.kartavyacrm.com`.
4. Before mutating requests (`POST`, `PUT`, `PATCH`, `DELETE`), `LaravelApiAdapter` automatically calls `GET /sanctum/csrf-cookie` with `credentials: "include"` and forwards the decoded `X-XSRF-TOKEN` header.

## Option B: Separate Origins

Requires explicit CORS origin allowlist (`supports_credentials => true`), properly configured `SANCTUM_STATEFUL_DOMAINS`, and HTTPS `SameSite=None; Secure` cookies if cross-site. Confirm browser third-party cookie restrictions before choosing Option B.

## Optional Bearer Token Mode

Only if explicitly required for non-browser or mobile-shared contexts, set `NEXT_PUBLIC_SANCTUM_AUTH_MODE=token` and inject an in-memory token getter via `laravelAdapter.setBearerTokenGetter(...)`. Avoid persisting long-lived bearer tokens in `localStorage`.

## Demo Mode

During frontend development (`NEXT_PUBLIC_USE_MOCK_API=true`), `/login` offers instant role switches (`Owner`, `Staff`, `Super Admin`) backed by `useAuthStore` and `localStorage`.
