<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Services\MembershipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MembershipController extends ApiController
{
    public function __construct(private readonly MembershipService $membershipService) {}

    public function plans(Request $request): JsonResponse
    {
        $query = MembershipPlan::query();
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        return $this->ok($query->orderBy('sort_order')->orderBy('price')->get(), 'Membership plans retrieved.');
    }

    public function storePlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['required', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_days' => ['required', 'integer', 'between:1,3650'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'max_proposals' => ['nullable', 'integer', 'min:0'],
            'max_contact_views' => ['nullable', 'integer', 'min:0'],
            'max_meetings' => ['nullable', 'integer', 'min:0'],
            'benefits' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $plan = MembershipPlan::query()->create($validated + [
            'bureau_id' => $request->user()->bureau_id,
            'currency' => $validated['currency'] ?? $request->attributes->get('bureau')?->currency ?? 'INR',
        ]);

        return $this->created($plan, 'Membership plan created.');
    }

    public function updatePlan(Request $request, MembershipPlan $membershipPlan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duration_days' => ['sometimes', 'integer', 'between:1,3650'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'max_proposals' => ['nullable', 'integer', 'min:0'],
            'max_contact_views' => ['nullable', 'integer', 'min:0'],
            'max_meetings' => ['nullable', 'integer', 'min:0'],
            'benefits' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer'],
        ]);

        $membershipPlan->update($validated);

        return $this->ok($membershipPlan->fresh(), 'Membership plan updated.');
    }

    public function index(Request $request): JsonResponse
    {
        $query = Membership::query()->with(['client:id,client_code,full_name,mobile', 'plan:id,name,code,duration_days,price']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }
        if ($request->boolean('expiring_soon')) {
            $query->where('status', 'active')
                ->whereBetween('expiry_date', [today()->toDateString(), today()->addDays(15)->toDateString()]);
        }

        return $this->ok($query->latest('expiry_date')->paginate((int) $request->query('per_page', 15)), 'Memberships retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'membership_plan_id' => ['required', 'integer'],
            'start_date' => ['nullable', 'date'],
            'price_paid' => ['nullable', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'auto_renew' => ['nullable', 'boolean'],
            'generate_invoice' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $membership = $this->membershipService->assign($validated, $request->user());

        return $this->created($membership, 'Client membership assigned.');
    }

    public function show(Membership $membership): JsonResponse
    {
        $this->authorize('view', $membership);

        return $this->ok($membership->load(['client:id,client_code,full_name', 'plan', 'transactions.fromPlan:id,name', 'transactions.toPlan:id,name', 'invoices', 'payments']), 'Membership retrieved.');
    }

    public function renew(Request $request, Membership $membership): JsonResponse
    {
        $this->authorize('manage', $membership);

        $validated = $request->validate([
            'membership_plan_id' => ['nullable', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->membershipService->renew($membership, $request->user(), $validated['membership_plan_id'] ?? null, $validated['notes'] ?? null);

        return $this->ok($updated, 'Membership renewed.');
    }

    public function upgrade(Request $request, Membership $membership): JsonResponse
    {
        $this->authorize('manage', $membership);

        $validated = $request->validate([
            'membership_plan_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->membershipService->changePlan($membership, (int) $validated['membership_plan_id'], 'upgraded', $request->user(), $validated['notes'] ?? null);

        return $this->ok($updated, 'Membership upgraded.');
    }

    public function downgrade(Request $request, Membership $membership): JsonResponse
    {
        $this->authorize('manage', $membership);

        $validated = $request->validate([
            'membership_plan_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->membershipService->changePlan($membership, (int) $validated['membership_plan_id'], 'downgraded', $request->user(), $validated['notes'] ?? null);

        return $this->ok($updated, 'Membership downgraded.');
    }
}
