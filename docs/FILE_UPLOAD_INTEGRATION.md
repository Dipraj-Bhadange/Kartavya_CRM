# File Upload Integration

Reusable upload UI lives at `src/components/shared/file-upload-zone.tsx` and calls `clientsService.uploadFile()` using `FormData`.

## Categories

- `profile_photo` (JPG, PNG, WebP up to 5 MB)
- `additional_photo` (JPG, PNG, WebP up to 5 MB)
- `biodata_pdf` (PDF, JPG, PNG up to 10 MB)
- `identity_doc` (PDF, JPG, PNG up to 10 MB)
- `education_cert` (PDF, JPG, PNG up to 10 MB)
- `bureau_logo` (JPG, PNG, WebP up to 5 MB)

## Request Format

`POST /api/v1/uploads` (`multipart/form-data`):

- `file`: binary file payload
- `category`: one of the category strings above
- `clientId`: optional client identifier

`LaravelApiAdapter` intentionally omits the manual `Content-Type` header for `FormData` so the browser attaches the correct multipart boundary.

## Expected Laravel Storage Response

```json
{
  "data": {
    "id": "fil-101",
    "name": "ananya-biodata-2026.pdf",
    "category": "biodata_pdf",
    "mimeType": "application/pdf",
    "sizeBytes": 428000,
    "url": "https://cdn.example.com/private/signed-url",
    "uploadedAt": "2026-12-27T10:00:00Z"
  },
  "message": "File uploaded."
}
```

Use private disks and short-lived signed URLs in production for Aadhaar/PAN and biodata documents.
