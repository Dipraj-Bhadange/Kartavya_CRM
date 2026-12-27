# Authentication & Security — Laravel Sanctum

## Supported Modes

1. **First-Party Stateful SPA (Cookie Auth for Next.js Browser App)**
   - Configure `SANCTUM_STATEFUL_DOMAINS=localhost,localhost:3000,127.0.0.1,127.0.0.1:8000`
   - Configure `CORS_ALLOWED_ORIGINS=http://localhost:3000` (`supports_credentials: true`)
   - Fetch `GET http://localhost:8000/sanctum/csrf-cookie` with `credentials: 'include'` before `POST /api/v1/auth/login`.
   - Laravel automatically detects stateful origins and issues an HTTP-only session cookie.

2. **Personal Access Tokens (API / Mobile / Non-browser Clients)**
   - Pass `"auth_mode": "token"` and optional `"device_name"` to `/auth/login` or `/auth/register`.
   - Send `Authorization: Bearer <token>` on subsequent requests.
   - Tokens use the configurable prefix `SANCTUM_TOKEN_PREFIX=kcrm_`.

## Additional Security Features
- **Email Verification**: `VerifyEmail` generates a temporary signed URL targeting `api.v1.auth.verification.verify`.
- **OTP Verification**: Stored strictly as bcrypt hash (`code_hash`) in `otp_verifications` with expiry (`OTP_EXPIRY_MINUTES=10`) and max attempts (`OTP_MAX_ATTEMPTS=5`). Set `OTP_EXPOSE_IN_RESPONSE=false` in production!
- **Password Reset**: Resets hash, cycles `remember_token`, and revokes ALL active API tokens.
- **Rate Limiting**: Named limiters (`auth-login` 5/min per email+IP, `auth-register` 10/hr, `auth-otp` 5/min, `auth-password` 5/min, `api` 120/min, `uploads` 30/min, `webhooks` 300/min).
- **Security Headers**: `X-Request-Id`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, `Cache-Control: no-store, private`.

## Development Seed Credentials (Fictional Demo Only)

| Role | Email | Password | Bureau |
|---|---|---|---|
| SaaS Super Admin | `superadmin@kartavyacrm.local` | `Admin@12345` | Platform |
| Bureau Owner | `owner@shubhvivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Bureau Admin | `admin@shubh-vivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Matchmaking Manager | `matchmaker@shubh-vivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Accounts Manager | `accounts@shubh-vivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Receptionist | `reception@shubh-vivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Bureau Staff | `staff@shubh-vivah.local` | `Password@123` | Shubh Vivah (`SHUBH`) |
| Bureau Owner | `owner@anandmilan.local` | `Password@123` | Anand Milan (`ANAND`) |

Rotate or remove all seeded accounts before production deployment.
