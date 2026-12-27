<?php

namespace App\Services;

use App\Enums\RoleName;
use App\Enums\SubscriptionStatus;
use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\BureauSetting;
use App\Models\BureauSubscription;
use App\Models\MatchCriterion;
use App\Models\OtpVerification;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\OtpVerificationNotification;
use App\Services\Communication\CommunicationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AuthService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TenantContext $tenantContext,
        private readonly CommunicationService $communicationService,
    ) {}

    /**
     * Register a new matrimony bureau with its owner account and starter trial subscription.
     *
     * @param  array<string, mixed>  $data
     * @return array{user: User, bureau: Bureau, token: string|null}
     */
    public function register(array $data, Request $request): array
    {
        return $this->tenantContext->bypass(function () use ($data, $request): array {
            return DB::transaction(function () use ($data, $request): array {
                $bureauName = $data['bureau_name'] ?? ($data['name'].' Matrimony');
                $baseSlug = Str::slug($bureauName) ?: 'bureau';
                $slug = $baseSlug;
                $counter = 1;
                while (Bureau::withTrashed()->where('slug', $slug)->exists()) {
                    $slug = $baseSlug.'-'.$counter++;
                }

                $codePrefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $bureauName) ?: 'KB', 0, 4));
                $code = $codePrefix.random_int(100, 999);
                while (Bureau::withTrashed()->where('code', $code)->exists()) {
                    $code = $codePrefix.random_int(100, 999);
                }

                $trialDays = (int) config('kartavya.subscription.trial_days', 14);
                $timezone = $data['timezone'] ?? config('kartavya.default_timezone', 'Asia/Kolkata');

                $bureau = Bureau::query()->create([
                    'name' => $bureauName,
                    'slug' => $slug,
                    'code' => $code,
                    'email' => $data['email'],
                    'phone' => $data['phone'] ?? null,
                    'city' => $data['city'] ?? null,
                    'state' => $data['state'] ?? null,
                    'timezone' => $timezone,
                    'currency' => config('kartavya.default_currency', 'INR'),
                    'status' => 'active',
                    'trial_ends_at' => now()->addDays($trialDays),
                ]);

                $user = User::query()->create([
                    'bureau_id' => $bureau->id,
                    'name' => $data['name'],
                    'email' => strtolower($data['email']),
                    'phone' => $data['phone'] ?? null,
                    'designation' => 'Bureau Owner',
                    'timezone' => $timezone,
                    'password' => $data['password'],
                    'is_active' => true,
                    'is_super_admin' => false,
                ]);

                $bureau->update(['owner_id' => $user->id]);

                $user->assignRole(RoleName::BureauOwner);

                $this->seedBureauDefaults($bureau);

                $starterPlan = SubscriptionPlan::query()
                    ->where('is_active', true)
                    ->orderBy('price')
                    ->first();

                if ($starterPlan) {
                    BureauSubscription::query()->withoutGlobalScope('bureau')->create([
                        'bureau_id' => $bureau->id,
                        'subscription_plan_id' => $starterPlan->id,
                        'status' => SubscriptionStatus::Trialing->value,
                        'starts_at' => now(),
                        'ends_at' => now()->addDays($trialDays),
                        'trial_ends_at' => now()->addDays($trialDays),
                        'price_snapshot' => $starterPlan->price,
                        'currency' => $starterPlan->currency,
                        'limits_snapshot' => $starterPlan->limitsSnapshot(),
                    ]);
                }

                event(new Registered($user));

                $token = null;
                if ($this->shouldIssueToken($data, $request)) {
                    $tokenName = (string) ($data['device_name'] ?? 'api-client');
                    $token = $user->createToken($tokenName)->plainTextToken;
                } else {
                    Auth::guard('web')->login($user);
                    $request->session()->regenerate();
                }

                $this->auditLogger->log(
                    action: 'auth.registered',
                    auditable: $user,
                    newValues: ['email' => $user->email, 'bureau_id' => $bureau->id],
                    bureauId: $bureau->id,
                    userId: $user->id,
                );

                return [
                    'user' => $user->load(['bureau', 'roles.permissions', 'directPermissions']),
                    'bureau' => $bureau,
                    'token' => $token,
                ];
            });
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{user: User, token: string|null, auth_mode: string}
     */
    public function login(array $data, Request $request): array
    {
        $email = strtolower($data['email']);

        /** @var User|null $user */
        $user = User::query()->where('email', $email)->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->auditLogger->log(
                action: 'auth.login_failed',
                newValues: ['email' => $email],
                bureauId: $user?->bureau_id,
                userId: $user?->id,
            );

            throw ApiException::unauthorized('Invalid email or password.');
        }

        if (! $user->is_active) {
            throw ApiException::forbidden('Your account has been deactivated. Contact your administrator.');
        }

        if (! $user->isSuperAdmin() && $user->bureau_id) {
            $bureau = Bureau::query()->find($user->bureau_id);
            if (! $bureau || ! $bureau->isActive()) {
                throw ApiException::forbidden('Your bureau account is currently suspended or inactive.');
            }
        }

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $token = null;
        $authMode = 'cookie';

        if ($this->shouldIssueToken($data, $request)) {
            $tokenName = (string) ($data['device_name'] ?? 'api-client');
            $token = $user->createToken($tokenName)->plainTextToken;
            $authMode = 'token';
        } else {
            Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
            $request->session()->regenerate();
        }

        $this->auditLogger->log(
            action: 'auth.login',
            auditable: $user,
            newValues: ['auth_mode' => $authMode],
            bureauId: $user->bureau_id,
            userId: $user->id,
        );

        return [
            'user' => $user->load(['bureau', 'roles.permissions', 'directPermissions']),
            'token' => $token,
            'auth_mode' => $authMode,
        ];
    }

    public function logout(Request $request): void
    {
        $user = $request->user();

        if ($user) {
            $currentToken = $user->currentAccessToken();
            if ($currentToken && method_exists($currentToken, 'delete')) {
                $currentToken->delete();
            }

            $this->auditLogger->log(
                action: 'auth.logout',
                auditable: $user,
                bureauId: $user->bureau_id,
                userId: $user->id,
            );
        }

        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
        }

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function sendOtp(string $identifier, string $channel = 'sms', string $purpose = 'verification', ?User $user = null): array
    {
        $length = max(4, min(8, (int) config('kartavya.otp.length', 6)));
        $expiryMinutes = (int) config('kartavya.otp.expiry_minutes', 10);
        $maxAttempts = (int) config('kartavya.otp.max_attempts', 5);

        $code = str_pad((string) random_int(0, (10 ** $length) - 1), $length, '0', STR_PAD_LEFT);

        // Invalidate previous unverified OTPs for same identifier + purpose.
        OtpVerification::query()
            ->where('identifier', $identifier)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->delete();

        $targetUser = $user ?? User::query()
            ->where('email', strtolower($identifier))
            ->orWhere('phone', $identifier)
            ->first();

        $otp = OtpVerification::query()->create([
            'user_id' => $targetUser?->id,
            'bureau_id' => $targetUser?->bureau_id,
            'identifier' => $channel === 'email' ? strtolower($identifier) : $identifier,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);

        if ($channel === 'email' && $targetUser) {
            $targetUser->notify(new OtpVerificationNotification($code, $expiryMinutes, $purpose));
        } elseif ($channel === 'sms' && $targetUser?->bureau_id) {
            $this->communicationService->sendSystemSms(
                bureauId: $targetUser->bureau_id,
                recipient: $identifier,
                body: "Your Kartavya CRM verification code is {$code}. Valid for {$expiryMinutes} minutes. Do not share.",
            );
        }

        $result = [
            'identifier' => $otp->identifier,
            'channel' => $otp->channel,
            'purpose' => $otp->purpose,
            'expires_at' => $otp->expires_at->toIso8601String(),
        ];

        // Only expose debug OTP when explicitly configured in local/testing environments.
        if (config('kartavya.otp.expose_in_response') && ! app()->isProduction()) {
            $result['debug_otp'] = $code;
        }

        return $result;
    }

    public function verifyOtp(string $identifier, string $code, string $purpose = 'verification'): bool
    {
        $normalized = str_contains($identifier, '@') ? strtolower($identifier) : $identifier;

        $otp = OtpVerification::query()
            ->where('identifier', $normalized)
            ->where('purpose', $purpose)
            ->whereNull('verified_at')
            ->latest()
            ->first();

        if (! $otp) {
            throw ApiException::unprocessable('No active verification code found for this identifier.', [
                'code' => ['Invalid or expired OTP.'],
            ]);
        }

        if ($otp->expires_at->isPast()) {
            throw ApiException::unprocessable('Verification code has expired. Please request a new one.', [
                'code' => ['OTP expired.'],
            ]);
        }

        if ($otp->attempts >= $otp->max_attempts) {
            throw ApiException::unprocessable('Maximum verification attempts exceeded. Please request a new code.', [
                'code' => ['Too many invalid attempts.'],
            ]);
        }

        $otp->increment('attempts');

        if (! Hash::check($code, $otp->code_hash)) {
            throw ApiException::unprocessable('Invalid verification code.', [
                'code' => ['The provided OTP is incorrect.'],
            ]);
        }

        $otp->update(['verified_at' => now()]);

        if ($otp->user_id) {
            $user = User::query()->find($otp->user_id);
            if ($user) {
                if ($otp->channel === 'email' && ! $user->email_verified_at) {
                    $user->forceFill(['email_verified_at' => now()])->save();
                } elseif ($otp->channel === 'sms' && ! $user->phone_verified_at) {
                    $user->forceFill(['phone_verified_at' => now()])->save();
                }
            }
        }

        return true;
    }

    public function sendPasswordResetLink(string $email): string
    {
        return Password::broker()->sendResetLink(['email' => strtolower($email)]);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function resetPassword(array $credentials): string
    {
        return Password::broker()->reset(
            [
                'email' => strtolower($credentials['email']),
                'password' => $credentials['password'],
                'password_confirmation' => $credentials['password_confirmation'] ?? $credentials['password'],
                'token' => $credentials['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Revoke all existing API tokens on password reset for security.
                $user->tokens()->delete();

                $this->auditLogger->log(
                    action: 'auth.password_reset',
                    auditable: $user,
                    bureauId: $user->bureau_id,
                    userId: $user->id,
                );
            },
        );
    }

    public function seedBureauDefaults(Bureau $bureau): void
    {
        $defaults = [
            ['group' => 'attendance', 'key' => 'work_start_time', 'value' => '09:30', 'type' => 'string'],
            ['group' => 'attendance', 'key' => 'work_end_time', 'value' => '18:30', 'type' => 'string'],
            ['group' => 'attendance', 'key' => 'late_grace_minutes', 'value' => 15, 'type' => 'integer'],
            ['group' => 'billing', 'key' => 'invoice_prefix', 'value' => 'INV-'.$bureau->code, 'type' => 'string'],
            ['group' => 'billing', 'key' => 'receipt_prefix', 'value' => 'RCP-'.$bureau->code, 'type' => 'string'],
            ['group' => 'billing', 'key' => 'tax_rate', 'value' => (float) config('kartavya.payments.default_tax_rate', 18.0), 'type' => 'float'],
            ['group' => 'clients', 'key' => 'client_code_prefix', 'value' => $bureau->code, 'type' => 'string'],
            ['group' => 'general', 'key' => 'timezone', 'value' => $bureau->timezone, 'type' => 'string'],
            ['group' => 'general', 'key' => 'currency', 'value' => $bureau->currency, 'type' => 'string'],
        ];

        foreach ($defaults as $setting) {
            BureauSetting::query()->withoutGlobalScope('bureau')->updateOrCreate(
                ['bureau_id' => $bureau->id, 'key' => $setting['key']],
                $setting + ['bureau_id' => $bureau->id],
            );
        }

        $weights = config('kartavya.matching.default_weights', []);
        foreach ($weights as $key => $weight) {
            MatchCriterion::query()->withoutGlobalScope('bureau')->updateOrCreate(
                ['bureau_id' => $bureau->id, 'criterion_key' => $key],
                [
                    'bureau_id' => $bureau->id,
                    'criterion_key' => $key,
                    'label' => ucwords(str_replace('_', ' ', $key)),
                    'weight' => $weight,
                    'is_enabled' => true,
                    'is_mandatory' => in_array($key, ['religion', 'marital_status'], true),
                ],
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function shouldIssueToken(array $data, Request $request): bool
    {
        if (array_key_exists('auth_mode', $data)) {
            return $data['auth_mode'] === 'token';
        }

        if (! $request->hasSession()) {
            return true;
        }

        // First-party stateful browser requests (Next.js with Sanctum CSRF cookie) prefer cookies.
        $origin = (string) ($request->headers->get('origin') ?: $request->headers->get('referer'));
        $statefulDomains = (array) config('sanctum.stateful', []);

        if ($origin !== '') {
            $host = parse_url($origin, PHP_URL_HOST);
            $port = parse_url($origin, PHP_URL_PORT);
            $hostPort = $port ? "{$host}:{$port}" : $host;

            if (in_array($hostPort, $statefulDomains, true) || in_array($host, $statefulDomains, true)) {
                return false;
            }
        }

        return true;
    }
}
