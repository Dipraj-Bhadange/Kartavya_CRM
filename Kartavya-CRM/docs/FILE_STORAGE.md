# Secure File Storage

## Design Rules
- All client photos, biodata PDFs, identity documents, certificates, and bureau logos are stored on the **private disk** (`SECURE_FILES_DISK=local` -> `storage/app/private`, or `s3` in production).
- Never exposed through unrestricted public URLs.
- Filenames are randomized UUIDs preserving only validated lowercase extensions.
- Storage path partitioning: `bureaus/{bureau_id}/{category}/{YYYY}/{MM}/{uuid}.{ext}`.

## Validation (`App\Services\FileStorageService`)
- Extension allowlist (`jpg, jpeg, png, webp` for images; `pdf, jpg, jpeg, png, webp` for documents).
- True content inspection using `finfo(FILEINFO_MIME_TYPE)` (rejects spoofed files like PHP scripts renamed `.jpg`).
- Size limits enforced per category (images 5 MB, bureau logo 2 MB, documents 10 MB).
- Subscription storage quota (`storage_limit_mb`) checked on the backend prior to persisting uploads.

## Signed Access URLs
API responses emit short-lived temporary signed URLs (`SIGNED_URL_TTL_MINUTES=15`) pointing to:
- `GET /api/v1/files/photos/{photo}`
- `GET /api/v1/files/documents/{document}`
- `GET /api/v1/files/bureaus/{bureau}/logo`

Unsigned, tampered, or expired links return **403**. Responses include `X-Content-Type-Options: nosniff` and `Cache-Control: private, no-store`.
