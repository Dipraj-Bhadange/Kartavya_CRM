<?php

namespace App\Notifications;

use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PaymentSucceededNotification extends Notification
{
    use Queueable;

    public function __construct(private readonly Payment $payment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_succeeded',
            'title' => 'Payment Confirmed',
            'message' => "Payment {$this->payment->payment_reference} ({$this->payment->currency} {$this->payment->amount}) confirmed.",
            'payment_id' => $this->payment->id,
            'invoice_id' => $this->payment->invoice_id,
        ];
    }
}
