# Roles & Permissions Matrix

RBAC uses normalized tables (`roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions`) managed by `App\Services\RbacService` and enforced via Laravel Policies, `Gate::before`, and `permission:` middleware.

## 7 Standard Roles

| Role Slug | Display Name | Scope |
|---|---|---|
| `super_admin` | SaaS Super Admin | Platform-wide (`bureau_id = null`) |
| `bureau_owner` | Matrimony Bureau Owner | Full bureau access + SaaS subscription management |
| `bureau_admin` | Bureau Admin | Full bureau operations + team/settings (no SaaS plan cancel/upgrade) |
| `matchmaking_manager` | Matchmaking Manager | Full matching engine, criteria, proposals, meetings, client view/update |
| `accounts_manager` | Accounts Manager | Memberships, invoices, payments, refunds, financial reports |
| `receptionist` | Receptionist | Client intake/update, docs, tasks, follow-ups, messages, payment capture |
| `bureau_staff` | Bureau Staff | Clients, matches, proposals, tasks, follow-ups, self check-in/out |

Custom bureau-scoped roles can be created via `POST /api/v1/roles` by authorized bureau managers (platform-only permissions like `platform.manage` can never be granted by bureau users).

## Permission Modules

- **Clients**: `clients.view`, `clients.create`, `clients.update`, `clients.delete`, `clients.export`, `clients.assign`, `clients.documents.manage`, `clients.notes.confidential`
- **Matching**: `matches.view`, `matches.run`, `matches.manage`, `matches.criteria.manage`, `proposals.manage`, `meetings.manage`
- **CRM**: `tasks.view`, `tasks.manage`, `followups.view`, `followups.manage`
- **Attendance**: `attendance.checkin`, `attendance.view`, `attendance.manage`
- **Communication**: `messages.view`, `messages.send`, `templates.manage`
- **Membership**: `memberships.view`, `memberships.manage`, `membership_plans.manage`
- **Billing**: `invoices.view`, `invoices.manage`, `payments.view`, `payments.create`, `payments.refund`
- **Administration**: `team.view`, `team.manage`, `roles.view`, `roles.manage`, `settings.view`, `settings.manage`, `reports.view`, `subscription.view`, `subscription.manage`, `audit_logs.view`, `support.manage`
- **Platform**: `platform.manage` (Super Admin only)

See `App\Services\RbacService::defaultRolePermissions()` for the authoritative runtime mapping.
