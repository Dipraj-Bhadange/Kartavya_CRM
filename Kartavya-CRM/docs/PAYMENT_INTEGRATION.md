# Payment Integration

## Architecture
- Contract: `App\Services\Payments\Contracts\PaymentGatewayInterface`
- Manager: `App\Services\Payments\PaymentGatewayManager`
- Drivers:
  - `SandboxPaymentGateway` (`PAYMENT_GATEWAY=sandbox`)
  - `RazorpayPaymentGateway` (`PAYMENT_GATEWAY=razorpay`)
  - `StripePaymentGateway` (`PAYMENT_GATEWAY=stripe`)

## Strict Security Guarantees
- **No card details** are ever accepted or stored by this backend.
- **No fake payment success**: online & sandbox payments ALWAYS begin with `status: "pending"`, even if the client sends `status: "succeeded"`.
- Payment transitions to `succeeded` or `failed` ONLY via cryptographically verified webhook events (`payment_gateway_logs` records `signature_verified`).
- Refunds validate `0 < amount <= (paid - refunded)` and automatically recalculate invoice balances and statuses (`paid` / `partially_paid` / `refunded`).

## Environment Variables
```env
PAYMENT_GATEWAY=sandbox
PAYMENT_SANDBOX_MODE=true
DEFAULT_TAX_RATE=18.0
SANDBOX_PAYMENT_WEBHOOK_SECRET=

RAZORPAY_KEY_ID=
RAZORPAY_KEY_SECRET=
RAZORPAY_WEBHOOK_SECRET=

STRIPE_SECRET_KEY=
STRIPE_WEBHOOK_SECRET=
```

## Webhooks
- `POST /api/v1/webhooks/payments/sandbox` (`X-Webhook-Signature` HMAC-SHA256)
- `POST /api/v1/webhooks/payments/razorpay` (`X-Razorpay-Signature` HMAC-SHA256)
- `POST /api/v1/webhooks/payments/stripe` (`Stripe-Signature` timestamped HMAC-SHA256)

Client invoices also support dependency-free PDF generation at `GET /api/v1/invoices/{invoice}/pdf`.
