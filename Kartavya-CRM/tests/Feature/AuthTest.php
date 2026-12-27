<?php

namespace Tests\Feature;

use App\Enums\RoleName;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\RbacService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app(RbacService::class)->seedDefaults();
        SubscriptionPlan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'billing_interval' => 'monthly',
            'duration_days' => 30,
            'price' => 1999,
            'currency' => 'INR',
            'max_clients' => 100,
            'max_staff' => 5,
            'storage_limit_mb' => 512,
            'monthly_sms_limit' => 200,
            'monthly_whatsapp_limit' => 200,
            'monthly_email_limit' => 500,
            'enabled_modules' => ['*'],
            'is_active' => true,
        ]);
    }

    public function test_register_creates_bureau_owner_trial_and_token(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'Asha Kulkarni',
            'email' => 'asha@newbureau.test',
            'phone' => '+919876543210',
            'password' => 'StrongPass123',
            'password_confirmation' => 'StrongPass123',
            'bureau_name' => 'Asha Vivah Kendra',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'auth_mode' => 'token',
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'data' => ['user' => ['id', 'email', 'bureau_id', 'roles', 'permissions'], 'token', 'auth_mode'],
                'message',
            ]);

        $this->assertDatabaseHas('bureaus', ['name' => 'Asha Vivah Kendra']);
        $this->assertDatabaseHas('bureau_subscriptions', ['status' => 'trialing']);
    }

    public function test_login_me_sessions_and_logout_lifecycle(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name' => 'Vikram Rao',
            'email' => 'vikram@bureau.test',
            'password' => 'SecurePass1',
            'password_confirmation' => 'SecurePass1',
            'bureau_name' => 'Rao Matrimony',
            'auth_mode' => 'token',
        ])->assertCreated();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'vikram@bureau.test',
            'password' => 'WrongPassword',
        ])->assertUnauthorized();

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'vikram@bureau.test',
            'password' => 'SecurePass1',
            'auth_mode' => 'token',
            'device_name' => 'phpunit-device',
        ])->assertOk();

        $token = $login->json('data.token');
        $this->assertNotEmpty($token);

        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'vikram@bureau.test')
            ->assertJsonPath('data.roles.0.name', RoleName::BureauOwner->value);

        $this->withToken($token)->getJson('/api/v1/auth/sessions')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        // Clear cached auth guard between calls inside the same test process
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_otp_send_and_verify_with_attempts(): void
    {
        config()->set('kartavya.otp.expose_in_response', true);

        $reg = $this->postJson('/api/v1/auth/register', [
            'name' => 'Meera Joshi',
            'email' => 'meera@bureau.test',
            'phone' => '+919911223344',
            'password' => 'SecurePass1',
            'password_confirmation' => 'SecurePass1',
            'bureau_name' => 'Joshi Matrimony',
            'auth_mode' => 'token',
        ])->assertCreated();

        $send = $this->postJson('/api/v1/auth/otp/send', [
            'identifier' => '+919911223344',
            'channel' => 'sms',
            'purpose' => 'phone_verification',
        ])->assertOk();

        $otp = $send->json('data.debug_otp');
        $this->assertNotEmpty($otp);

        $this->postJson('/api/v1/auth/otp/verify', [
            'identifier' => '+919911223344',
            'code' => '000000',
            'purpose' => 'phone_verification',
        ])->assertStatus(422);

        $this->postJson('/api/v1/auth/otp/verify', [
            'identifier' => '+919911223344',
            'code' => $otp,
            'purpose' => 'phone_verification',
        ])->assertOk()->assertJsonPath('data.verified', true);

        $user = User::query()->where('email', 'meera@bureau.test')->first();
        $this->assertNotNull($user->phone_verified_at);
    }

    public function test_password_reset_flow_updates_password_and_revokes_tokens(): void
    {
        $user = User::query()->create([
            'name' => 'Reset User',
            'email' => 'reset@bureau.test',
            'password' => Hash::make('OldPassword1'),
            'is_active' => true,
            'is_super_admin' => true,
        ]);
        $user->assignRole(RoleName::SuperAdmin);
        $oldToken = $user->createToken('old')->plainTextToken;

        $resetToken = Password::broker()->createToken($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'token' => $resetToken,
            'email' => 'reset@bureau.test',
            'password' => 'NewPassword9',
            'password_confirmation' => 'NewPassword9',
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('NewPassword9', $user->fresh()->password));
        $this->app['auth']->forgetGuards();
        $this->withToken($oldToken)->getJson('/api/v1/auth/me')->assertUnauthorized();
    }
}
