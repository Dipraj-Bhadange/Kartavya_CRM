<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RbacService;
use App\Services\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Bureau $bureauA;

    private Bureau $bureauB;

    private User $ownerA;

    private User $ownerB;

    private User $receptionistA;

    private User $superAdmin;

    private Client $clientB;

    protected function setUp(): void
    {
        parent::setUp();

        app(TenantContext::class)->bypass(function (): void {
            app(RbacService::class)->seedDefaults();

            $plan = SubscriptionPlan::query()->create([
                'name' => 'Test Plan',
                'slug' => 'test-plan',
                'billing_interval' => 'monthly',
                'duration_days' => 30,
                'price' => 1000,
                'currency' => 'INR',
                'max_clients' => 2,
                'max_staff' => 5,
                'storage_limit_mb' => 100,
                'monthly_sms_limit' => 100,
                'monthly_whatsapp_limit' => 100,
                'monthly_email_limit' => 100,
                'enabled_modules' => ['*'],
                'is_active' => true,
            ]);

            $this->bureauA = Bureau::factory()->create(['name' => 'Bureau Alpha', 'code' => 'ALPHA']);
            $this->bureauB = Bureau::factory()->create(['name' => 'Bureau Beta', 'code' => 'BETA']);

            foreach ([$this->bureauA, $this->bureauB] as $bureau) {
                BureauSubscription::query()->create([
                    'bureau_id' => $bureau->id,
                    'subscription_plan_id' => $plan->id,
                    'status' => 'active',
                    'starts_at' => now()->subDay(),
                    'ends_at' => now()->addDays(29),
                    'price_snapshot' => 1000,
                    'currency' => 'INR',
                    'limits_snapshot' => $plan->limitsSnapshot(),
                ]);
            }

            $this->ownerA = User::query()->create([
                'bureau_id' => $this->bureauA->id,
                'name' => 'Owner A',
                'email' => 'owner.a@test.local',
                'password' => Hash::make('Password@123'),
                'is_active' => true,
            ]);
            $this->ownerA->assignRole(RoleName::BureauOwner);

            $this->receptionistA = User::query()->create([
                'bureau_id' => $this->bureauA->id,
                'name' => 'Receptionist A',
                'email' => 'reception.a@test.local',
                'password' => Hash::make('Password@123'),
                'is_active' => true,
            ]);
            $this->receptionistA->assignRole(RoleName::Receptionist);

            $this->ownerB = User::query()->create([
                'bureau_id' => $this->bureauB->id,
                'name' => 'Owner B',
                'email' => 'owner.b@test.local',
                'password' => Hash::make('Password@123'),
                'is_active' => true,
            ]);
            $this->ownerB->assignRole(RoleName::BureauOwner);

            $this->superAdmin = User::query()->create([
                'bureau_id' => null,
                'name' => 'Super Admin',
                'email' => 'super@test.local',
                'password' => Hash::make('Password@123'),
                'is_active' => true,
                'is_super_admin' => true,
            ]);
            $this->superAdmin->assignRole(RoleName::SuperAdmin);

            $this->clientB = Client::factory()->create([
                'bureau_id' => $this->bureauB->id,
                'full_name' => 'Secret Beta Client',
                'assigned_staff_id' => $this->ownerB->id,
            ]);
        });
    }

    public function test_bureau_a_cannot_access_bureau_b_clients_or_invoices(): void
    {
        $tokenA = $this->ownerA->createToken('test')->plainTextToken;

        $invoiceB = app(TenantContext::class)->bypass(fn () => Invoice::query()->create([
            'bureau_id' => $this->bureauB->id,
            'client_id' => $this->clientB->id,
            'invoice_number' => 'INV-BETA-001',
            'status' => 'issued',
            'currency' => 'INR',
            'subtotal' => 5000,
            'total_amount' => 5000,
            'balance_due' => 5000,
            'issue_date' => today(),
            'line_items' => [],
        ]));

        // Listing must not include Bureau B's client
        $this->withToken($tokenA)->getJson('/api/v1/clients')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Direct show/update/delete must return 404 (not leaking existence!)
        $this->withToken($tokenA)->getJson("/api/v1/clients/{$this->clientB->id}")->assertNotFound();
        $this->withToken($tokenA)->patchJson("/api/v1/clients/{$this->clientB->id}", ['full_name' => 'Hacked'])->assertNotFound();
        $this->withToken($tokenA)->deleteJson("/api/v1/clients/{$this->clientB->id}")->assertNotFound();

        // Spoofing X-Bureau-Id header must return 403
        $this->withToken($tokenA)
            ->withHeader('X-Bureau-Id', (string) $this->bureauB->id)
            ->getJson('/api/v1/clients')
            ->assertForbidden();

        // Reset headers so X-Bureau-Id does not persist in the next test call
        $this->flushHeaders();

        // Linking Bureau B's staff ID must fail validation
        $this->withToken($tokenA)->postJson('/api/v1/clients', [
            'full_name' => 'Attempt Cross Staff',
            'gender' => 'male',
            'date_of_birth' => '1994-05-10',
            'mobile' => '+919900001111',
            'assigned_staff_id' => $this->ownerB->id,
        ])->assertStatus(422);

        // Invoice isolation
        $this->withToken($tokenA)->getJson("/api/v1/invoices/{$invoiceB->id}")->assertNotFound();
    }

    public function test_role_permissions_and_super_admin_access(): void
    {
        $recToken = $this->receptionistA->createToken('rec')->plainTextToken;
        $superToken = $this->superAdmin->createToken('super')->plainTextToken;

        $clientA = app(TenantContext::class)->bypass(fn () => Client::factory()->create(['bureau_id' => $this->bureauA->id]));

        // Receptionist cannot delete clients or access super-admin endpoints
        $this->withToken($recToken)->deleteJson("/api/v1/clients/{$clientA->id}")->assertForbidden();
        $this->withToken($recToken)->getJson('/api/v1/super-admin/dashboard')->assertForbidden();
        $this->withToken($recToken)->postJson('/api/v1/roles', [
            'name' => 'evil_role',
            'display_name' => 'Evil',
            'permissions' => ['platform.manage'],
        ])->assertForbidden();

        // Super Admin has platform-wide access (reset guard cache when switching bearer tokens)
        $this->app['auth']->forgetGuards();
        $this->withToken($superToken)->getJson('/api/v1/super-admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.bureaus.total', 2);

        // Super Admin can explicitly scope into Bureau B with X-Bureau-Id
        $this->withToken($superToken)
            ->withHeader('X-Bureau-Id', (string) $this->bureauB->id)
            ->getJson("/api/v1/clients/{$this->clientB->id}")
            ->assertOk()
            ->assertJsonPath('data.personal.full_name', 'Secret Beta Client');
    }

    public function test_backend_enforces_subscription_max_clients_limit(): void
    {
        $tokenA = $this->ownerA->createToken('owner')->plainTextToken;

        // Plan max_clients is 2
        for ($i = 1; $i <= 2; $i++) {
            $this->withToken($tokenA)->postJson('/api/v1/clients', [
                'full_name' => "Client {$i}",
                'gender' => 'male',
                'date_of_birth' => '1995-01-01',
                'mobile' => "+91980000000{$i}",
            ])->assertCreated();
        }

        // 3rd client must be blocked with 403 SUBSCRIPTION_LIMIT_EXCEEDED
        $this->withToken($tokenA)->postJson('/api/v1/clients', [
            'full_name' => 'Client 3 Over Limit',
            'gender' => 'female',
            'date_of_birth' => '1996-01-01',
            'mobile' => '+919800000003',
        ])->assertForbidden()
            ->assertJsonPath('code', 'SUBSCRIPTION_LIMIT_EXCEEDED');
    }
}
