<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Communication\Contracts\SmsProviderInterface;
use App\Services\Communication\Contracts\WhatsAppProviderInterface;
use App\Services\Communication\Providers\MetaWhatsAppCloudProvider;
use App\Services\Communication\Providers\MockSmsProvider;
use App\Services\Communication\Providers\MockWhatsAppProvider;
use App\Services\Communication\Providers\Msg91SmsProvider;
use App\Services\Communication\Providers\TwilioSmsProvider;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\TenantContext;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);
        $this->app->singleton(PaymentGatewayManager::class, fn () => new PaymentGatewayManager);

        $this->app->bind(WhatsAppProviderInterface::class, function () {
            $driver = config('kartavya.communication.whatsapp_driver', 'mock');

            return match ($driver) {
                'meta', 'cloud' => new MetaWhatsAppCloudProvider,
                default => new MockWhatsAppProvider,
            };
        });

        $this->app->bind(SmsProviderInterface::class, function () {
            $driver = config('kartavya.communication.sms_driver', 'mock');

            return match ($driver) {
                'msg91' => new Msg91SmsProvider,
                'twilio' => new TwilioSmsProvider,
                default => new MockSmsProvider,
            };
        });
    }

    public function boot(): void
    {
        $this->configureRateLimiters();
        $this->configureGates();

        VerifyEmail::createUrlUsing(function (object $notifiable): string {
            return URL::temporarySignedRoute(
                'api.v1.auth.verification.verify',
                now()->addMinutes((int) config('auth.verification.expire', 60)),
                [
                    'id' => $notifiable->getKey(),
                    'hash' => sha1($notifiable->getEmailForVerification()),
                ],
            );
        });
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('auth-login', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinute(5)->by($email.'|'.$request->ip()),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        RateLimiter::for('auth-register', function (Request $request) {
            return Limit::perHour(10)->by($request->ip());
        });

        RateLimiter::for('auth-otp', function (Request $request) {
            $identifier = strtolower((string) $request->input('identifier', ''));

            return Limit::perMinute(5)->by($identifier.'|'.$request->ip());
        });

        RateLimiter::for('auth-password', function (Request $request) {
            $email = strtolower((string) $request->input('email', ''));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(30)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('webhooks', function (Request $request) {
            return Limit::perMinute(300)->by($request->ip());
        });
    }

    private function configureGates(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            if ($user->isSuperAdmin()) {
                return true;
            }

            if (str_contains($ability, '.')) {
                return $user->hasPermissionTo($ability) ? true : null;
            }

            return null;
        });
    }
}
