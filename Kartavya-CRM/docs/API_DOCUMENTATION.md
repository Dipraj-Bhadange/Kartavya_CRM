# API Documentation — Kartavya Matrimony CRM V1

Base URL: `http://localhost:8000/api/v1`

## Response Envelopes

### Success
```json
{
  "data": {},
  "message": "Success"
}
```

### Paginated List (Laravel Pagination Format)
```json
{
  "data": [],
  "links": {
    "first": "...",
    "last": "...",
    "prev": null,
    "next": "..."
  },
  "meta": {
    "current_page": 1,
    "last_page": 3,
    "per_page": 15,
    "total": 42
  },
  "message": "Clients retrieved."
}
```

### Error
```json
{
  "message": "Validation failed",
  "errors": {
    "email": ["The email field is required."]
  },
  "code": "VALIDATION_ERROR"
}
```

Standard error codes include: `UNAUTHENTICATED` (401), `FORBIDDEN` (403), `SUBSCRIPTION_LIMIT_EXCEEDED` (403), `NOT_FOUND` (404), `CONFLICT` (409), `VALIDATION_ERROR` (422), `RATE_LIMITED` (429), `SERVER_ERROR` (500).

## Representative Request / Response Examples

### 1. Register Bureau & Owner
`POST /api/v1/auth/register`
```json
{
  "name": "Asha Kulkarni",
  "email": "asha@ashavivah.example",
  "phone": "+919876543210",
  "password": "StrongPassword1",
  "password_confirmation": "StrongPassword1",
  "bureau_name": "Asha Vivah Kendra",
  "city": "Pune",
  "state": "Maharashtra",
  "auth_mode": "token"
}
```
Response `201`:
```json
{
  "data": {
    "user": {
      "id": 14,
      "bureau_id": 3,
      "name": "Asha Kulkarni",
      "email": "asha@ashavivah.example",
      "roles": [{ "id": 2, "name": "bureau_owner", "display_name": "Matrimony Bureau Owner" }],
      "permissions": ["clients.view", "clients.create", "..."]
    },
    "token": "kcrm_...",
    "auth_mode": "token"
  },
  "message": "Registration successful."
}
```

### 2. Create Client (with Nested Sections)
`POST /api/v1/clients`
```json
{
  "full_name": "Aarav Deshmukh",
  "gender": "male",
  "date_of_birth": "1994-03-15",
  "height_cm": 178,
  "marital_status": "never_married",
  "religion": "Hindu",
  "caste": "Brahmin",
  "manglik_status": "non_manglik",
  "rashi": "Mesh",
  "mobile": "+919822334455",
  "state": "Maharashtra",
  "district": "Pune",
  "education": { "education_level": "master", "degree": "M.Tech", "college": "COEP" },
  "occupation": { "occupation": "Software Engineer", "company": "Infosys", "annual_income": 1800000 },
  "family": { "father_name": "Mr. Deshmukh", "mother_name": "Mrs. Deshmukh", "brothers_count": 1 },
  "partner_preference": { "min_age": 25, "max_age": 30, "preferred_religions": ["Hindu"] }
}
```

### 3. Run Automatic Matchmaking
`POST /api/v1/matches/automatic`
```json
{
  "client_id": 1,
  "min_score": 50,
  "limit": 10,
  "require_mandatory": true
}
```
Response `200` returns ranked matches containing `compatibility_percentage`, `matched_criteria[]`, `unmatched_criteria[]`, `explanation`, and loaded `candidate_client` details.

### 4. Send Message (Queued, Sandbox-Aware)
`POST /api/v1/messages`
```json
{
  "channel": "whatsapp",
  "client_id": 1,
  "message_template_id": 1,
  "template_variables": { "name": "Aarav", "bureau_name": "Shubh Vivah", "client_code": "SHUBH-2026-0001" }
}
```
Note: In sandbox mode, status becomes `accepted_sandbox` until a verified provider webhook confirms `delivered` or `read`.

### 5. Create Client Invoice & Record Payment
`POST /api/v1/invoices`
```json
{
  "client_id": 1,
  "discount_amount": 500,
  "tax_rate": 18,
  "line_items": [{ "description": "Gold 6 Months Plan", "quantity": 1, "unit_price": 6500 }]
}
```
`POST /api/v1/payments`
```json
{
  "client_id": 1,
  "invoice_id": 1,
  "gateway": "sandbox",
  "amount": 7080
}
```
Online/sandbox payments ALWAYS start as `pending` and transition to `succeeded`/`failed` strictly via signed webhook confirmation. Offline payments (`gateway: "offline"`) can record staff-verified cash/UPI/bank receipts.
