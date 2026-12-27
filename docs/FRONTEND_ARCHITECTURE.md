# Frontend Architecture

This repository is strictly **frontend-only** (Next.js App Router, React 19, strict TypeScript, Tailwind CSS v4). It contains no PHP code, no database, and no Next.js API routes (`src/app/api/` does not exist).

## Layering

```
src/
  app/
    (marketing)/     Public website, pricing, blog, FAQ, contact, demo lead capture, legal
    (auth)/          Login, register, forgot/reset password, email/OTP verification, invite accept
    (dashboard)/     CRM workspace (Owner & Staff role-aware views)
    super-admin/     Platform operator console (bureaus, SaaS plans, leads, analytics)
  components/
    ui/              Restrained accessible primitives (Radix + Tailwind tokens)
    layout/          CrmShell, SuperAdminShell, MarketingShell, NavIcon
    shared/          Providers, PageHeader, StatusBadge, FileUploadZone, ConfirmDialog, States
    features/        Multi-step ClientForm and feature modules
  services/
    api/             api-config, api-types, api-errors, api-client, adapters (mock / laravel)
    auth/            authService
    clients/         clientsService (CRUD, notes, file upload/delete)
    matches/         matchesService (matches, shortlist, proposals)
    tasks/           tasksService, followUpsService, messagesService, successStoriesService
    payments/        paymentsService (client billing), membershipsService (client & SaaS)
    reports/         teamService, complianceService, notificationsService, settingsService,
                     reportsService, marketingService, superAdminService
  schemas/           Zod validation schemas matching backend field names
  types/             Strict TypeScript domain & response contracts
  mock-data/         Synthetic Indian matrimonial seed DB, localStorage persistence, mock routes
  store/             Zustand auth/tenant preview state
  config/            Site metadata, navigation definitions, domain constants
  lib/               Formatting (INR, dates), CSV export, Laravel 422 error mapper
  locales/           Copy dictionary prepared for future i18n
```

## Adapter Separation

UI components never import `mock-data` or call `fetch` directly (except static marketing blog/FAQ/plans). All operational CRUD goes through `src/services/*` -> `apiClient` -> active adapter:

- `NEXT_PUBLIC_USE_MOCK_API=true` (default): `MockApiAdapter` serves routes registered by `src/mock-data/register-routes.ts` with simulated network latency and `localStorage` persistence.
- `NEXT_PUBLIC_USE_MOCK_API=false`: `LaravelApiAdapter` sends live REST calls to `NEXT_PUBLIC_API_BASE_URL` with Sanctum cookie/CSRF or bearer token support.

## State Management

- Server state: TanStack Query (`@tanstack/react-query`)
- Client session/role preview state: Zustand (`src/store/auth-store.ts`)
- Forms & validation: React Hook Form + Zod (`@hookform/resolvers/zod`)
