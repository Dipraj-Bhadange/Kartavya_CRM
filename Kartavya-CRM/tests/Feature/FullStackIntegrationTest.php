<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullStackIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private Bureau $bureau;

    private User $owner;

    private User $superAdmin;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        app(TenantContext::class)->bypass(function (): void {
            app(RbacService::class)->seedDefaults();
            $plan = SubscriptionPlan::query()->create([
                'name' => 'Growth', 'slug' => 'growth-int', 'billing_interval' => 'monthly',
                'duration_days' => 30, 'price' => 4999, 'currency' => 'INR',
                'max_clients' => 100, 'max_staff' => 10, 'storage_limit_mb' => 100,
                'monthly_sms_limit' => 500, 'monthly_whatsapp_limit' => 500, 'monthly_email_limit' => 500,
                'enabled_modules' => ['*'], 'is_active' => true,
            ]);
            $this->bureau = Bureau::factory()->create(['code' => 'INTG']);
            BureauSubscription::query()->create([
                'bureau_id' => $this->bureau->id, 'subscription_plan_id' => $plan->id,
                'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
                'price_snapshot' => 4999, 'currency' => 'INR', 'limits_snapshot' => $plan->limitsSnapshot(),
            ]);
            $this->owner = User::query()->create([
                'bureau_id' => $this->bureau->id, 'name' => 'Owner Intg', 'email' => 'owner@intg.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->owner->assignRole(RoleName::BureauOwner);

            $this->superAdmin = User::query()->create([
                'bureau_id' => null, 'name' => 'Super Intg', 'email' => 'super@intg.test',
                'password' => Hash::make('Password@123'), 'is_active' => true, 'is_super_admin' => true,
            ]);
            $this->superAdmin->assignRole(RoleName::SuperAdmin);

            $this->client = Client::factory()->create(['bureau_id' => $this->bureau->id]);
        });
    }

    public function test_staff_invitation_preview_and_accept_flow(): void
    {
        $ownerToken = $this->owner->createToken('owner')->plainTextToken;

        $invite = $this->withToken($ownerToken)->postJson('/api/v1/team/invite', [
            'name' => 'New Staffer',
            'email' => 'staffer@intg.test',
            'phone' => '+919822009988',
            'role' => 'matchmaking_manager',
            'designation' => 'Senior Matchmaker',
            'city' => 'Pune',
        ])->assertCreated();

        $token = $invite->json('data.debug_invite_token');
        $this->assertNotEmpty($token);

        $this->getJson("/api/v1/invitations/{$token}")
            ->assertOk()
            ->assertJsonPath('data.email', 'staffer@intg.test');

        $this->postJson("/api/v1/invitations/{$token}/accept", [
            'password' => 'StrongPass99',
            'password_confirmation' => 'StrongPass99',
            'auth_mode' => 'token',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'staffer@intg.test');

        // Reusing accepted token must fail
        $this->postJson("/api/v1/invitations/{$token}/accept", [
            'password' => 'StrongPass99',
            'password_confirmation' => 'StrongPass99',
        ])->assertStatus(422);
    }

    public function test_unified_uploads_verifications_references_and_success_stories(): void
    {
        $ownerToken = $this->owner->createToken('owner')->plainTextToken;

        $pdf = UploadedFile::fake()->createWithContent('id-proof.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n");
        $upload = $this->withToken($ownerToken)->post('/api/v1/uploads', [
            'file' => $pdf,
            'category' => 'identity_doc',
            'client_id' => $this->client->id,
        ])->assertCreated();

        $fileId = $upload->json('data.id');
        $rawDocId = $upload->json('data.raw_id');
        $this->assertStringStartsWith('doc-', $fileId);

        $this->withToken($ownerToken)->getJson('/api/v1/verifications')
            ->assertOk()
            ->assertJsonCount(1, 'data.data');

        $this->withToken($ownerToken)->patchJson("/api/v1/verifications/{$rawDocId}", [
            'status' => 'verified',
        ])->assertOk()->assertJsonPath('data.verification_status', 'verified');

        $this->withToken($ownerToken)->deleteJson("/api/v1/clients/{$this->client->id}/files/{$fileId}")->assertOk();

        // References CRUD
        $ref = $this->withToken($ownerToken)->postJson('/api/v1/references', [
            'client_id' => $this->client->id,
            'name' => 'Dr. Joshi',
            'relationship' => 'Family Friend',
            'phone' => '+919822334455',
            'city' => 'Pune',
        ])->assertCreated();

        $this->withToken($ownerToken)->patchJson('/api/v1/references/'.$ref->json('data.id'), [
            'status' => 'verified',
            'notes' => 'Confirmed positively.',
        ])->assertOk()->assertJsonPath('data.status', 'verified');

        // Success Stories CRUD
        $story = $this->withToken($ownerToken)->postJson('/api/v1/success-stories', [
            'couple_names' => 'Aarav & Ananya',
            'city' => 'Pune',
            'match_duration_days' => 45,
            'quote' => 'Wonderfully coordinated.',
            'published' => true,
        ])->assertCreated();

        $this->withToken($ownerToken)->patchJson('/api/v1/success-stories/'.$story->json('data.id'), [
            'published' => false,
        ])->assertOk()->assertJsonPath('data.published', false);

        // Team activity
        $this->withToken($ownerToken)->getJson('/api/v1/team/activity')->assertOk();
    }

    public function test_duplicate_payment_webhook_is_idempotent_and_contact_and_super_admin_overview(): void
    {
        $ownerToken = $this->owner->createToken('owner')->plainTextToken;
        $superToken = $this->superAdmin->createToken('super')->plainTextToken;

        $this->postJson('/api/v1/public/contact', [
            'name' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'subject' => 'Enterprise Pricing',
            'message' => 'Looking for a multi-branch matrimony CRM deployment.',
        ])->assertCreated()->assertJsonPath('data.received', true);

        // Duplicate webhook protection
        $pay = $this->withToken($ownerToken)->postJson('/api/v1/payments', [
            'client_id' => $this->client->id,
            'gateway' => 'sandbox',
            'amount' => 1500,
        ])->assertCreated();
        $txnId = $pay->json('data.payment.gateway_transaction_id');

        $body = json_encode(['event_id' => 'evt_unique_123', 'gateway_transaction_id' => $txnId, 'status' => 'succeeded']);
        $sig = hash_hmac('sha256', $body, (string) config('services.sandbox_payments.webhook_secret'));

        $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], $body)->assertOk()->assertJsonPath('data.duplicate', false);

        // Replaying the same event_id must be safely deduplicated
        $this->call('POST', '/api/v1/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $sig,
        ], $body)->assertOk()->assertJsonPath('data.duplicate', true);

        // Super Admin overview + settings
        $this->app['auth']->forgetGuards();
        $this->withToken($superToken)->getJson('/api/v1/super-admin/overview')
            ->assertOk()
            ->assertJsonStructure(['data' => ['bureaus', 'plans', 'saas_payments', 'demo_leads', 'platform_settings', 'mrr_series', 'city_distribution']]);

        $this->withToken($superToken)->putJson('/api/v1/super-admin/settings', [
            'default_trial_days' => 21,
            'gst_rate_percent' => 18,
        ])->assertOk()->assertJsonPath('data.default_trial_days', 21);

        // Dashboard enriched fields
        $this->app['auth']->forgetGuards();
        $this->withToken($ownerToken)->getJson('/api/v1/reports/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['summary' => ['revenue_series', 'proposal_stage_data', 'upcoming_meetings', 'recent_activity']]]);
    }

    public function test_payment_update_and_delete_enforce_financial_immutability(): void
    {
        $ownerToken = $this->owner->createToken('owner-pay')->plainTextToken;

        // Pending payment can be edited and deleted
        $pending = $this->withToken($ownerToken)->postJson('/api/v1/payments', [
            'client_id' => $this->client->id,
            'gateway' => 'offline',
            'method_label' => 'upi',
            'amount' => 1200,
            'status' => 'pending',
        ])->assertCreated();
        $pendingId = $pending->json('data.payment.id');

        $this->withToken($ownerToken)->patchJson("/api/v1/payments/{$pendingId}", [
            'notes' => 'Updated reference check',
            'amount' => 1500,
        ])->assertOk()
            ->assertJsonPath('data.notes', 'Updated reference check');

        $this->withToken($ownerToken)->deleteJson("/api/v1/payments/{$pendingId}")
            ->assertOk();

        // Settled payment cannot have its amount mutated or be deleted
        $paid = $this->withToken($ownerToken)->postJson('/api/v1/payments', [
            'client_id' => $this->client->id,
            'gateway' => 'offline',
            'method_label' => 'cash',
            'amount' => 2000,
            'status' => 'succeeded',
        ])->assertCreated();
        $paidId = $paid->json('data.payment.id');

        $this->withToken($ownerToken)->patchJson("/api/v1/payments/{$paidId}", [
            'notes' => 'Receipt handed over',
        ])->assertOk()->assertJsonPath('data.notes', 'Receipt handed over');

        $this->withToken($ownerToken)->patchJson("/api/v1/payments/{$paidId}", [
            'amount' => 100,
        ])->assertStatus(422);

        $this->withToken($ownerToken)->deleteJson("/api/v1/payments/{$paidId}")
            ->assertStatus(422);
    }
}
