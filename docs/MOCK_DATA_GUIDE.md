# Mock Data Guide

All synthetic datasets reside under `src/mock-data/`:

- `seed.ts`: Initial fictional Indian matrimonial dataset (4 bureaus, 3 SaaS plans, 12 detailed client profiles with family/horoscope/preferences, 5 match proposals, tasks, follow-ups, conversations, success stories, client memberships, payments, invoices, SaaS payments, verification items, references, audit logs, notifications, demo leads, permissions matrix, blog articles, FAQs).
- `store.ts`: Browser `localStorage` persistence under key `kartavya_crm_mock_db_v1`, Laravel-compatible `paginateList()` helper, and `resetMockDb()`.
- `matching-helper.ts`: Frontend-only mock compatibility preview. Replace with Laravel matching engine in production.
- `register-routes.ts`: Registers all mock REST handlers on `mockAdapter`.

## Resetting Demo Data

Users can restore the seed dataset via:

- Top header **Reset Demo** button in the CRM shell
- **Settings -> Reset Demo Data**
- Clearing `kartavya_crm_mock_db_v1` in browser storage

## Notice on Fictional Data

Every person, phone number, email (`@example.test` / `@*.example`), bureau name, GST number, and financial figure is fabricated solely for interface demonstration.
