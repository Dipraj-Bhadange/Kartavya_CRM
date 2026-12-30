<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\BillingService;
use App\Services\InvoicePdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class BillingController extends ApiController
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly InvoicePdfService $pdfService,
    ) {}

    public function invoices(Request $request): JsonResponse
    {
        $query = Invoice::query()->with(['client:id,client_code,full_name,mobile', 'payments']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return $this->paginated(InvoiceResource::collection($query->latest()->paginate((int) $request->query('per_page', 15))), 'Invoices retrieved.');
    }

    public function storeInvoice(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'membership_id' => ['nullable', 'integer'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'between:0,100'],
            'currency' => ['nullable', 'string', 'max:10'],
            'issue_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'line_items' => ['required', 'array', 'min:1'],
            'line_items.*.description' => ['required', 'string', 'max:255'],
            'line_items.*.quantity' => ['nullable', 'integer', 'min:1'],
            'line_items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $invoice = $this->billingService->createInvoice($validated, $request->user());

        return $this->created(new InvoiceResource($invoice), 'Invoice created.');
    }

    public function showInvoice(Invoice $invoice): JsonResponse
    {
        $this->authorize('view', $invoice);

        return $this->ok(new InvoiceResource($invoice->load(['client:id,client_code,full_name,mobile,email,address', 'payments'])), 'Invoice retrieved.');
    }

    public function downloadInvoicePdf(Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $binary = $this->pdfService->generate($invoice);

        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$invoice->invoice_number.'.pdf"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function payments(Request $request): JsonResponse
    {
        $query = Payment::query()->with(['client:id,client_code,full_name', 'invoice:id,invoice_number,total_amount,balance_due']);

        foreach (['status', 'gateway', 'payment_type'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->query($field));
            }
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 15)), 'Payments retrieved.');
    }

    public function storePayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'invoice_id' => ['nullable', 'integer'],
            'membership_id' => ['nullable', 'integer'],
            'payment_method_id' => ['nullable', 'integer'],
            'gateway' => ['nullable', 'in:offline,sandbox,razorpay,stripe'],
            'method_label' => ['nullable', 'string', 'max:50'],
            'gateway_transaction_id' => ['nullable', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'status' => ['nullable', 'in:pending,succeeded,failed'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->billingService->recordPayment($validated, $request->user());

        return $this->created($result, 'Payment recorded.');
    }

    public function showPayment(Payment $payment): JsonResponse
    {
        $this->authorize('view', $payment);

        return $this->ok($payment->load(['client:id,client_code,full_name', 'invoice', 'refunds']), 'Payment retrieved.');
    }

    public function updatePayment(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('update', $payment);

        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
            'method_label' => ['nullable', 'string', 'max:50'],
            'failure_reason' => ['nullable', 'string', 'max:500'],
            'amount' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $isEditableState = in_array((string) $payment->status, ['pending', 'failed'], true);
        if (array_key_exists('amount', $validated) && $validated['amount'] !== null && ! $isEditableState) {
            return $this->fail(
                'Cannot modify the amount of a settled or refunded payment. Issue a refund instead.',
                422,
                ['amount' => ['Settled payment amounts are immutable.']],
                'PAYMENT_IMMUTABLE'
            );
        }

        $updates = array_filter([
            'notes' => array_key_exists('notes', $validated) ? $validated['notes'] : $payment->notes,
            'method_label' => $validated['method_label'] ?? $payment->method_label,
            'failure_reason' => array_key_exists('failure_reason', $validated) ? $validated['failure_reason'] : $payment->failure_reason,
            'amount' => ($isEditableState && isset($validated['amount'])) ? $validated['amount'] : $payment->amount,
        ], fn ($value, $key) => array_key_exists($key, $validated), ARRAY_FILTER_USE_BOTH);

        if ($updates !== []) {
            $payment->update($updates);
        }

        return $this->ok($payment->fresh(['client:id,client_code,full_name', 'invoice']), 'Payment updated.');
    }

    public function destroyPayment(Payment $payment): JsonResponse
    {
        $this->authorize('delete', $payment);

        if (! in_array((string) $payment->status, ['pending', 'failed'], true)) {
            return $this->fail(
                'Only pending or failed payments can be deleted. Issue a refund for completed payments.',
                422,
                ['status' => ['Completed or refunded payments cannot be deleted.']],
                'PAYMENT_IMMUTABLE'
            );
        }

        $payment->delete();

        return $this->ok(null, 'Payment deleted.');
    }

    public function refundPayment(Request $request, Payment $payment): JsonResponse
    {
        $this->authorize('refund', $payment);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $refund = $this->billingService->refundPayment($payment, (float) $validated['amount'], $validated['reason'] ?? null, $request->user());

        return $this->created($refund, 'Refund processed.');
    }

    public function paymentMethods(): JsonResponse
    {
        return $this->ok(PaymentMethod::query()->orderBy('name')->get(), 'Payment methods retrieved.');
    }
}
