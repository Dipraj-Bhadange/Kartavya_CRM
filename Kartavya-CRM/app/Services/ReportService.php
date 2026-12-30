<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Bureau;
use App\Models\BureauSubscription;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\ClientMatch;
use App\Models\DemoRequest;
use App\Models\FollowUp;
use App\Models\Invoice;
use App\Models\MatchMeeting;
use App\Models\MatchProposal;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\SubscriptionInvoice;
use App\Models\SubscriptionPayment;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;

class ReportService
{
    /**
     * @return array<string, mixed>
     */
    public function bureauOwnerDashboard(int $bureauId, ?string $from = null, ?string $to = null): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $totalClients = Client::query()->where('bureau_id', $bureauId)->count();
        $maleCount = Client::query()->where('bureau_id', $bureauId)->where('gender', 'male')->count();
        $femaleCount = Client::query()->where('bureau_id', $bureauId)->where('gender', 'female')->count();

        $activeMemberships = Membership::query()
            ->where('bureau_id', $bureauId)
            ->where('status', 'active')
            ->whereDate('expiry_date', '>=', today())
            ->count();

        $expiringMemberships = Membership::query()
            ->where('bureau_id', $bureauId)
            ->where('status', 'active')
            ->whereBetween('expiry_date', [today()->toDateString(), today()->addDays(15)->toDateString()])
            ->count();

        $totalMatches = ClientMatch::query()->where('bureau_id', $bureauId)->count();
        $successfulMatches = ClientMatch::query()
            ->where('bureau_id', $bureauId)
            ->whereIn('status', ['accepted', 'finalized', 'meeting_scheduled'])
            ->count();

        $pendingFollowUps = FollowUp::query()
            ->where('bureau_id', $bureauId)
            ->where('status', 'pending')
            ->count();

        $overdueTasks = Task::query()
            ->where('bureau_id', $bureauId)
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('due_at', '<', now())
            ->count();

        $grossRevenue = (float) Payment::query()
            ->where('bureau_id', $bureauId)
            ->where('payment_type', 'payment')
            ->whereIn('status', ['succeeded', 'partially_refunded'])
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $refunds = (float) Payment::query()
            ->where('bureau_id', $bureauId)
            ->where('payment_type', 'refund')
            ->where('status', 'succeeded')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $outstandingBalance = (float) Invoice::query()
            ->where('bureau_id', $bureauId)
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->sum('balance_due');

