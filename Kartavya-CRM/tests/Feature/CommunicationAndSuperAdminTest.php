<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Message;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CommunicationAndSuperAdminTest extends TestCase
{
    use RefreshDatabase;

    private Bureau $bureau;

    private User $owner;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.whatsapp.app_secret', 'wa-test-secret');

        app(TenantContext::class)->bypass(function (): void {
            app(RbacService::class)->seedDefaults();
            $plan = SubscriptionPlan::query()->create([
                'name' => 'Growth', 'slug' => 'growth', 'billing_interval' => 'monthly',
                'duration_days' => 30, 'price' => 4999, 'currency' => 'INR',
                'max_clients' => 100, 'max_staff' => 10, 'storage_limit_mb' => 100,
                'monthly_sms_limit' => 500, 'monthly_whatsapp_limit' => 500, 'monthly_email_limit' => 500,
                'enabled_modules' => ['*'], 'is_active' => true,
            ]);
            $this->bureau = Bureau::factory()->create();
            BureauSubscription::query()->create([
                'bureau_id' => $this->bureau->id, 'subscription_plan_id' => $plan->id,
                'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
                'price_snapshot' => 4999, 'currency' => 'INR', 'limits_snapshot' => $plan->limitsSnapshot(),
            ]);
            $this->owner = User::query()->create([
                'bureau_id' => $this->bureau->id, 'name' => 'Owner', 'email' => 'owner@comm.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->owner->assignRole(RoleName::BureauOwner);

            $this->superAdmin = User::query()->create([
                'bureau_id' => null, 'name' => 'Super', 'email' => 'super@comm.test',
                'password' => Hash::make('Password@123'), 'is_active' => true, 'is_super_admin' => true,
            ]);
            $this->superAdmin->assignRole(RoleName::SuperAdmin);
        });
    }

    public function test_whatsapp_sandbox_stays_unconfirmed_until_signed_webhook_delivers(): void
    {
        $token = $this->owner->createToken('owner')->plainTextToken;

        $template = $this->withToken($token)->postJson('/api/v1/message-templates', [
            'name' => 'Welcome Alert',
            'channel' => 'whatsapp',
            'body' => 'Namaste {{name}}, welcome!',
            'variables' => ['name'],
            'approval_status' => 'approved',
        ])->assertCreated()->json('data');

        $sent = $this->withToken($token)->postJson('/api/v1/messages', [
            'channel' => 'whatsapp',
            'recipient' => '+919800001234',
            'message_template_id' => $template['id'],
            'template_variables' => ['name' => 'Rohan'],
        ])->assertCreated();

        // Sync queue runs MockWhatsAppProvider -> status is accepted_sandbox (NOT delivered!)
        $this->assertSame('accepted_sandbox', $sent->json('data.status'));
        $providerMsgId = $sent->json('data.provider_message_id');
        $this->assertNotEmpty($providerMsgId);

        $webhookBody = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'statuses' => [['id' => $providerMsgId, 'status' => 'delivered']],
                    ],
                ]],
            ]],
        ]);

        // Bad signature rejected
        $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid',
        ], $webhookBody)->assertForbidden();

        // Valid signature transitions message to delivered
        $validSig = 'sha256='.hash_hmac('sha256', $webhookBody, 'wa-test-secret');
        $this->call('POST', '/api/v1/webhooks/whatsapp', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $validSig,
        ], $webhookBody)->assertOk();

        $msg = Message::query()->withoutGlobalScope('bureau')->find($sent->json('data.id'));
        $this->assertSame('delivered', $msg->status);
        $this->assertNotNull($msg->delivered_at);
    }

    public function test_demo_request_and_super_admin_bureau_suspension(): void
    {
        $demo = $this->postJson('/api/v1/public/demo-requests', [
            'bureau_name' => 'Kalyani Matrimony',
            'contact_name' => 'Sunita Rao',
            'email' => 'sunita@kalyani.test',
            'phone' => '+919822998877',
            'city' => 'Nagpur',
        ])->assertCreated();

        $superToken = $this->superAdmin->createToken('super')->plainTextToken;
        $ownerToken = $this->owner->createToken('owner')->plainTextToken;

        $this->withToken($superToken)->getJson('/api/v1/super-admin/demo-requests')
            ->assertOk()
            ->assertJsonCount(1, 'data.data');

        $this->withToken($superToken)->patchJson("/api/v1/super-admin/bureaus/{$this->bureau->id}/status", [
            'status' => 'suspended',
        ])->assertOk();

        // Clear auth guard cache so next request checks suspended status
        $this->app['auth']->forgetGuards();
        $this->withToken($ownerToken)->getJson('/api/v1/clients')->assertForbidden();
    }
}
