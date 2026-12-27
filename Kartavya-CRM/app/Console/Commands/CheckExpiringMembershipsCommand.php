<?php

namespace App\Console\Commands;

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\User;
use App\Notifications\MembershipExpiringNotification;
use Illuminate\Console\Command;

class CheckExpiringMembershipsCommand extends Command
{
    protected $signature = 'kartavya:check-memberships {--days=7 : Days ahead to send expiry alerts}';

    protected $description = 'Mark expired memberships and send expiry reminder notifications.';

    public function handle(): int
    {
        $expired = Membership::query()->withoutGlobalScope('bureau')
            ->where('status', MembershipStatus::Active->value)
            ->whereDate('expiry_date', '<', today())
            ->update(['status' => MembershipStatus::Expired->value]);

        $days = max(1, (int) $this->option('days'));
        $expiring = Membership::query()->withoutGlobalScope('bureau')
            ->where('status', MembershipStatus::Active->value)
            ->whereBetween('expiry_date', [today()->toDateString(), today()->addDays($days)->toDateString()])
            ->whereNull('expiry_reminded_at')
            ->get();

        $reminded = 0;
        foreach ($expiring as $membership) {
            $recipients = User::query()
                ->where('bureau_id', $membership->bureau_id)
                ->whereHas('roles', fn ($q) => $q->whereIn('name', ['bureau_owner', 'accounts_manager']))
                ->get();

            foreach ($recipients as $user) {
                $user->notify(new MembershipExpiringNotification($membership));
            }

            $membership->update(['expiry_reminded_at' => now()]);
            $reminded++;
        }

        $this->info("Marked {$expired} expired membership(s) and sent {$reminded} expiry reminder(s).");

        return self::SUCCESS;
    }
}
