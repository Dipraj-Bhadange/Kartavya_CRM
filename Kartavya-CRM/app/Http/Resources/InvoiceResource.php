<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'bureau_id' => $this->bureau_id,
            'client_id' => $this->client_id,
            'membership_id' => $this->membership_id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status,
            'currency' => $this->currency,
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'tax_rate' => (float) $this->tax_rate,
            'tax_amount' => (float) $this->tax_amount,
            'total_amount' => (float) $this->total_amount,
            'amount_paid' => (float) $this->amount_paid,
            'amount_refunded' => (float) $this->amount_refunded,
            'balance_due' => (float) $this->balance_due,
            'issue_date' => $this->issue_date?->format('Y-m-d'),
            'due_date' => $this->due_date?->format('Y-m-d'),
            'paid_at' => $this->paid_at?->toIso8601String(),
            'line_items' => $this->line_items ?? [],
            'notes' => $this->notes,
            'client' => $this->whenLoaded('client'),
            'payments' => $this->whenLoaded('payments'),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
