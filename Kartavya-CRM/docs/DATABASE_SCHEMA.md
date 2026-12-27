# Database Schema — Kartavya Matrimony CRM (SaaS)

The backend uses a normalized, multi-tenant relational schema compatible with **PostgreSQL**, **MySQL**, and **SQLite** (local development default).

All bureau-owned tables include a `bureau_id` foreign key referencing `bureaus.id` (`cascadeOnDelete`), proper composite indexes, unique constraints, timestamps, and soft deletes on archival entities.

## High-Level Entity Relationship Diagram

```mermaid
erDiagram
    bureaus ||--o{ bureau_settings : configures
    bureaus ||--o{ users : employs
    bureaus ||--o{ clients : owns
    bureaus ||--o{ bureau_subscriptions : subscribes
    subscription_plans ||--o{ bureau_subscriptions : defines
    bureau_subscriptions ||--o{ subscription_invoices : bills
    subscription_invoices ||--o{ subscription_payments : settles

    users ||--o{ model_has_roles : has
    roles ||--o{ model_has_roles : assigned
    roles ||--o{ role_has_permissions : grants
    permissions ||--o{ role_has_permissions : granted

    clients ||--o{ client_photos : stores
    clients ||--o{ client_documents : stores
    clients ||--o{ client_educations : has
    clients ||--o{ client_occupations : has
    clients ||--|| client_families : has
    clients ||--o{ client_references : has
    clients ||--|| client_partner_preferences : defines
    clients ||--o{ client_notes : has
    clients ||--o{ client_status_histories : tracks

    clients ||--o{ matches : primary_or_candidate
    matches ||--o{ match_proposals : generates
    match_proposals ||--o{ match_responses : receives
    matches ||--o{ match_meetings : schedules
    matches ||--o{ match_history : logs
    clients ||--o{ shortlisted_profiles : shortlists

    clients ||--o{ memberships : purchases
    membership_plans ||--o{ memberships : defines
    memberships ||--o{ membership_transactions : audits
    clients ||--o{ invoices : billed
    invoices ||--o{ payments : collects
    payments ||--o{ payment_gateway_logs : records

    clients ||--o{ tasks : relates
    tasks ||--o{ task_comments : has
    clients ||--o{ follow_ups : tracks
    users ||--o{ attendance : logs
    users ||--o{ leaves : requests
    clients ||--o{ conversations : has
    conversations ||--o{ messages : contains
    messages ||--o{ communication_logs : audits
```

## Migration Files & Tables

| Migration | Tables Created |
|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` |
| `2026_01_01_000001_create_core_tenancy_and_rbac_tables.php` | `bureaus`, `bureau_settings`, extends `users`, `otp_verifications`, `roles`, `permissions`, `role_has_permissions`, `model_has_roles`, `model_has_permissions` |
| `2026_01_01_000002_create_saas_tables.php` | `subscription_plans`, `bureau_subscriptions`, `subscription_invoices`, `subscription_payments`, `demo_requests` |
| `2026_01_01_000003_create_client_tables.php` | `clients`, `client_photos`, `client_documents`, `client_educations`, `client_occupations`, `client_families`, `client_references`, `client_partner_preferences`, `client_notes`, `client_status_histories` |
| `2026_01_01_000004_create_matching_tables.php` | `match_criteria`, `matches`, `match_proposals`, `match_responses`, `match_meetings`, `match_history`, `shortlisted_profiles` |
| `2026_01_01_000005_create_crm_and_attendance_tables.php` | `tasks`, `task_comments`, `follow_ups`, `activities`, `attendance`, `leaves`, `staff_assignments` |
| `2026_01_01_000006_create_communication_tables.php` | `message_templates`, `conversations`, `messages`, `communication_logs`, `notification_logs` |
| `2026_01_01_000007_create_membership_and_billing_tables.php` | `membership_plans`, `memberships`, `membership_transactions`, `payment_methods`, `invoices`, `payments`, `payment_gateway_logs` |
| `2026_01_01_000008_create_platform_tables.php` | `notifications`, `audit_logs`, `support_tickets`, `system_settings` |
| `2026_12_27_090325_create_personal_access_tokens_table.php` | `personal_access_tokens` |

## Billing Separation

- **Client-side Bureau Billing** (memberships purchased by matrimony clients): `membership_plans`, `memberships`, `membership_transactions`, `payment_methods`, `invoices`, `payments`, `payment_gateway_logs`.
- **SaaS Platform Billing** (subscriptions purchased by bureaus from the platform): `subscription_plans`, `bureau_subscriptions`, `subscription_invoices`, `subscription_payments`, `demo_requests`.

## Supporting Tables

- `otp_verifications`: hashed OTP codes (`code_hash` hidden from serialization), channel, purpose, attempt tracking, expiry timestamp, verification timestamp.
- `leaves`: staff leave applications, approval workflow, automatic synchronization into `attendance` rows on approval.