        $staffPerformance = User::query()
            ->where('bureau_id', $bureauId)
            ->where('is_active', true)
            ->withCount([
                'assignedClients',
                'assignedTasks as pending_tasks_count' => fn ($q) => $q->whereIn('status', ['pending', 'in_progress']),
                'assignedTasks as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
                'assignedFollowUps as pending_follow_ups_count' => fn ($q) => $q->where('status', 'pending'),
            ])
            ->get(['id', 'name', 'designation'])
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'designation' => $u->designation,
                'assigned_clients' => $u->assigned_clients_count,
                'pending_tasks' => $u->pending_tasks_count,
                'completed_tasks' => $u->completed_tasks_count,
                'pending_follow_ups' => $u->pending_follow_ups_count,
            ]);

        $pendingVerifications = ClientDocument::query()
            ->where('bureau_id', $bureauId)
            ->where('verification_status', 'pending')
            ->count();

        $verifiedClients = Client::query()
            ->where('bureau_id', $bureauId)
            ->where('is_verified', true)
            ->count();

        $revenueSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $mStart = now()->subMonths($i)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $rev = (float) Payment::query()
                ->where('bureau_id', $bureauId)
                ->where('payment_type', 'payment')
                ->whereIn('status', ['succeeded', 'partially_refunded'])
                ->whereBetween('paid_at', [$mStart, $mEnd])
                ->sum('amount');
            $ren = Membership::query()
                ->where('bureau_id', $bureauId)
                ->whereBetween('created_at', [$mStart, $mEnd])
                ->count();
            $revenueSeries[] = [
                'month' => $mStart->format('M'),
                'revenue' => round($rev, 2),
                'renewals' => $ren,
            ];
        }

        $proposalStageData = MatchProposal::query()
            ->where('bureau_id', $bureauId)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->get()
            ->map(fn ($row) => ['stage' => (string) $row->status, 'count' => (int) $row->total])
            ->values();

        $upcomingMeetings = MatchMeeting::query()
            ->where('bureau_id', $bureauId)
            ->where('status', 'scheduled')
            ->where('scheduled_at', '>=', now())
            ->with(['clientMatch.primaryClient:id,client_code,full_name', 'clientMatch.candidateClient:id,client_code,full_name'])
            ->orderBy('scheduled_at')
            ->limit(10)
            ->get();

        $recentActivity = Activity::query()
            ->where('bureau_id', $bureauId)
            ->with('user:id,name')
            ->latest()
            ->limit(12)
            ->get(['id', 'user_id', 'event', 'description', 'subject_type', 'subject_id', 'created_at']);

        return [
            'period' => ['from' => $start->toDateString(), 'to' => $end->toDateString()],
            'clients' => [
                'total' => $totalClients,
                'active' => Client::query()->where('bureau_id', $bureauId)->where('status', 'active')->count(),
                'male' => $maleCount,
                'female' => $femaleCount,
                'other' => max(0, $totalClients - $maleCount - $femaleCount),
                'verified' => $verifiedClients,
                'pending_verifications' => $pendingVerifications,
            ],
            'memberships' => [
                'active' => $activeMemberships,
                'expiring_within_15_days' => $expiringMemberships,
            ],
            'matches' => [
                'total' => $totalMatches,
                'successful' => $successfulMatches,
                'active_proposals' => MatchProposal::query()->where('bureau_id', $bureauId)->whereIn('status', ['pending', 'sent', 'needs_discussion'])->count(),
            ],
            'crm' => [
                'pending_follow_ups' => $pendingFollowUps,
                'overdue_follow_ups' => FollowUp::query()->where('bureau_id', $bureauId)->where('status', 'pending')->where('scheduled_at', '<', now())->count(),
                'pending_tasks' => Task::query()->where('bureau_id', $bureauId)->whereIn('status', ['pending', 'in_progress'])->count(),
                'overdue_tasks' => $overdueTasks,
            ],
            'revenue' => [
                'period_gross' => round($grossRevenue, 2),
                'period_refunds' => round($refunds, 2),
                'period_net' => round(max(0, $grossRevenue - $refunds), 2),
                'outstanding_balance' => round($outstandingBalance, 2),
            ],
            'revenue_series' => $revenueSeries,
            'proposal_stage_data' => $proposalStageData,
            'upcoming_meetings' => $upcomingMeetings,
            'recent_activity' => $recentActivity,
            'staff_performance' => $staffPerformance,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function staffDashboard(User $user): array
    {
        $bureauId = (int) $user->bureau_id;

        $assignedClients = Client::query()
            ->where('bureau_id', $bureauId)
            ->where('assigned_staff_id', $user->id)
            ->count();

        $pendingTasks = Task::query()
            ->where('bureau_id', $bureauId)
            ->where('assigned_to', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $todaysFollowUps = FollowUp::query()
            ->where('bureau_id', $bureauId)
            ->where('assigned_to', $user->id)
            ->where('status', 'pending')
            ->whereDate('scheduled_at', today())
            ->count();

        $completedMatches = ClientMatch::query()
            ->where('bureau_id', $bureauId)
            ->where('created_by', $user->id)
            ->whereIn('status', ['accepted', 'finalized'])
            ->count();

        $recentActivities = Activity::query()
            ->where('bureau_id', $bureauId)
            ->where('user_id', $user->id)
            ->latest()
            ->limit(15)
            ->get(['id', 'event', 'description', 'client_id', 'created_at']);

        return [
            'assigned_clients' => $assignedClients,
            'pending_tasks' => $pendingTasks,
            'todays_follow_ups' => $todaysFollowUps,
            'completed_matches' => $completedMatches,
            'recent_activities' => $recentActivities,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function superAdminDashboard(?string $from = null, ?string $to = null): array
    {
        $start = $from ? Carbon::parse($from)->startOfDay() : now()->startOfMonth();
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();

        $totalBureaus = Bureau::query()->count();
        $activeBureaus = Bureau::query()->where('status', 'active')->count();
        $newBureausInPeriod = Bureau::query()->whereBetween('created_at', [$start, $end])->count();

        $activeSubscriptions = BureauSubscription::query()
            ->withoutGlobalScope('bureau')
            ->whereIn('status', ['active', 'trialing'])
            ->where('ends_at', '>=', now())
            ->count();

        $totalRevenue = (float) SubscriptionPayment::query()
            ->withoutGlobalScope('bureau')
            ->where('status', 'succeeded')
            ->sum('amount');

        $periodRevenue = (float) SubscriptionPayment::query()
            ->withoutGlobalScope('bureau')
            ->where('status', 'succeeded')
            ->whereBetween('paid_at', [$start, $end])
            ->sum('amount');

        $pendingPayments = SubscriptionInvoice::query()
            ->withoutGlobalScope('bureau')
            ->whereIn('status', ['issued', 'partially_paid', 'overdue'])
            ->sum('total_amount');

        $demoRequestsOpen = DemoRequest::query()
            ->whereIn('status', ['new', 'contacted', 'scheduled'])
            ->count();

        return [
            'period' => ['from' => $start->toDateString(), 'to' => $end->toDateString()],
            'bureaus' => [
                'total' => $totalBureaus,
                'active' => $activeBureaus,
                'new_in_period' => $newBureausInPeriod,
            ],
            'subscriptions' => [
                'active' => $activeSubscriptions,
            ],
            'revenue' => [
                'total_collected' => round($totalRevenue, 2),
                'period_collected' => round($periodRevenue, 2),
                'pending_invoices_total' => round((float) $pendingPayments, 2),
            ],
            'demo_requests' => [
                'open' => $demoRequestsOpen,
                'total' => DemoRequest::query()->count(),
            ],
            'platform_clients' => Client::query()->withoutGlobalScope('bureau')->count(),
            'platform_users' => User::query()->count(),
        ];
    }
}
