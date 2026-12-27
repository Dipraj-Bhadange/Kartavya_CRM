<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Services\SaasService;
use App\Services\SubscriptionLimitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubscriptionController extends ApiController
{
    public function __construct(
        private readonly SubscriptionLimitService $limits,
        private readonly SaasService $saasService,
    ) {}

    public function current(Request $request): JsonResponse
    {
        $bureauId = (int) $request->user()->bureau_id;
        $subscription = $this->limits->activeSubscription($bureauId);

        return $this->ok([
            'subscription' => $subscription,
            'usage' => $this->limits->usageFor($bureauId),
        ], 'Current subscription retrieved.');
    }

    public function plans(): JsonResponse
    {
        return $this->ok(SubscriptionPlan::query()->where('is_active', true)->orderBy('sort_order')->orderBy('price')->get(), 'Available subscription plans retrieved.');
    }

    public function upgrade(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
        ]);

        $bureau = Bureau::query()->findOrFail($request->user()->bureau_id);
        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail((int) $validated['subscription_plan_id']);

        $subscription = $this->saasService->subscribeBureau($bureau, $plan, $request->user(), false);

        return $this->ok($subscription, 'Subscription updated. Complete invoice payment to finalize billing.');
    }

    public function renew(Request $request): JsonResponse
    {
        $bureau = Bureau::query()->findOrFail($request->user()->bureau_id);
        $current = $this->limits->activeSubscription($bureau->id);
        $plan = $current?->plan ?? SubscriptionPlan::query()->where('is_active', true)->orderBy('price')->first();

        if (! $plan) {
            throw ApiException::unprocessable('No active subscription plan available to renew.');
        }

        $subscription = $this->saasService->subscribeBureau($bureau, $plan, $request->user(), false);

        return $this->ok($subscription, 'Subscription renewal invoice generated.');
    }

    public function invoices(): JsonResponse
    {
        return $this->ok(SubscriptionInvoice::query()->with('payments')->latest()->paginate(15), 'Subscription invoices retrieved.');
    }

    public function payments(): JsonResponse
    {
        return $this->ok(SubscriptionPayment::query()->latest()->paginate(15), 'Subscription payments retrieved.');
    }
}
