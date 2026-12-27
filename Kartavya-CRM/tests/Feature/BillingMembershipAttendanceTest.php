<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\AuthService;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BillingMembershipAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->bypass(function (): void {
            app(RbacService::class)->seedDefaults();
            $plan = SubscriptionPlan::query()->create([
                'name' => 'Growth', 'slug' => 'growth', 'billing_interval' => 'monthly',
                'duration_days' => 30, 'price' => 4999, 'currency' => 'INR',
                'max_clients' => 100, 'max_staff' => 10, 'storage_limit_mb' => 100,
                'monthly_sms_limit' => 500, 'monthly_whatsapp_limit' => 500, 'monthly_email_limit' => 500,
                'enabled_modules' => ['*'], 'is_active' => true,
            ]);
            $bureau = Bureau::factory()->create(['code' => 'BILL']);
            app(AuthService::class)->seedBureauDefaults($bureau);
            BureauSubscription::query()->create([
                'bureau_id' => $bureau->id, 'subscription_plan_id' => $plan->id,
                'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
                'price_snapshot' => 4999, 'currency' => 'INR', 'limits_snapshot' => $plan->limitsSnapshot(),
            ]);
            $this->owner = User::query()->create([
                'bureau_id' => $bureau->id, 'name' => 'Owner', 'email' => 'owner@bill.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->owner->assignRole(RoleName::BureauOwner);

            $this->staff = User::query()->create([
                'bureau_id' => $bureau->id, 'name' => 'Staff', 'email' => 'staff@bill.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->staff->assignRole(RoleName::BureauStaff);

            $this->client = Client::factory()->create(['bureau_id' => $bureau->id]);
        });
    }

    public function test_membership_invoice_pdf_gateway_webhook_and_refund_flow(): void
    {
        $token = $this->owner->createToken('owner')->plainTextToken;

        $silver = $this->withToken($token)->postJson('/api/v1/membership-plans', [
            'name' => 'Silver', 'code' => 'SLV', 'duration_days' => 90, 'price' => 1000,
        ])->assertCreated()->json('data');

        $gold = $this->withToken($token)->postJson('/api/v1/membership-plans', [
            'name' => 'Gold', 'code' => 'GLD', 'duration_days' => 180, 'price' => 2000,
        ])->assertCreated()->json('data');

        $membership = $this->withToken($token)->postJson('/api/v1/memberships', [
            'client_id' => $this->client->id,
            'membership_plan_id' => $silver['id'],
            'generate_invoice' => true,
        ])->assertCreated();
        $membershipId = $membership->json('data.id');

        $this->withToken($token)->postJson("/api/v1/memberships/{$membershipId}/upgrade", [
            'membership_plan_id' => $gold['id'],
        ])->assertOk()->assertJsonPath('data.plan.code', 'GLD');

        $invoice = $this->withToken($token)->getJson('/api/v1/invoices')->assertOk()->json('data.0');
        $this->assertEquals(1180.0, (float) $invoice['total_amount']); // 1000 + 18% tax

        // Verify valid PDF output
        $pdfRes = $this->withToken($token)->get("/api/v1/invoices/{$invoice['id']}/pdf")->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // Sandbox gateway payment must stay pending (NEVER faked as succeeded!)
        $pay = $this->withToken($token)->postJson('/api/v1/payments', [
            'client_id' => $this->client->id,
            'invoice_id' => $invoice['id'],
            'gateway' => 'sandbox',
            'amount' => 1180,
            'status' => 'succeeded', // Must be ignored for online gateways!
        ])->assertCreated();

        $this->assertSame('pending', $pay->json('data.payment.status'));
        $txnId = $pay->json('data.payment.gateway_transaction_id');
        $paymentId = $pay->json('data.payment.id');

        // Unsigned/invalid webhook rejected
        $payload = json_encode(['gateway_transaction_id' => $txnId, 'status' => 'succeeded']);
        $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => 'bad-sig',
        ], $payload)->assertForbidden();

        // Signed webhook confirms payment and marks invoice paid
        $secret = (string) config('services.sandbox_payments.webhook_secret');
        $sig = hash_hmac('sha256', $payload, $secret);
        $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], $payload)->assertOk();

        $this->withToken($token)->getJson("/api/v1/invoices/{$invoice['id']}")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.balance_due', 0);

        // Refund cannot exceed paid amount
        $this->withToken($token)->postJson("/api/v1/payments/{$paymentId}/refund", [
            'amount' => 2000,
        ])->assertStatus(422);

        // Partial refund updates invoice back to partially_paid
        $this->withToken($token)->postJson("/api/v1/payments/{$paymentId}/refund", [
            'amount' => 500,
            'reason' => 'Goodwill discount',
        ])->assertCreated();

        $this->withToken($token)->getJson("/api/v1/invoices/{$invoice['id']}")
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_paid')
            ->assertJsonPath('data.balance_due', 500);
    }

    public function test_attendance_checkin_checkout_leave_and_authorization(): void
    {
        $staffToken = $this->staff->createToken('staff')->plainTextToken;
        $ownerToken = $this->owner->createToken('owner')->plainTextToken;

        $checkIn = $this->withToken($staffToken)->postJson('/api/v1/attendance/check-in')->assertCreated();
        $attendanceId = $checkIn->json('data.id');

        // Duplicate check-in prevented
        $this->withToken($staffToken)->postJson('/api/v1/attendance/check-in')->assertStatus(409);

        // Staff cannot modify attendance record directly
        $this->withToken($staffToken)->patchJson("/api/v1/attendance/{$attendanceId}", ['status' => 'present'])->assertForbidden();

        // Check-out succeeds
        $this->withToken($staffToken)->postJson('/api/v1/attendance/check-out')->assertOk();

        // Leave request & manager approval
        $leave = $this->withToken($staffToken)->postJson('/api/v1/attendance/leaves', [
            'leave_type' => 'casual',
            'start_date' => now()->addDays(5)->toDateString(),
            'end_date' => now()->addDays(6)->toDateString(),
            'reason' => 'Family function',
        ])->assertCreated();

        $this->app['auth']->forgetGuards();
        $this->withToken($ownerToken)->postJson('/api/v1/attendance/leaves/'.$leave->json('data.id').'/decide', [
            'status' => 'approved',
        ])->assertOk()->assertJsonPath('data.status', 'approved');

        $this->withToken($ownerToken)->getJson('/api/v1/attendance/summary')
            ->assertOk()
            ->assertJsonStructure(['data' => ['year', 'month', 'staff_summaries']]);
    }
}
