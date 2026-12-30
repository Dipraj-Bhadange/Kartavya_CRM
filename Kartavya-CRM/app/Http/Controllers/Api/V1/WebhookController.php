<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\ContactInquiry;
use App\Models\DemoRequest;
use App\Models\PaymentGatewayLog;
use App\Models\WebhookEvent;
use App\Services\BillingService;
use App\Services\Communication\CommunicationService;
use App\Services\Communication\Contracts\SmsProviderInterface;
use App\Services\Communication\Contracts\WhatsAppProviderInterface;
use App\Services\Payments\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WebhookController extends ApiController
{
    public function __construct(
        private readonly CommunicationService $communication,
        private readonly WhatsAppProviderInterface $whatsAppProvider,
        private readonly SmsProviderInterface $smsProvider,
        private readonly PaymentGatewayManager $gatewayManager,
        private readonly BillingService $billingService,
    ) {}

    public function submitDemoRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'bureau_name' => ['required', 'string', 'max:150'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:30'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'estimated_clients' => ['nullable', 'integer', 'min:1'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $demo = DemoRequest::query()->create($validated + ['status' => 'new']);

        return $this->created($demo, 'Demo request received. Our team will contact you shortly.');
    }

    public function submitContactInquiry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $inquiry = ContactInquiry::query()->create($validated + ['status' => 'new']);

        return $this->created([
            'id' => $inquiry->id,
            'received' => true,
        ], 'Thank you. Your inquiry has been received.');
    }

    public function verifyWhatsAppWebhook(Request $request): Response
    {
        $mode = (string) $request->query('hub_mode');
        $token = (string) $request->query('hub_verify_token');
        $challenge = (string) $request->query('hub_challenge');
        $expected = (string) config('services.whatsapp.verify_token');

        if ($mode === 'subscribe' && $expected !== '' && hash_equals($expected, $token)) {
            return response($challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handleWhatsAppWebhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Hub-Signature-256');

        if (! $this->whatsAppProvider->verifyWebhookSignature($rawBody, $signature)) {
            throw ApiException::forbidden('Invalid WhatsApp webhook signature.');
        }

        $entries = $request->input('entry', []);
        $processed = 0;

        foreach ($entries as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                foreach ($change['value']['statuses'] ?? [] as $statusObj) {
                    $providerMsgId = (string) ($statusObj['id'] ?? '');
                    $status = (string) ($statusObj['status'] ?? '');
                    $err = $statusObj['errors'][0]['title'] ?? null;

                    if ($providerMsgId !== '' && $status !== '') {
                        $eventKey = $providerMsgId.':'.$status;
                        if (WebhookEvent::query()->where('provider', 'whatsapp')->where('event_id', $eventKey)->exists()) {
                            continue;
                        }
                        $this->communication->applyDeliveryStatusUpdate('whatsapp', $providerMsgId, $status, $statusObj, $err);
                        WebhookEvent::query()->create([
                            'provider' => 'whatsapp',
                            'event_id' => $eventKey,
                            'event_type' => $status,
                            'payload_hash' => hash('sha256', json_encode($statusObj) ?: ''),
                            'processed_at' => now(),
                        ]);
                        $processed++;
                    }
                }
            }
        }

        return $this->ok(['processed' => $processed], 'WhatsApp webhook processed.');
    }

    public function handleSmsWebhook(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Sms-Signature');

        if (! $this->smsProvider->verifyWebhookSignature($rawBody, $signature)) {
            throw ApiException::forbidden('Invalid SMS webhook signature.');
        }

        $validated = $request->validate([
            'provider_message_id' => ['required', 'string'],
            'status' => ['required', 'in:sent,delivered,failed,undelivered'],
            'error_message' => ['nullable', 'string'],
        ]);

        $this->communication->applyDeliveryStatusUpdate(
            'sms',
            $validated['provider_message_id'],
            $validated['status'],
            $validated,
            $validated['error_message'] ?? null,
        );

        return $this->ok(['processed' => 1], 'SMS webhook processed.');
    }

    public function handlePaymentWebhook(Request $request, string $gateway): JsonResponse
    {
        $driver = $this->gatewayManager->driver($gateway);
        $rawBody = $request->getContent();

        $signature = match ($gateway) {
            'razorpay' => $request->header('X-Razorpay-Signature'),
            'stripe' => $request->header('Stripe-Signature'),
            default => $request->header('X-Webhook-Signature'),
        };

        if (! $driver->verifyWebhookSignature($rawBody, $signature)) {
            PaymentGatewayLog::query()->create([
                'gateway' => $gateway,
                'event' => 'webhook_signature_rejected',
                'signature_verified' => false,
                'payload' => $request->all(),
            ]);

            throw ApiException::forbidden('Invalid payment webhook signature.');
        }

        $validated = $request->validate([
            'event_id' => ['nullable', 'string', 'max:190'],
            'gateway_transaction_id' => ['required', 'string'],
            'status' => ['required', 'in:succeeded,captured,paid,failed'],
            'failure_reason' => ['nullable', 'string'],
        ]);

        $eventKey = $validated['event_id'] ?? ($validated['gateway_transaction_id'].':'.$validated['status']);
        $alreadyProcessed = WebhookEvent::query()
            ->where('provider', $gateway)
            ->where('event_id', $eventKey)
            ->exists();

        if ($alreadyProcessed) {
            return $this->ok(['updated' => false, 'duplicate' => true], 'Duplicate webhook event ignored.');
        }

        $payment = $this->billingService->confirmWebhookPayment(
            $gateway,
            $validated['gateway_transaction_id'],
            $validated['status'],
            $request->all(),
        );

        WebhookEvent::query()->create([
            'provider' => $gateway,
            'event_id' => $eventKey,
            'event_type' => $validated['status'],
            'payload_hash' => hash('sha256', $rawBody),
            'processed_at' => now(),
        ]);

        return $this->ok(['updated' => $payment !== null, 'duplicate' => false], 'Payment webhook processed.');
    }
}
