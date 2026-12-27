<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\ClientPhoto;
use App\Models\Message;
use App\Models\User;

class SubscriptionLimitService
{
    public function activeSubscription(int $bureauId): ?BureauSubscription
    {
        return BureauSubscription::query()
            ->withoutGlobalScope('bureau')
            ->with('plan')
            ->where('bureau_id', $bureauId)
            ->whereIn('status', ['active', 'trialing'])
            ->where('ends_at', '>=', now())
            ->orderByDesc('ends_at')
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    public function limitsFor(int $bureauId): array
    {
        $sub = $this->activeSubscription($bureauId);

        if (! $sub) {
            return [
                'has_active_subscription' => false,
                'max_clients' => 0,
                'max_staff' => 0,
                'storage_limit_mb' => 0,
                'monthly_sms_limit' => 0,
                'monthly_whatsapp_limit' => 0,
                'monthly_email_limit' => 0,
                'enabled_modules' => [],
            ];
        }

        $snapshot = $sub->limits_snapshot ?? $sub->plan?->limitsSnapshot() ?? [];

        return [
            'has_active_subscription' => true,
            'plan_name' => $sub->plan?->name,
            'status' => $sub->status,
            'ends_at' => $sub->ends_at?->toIso8601String(),
            'max_clients' => (int) ($snapshot['max_clients'] ?? $sub->plan?->max_clients ?? 0),
            'max_staff' => (int) ($snapshot['max_staff'] ?? $sub->plan?->max_staff ?? 0),
            'storage_limit_mb' => (int) ($snapshot['storage_limit_mb'] ?? $sub->plan?->storage_limit_mb ?? 0),
            'monthly_sms_limit' => (int) ($snapshot['monthly_sms_limit'] ?? $sub->plan?->monthly_sms_limit ?? 0),
            'monthly_whatsapp_limit' => (int) ($snapshot['monthly_whatsapp_limit'] ?? $sub->plan?->monthly_whatsapp_limit ?? 0),
            'monthly_email_limit' => (int) ($snapshot['monthly_email_limit'] ?? $sub->plan?->monthly_email_limit ?? 0),
            'enabled_modules' => $snapshot['enabled_modules'] ?? $sub->plan?->enabled_modules ?? [],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function usageFor(int $bureauId): array
    {
        $startOfMonth = now()->startOfMonth();

        $clientsCount = Client::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->count();
        $staffCount = User::query()->where('bureau_id', $bureauId)->where('is_active', true)->count();

        $photoBytes = (int) ClientPhoto::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->sum('size_bytes');
        $docBytes = (int) ClientDocument::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->sum('size_bytes');
        $storageMb = round(($photoBytes + $docBytes) / (1024 * 1024), 2);

        $smsSent = Message::query()->withoutGlobalScope('bureau')
            ->where('bureau_id', $bureauId)
            ->where('channel', 'sms')
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        $whatsappSent = Message::query()->withoutGlobalScope('bureau')
            ->where('bureau_id', $bureauId)
            ->where('channel', 'whatsapp')
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        $emailSent = Message::query()->withoutGlobalScope('bureau')
            ->where('bureau_id', $bureauId)
            ->where('channel', 'email')
            ->where('direction', 'outbound')
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        return [
            'clients' => $clientsCount,
            'staff' => $staffCount,
            'storage_mb' => $storageMb,
            'monthly_sms' => $smsSent,
            'monthly_whatsapp' => $whatsappSent,
            'monthly_email' => $emailSent,
            'limits' => $this->limitsFor($bureauId),
        ];
    }

    public function assertCanCreateClient(int $bureauId): void
    {
        $limits = $this->limitsFor($bureauId);

        if (! $limits['has_active_subscription']) {
            throw ApiException::limitExceeded('Active SaaS subscription required to create clients.', [
                'limit' => 'subscription',
            ]);
        }

        if ($limits['max_clients'] > 0) {
            $current = Client::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->count();
            if ($current >= $limits['max_clients']) {
                throw ApiException::limitExceeded(
                    "Client limit reached ({$current}/{$limits['max_clients']}). Please upgrade your subscription plan.",
                    ['limit' => 'max_clients', 'current' => $current, 'max' => $limits['max_clients']],
                );
            }
        }
    }

    public function assertCanAddStaff(int $bureauId): void
    {
        $limits = $this->limitsFor($bureauId);

        if (! $limits['has_active_subscription']) {
            throw ApiException::limitExceeded('Active SaaS subscription required to invite staff.', [
                'limit' => 'subscription',
            ]);
        }

        if ($limits['max_staff'] > 0) {
            $current = User::query()->where('bureau_id', $bureauId)->where('is_active', true)->count();
            if ($current >= $limits['max_staff']) {
                throw ApiException::limitExceeded(
                    "Staff limit reached ({$current}/{$limits['max_staff']}). Please upgrade your subscription plan.",
                    ['limit' => 'max_staff', 'current' => $current, 'max' => $limits['max_staff']],
                );
            }
        }
    }

    public function assertCanUploadBytes(int $bureauId, int $additionalBytes): void
    {
        $limits = $this->limitsFor($bureauId);

        if (! $limits['has_active_subscription']) {
            throw ApiException::limitExceeded('Active SaaS subscription required to upload files.', [
                'limit' => 'subscription',
            ]);
        }

        if ($limits['storage_limit_mb'] > 0) {
            $usedBytes = (int) ClientPhoto::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->sum('size_bytes')
                + (int) ClientDocument::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->sum('size_bytes');
            $limitBytes = $limits['storage_limit_mb'] * 1024 * 1024;

            if (($usedBytes + $additionalBytes) > $limitBytes) {
                throw ApiException::limitExceeded(
                    'Storage quota exceeded. Please upgrade your subscription plan.',
                    [
                        'limit' => 'storage_limit_mb',
                        'used_mb' => round($usedBytes / (1024 * 1024), 2),
                        'max_mb' => $limits['storage_limit_mb'],
                    ],
                );
            }
        }
    }

    public function assertCanSendCommunication(int $bureauId, string $channel): void
    {
        $limits = $this->limitsFor($bureauId);

        if (! $limits['has_active_subscription']) {
            throw ApiException::limitExceeded('Active SaaS subscription required to send messages.', [
                'limit' => 'subscription',
            ]);
        }

        $limitKey = match ($channel) {
            'sms' => 'monthly_sms_limit',
            'whatsapp' => 'monthly_whatsapp_limit',
            'email' => 'monthly_email_limit',
            default => null,
        };

        if (! $limitKey || $limits[$limitKey] <= 0) {
            return;
        }

        $count = Message::query()->withoutGlobalScope('bureau')
            ->where('bureau_id', $bureauId)
            ->where('channel', $channel)
            ->where('direction', 'outbound')
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        if ($count >= $limits[$limitKey]) {
            throw ApiException::limitExceeded(
                "Monthly {$channel} quota reached ({$count}/{$limits[$limitKey]}). Please upgrade your subscription plan.",
                ['limit' => $limitKey, 'current' => $count, 'max' => $limits[$limitKey]],
            );
        }
    }

    public function assertModuleEnabled(int $bureauId, string $module): void
    {
        $limits = $this->limitsFor($bureauId);

        if (! $limits['has_active_subscription']) {
            throw ApiException::limitExceeded('Your bureau does not have an active SaaS subscription.', [
                'limit' => 'subscription',
            ]);
        }

        $enabled = $limits['enabled_modules'];
        if (is_array($enabled) && $enabled !== [] && ! in_array($module, $enabled, true) && ! in_array('*', $enabled, true)) {
            throw ApiException::limitExceeded(
                "The '{$module}' module is not included in your current subscription plan.",
                ['module' => $module, 'enabled_modules' => $enabled],
            );
        }
    }
}
