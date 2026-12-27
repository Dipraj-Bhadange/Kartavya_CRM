<?php

namespace App\Services\Payments;

use App\Exceptions\ApiException;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Drivers\RazorpayPaymentGateway;
use App\Services\Payments\Drivers\SandboxPaymentGateway;
use App\Services\Payments\Drivers\StripePaymentGateway;

class PaymentGatewayManager
{
    public function driver(?string $gateway = null): PaymentGatewayInterface
    {
        $resolved = strtolower((string) ($gateway ?: config('kartavya.payments.default_gateway', 'sandbox')));

        return match ($resolved) {
            'sandbox', 'offline' => new SandboxPaymentGateway,
            'razorpay' => new RazorpayPaymentGateway,
            'stripe' => new StripePaymentGateway,
            default => throw ApiException::unprocessable("Unsupported payment gateway '{$resolved}'."),
        };
    }
}
