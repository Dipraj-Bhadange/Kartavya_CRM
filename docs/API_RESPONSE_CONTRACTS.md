# API Response Contracts

All TypeScript interfaces live in `src/services/api/api-types.ts` and `src/types/`.

## Successful Single Resource

```json
{
  "data": {
    "id": "cli-001",
    "code": "KM-1041",
    "fullName": "Ananya Deshmukh"
  },
  "message": "Success"
}
```

## Paginated Collection (Laravel Resource Collection)

```json
{
  "data": [],
  "links": {
    "first": "https://api.example.com/api/v1/clients?page=1",
    "last": "https://api.example.com/api/v1/clients?page=10",
    "prev": null,
    "next": "https://api.example.com/api/v1/clients?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 10,
    "per_page": 15,
    "to": 15,
    "total": 150
  }
}
```

## Validation Error (HTTP 422)

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email field is required."
    ]
  }
}
```

`src/lib/form-errors.ts` (`applyLaravelValidationErrors`) maps `errors` keys directly onto React Hook Form `setError`.

## Handled HTTP Status Codes

Defined in `src/services/api/api-errors.ts`:

- `200` Success
- `201` Created
- `204` No Content (returns `undefined`)
- `401` `ApiUnauthenticatedError` (triggers optional unauthorized handler)
- `403` `ApiForbiddenError`
- `404` `ApiNotFoundError`
- `409` `ApiConflictError`
- `422` `ApiValidationError` (preserves `fieldErrors`)
- `429` `ApiRateLimitError`
- `500` `ApiError` with code `SERVER_ERROR`
