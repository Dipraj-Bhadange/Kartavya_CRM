# API Endpoints Reference (`/api/v1`)

Total registered versioned endpoints: **131** (run `php artisan route:list --path=api/v1` for the live table).

## Public & Health
| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/health` | Service health check |
| GET | `/api/v1/public/subscription-plans` | Public SaaS pricing catalog |
| POST | `/api/v1/public/demo-requests` | Public demo request intake (throttled) |

## Authentication (`/api/v1/auth`)
| Method | Endpoint | Auth | Purpose |
|---|---|---|---|
| POST | `/auth/register` | Public | Register bureau + owner + trial |
| POST | `/auth/login` | Public | Login (cookie or Sanctum token) |
| POST | `/auth/forgot-password` | Public | Send password reset email |
| POST | `/auth/reset-password` | Public | Reset password & revoke old tokens |
| POST | `/auth/otp/send` | Public | Send hashed OTP via SMS/Email |
| POST | `/auth/otp/verify` | Public | Verify OTP (max attempts enforced) |
| GET | `/auth/verify-email/{id}/{hash}` | Signed | Verify email address |
| POST | `/auth/logout` | Sanctum | Logout & revoke token / session |
| GET | `/auth/me` | Sanctum | Authenticated profile, roles, permissions, bureau |
| POST | `/auth/resend-verification` | Sanctum | Resend email verification link |
| GET | `/auth/sessions` | Sanctum | List active API token sessions |
| DELETE | `/auth/sessions/{tokenId}` | Sanctum | Revoke a specific session token |

## Signed Private Files (`/api/v1/files`)
- `GET /files/photos/{photo}` (temporary signed URL)
- `GET /files/documents/{document}` (temporary signed URL)
- `GET /files/bureaus/{bureau}/logo` (temporary signed URL)

## Signed Webhooks (`/api/v1/webhooks`)
- `GET /webhooks/whatsapp` (Meta webhook verification challenge)
- `POST /webhooks/whatsapp` (`X-Hub-Signature-256` HMAC verified)
- `POST /webhooks/sms` (`X-Sms-Signature` HMAC verified)
- `POST /webhooks/payments/{gateway}` (`X-Razorpay-Signature` / `Stripe-Signature` / `X-Webhook-Signature`)

## Clients (`/api/v1/clients`)
- `GET /clients` (search, filters, sort, pagination)
- `POST /clients` (subscription limit enforced)
- `GET /clients/export` (CSV export, formula-injection safe)
- `GET /clients/{client}`
- `PUT|PATCH /clients/{client}`
- `DELETE /clients/{client}`
- `GET /clients/{client}/history`
- `POST /clients/{client}/notes`
- `POST /clients/{client}/photos`
- `DELETE /clients/{client}/photos/{photo}`
- `POST /clients/{client}/documents`
- `DELETE /clients/{client}/documents/{document}`

## Matchmaking (`/api/v1/matches`, `/api/v1/match-proposals`)
- `GET /matches`, `GET /matches/{match}`
- `POST /matches/automatic`, `POST /matches/manual`
- `GET /matches/criteria`, `PUT /matches/criteria`
- `GET /matches/shortlists`, `POST /matches/shortlists`
- `GET /matches/meetings`, `POST /matches/{match}/meetings`, `PATCH /matches/meetings/{meeting}`
- `GET /match-proposals`, `POST /match-proposals`, `POST /match-proposals/{proposal}/respond`

## Tasks & Follow-ups
- `GET|POST /tasks`, `GET|PUT|PATCH|DELETE /tasks/{task}`
- `POST /tasks/{task}/complete`, `POST /tasks/{task}/comments`
- `GET|POST /follow-ups`, `GET|PUT|PATCH|DELETE /follow-ups/{followUp}`

## Attendance & Leaves
- `GET /attendance`, `POST /attendance/check-in`, `POST /attendance/check-out`, `PATCH /attendance/{attendance}`
- `GET /attendance/summary`
- `GET /attendance/leaves`, `POST /attendance/leaves`, `POST /attendance/leaves/{leave}/decide`

## Communication
- `GET /messages`, `POST /messages`
- `GET /conversations`, `GET /communication-logs`
- `GET|POST /message-templates`, `PATCH|DELETE /message-templates/{messageTemplate}`

## Client Memberships & Billing
- `GET|POST /membership-plans`, `PATCH /membership-plans/{membershipPlan}`
- `GET|POST /memberships`, `GET /memberships/{membership}`
- `POST /memberships/{membership}/renew|upgrade|downgrade`
- `GET /payment-methods`
- `GET|POST /invoices`, `GET /invoices/{invoice}`, `GET /invoices/{invoice}/pdf`
- `GET|POST /payments`, `GET /payments/{payment}`, `POST /payments/{payment}/refund`

## Team, Roles, Settings, Notifications, Reports
- `GET|POST /team`, `PATCH|DELETE /team/{member}`
- `GET|POST /roles`, `GET /permissions`
- `GET|PUT /settings`, `POST /settings/logo`
- `GET /audit-logs`, `GET|POST /support-tickets`
- `GET /notifications`, `POST /notifications/{id}/read`, `POST /notifications/read-all`
- `GET /reports/dashboard`, `GET /reports/staff-dashboard`, `GET /reports/activities`

## Bureau Owner SaaS Subscription (`/api/v1/subscription`)
- `GET /subscription`, `GET /subscription/plans`
- `POST /subscription/upgrade`, `POST /subscription/renew`
- `GET /subscription/invoices`, `GET /subscription/payments`

## SaaS Super Admin (`/api/v1/super-admin`)
- `GET /super-admin/dashboard`
- `GET /super-admin/bureaus`, `PATCH /super-admin/bureaus/{bureau}/status`, `POST /super-admin/bureaus/{bureau}/subscription`
- `GET|POST /super-admin/plans`, `PATCH /super-admin/plans/{plan}`
- `GET /super-admin/subscriptions`, `GET /super-admin/payments`, `POST /super-admin/invoices/{invoice}/payments`
- `GET /super-admin/demo-requests`, `PATCH /super-admin/demo-requests/{demoRequest}`
