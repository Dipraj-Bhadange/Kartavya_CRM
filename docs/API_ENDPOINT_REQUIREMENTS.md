# API Endpoint Requirements (Proposed Contracts)

Base URL: `{NEXT_PUBLIC_API_BASE_URL}` (default `http://localhost:8000/api/v1`).

All protected endpoints require Sanctum authentication and server-side bureau scoping + policy checks.

## Authentication

| Method | Endpoint | Auth | Permission | Notes |
| --- | --- | --- | --- | --- |
| POST | `/auth/register` | Public | None | Body: `ownerName`, `bureauName`, `city`, `email`, `phone`, `password`, `passwordConfirmation`. Returns `{ data: { user, bureau }, message }`. |
| POST | `/auth/login` | Public | None | Body: `email`, `password`, `remember?`. Initialize `/sanctum/csrf-cookie` first in cookie mode. Returns `{ data: { user, bureau } }`. |
| POST | `/auth/logout` | Sanctum | Authenticated | Invalidates session / revokes token. Returns `200` or `204`. |
| GET | `/auth/me` | Sanctum | Authenticated | Returns `{ data: AuthUser }`. |
| POST | `/auth/forgot-password` | Public | None | Body: `{ email }`. |
| POST | `/auth/reset-password` | Public | None | Body: `{ token?, password, passwordConfirmation }`. |
| POST | `/auth/verify-otp` | Public/Auth | None | Body: `{ code }`. 422 if code invalid. |

## Clients

| Method | Endpoint | Query / Body | Permission | Pagination |
| --- | --- | --- | --- | --- |
| GET | `/clients` | `page`, `per_page`, `search`, `gender`, `religion`, `status`, `marital_status`, `manglik`, `membership_id`, `staff_id`, `sort_by`, `sort_dir` | `clients.view` | Laravel paginated |
| POST | `/clients` | Client payload (`Client` shape) | `clients.create` | Single resource |
| GET | `/clients/{id}` | None | `clients.view` | Single resource |
| PUT | `/clients/{id}` | Partial/full Client payload | `clients.edit` | Single resource |
| DELETE | `/clients/{id}` | None | `clients.delete` | `200` or `204` |
| POST | `/clients/{id}/notes` | `{ content }` | `clients.edit` | Single note |
| DELETE | `/clients/{id}/files/{fileId}` | None | `clients.edit` | `200` or `204` |

## File Uploads

| Method | Endpoint | Body | Permission | Response |
| --- | --- | --- | --- | --- |
| POST | `/uploads` | `multipart/form-data`: `file`, `category`, `clientId?` | `clients.edit` or `settings.manage` | `{ data: UploadedFile }` |

## Matches & Proposals

| Method | Endpoint | Query / Body | Permission | Response |
| --- | --- | --- | --- | --- |
| GET | `/matches/{clientId}` | None | `matches.view` | `{ data: MatchCandidate[] }` |
| POST | `/matches/{clientId}/shortlist` | `{ candidateId }` | `matches.view` | `{ data: { shortlisted: boolean } }` |
| GET | `/match-proposals` | `status?` | `matches.view` | `{ data: MatchProposal[] }` |
| POST | `/match-proposals` | `{ sourceClientId, targetClientId, compatibilityScore, remarks?, meetingAt?, meetingLocation? }` | `matches.propose` | `{ data: MatchProposal }` |
| PATCH | `/match-proposals/{id}` | `{ status?, note?, meetingAt?, meetingLocation? }` | `matches.propose` | `{ data: MatchProposal }` |

## Tasks, Follow-ups, Messages & Stories

| Method | Endpoint | Body / Params | Permission |
| --- | --- | --- | --- |
| GET | `/tasks` | `status?` | `tasks.manage` |
| POST | `/tasks` | Task fields | `tasks.manage` |
| PUT | `/tasks/{id}` | Partial Task fields | `tasks.manage` |
| DELETE | `/tasks/{id}` | None | `tasks.manage` |
| GET | `/follow-ups` | None | `tasks.manage` |
| POST | `/follow-ups` | FollowUp fields | `tasks.manage` |
| PATCH | `/follow-ups/{id}` | `{ status?, outcome?, nextFollowUpAt? }` | `tasks.manage` |
| GET | `/messages` | None | `clients.view` |
| POST | `/messages/{id}/reply` | `{ body, channel }` | `clients.view` |
| PATCH | `/messages/{id}/read` | None | `clients.view` |
| GET | `/success-stories` | None | `clients.view` |
| POST | `/success-stories` | Story fields | `clients.edit` |
| PATCH | `/success-stories/{id}` | `{ published?, ... }` | `clients.edit` |

## Client Billing (Bureau -> Client)

| Method | Endpoint | Body | Permission |
| --- | --- | --- | --- |
| GET | `/memberships` | None | `memberships.manage` |
| POST | `/memberships` | `{ name, priceInr, durationMonths, proposalLimit, features }` | `memberships.manage` |
| GET | `/payments` | None | `payments.view` |
| POST | `/payments` | `{ clientId, membershipPlanName, amountInr, method, status, referenceNo, notes? }` | `payments.create` |
| GET | `/invoices` | None | `payments.view` |
| POST | `/invoices` | `{ clientId, description, amountInr }` | `payments.create` |

## Team, Compliance, Reports & Account

| Method | Endpoint | Body | Permission |
| --- | --- | --- | --- |
| GET | `/team` | None | `team.manage` |
| POST | `/team/invite` | `{ name, email, phone, role, designation, city }` | `team.manage` |
| PATCH | `/team/{id}` | `{ status?, role? }` | `team.manage` |
| GET | `/team/activity` | None | `team.manage` |
| GET | `/verifications` | None | `verification.manage` |
| PATCH | `/verifications/{id}` | `{ status: "verified" \| "rejected", rejectionReason? }` | `verification.manage` |
| GET | `/references` | None | `verification.manage` |
| POST | `/references` | Reference fields | `verification.manage` |
| PATCH | `/references/{id}` | `{ status?, notes? }` | `verification.manage` |
| GET | `/audit-logs` | None | `audit.view` |
| GET | `/notifications` | None | Authenticated |
| PATCH | `/notifications/{id}/read` | None | Authenticated |
| PATCH | `/notifications/read-all` | None | Authenticated |
| GET | `/reports/dashboard` | None | `reports.view` |
| GET | `/settings` | None | `settings.manage` |
| PUT | `/settings` | `BureauSettings` | `settings.manage` |
| GET | `/subscription` | None | `subscription.manage` |
| POST | `/subscription/change-plan` | `{ planId, billingCycle }` | `subscription.manage` |

## Public Marketing & Super Admin

| Method | Endpoint | Auth | Permission |
| --- | --- | --- | --- |
| POST | `/marketing/demo-leads` | Public | None |
| POST | `/marketing/contact` | Public | None |
| GET | `/super-admin/overview` | Sanctum | `platform.manage` |
| PATCH | `/super-admin/bureaus/{id}` | Sanctum | `platform.manage` |
| PATCH | `/super-admin/leads/{id}` | Sanctum | `platform.manage` |
| PUT | `/super-admin/settings` | Sanctum | `platform.manage` |
