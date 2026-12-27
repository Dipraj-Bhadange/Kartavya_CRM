<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\MembershipTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public function __construct(
        private readonly BillingService $billingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function assign(array $data, User $actor): Membership
    {
        $bureauId = (int) $actor->bureau_id;
        $client = Client::query()->where('bureau_id', $bureauId)->find((int) $data['client_id']);
        $plan = MembershipPlan::query()->where('bureau_id', $bureauId)->find((int) $data['membership_plan_id']);

        if (! $client || ! $plan) {
            throw ApiException::unprocessable('Client or membership plan does not belong to this bureau.');
        }

        return DB::transaction(function () use ($data, $actor, $bureauId, $client, $plan): Membership {
            $startDate = isset($data['start_date']) ? Carbon::parse($data['start_date']) : today();
            $expiryDate = $startDate->copy()->addDays((int) $plan->duration_days);

            $membership = Membership::query()->create([
                'bureau_id' => $bureauId,
                'client_id' => $client->id,
                'membership_plan_id' => $plan->id,
                'start_date' => $startDate->toDateString(),
                'expiry_date' => $expiryDate->toDateString(),
                'status' => MembershipStatus::Active->value,
                'price_paid' => $data['price_paid'] ?? $plan->price,
                'currency' => $plan->currency,
                'auto_renew' => (bool) ($data['auto_renew'] ?? false),
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            MembershipTransaction::query()->create([
                'bureau_id' => $bureauId,
                'membership_id' => $membership->id,
                'client_id' => $client->id,
                'from_plan_id' => null,
                'to_plan_id' => $plan->id,
                'action' => 'purchased',
                'amount' => $membership->price_paid,
                'currency' => $plan->currency,
                'previous_expiry_date' => null,
                'new_expiry_date' => $expiryDate->toDateString(),
                'performed_by' => $actor->id,
                'notes' => $data['notes'] ?? 'Initial membership assignment.',
            ]);

            if (! empty($data['generate_invoice'])) {
                $this->billingService->createInvoice([
                    'client_id' => $client->id,
                    'membership_id' => $membership->id,
                    'line_items' => [[
                        'description' => "Membership Plan: {$plan->name} ({$plan->duration_days} days)",
                        'quantity' => 1,
                        'unit_price' => (float) $membership->price_paid,
                    ]],
                    'discount_amount' => (float) ($data['discount_amount'] ?? 0),
                ], $actor);
            }

            $this->auditLogger->log('membership.assigned', $membership, null, ['plan_id' => $plan->id, 'expiry' => $expiryDate->toDateString()], $bureauId, $actor->id);

            return $membership->load(['client:id,client_code,full_name', 'plan', 'transactions']);
        });
    }

    public function renew(Membership $membership, User $actor, ?int $planId = null, ?string $notes = null): Membership
    {
        $plan = $planId
            ? MembershipPlan::query()->where('bureau_id', $membership->bureau_id)->find($planId)
            : $membership->plan;

        if (! $plan) {
            throw ApiException::unprocessable('Valid membership plan not found.');
        }

        return DB::transaction(function () use ($membership, $plan, $actor, $notes): Membership {
            $oldExpiry = $membership->expiry_date;
            $base = ($oldExpiry && $oldExpiry->isFuture()) ? $oldExpiry->copy() : today();
            $newExpiry = $base->addDays((int) $plan->duration_days);

            $membership->update([
                'membership_plan_id' => $plan->id,
                'expiry_date' => $newExpiry->toDateString(),
                'status' => MembershipStatus::Active->value,
                'expiry_reminded_at' => null,
            ]);

            MembershipTransaction::query()->create([
                'bureau_id' => $membership->bureau_id,
                'membership_id' => $membership->id,
                'client_id' => $membership->client_id,
                'from_plan_id' => $membership->membership_plan_id,
                'to_plan_id' => $plan->id,
                'action' => 'renewed',
                'amount' => $plan->price,
                'currency' => $plan->currency,
                'previous_expiry_date' => $oldExpiry?->toDateString(),
                'new_expiry_date' => $newExpiry->toDateString(),
                'performed_by' => $actor->id,
                'notes' => $notes ?: 'Membership renewed.',
            ]);

            return $membership->fresh(['client:id,client_code,full_name', 'plan', 'transactions']);
        });
    }

    public function changePlan(Membership $membership, int $newPlanId, string $action, User $actor, ?string $notes = null): Membership
    {
        $newPlan = MembershipPlan::query()->where('bureau_id', $membership->bureau_id)->find($newPlanId);
        if (! $newPlan) {
            throw ApiException::unprocessable('Target membership plan does not belong to this bureau.');
        }

        $oldPlan = $membership->plan;
        if ($oldPlan && $oldPlan->id === $newPlan->id) {
            throw ApiException::unprocessable('Client is already subscribed to this plan.');
        }

        return DB::transaction(function () use ($membership, $oldPlan, $newPlan, $action, $actor, $notes): Membership {
            $oldExpiry = $membership->expiry_date;
            $newExpiry = today()->addDays((int) $newPlan->duration_days);
            $diff = max(0.0, round((float) $newPlan->price - (float) ($oldPlan?->price ?? 0), 2));

            $membership->update([
                'membership_plan_id' => $newPlan->id,
                'expiry_date' => $newExpiry->toDateString(),
                'status' => MembershipStatus::Active->value,
                'price_paid' => $newPlan->price,
            ]);

            MembershipTransaction::query()->create([
                'bureau_id' => $membership->bureau_id,
                'membership_id' => $membership->id,
                'client_id' => $membership->client_id,
                'from_plan_id' => $oldPlan?->id,
                'to_plan_id' => $newPlan->id,
                'action' => $action,
                'amount' => $action === 'upgraded' ? $diff : 0,
                'currency' => $newPlan->currency,
                'previous_expiry_date' => $oldExpiry?->toDateString(),
                'new_expiry_date' => $newExpiry->toDateString(),
                'performed_by' => $actor->id,
                'notes' => $notes ?: "Membership {$action} from {$oldPlan?->name} to {$newPlan->name}.",
            ]);

            return $membership->fresh(['client:id,client_code,full_name', 'plan', 'transactions']);
        });
    }
}
