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
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MatchmakingAndCrmTest extends TestCase
{
    use RefreshDatabase;

    private User $matchmaker;

    private Client $male;

    private Client $female;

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
            $bureau = Bureau::factory()->create();
            BureauSubscription::query()->create([
                'bureau_id' => $bureau->id, 'subscription_plan_id' => $plan->id,
                'status' => 'active', 'starts_at' => now()->subDay(), 'ends_at' => now()->addDays(29),
                'price_snapshot' => 4999, 'currency' => 'INR', 'limits_snapshot' => $plan->limitsSnapshot(),
            ]);
            $this->matchmaker = User::query()->create([
                'bureau_id' => $bureau->id, 'name' => 'Matchmaker', 'email' => 'mm@match.test',
                'password' => Hash::make('Password@123'), 'is_active' => true,
            ]);
            $this->matchmaker->assignRole(RoleName::MatchmakingManager);

            $this->male = Client::factory()->create([
                'bureau_id' => $bureau->id, 'gender' => 'male', 'religion' => 'Hindu', 'caste' => 'Brahmin',
                'marital_status' => 'never_married', 'manglik_status' => 'non_manglik', 'state' => 'Maharashtra', 'district' => 'Pune',
                'date_of_birth' => now()->subYears(29)->format('Y-m-d'), 'assigned_staff_id' => $this->matchmaker->id,
            ]);
            $this->female = Client::factory()->create([
                'bureau_id' => $bureau->id, 'gender' => 'female', 'religion' => 'Hindu', 'caste' => 'Brahmin',
                'marital_status' => 'never_married', 'manglik_status' => 'non_manglik', 'state' => 'Maharashtra', 'district' => 'Pune',
                'date_of_birth' => now()->subYears(26)->format('Y-m-d'), 'assigned_staff_id' => $this->matchmaker->id,
            ]);
        });
    }

    public function test_auto_match_proposal_accept_meeting_and_shortlist_workflow(): void
    {
        $token = $this->matchmaker->createToken('mm')->plainTextToken;

        $auto = $this->withToken($token)->postJson('/api/v1/matches/automatic', [
            'client_id' => $this->male->id,
            'min_score' => 50,
            'limit' => 10,
        ])->assertOk()->assertJsonCount(1, 'data');

        $matchId = $auto->json('data.0.id');

        $this->withToken($token)->postJson('/api/v1/matches/shortlists', [
            'client_id' => $this->male->id,
            'shortlisted_client_id' => $this->female->id,
            'notes' => 'Very promising family match',
        ])->assertCreated();

        $proposal = $this->withToken($token)->postJson('/api/v1/match-proposals', [
            'match_id' => $matchId,
            'message' => 'Please review biodata.',
        ])->assertCreated();

        $proposalId = $proposal->json('data.id');

        $this->withToken($token)->postJson("/api/v1/match-proposals/{$proposalId}/respond", [
            'client_id' => $this->female->id,
            'response' => 'accepted',
            'remarks' => 'Interested in meeting.',
        ])->assertOk()->assertJsonPath('data.status', 'accepted');

        $this->withToken($token)->postJson("/api/v1/matches/{$matchId}/meetings", [
            'match_proposal_id' => $proposalId,
            'title' => 'First Family Call',
            'scheduled_at' => now()->addDays(2)->toIso8601String(),
            'mode' => 'video',
        ])->assertCreated();

        $this->withToken($token)->getJson("/api/v1/matches/{$matchId}")
            ->assertOk()
            ->assertJsonPath('data.status', 'meeting_scheduled');
    }

    public function test_tasks_followups_and_scheduled_reminder_command(): void
    {
        $token = $this->matchmaker->createToken('mm')->plainTextToken;

        $task = $this->withToken($token)->postJson('/api/v1/tasks', [
            'client_id' => $this->male->id,
            'assigned_to' => $this->matchmaker->id,
            'title' => 'Call parents for horoscope check',
            'priority' => 'high',
            'due_at' => now()->subHour()->toIso8601String(),
            'reminder_at' => now()->subMinutes(10)->toIso8601String(),
        ])->assertCreated();

        $taskId = $task->json('data.id');

        $this->withToken($token)->getJson('/api/v1/tasks?overdue=1')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withToken($token)->postJson("/api/v1/tasks/{$taskId}/comments", [
            'comment' => 'Left voicemail, will retry.',
        ])->assertCreated();

        $this->withToken($token)->postJson('/api/v1/follow-ups', [
            'client_id' => $this->female->id,
            'subject' => 'Confirm Saturday meeting',
            'channel' => 'whatsapp',
            'scheduled_at' => now()->addHour()->toIso8601String(),
            'reminder_at' => now()->subMinute()->toIso8601String(),
        ])->assertCreated();

        $this->artisan('kartavya:send-due-reminders')->assertSuccessful();

        $this->withToken($token)->getJson('/api/v1/notifications?unread_only=1')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 2);

        $this->withToken($token)->postJson("/api/v1/tasks/{$taskId}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');
    }
}
