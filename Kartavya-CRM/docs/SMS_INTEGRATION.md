# SMS Integration

## Architecture
- Contract: `App\Services\Communication\Contracts\SmsProviderInterface`
- Drivers:
  - `MockSmsProvider` (`SMS_DRIVER=mock`) — sandbox mode, returns `accepted_sandbox`.
  - `Msg91SmsProvider` (`SMS_DRIVER=msg91`) — Flow API integration using `provider_template_id`.
  - `TwilioSmsProvider` (`SMS_DRIVER=twilio`) — Programmable SMS API.
- Queue Job: `App\Jobs\SendSmsMessageJob` (3 retries, exponential backoff).

## Environment Variables
```env
SMS_DRIVER=mock
SMS_WEBHOOK_SECRET=
MSG91_AUTH_KEY=
MSG91_SENDER_ID=
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=
TWILIO_FROM_NUMBER=
```

## Delivery Webhook
`POST /api/v1/webhooks/sms`
- Requires header `X-Sms-Signature` = HMAC-SHA256 of raw request body using `SMS_WEBHOOK_SECRET` (or Twilio auth token when using Twilio driver).
- Body: `{ "provider_message_id": "...", "status": "sent|delivered|failed|undelivered", "error_message": null }`
