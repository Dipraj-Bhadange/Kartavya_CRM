<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BureauResource;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\DemoRequest;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionPlan;
use App\Models\SystemSetting;
use App\Services\ReportService;
use App\Services\SaasService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SuperAdminController extends ApiController
{
    public function __construct(
        private readonly ReportService $reports,
        private readonly SaasService $saasService,
    ) {}

    public function dashboard(Request $request): JsonResponse
    {
        return $this->ok(
            $this->reports->superAdminDashboard($request->query('from'), $request->query('to')),
            'Super Admin dashboard retrieved.',
        );
    }

    public function bureaus(Request $request): JsonResponse
    {
        $query = Bureau::query()->with(['activeSubscription.plan'])->withCount(['clients', 'users']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('search')) {
            $term = '%'.$request->query('search').'%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('email', 'like', $term));
        }

        return $this->paginated(BureauResource::collection($query->latest()->paginate((int) $request->query('per_page', 15))), 'Bureaus retrieved.');
    }

    public function updateBureauStatus(Request $request, Bureau $bureau): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,suspended,inactive'],
        ]);

        $bureau->update([
            'status' => $validated['status'],
            'suspended_at' => $validated['status'] === 'suspended' ? now() : null,
        ]);

        return $this->ok(new BureauResource($bureau->fresh()), 'Bureau status updated.');
    }

    public function plans(): JsonResponse
    {
        return $this->ok(SubscriptionPlan::query()->withCount('subscriptions')->orderBy('sort_order')->get(), 'Subscription plans retrieved.');
    }

    public function storePlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', 'unique:subscription_plans,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'billing_interval' => ['required', 'in:monthly,quarterly,yearly'],
            'duration_days' => ['required', 'integer', 'between:1,3650'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10'],
            'max_clients' => ['required', 'integer', 'min:0'],
            'max_staff' => ['required', 'integer', 'min:0'],
            'storage_limit_mb' => ['required', 'integer', 'min:0'],
            'monthly_sms_limit' => ['required', 'integer', 'min:0'],
            'monthly_whatsapp_limit' => ['required', 'integer', 'min:0'],
            'monthly_email_limit' => ['required', 'integer', 'min:0'],
            'enabled_modules' => ['nullable', 'array'],
            'features' => ['nullable', 'array'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer'],
        ]);

        $plan = SubscriptionPlan::query()->create($validated + [
            'slug' => $validated['slug'] ?? Str::slug($validated['name']).'-'.Str::random(4),
            'currency' => $validated['currency'] ?? 'INR',
        ]);

        return $this->created($plan, 'Subscription plan created.');
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'duration_days' => ['sometimes', 'integer', 'between:1,3650'],
            'max_clients' => ['sometimes', 'integer', 'min:0'],
            'max_staff' => ['sometimes', 'integer', 'min:0'],
            'storage_limit_mb' => ['sometimes', 'integer', 'min:0'],
            'monthly_sms_limit' => ['sometimes', 'integer', 'min:0'],
            'monthly_whatsapp_limit' => ['sometimes', 'integer', 'min:0'],
            'monthly_email_limit' => ['sometimes', 'integer', 'min:0'],
            'enabled_modules' => ['nullable', 'array'],
            'features' => ['nullable', 'array'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer'],
        ]);

        $plan->update($validated);

        return $this->ok($plan->fresh(), 'Subscription plan updated.');
    }

    public function subscriptions(Request $request): JsonResponse
    {
        $query = BureauSubscription::query()->withoutGlobalScope('bureau')->with(['bureau:id,name,code,status', 'plan:id,name,slug,price']);
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->latest()->paginate(20), 'Bureau subscriptions retrieved.');
    }

    public function assignSubscription(Request $request, Bureau $bureau): JsonResponse
    {
        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', 'exists:subscription_plans,id'],
            'is_trial' => ['nullable', 'boolean'],
        ]);

        $plan = SubscriptionPlan::query()->findOrFail((int) $validated['subscription_plan_id']);
        $sub = $this->saasService->subscribeBureau($bureau, $plan, $request->user(), (bool) ($validated['is_trial'] ?? false));

        return $this->created($sub, 'Subscription assigned to bureau.');
    }

    public function payments(): JsonResponse
    {
        return $this->ok(SubscriptionPayment::query()->withoutGlobalScope('bureau')->with(['bureau:id,name,code', 'invoice:id,invoice_number'])->latest()->paginate(20), 'Subscription payments retrieved.');
    }

    public function recordPayment(Request $request, SubscriptionInvoice $invoice): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'gt:0'],
            'gateway' => ['nullable', 'string', 'max:40'],
            'gateway_transaction_id' => ['nullable', 'string', 'max:120'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:pending,succeeded,failed'],
        ]);

        $payment = $this->saasService->recordSubscriptionPayment($invoice, $validated, $request->user());

        return $this->created($payment, 'Subscription payment recorded.');
    }

    public function demoRequests(Request $request): JsonResponse
    {
        $query = DemoRequest::query()->with('assignee:id,name');
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->latest()->paginate(20), 'Demo requests retrieved.');
    }

    public function updateDemoRequest(Request $request, DemoRequest $demoRequest): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:new,contacted,scheduled,converted,closed'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'scheduled_at' => ['nullable', 'date'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $demoRequest->update($validated);

        return $this->ok($demoRequest->fresh(), 'Demo request updated.');
    }

    public function overview(): JsonResponse
    {
        $bureaus = Bureau::query()->with(['activeSubscription.plan'])->withCount(['clients', 'users'])->latest()->get();
        $plans = SubscriptionPlan::query()->orderBy('sort_order')->get();
        $payments = SubscriptionPayment::query()->withoutGlobalScope('bureau')
            ->with(['bureau:id,name', 'invoice:id,invoice_number', 'subscription.plan:id,name,billing_interval'])
            ->latest()
            ->limit(100)
            ->get();
        $leads = DemoRequest::query()->latest()->limit(100)->get();

        $settingsRows = SystemSetting::query()->pluck('value', 'key');
        $platformSettings = [
            'platform_name' => $settingsRows->get('platform_name', config('app.name')),
            'support_email' => $settingsRows->get('support_email', 'support@kartavyacrm.local'),
            'default_trial_days' => (int) $settingsRows->get('default_trial_days', config('kartavya.subscription.trial_days', 14)),
            'allow_new_registrations' => (bool) $settingsRows->get('allow_new_registrations', true),
            'maintenance_mode' => (bool) $settingsRows->get('maintenance_mode', false),
            'gst_rate_percent' => (float) $settingsRows->get('gst_rate_percent', config('kartavya.payments.default_tax_rate', 18.0)),
        ];

        $cityDistribution = $bureaus->groupBy(fn (Bureau $b) => $b->city ?: 'Unknown')
            ->map(fn ($group, $city) => ['city' => $city, 'count' => $group->count()])
            ->values();

        // Monthly SaaS revenue series from real DB records (last 6 months).
        $mrrSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = now()->subMonths($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $sum = (float) SubscriptionPayment::query()->withoutGlobalScope('bureau')
                ->where('status', 'succeeded')
                ->whereBetween('paid_at', [$monthStart, $monthEnd])
                ->sum('amount');
            $mrrSeries[] = [
                'month' => $monthStart->format('M'),
                'mrr' => round($sum, 2),
            ];
        }

        return $this->ok([
            'bureaus' => BureauResource::collection($bureaus),
            'plans' => $plans,
            'saas_payments' => $payments,
            'demo_leads' => $leads,
            'platform_settings' => $platformSettings,
            'mrr_series' => $mrrSeries,
            'city_distribution' => $cityDistribution,
        ], 'Super Admin overview retrieved.');
    }

    public function settings(): JsonResponse
    {
        $rows = SystemSetting::query()->pluck('value', 'key');

        return $this->ok([
            'platform_name' => $rows->get('platform_name', config('app.name')),
            'support_email' => $rows->get('support_email', 'support@kartavyacrm.local'),
            'default_trial_days' => (int) $rows->get('default_trial_days', config('kartavya.subscription.trial_days', 14)),
            'allow_new_registrations' => (bool) $rows->get('allow_new_registrations', true),
            'maintenance_mode' => (bool) $rows->get('maintenance_mode', false),
            'gst_rate_percent' => (float) $rows->get('gst_rate_percent', config('kartavya.payments.default_tax_rate', 18.0)),
        ], 'Platform settings retrieved.');
    }

    public function updateSettings(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'platform_name' => ['sometimes', 'string', 'max:150'],
            'support_email' => ['sometimes', 'email', 'max:190'],
            'default_trial_days' => ['sometimes', 'integer', 'between:0,90'],
            'allow_new_registrations' => ['sometimes', 'boolean'],
            'maintenance_mode' => ['sometimes', 'boolean'],
            'gst_rate_percent' => ['sometimes', 'numeric', 'between:0,50'],
        ]);

        foreach ($validated as $key => $value) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                ['group' => 'platform', 'value' => $value, 'type' => gettype($value), 'is_public' => in_array($key, ['platform_name', 'support_email'], true)],
            );
        }

        return $this->settings();
    }
}
