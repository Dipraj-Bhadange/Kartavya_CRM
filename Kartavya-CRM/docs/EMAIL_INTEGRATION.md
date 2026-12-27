# Email Integration

## Architecture
Emails are dispatched asynchronously via `App\Jobs\SendEmailMessageJob` and `App\Mail\GenericCrmMail` (plus Laravel Notifications such as `OtpVerificationNotification` and built-in `VerifyEmail` / `ResetPassword`).

When `MAIL_MAILER=log` or `COMMUNICATION_SANDBOX=true`, dispatched messages are recorded with status `accepted_sandbox` and `is_sandbox=true` in `messages` and `communication_logs`.

## Environment Variables
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_SCHEME=tls
MAIL_FROM_ADDRESS="noreply@yourdomain.com"
MAIL_FROM_NAME="Kartavya Matrimony CRM"
```

Supports Laravel's native drivers (`smtp`, `ses`, `postmark`, `resend`, `failover`).
