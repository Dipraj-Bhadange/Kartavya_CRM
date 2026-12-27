# WhatsApp Business Cloud API Integration

## Architecture
- Contract: `App\Services\Communication\Contracts\WhatsAppProviderInterface`
- Drivers:
  - `MockWhatsAppProvider` (`WHATSAPP_DRIVER=mock`) — default sandbox driver; returns `accepted_sandbox` (NEVER falsely reports handset delivery).
  - `MetaWhatsAppCloudProvider` (`WHATSAPP_DRIVER=meta`) — sends text & approved template messages via Meta Graph API (`v21.0`).
- Queue Job: `App\Jobs\SendWhatsAppMessageJob` (3 retries, backoff `[15, 60, 180]`).

## Environment Variables
```env
COMMUNICATION_SANDBOX=true
WHATSAPP_DRIVER=mock
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_APP_SECRET=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_API_VERSION=v21.0
```

## Webhooks
- **Verification**: `GET /api/v1/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=...&hub.challenge=...`
- **Status Updates**: `POST /api/v1/webhooks/whatsapp`
  - Verified with HMAC-SHA256 header `X-Hub-Signature-256` against `WHATSAPP_APP_SECRET` using `hash_equals()`.
  - Updates `messages.status` to `sent` / `delivered` / `read` / `failed` and writes `communication_logs`.

Never commit `WHATSAPP_ACCESS_TOKEN` or `WHATSAPP_APP_SECRET`.
