<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\ProposalStatus;
use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\ClientMatch;
use App\Models\MatchCriterion;
use App\Models\MatchHistory;
use App\Models\MatchMeeting;
use App\Models\MatchProposal;
use App\Models\MatchResponse;
use App\Models\ShortlistedProfile;
use App\Models\User;
use App\Notifications\MatchAcceptedNotification;
use App\Notifications\MatchProposalNotification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MatchmakingService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Evaluate deterministic compatibility between two clients using bureau-configured weights.
     *
     * @return array{
     *     compatibility_score: float,
     *     matched_criteria: array<int, array<string, mixed>>,
     *     unmatched_criteria: array<int, array<string, mixed>>,
     *     explanation: string,
     *     mandatory_passed: bool
     * }
     */
    public function evaluateCompatibility(Client $primary, Client $candidate, ?Collection $criteria = null): array
    {
        $primary->loadMissing(['highestEducation', 'currentOccupation', 'partnerPreference']);
        $candidate->loadMissing(['highestEducation', 'currentOccupation', 'partnerPreference']);

        $criteriaMap = $this->loadCriteriaMap($primary->bureau_id, $criteria);

        $matched = [];
        $unmatched = [];
        $totalWeight = 0.0;
        $earnedWeight = 0.0;
        $mandatoryPassed = true;

        $evaluators = [
            'age' => fn () => $this->scoreAge($primary, $candidate),
            'height' => fn () => $this->scoreHeight($primary, $candidate),
            'religion' => fn () => $this->scoreExactAttribute($primary->religion, $candidate->religion, $primary->partnerPreference?->preferred_religions, 'Religion'),
            'caste' => fn () => $this->scoreExactAttribute($primary->caste, $candidate->caste, $primary->partnerPreference?->preferred_castes, 'Caste'),
            'sub_caste' => fn () => $this->scoreExactAttribute($primary->sub_caste, $candidate->sub_caste, $primary->partnerPreference?->preferred_sub_castes, 'Sub-caste'),
            'education' => fn () => $this->scoreEducation($primary, $candidate),
            'occupation' => fn () => $this->scoreOccupation($primary, $candidate),
            'income' => fn () => $this->scoreIncome($primary, $candidate),
            'location' => fn () => $this->scoreLocation($primary, $candidate),
            'marital_status' => fn () => $this->scoreMaritalStatus($primary, $candidate),
            'manglik' => fn () => $this->scoreManglik($primary, $candidate),
            'rashi' => fn () => $this->scoreRashi($primary, $candidate),
            'partner_preferences' => fn () => $this->scoreReciprocalPreferences($primary, $candidate),
        ];

        foreach ($evaluators as $key => $evaluator) {
            $meta = $criteriaMap[$key] ?? null;
            if (! $meta || ! $meta['is_enabled'] || $meta['weight'] <= 0) {
                continue;
            }

            $weight = (float) $meta['weight'];
            $result = $evaluator();

            $entry = [
                'criterion' => $key,
                'label' => $meta['label'],
                'weight' => round($weight, 2),
                'ratio' => round($result['ratio'], 2),
                'earned' => round($weight * $result['ratio'], 2),
                'mandatory' => $meta['is_mandatory'],
                'reason' => $result['reason'],
                'primary_value' => $result['primary_value'] ?? null,
                'candidate_value' => $result['candidate_value'] ?? null,
            ];

            $totalWeight += $weight;
            $earnedWeight += ($weight * $result['ratio']);

            if ($result['ratio'] >= 0.6) {
                $matched[] = $entry;
            } else {
                $unmatched[] = $entry;
                if ($meta['is_mandatory'] && $result['ratio'] < 0.5) {
                    $mandatoryPassed = false;
                }
            }
        }

        $percentage = $totalWeight > 0 ? round(($earnedWeight / $totalWeight) * 100, 2) : 0.0;
        $percentage = max(0.0, min(100.0, $percentage));

        $matchedLabels = array_column($matched, 'label');
        $unmatchedLabels = array_column($unmatched, 'label');

        $explanation = sprintf(
            'Compatibility is %.2f%% across %d evaluated criteria. Strong alignment on: %s.%s%s',
            $percentage,
            count($matched) + count($unmatched),
            $matchedLabels !== [] ? implode(', ', $matchedLabels) : 'none',
            $unmatchedLabels !== [] ? ' Gaps or differences on: '.implode(', ', $unmatchedLabels).'.' : '',
            $mandatoryPassed ? '' : ' Note: one or more mandatory bureau criteria did not pass.',
        );

        return [
            'compatibility_score' => $percentage,
            'matched_criteria' => $matched,
            'unmatched_criteria' => $unmatched,
            'explanation' => $explanation,
            'mandatory_passed' => $mandatoryPassed,
        ];
    }

    /**
     * Find, score, persist, and rank automatic matches for a client inside the same bureau.
     *
     * @return Collection<int, ClientMatch>
     */
    public function findAutomaticMatches(
        Client $primary,
        User $actor,
        float $minScore = 0,
        int $limit = 20,
        bool $requireMandatory = false,
    ): Collection {
        $oppositeGender = match (strtolower($primary->gender)) {
            'male' => 'female',
            'female' => 'male',
            default => null,
        };

        $candidatesQuery = Client::query()
            ->where('bureau_id', $primary->bureau_id)
            ->where('id', '!=', $primary->id)
            ->whereIn('status', ['active', 'matched', 'on_hold'])
            ->with(['highestEducation', 'currentOccupation', 'partnerPreference', 'family', 'photos']);

        if ($oppositeGender !== null) {
            $candidatesQuery->where('gender', $oppositeGender);
        }

        $candidates = $candidatesQuery->get();
        $criteria = MatchCriterion::query()->where('bureau_id', $primary->bureau_id)->get();
        $effectiveMin = $minScore > 0 ? $minScore : (float) config('kartavya.matching.minimum_score', 30.0);

        $scored = [];
        foreach ($candidates as $candidate) {
            $eval = $this->evaluateCompatibility($primary, $candidate, $criteria);
            if ($eval['compatibility_score'] < $effectiveMin) {
                continue;
            }
            if ($requireMandatory && ! $eval['mandatory_passed']) {
                continue;
            }

            $scored[] = ['candidate' => $candidate, 'eval' => $eval];
        }

        usort($scored, fn (array $a, array $b) => $b['eval']['compatibility_score'] <=> $a['eval']['compatibility_score']);
        $top = array_slice($scored, 0, max(1, min(100, $limit)));

        $savedIds = [];
        DB::transaction(function () use ($top, $primary, $actor, &$savedIds): void {
            foreach ($top as $item) {
                /** @var Client $candidate */
                $candidate = $item['candidate'];
                $eval = $item['eval'];

                $existing = ClientMatch::query()
                    ->where('bureau_id', $primary->bureau_id)
                    ->where('primary_client_id', $primary->id)
                    ->where('candidate_client_id', $candidate->id)
                    ->first();

                if ($existing) {
                    $existing->update([
                        'compatibility_score' => $eval['compatibility_score'],
                        'matched_criteria' => $eval['matched_criteria'],
                        'unmatched_criteria' => $eval['unmatched_criteria'],
                        'explanation' => $eval['explanation'],
                        'evaluated_at' => now(),
                    ]);
                    $savedIds[] = $existing->id;
                } else {
                    $match = ClientMatch::query()->create([
                        'bureau_id' => $primary->bureau_id,
                        'primary_client_id' => $primary->id,
                        'candidate_client_id' => $candidate->id,
                        'match_type' => 'automatic',
                        'compatibility_score' => $eval['compatibility_score'],
                        'matched_criteria' => $eval['matched_criteria'],
                        'unmatched_criteria' => $eval['unmatched_criteria'],
                        'explanation' => $eval['explanation'],
                        'status' => MatchStatus::Suggested->value,
                        'created_by' => $actor->id,
                        'evaluated_at' => now(),
                    ]);

                    $this->logMatchHistory($match, $actor, 'auto_matched', null, $match->status, 'Generated by compatibility engine.');
                    $savedIds[] = $match->id;
                }
            }
        });

        return ClientMatch::query()
            ->with(['primaryClient.highestEducation', 'candidateClient.highestEducation', 'candidateClient.currentOccupation', 'candidateClient.family'])
            ->whereIn('id', $savedIds)
            ->orderByDesc('compatibility_score')
            ->get();
    }

    public function createManualMatch(Client $primary, Client $candidate, User $actor, ?string $notes = null): ClientMatch
    {
        if ($primary->bureau_id !== $candidate->bureau_id) {
            throw ApiException::forbidden('Cannot match clients across different bureaus.');
        }

        if ($primary->id === $candidate->id) {
            throw ApiException::unprocessable('A client cannot be matched with themselves.');
        }

        $eval = $this->evaluateCompatibility($primary, $candidate);

        return DB::transaction(function () use ($primary, $candidate, $actor, $eval, $notes): ClientMatch {
            $match = ClientMatch::query()->updateOrCreate(
                [
                    'bureau_id' => $primary->bureau_id,
                    'primary_client_id' => $primary->id,
                    'candidate_client_id' => $candidate->id,
                ],
                [
                    'match_type' => 'manual',
                    'compatibility_score' => $eval['compatibility_score'],
                    'matched_criteria' => $eval['matched_criteria'],
                    'unmatched_criteria' => $eval['unmatched_criteria'],
                    'explanation' => $eval['explanation'],
                    'status' => MatchStatus::Suggested->value,
                    'created_by' => $actor->id,
                    'evaluated_at' => now(),
                ],
            );

            $this->logMatchHistory($match, $actor, 'manual_matched', null, $match->status, $notes ?: 'Manual match created.');

            $this->activityLogger->log(
                bureauId: $primary->bureau_id,
                event: 'match.created',
                description: "Match created between {$primary->full_name} and {$candidate->full_name} ({$eval['compatibility_score']}%).",
                subject: $match,
                clientId: $primary->id,
                userId: $actor->id,
            );

            return $match->load(['primaryClient', 'candidateClient', 'histories.actor:id,name']);
        });
    }

    public function shortlist(Client $client, Client $candidate, User $actor, ?string $notes = null): ShortlistedProfile
    {
        if ($client->bureau_id !== $candidate->bureau_id) {
            throw ApiException::forbidden('Cross-tenant shortlist is forbidden.');
        }

        return DB::transaction(function () use ($client, $candidate, $actor, $notes): ShortlistedProfile {
            $match = ClientMatch::query()
                ->where('bureau_id', $client->bureau_id)
                ->where('primary_client_id', $client->id)
                ->where('candidate_client_id', $candidate->id)
                ->first();

            if (! $match) {
                $match = $this->createManualMatch($client, $candidate, $actor, 'Auto-created on shortlist.');
            }

            $oldStatus = $match->status;
            if ($match->status === MatchStatus::Suggested->value) {
                $match->update(['status' => MatchStatus::Shortlisted->value]);
                $this->logMatchHistory($match, $actor, 'shortlisted', $oldStatus, MatchStatus::Shortlisted->value, $notes);
            }

            return ShortlistedProfile::query()->updateOrCreate(
                [
                    'bureau_id' => $client->bureau_id,
                    'client_id' => $client->id,
                    'shortlisted_client_id' => $candidate->id,
                ],
                [
                    'match_id' => $match->id,
                    'added_by' => $actor->id,
                    'notes' => $notes,
                ],
            )->load(['client:id,client_code,full_name', 'shortlistedClient:id,client_code,full_name', 'clientMatch']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProposal(ClientMatch $match, array $data, User $actor): MatchProposal
    {
        return DB::transaction(function () use ($match, $data, $actor): MatchProposal {
            $proposal = MatchProposal::query()->create([
                'bureau_id' => $match->bureau_id,
                'match_id' => $match->id,
                'from_client_id' => $match->primary_client_id,
                'to_client_id' => $match->candidate_client_id,
                'proposed_by' => $actor->id,
                'status' => ProposalStatus::Sent->value,
                'message' => $data['message'] ?? null,
                'sent_at' => now(),
                'expires_at' => $data['expires_at'] ?? now()->addDays(14),
            ]);

            $oldStatus = $match->status;
            $match->update(['status' => MatchStatus::Proposed->value]);
            $this->logMatchHistory($match, $actor, 'proposal_sent', $oldStatus, MatchStatus::Proposed->value, $data['message'] ?? 'Proposal sent.');

            // Increment active membership proposals_used if applicable.
            $activeMembership = $match->primaryClient?->activeMembership;
            if ($activeMembership) {
                $activeMembership->increment('proposals_used');
            }

            $this->activityLogger->log(
                bureauId: $match->bureau_id,
                event: 'proposal.sent',
                description: "Match proposal sent for match #{$match->id}.",
                subject: $proposal,
                clientId: $match->primary_client_id,
                userId: $actor->id,
            );

            $staffToNotify = $match->candidateClient?->assignedStaff;
            if ($staffToNotify && $staffToNotify->id !== $actor->id) {
                $staffToNotify->notify(new MatchProposalNotification($proposal));
            }

            return $proposal->load(['clientMatch', 'fromClient:id,client_code,full_name', 'toClient:id,client_code,full_name', 'responses']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function respondToProposal(MatchProposal $proposal, array $data, User $actor): MatchProposal
    {
        $clientId = (int) ($data['client_id'] ?? $proposal->to_client_id);
        if (! in_array($clientId, [$proposal->from_client_id, $proposal->to_client_id], true)) {
            throw ApiException::unprocessable('Responding client must be part of this proposal.', [
                'client_id' => ['Invalid client for this proposal.'],
            ]);
        }

        return DB::transaction(function () use ($proposal, $data, $actor, $clientId): MatchProposal {
            $responseValue = (string) $data['response'];

            MatchResponse::query()->create([
                'bureau_id' => $proposal->bureau_id,
                'match_proposal_id' => $proposal->id,
                'client_id' => $clientId,
                'recorded_by' => $actor->id,
                'response' => $responseValue,
                'remarks' => $data['remarks'] ?? null,
                'responded_at' => now(),
            ]);

            $proposal->update([
                'status' => $responseValue,
                'responded_at' => now(),
            ]);

            $match = $proposal->clientMatch;
            if ($match) {
                $oldStatus = $match->status;
                $newStatus = match ($responseValue) {
                    'accepted' => MatchStatus::Accepted->value,
                    'rejected' => MatchStatus::Rejected->value,
                    default => MatchStatus::OnHold->value,
                };
                $match->update(['status' => $newStatus]);
                $this->logMatchHistory($match, $actor, "proposal_{$responseValue}", $oldStatus, $newStatus, $data['remarks'] ?? null);

                if ($responseValue === 'accepted') {
                    $ownerIds = User::query()
                        ->where('bureau_id', $proposal->bureau_id)
                        ->whereHas('roles', fn ($q) => $q->whereIn('name', ['bureau_owner', 'matchmaking_manager']))
                        ->get();
                    foreach ($ownerIds as $recipient) {
                        $recipient->notify(new MatchAcceptedNotification($proposal));
                    }
                }
            }

            $this->auditLogger->log(
                'proposal.responded',
                $proposal,
                null,
                ['response' => $responseValue, 'client_id' => $clientId],
                $proposal->bureau_id,
                $actor->id,
            );

            return $proposal->fresh(['clientMatch', 'fromClient:id,client_code,full_name', 'toClient:id,client_code,full_name', 'responses.client:id,full_name']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function scheduleMeeting(ClientMatch $match, array $data, User $actor): MatchMeeting
    {
        return DB::transaction(function () use ($match, $data, $actor): MatchMeeting {
            if (! empty($data['match_proposal_id'])) {
                $validProposal = MatchProposal::query()
                    ->where('id', (int) $data['match_proposal_id'])
                    ->where('match_id', $match->id)
                    ->exists();
                if (! $validProposal) {
                    throw ApiException::unprocessable('Proposal does not belong to this match.');
                }
            }

            $meeting = MatchMeeting::query()->create([
                'bureau_id' => $match->bureau_id,
                'match_id' => $match->id,
                'match_proposal_id' => $data['match_proposal_id'] ?? null,
                'title' => $data['title'],
                'scheduled_at' => $data['scheduled_at'],
                'mode' => $data['mode'] ?? 'in_person',
                'location' => $data['location'] ?? null,
                'meeting_link' => $data['meeting_link'] ?? null,
                'status' => 'scheduled',
                'scheduled_by' => $actor->id,
                'agenda' => $data['agenda'] ?? null,
            ]);

            $oldStatus = $match->status;
            $match->update(['status' => MatchStatus::MeetingScheduled->value]);
            $this->logMatchHistory($match, $actor, 'meeting_scheduled', $oldStatus, MatchStatus::MeetingScheduled->value, $data['title']);

            return $meeting->load(['clientMatch', 'scheduler:id,name']);
        });
    }

    private function logMatchHistory(
        ClientMatch $match,
        User $actor,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $notes = null,
    ): void {
        MatchHistory::query()->create([
            'bureau_id' => $match->bureau_id,
            'match_id' => $match->id,
            'actor_id' => $actor->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
        ]);
    }

    /**
     * @return array<string, array{label: string, weight: float, is_enabled: bool, is_mandatory: bool}>
     */
    private function loadCriteriaMap(int $bureauId, ?Collection $criteria = null): array
    {
        $rows = $criteria ?? MatchCriterion::query()->withoutGlobalScope('bureau')->where('bureau_id', $bureauId)->get();

        if ($rows->isNotEmpty()) {
            $map = [];
            foreach ($rows as $row) {
                $map[$row->criterion_key] = [
                    'label' => $row->label,
                    'weight' => (float) $row->weight,
                    'is_enabled' => (bool) $row->is_enabled,
                    'is_mandatory' => (bool) $row->is_mandatory,
                ];
            }

            return $map;
        }

        $defaults = config('kartavya.matching.default_weights', []);
        $map = [];
        foreach ($defaults as $key => $weight) {
            $map[$key] = [
                'label' => ucwords(str_replace('_', ' ', $key)),
                'weight' => (float) $weight,
                'is_enabled' => true,
                'is_mandatory' => in_array($key, ['religion', 'marital_status'], true),
            ];
        }

        return $map;
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreAge(Client $primary, Client $candidate): array
    {
        $candAge = $candidate->computedAge();
        $primAge = $primary->computedAge();
        $pref = $primary->partnerPreference;

        if ($candAge === null) {
            return ['ratio' => 0.3, 'reason' => 'Candidate age not specified.', 'primary_value' => $primAge, 'candidate_value' => null];
        }

        if ($pref && ($pref->min_age !== null || $pref->max_age !== null)) {
            $min = $pref->min_age ?? 18;
            $max = $pref->max_age ?? 80;
            if ($candAge >= $min && $candAge <= $max) {
                return ['ratio' => 1.0, 'reason' => "Candidate age ({$candAge}) falls inside preferred range ({$min}-{$max}).", 'primary_value' => "{$min}-{$max}", 'candidate_value' => $candAge];
            }
            $distance = $candAge < $min ? $min - $candAge : $candAge - $max;
            $ratio = max(0.0, 1.0 - ($distance * 0.2));

            return ['ratio' => $ratio, 'reason' => "Candidate age ({$candAge}) is {$distance} year(s) outside preferred range ({$min}-{$max}).", 'primary_value' => "{$min}-{$max}", 'candidate_value' => $candAge];
        }

        if ($primAge === null) {
            return ['ratio' => 0.5, 'reason' => 'Primary age not specified for default comparison.', 'primary_value' => null, 'candidate_value' => $candAge];
        }

        $diff = abs($primAge - $candAge);
        $ratio = match (true) {
            $diff <= 4 => 1.0,
            $diff <= 6 => 0.75,
            $diff <= 9 => 0.45,
            default => 0.15,
        };

        return ['ratio' => $ratio, 'reason' => "Age difference is {$diff} year(s).", 'primary_value' => $primAge, 'candidate_value' => $candAge];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreHeight(Client $primary, Client $candidate): array
    {
        $candHeight = $candidate->height_cm;
        $primHeight = $primary->height_cm;
        $pref = $primary->partnerPreference;

        if ($candHeight === null) {
            return ['ratio' => 0.4, 'reason' => 'Candidate height not specified.', 'primary_value' => $primHeight, 'candidate_value' => null];
        }

        if ($pref && ($pref->min_height_cm !== null || $pref->max_height_cm !== null)) {
            $min = $pref->min_height_cm ?? 120;
            $max = $pref->max_height_cm ?? 230;
            if ($candHeight >= $min && $candHeight <= $max) {
                return ['ratio' => 1.0, 'reason' => "Height ({$candHeight} cm) matches preferred range ({$min}-{$max} cm).", 'primary_value' => "{$min}-{$max} cm", 'candidate_value' => "{$candHeight} cm"];
            }
            $distance = $candHeight < $min ? $min - $candHeight : $candHeight - $max;
            $ratio = max(0.0, 1.0 - ($distance / 25.0));

            return ['ratio' => $ratio, 'reason' => "Height ({$candHeight} cm) is {$distance} cm outside preferred range.", 'primary_value' => "{$min}-{$max} cm", 'candidate_value' => "{$candHeight} cm"];
        }

        if ($primHeight === null) {
            return ['ratio' => 0.5, 'reason' => 'Primary height not specified.', 'primary_value' => null, 'candidate_value' => "{$candHeight} cm"];
        }

        $diff = abs($primHeight - $candHeight);
        $ratio = $diff <= 15 ? 1.0 : ($diff <= 25 ? 0.65 : 0.3);

        return ['ratio' => $ratio, 'reason' => "Height difference is {$diff} cm.", 'primary_value' => "{$primHeight} cm", 'candidate_value' => "{$candHeight} cm"];
    }

    /**
     * @param  array<int, string>|null  $preferredList
     * @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed}
     */
    private function scoreExactAttribute(?string $primVal, ?string $candVal, ?array $preferredList, string $label): array
    {
        $candNorm = strtolower(trim((string) $candVal));
        $primNorm = strtolower(trim((string) $primVal));

        if ($preferredList !== null && $preferredList !== []) {
            $normPrefs = array_map(fn ($v) => strtolower(trim((string) $v)), $preferredList);
            if ($candNorm !== '' && in_array($candNorm, $normPrefs, true)) {
                return ['ratio' => 1.0, 'reason' => "{$label} '{$candVal}' matches partner preference.", 'primary_value' => implode(', ', $preferredList), 'candidate_value' => $candVal];
            }

            return ['ratio' => 0.0, 'reason' => "{$label} '{$candVal}' is outside preferred list.", 'primary_value' => implode(', ', $preferredList), 'candidate_value' => $candVal];
        }

        if ($primNorm === '' || $candNorm === '') {
            return ['ratio' => 0.5, 'reason' => "{$label} information incomplete.", 'primary_value' => $primVal, 'candidate_value' => $candVal];
        }

        if ($primNorm === $candNorm) {
            return ['ratio' => 1.0, 'reason' => "Same {$label} ({$candVal}).", 'primary_value' => $primVal, 'candidate_value' => $candVal];
        }

        return ['ratio' => 0.0, 'reason' => "Different {$label} ({$primVal} vs {$candVal}).", 'primary_value' => $primVal, 'candidate_value' => $candVal];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreEducation(Client $primary, Client $candidate): array
    {
        $hierarchy = config('kartavya.matching.education_hierarchy', []);
        $primLevel = strtolower((string) ($primary->highestEducation?->education_level ?? ''));
        $candLevel = strtolower((string) ($candidate->highestEducation?->education_level ?? ''));
        $prefEducations = $primary->partnerPreference?->preferred_educations;

        if ($prefEducations && $candLevel !== '') {
            $normPrefs = array_map(fn ($v) => strtolower(trim((string) $v)), $prefEducations);
            if (in_array($candLevel, $normPrefs, true)) {
                return ['ratio' => 1.0, 'reason' => "Education '{$candLevel}' matches partner preference.", 'primary_value' => implode(', ', $prefEducations), 'candidate_value' => $candLevel];
            }
        }

        if ($primLevel === '' || $candLevel === '') {
            return ['ratio' => 0.5, 'reason' => 'Education level missing on one or both profiles.', 'primary_value' => $primLevel ?: null, 'candidate_value' => $candLevel ?: null];
        }

        $pRank = $hierarchy[$primLevel] ?? 3;
        $cRank = $hierarchy[$candLevel] ?? 3;
        $diff = abs($pRank - $cRank);
        $ratio = match (true) {
            $diff === 0 => 1.0,
            $diff === 1 => 0.8,
            $diff === 2 => 0.45,
            default => 0.2,
        };

        return ['ratio' => $ratio, 'reason' => "Education tier comparison: {$primLevel} vs {$candLevel}.", 'primary_value' => $primLevel, 'candidate_value' => $candLevel];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreOccupation(Client $primary, Client $candidate): array
    {
        $primOcc = strtolower(trim((string) ($primary->currentOccupation?->occupation ?? '')));
        $candOcc = strtolower(trim((string) ($candidate->currentOccupation?->occupation ?? '')));
        $primCat = strtolower(trim((string) ($primary->currentOccupation?->occupation_category ?? '')));
        $candCat = strtolower(trim((string) ($candidate->currentOccupation?->occupation_category ?? '')));
        $prefs = $primary->partnerPreference?->preferred_occupations;

        if ($prefs && $candOcc !== '') {
            foreach ($prefs as $p) {
                $pNorm = strtolower(trim((string) $p));
                if ($pNorm !== '' && (str_contains($candOcc, $pNorm) || $candCat === $pNorm)) {
                    return ['ratio' => 1.0, 'reason' => "Occupation '{$candidate->currentOccupation?->occupation}' matches preference.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $candidate->currentOccupation?->occupation];
                }
            }

            return ['ratio' => 0.2, 'reason' => "Occupation '{$candidate->currentOccupation?->occupation}' does not match preferred occupations.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $candidate->currentOccupation?->occupation];
        }

        if ($primOcc === '' || $candOcc === '') {
            return ['ratio' => 0.5, 'reason' => 'Occupation details incomplete.', 'primary_value' => $primOcc ?: null, 'candidate_value' => $candOcc ?: null];
        }

        if ($primOcc === $candOcc || ($primCat !== '' && $primCat === $candCat)) {
            return ['ratio' => 1.0, 'reason' => 'Compatible occupation background.', 'primary_value' => $primary->currentOccupation?->occupation, 'candidate_value' => $candidate->currentOccupation?->occupation];
        }

        return ['ratio' => 0.65, 'reason' => 'Different occupation domains (acceptable without strict preference).', 'primary_value' => $primary->currentOccupation?->occupation, 'candidate_value' => $candidate->currentOccupation?->occupation];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreIncome(Client $primary, Client $candidate): array
    {
        $candIncome = $candidate->currentOccupation?->annual_income !== null ? (float) $candidate->currentOccupation->annual_income : null;
        $primIncome = $primary->currentOccupation?->annual_income !== null ? (float) $primary->currentOccupation->annual_income : null;
        $prefMin = $primary->partnerPreference?->min_annual_income !== null ? (float) $primary->partnerPreference->min_annual_income : null;

        if ($candIncome === null) {
            return ['ratio' => 0.4, 'reason' => 'Candidate annual income not specified.', 'primary_value' => $prefMin ?? $primIncome, 'candidate_value' => null];
        }

        if ($prefMin !== null && $prefMin > 0) {
            if ($candIncome >= $prefMin) {
                return ['ratio' => 1.0, 'reason' => "Candidate income meets minimum preference (≥ {$prefMin}).", 'primary_value' => $prefMin, 'candidate_value' => $candIncome];
            }
            $ratio = max(0.0, min(0.9, $candIncome / $prefMin));

            return ['ratio' => $ratio, 'reason' => "Candidate income ({$candIncome}) is below preferred minimum ({$prefMin}).", 'primary_value' => $prefMin, 'candidate_value' => $candIncome];
        }

        if ($primIncome === null || $primIncome <= 0) {
            return ['ratio' => 0.6, 'reason' => 'No income preference specified.', 'primary_value' => null, 'candidate_value' => $candIncome];
        }

        $max = max($primIncome, $candIncome);
        $min = min($primIncome, $candIncome);
        $ratio = $max > 0 ? max(0.35, min(1.0, ($min / $max) + 0.25)) : 0.7;

        return ['ratio' => $ratio, 'reason' => 'Relative annual income alignment evaluated.', 'primary_value' => $primIncome, 'candidate_value' => $candIncome];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreLocation(Client $primary, Client $candidate): array
    {
        $pref = $primary->partnerPreference;
        $candDistrict = strtolower(trim((string) $candidate->district));
        $candState = strtolower(trim((string) $candidate->state));

        if ($pref && ! empty($pref->preferred_districts)) {
            $districts = array_map(fn ($v) => strtolower(trim((string) $v)), $pref->preferred_districts);
            if ($candDistrict !== '' && in_array($candDistrict, $districts, true)) {
                return ['ratio' => 1.0, 'reason' => "District '{$candidate->district}' matches preference.", 'primary_value' => implode(', ', $pref->preferred_districts), 'candidate_value' => $candidate->district];
            }
        }

        if ($pref && ! empty($pref->preferred_states)) {
            $states = array_map(fn ($v) => strtolower(trim((string) $v)), $pref->preferred_states);
            if ($candState !== '' && in_array($candState, $states, true)) {
                return ['ratio' => 0.85, 'reason' => "State '{$candidate->state}' matches preference.", 'primary_value' => implode(', ', $pref->preferred_states), 'candidate_value' => $candidate->state];
            }

            return ['ratio' => 0.15, 'reason' => "Location '{$candidate->district}, {$candidate->state}' outside preferred states.", 'primary_value' => implode(', ', $pref->preferred_states), 'candidate_value' => "{$candidate->district}, {$candidate->state}"];
        }

        if ($candDistrict !== '' && $candDistrict === strtolower(trim((string) $primary->district))) {
            return ['ratio' => 1.0, 'reason' => "Same district ({$candidate->district}).", 'primary_value' => $primary->district, 'candidate_value' => $candidate->district];
        }

        if ($candState !== '' && $candState === strtolower(trim((string) $primary->state))) {
            return ['ratio' => 0.75, 'reason' => "Same state ({$candidate->state}).", 'primary_value' => $primary->state, 'candidate_value' => $candidate->state];
        }

        if ($candState === '' && strtolower(trim((string) $primary->state)) === '') {
            return ['ratio' => 0.5, 'reason' => 'Location data incomplete.', 'primary_value' => null, 'candidate_value' => null];
        }

        return ['ratio' => 0.25, 'reason' => "Different state ({$primary->state} vs {$candidate->state}).", 'primary_value' => $primary->state, 'candidate_value' => $candidate->state];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreMaritalStatus(Client $primary, Client $candidate): array
    {
        return $this->scoreExactAttribute(
            $primary->marital_status,
            $candidate->marital_status,
            $primary->partnerPreference?->preferred_marital_statuses,
            'Marital status',
        );
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreManglik(Client $primary, Client $candidate): array
    {
        $p = strtolower(trim((string) $primary->manglik_status));
        $c = strtolower(trim((string) $candidate->manglik_status));
        $prefs = $primary->partnerPreference?->preferred_manglik_statuses;

        if ($prefs && $c !== '') {
            $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $prefs);

            return in_array($c, $norm, true)
                ? ['ratio' => 1.0, 'reason' => "Manglik status '{$c}' matches preference.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $c]
                : ['ratio' => 0.0, 'reason' => "Manglik status '{$c}' does not match preference.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $c];
        }

        if ($p === '' || $p === 'unknown' || $c === '' || $c === 'unknown') {
            return ['ratio' => 0.5, 'reason' => 'Manglik status unknown on one or both profiles.', 'primary_value' => $p, 'candidate_value' => $c];
        }

        if ($p === $c) {
            return ['ratio' => 1.0, 'reason' => "Matching manglik status ({$p}).", 'primary_value' => $p, 'candidate_value' => $c];
        }

        if ($p === 'anshik_manglik' || $c === 'anshik_manglik') {
            return ['ratio' => 0.65, 'reason' => 'Partial (anshik) manglik compatibility.', 'primary_value' => $p, 'candidate_value' => $c];
        }

        return ['ratio' => 0.0, 'reason' => "Manglik mismatch ({$p} vs {$c}).", 'primary_value' => $p, 'candidate_value' => $c];
    }

    /** @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed} */
    private function scoreRashi(Client $primary, Client $candidate): array
    {
        $p = strtolower(trim((string) $primary->rashi));
        $c = strtolower(trim((string) $candidate->rashi));
        $prefs = $primary->partnerPreference?->preferred_rashis;

        if ($prefs && $c !== '') {
            $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $prefs);

            return in_array($c, $norm, true)
                ? ['ratio' => 1.0, 'reason' => "Rashi '{$candidate->rashi}' matches preference.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $candidate->rashi]
                : ['ratio' => 0.2, 'reason' => "Rashi '{$candidate->rashi}' is not in preferred list.", 'primary_value' => implode(', ', $prefs), 'candidate_value' => $candidate->rashi];
        }

        if ($p === '' || $c === '') {
            return ['ratio' => 0.5, 'reason' => 'Rashi not provided for one or both profiles.', 'primary_value' => $primary->rashi, 'candidate_value' => $candidate->rashi];
        }

        $friendly = config('kartavya.matching.rashi_friendly_groups', []);
        if ($p === $c || in_array($c, $friendly[$p] ?? [], true)) {
            return ['ratio' => 1.0, 'reason' => "Harmonious rashi pairing ({$primary->rashi} & {$candidate->rashi}).", 'primary_value' => $primary->rashi, 'candidate_value' => $candidate->rashi];
        }

        return ['ratio' => 0.4, 'reason' => "Neutral rashi pairing ({$primary->rashi} & {$candidate->rashi}).", 'primary_value' => $primary->rashi, 'candidate_value' => $candidate->rashi];
    }

    /**
     * Evaluate whether the primary client also satisfies the candidate's preferences (bidirectional check).
     *
     * @return array{ratio: float, reason: string, primary_value: mixed, candidate_value: mixed}
     */
    private function scoreReciprocalPreferences(Client $primary, Client $candidate): array
    {
        $candPref = $candidate->partnerPreference;
        if (! $candPref) {
            return ['ratio' => 0.7, 'reason' => 'Candidate has not set restrictive partner preferences.', 'primary_value' => null, 'candidate_value' => null];
        }

        $checks = [];
        $primAge = $primary->computedAge();
        if ($primAge !== null && ($candPref->min_age !== null || $candPref->max_age !== null)) {
            $checks[] = ($primAge >= ($candPref->min_age ?? 18) && $primAge <= ($candPref->max_age ?? 80)) ? 1.0 : 0.0;
        }
        if ($primary->religion && ! empty($candPref->preferred_religions)) {
            $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $candPref->preferred_religions);
            $checks[] = in_array(strtolower(trim($primary->religion)), $norm, true) ? 1.0 : 0.0;
        }
        if ($primary->marital_status && ! empty($candPref->preferred_marital_statuses)) {
            $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $candPref->preferred_marital_statuses);
            $checks[] = in_array(strtolower(trim($primary->marital_status)), $norm, true) ? 1.0 : 0.0;
        }
        if ($primary->state && ! empty($candPref->preferred_states)) {
            $norm = array_map(fn ($v) => strtolower(trim((string) $v)), $candPref->preferred_states);
            $checks[] = in_array(strtolower(trim($primary->state)), $norm, true) ? 1.0 : 0.0;
        }

        if ($checks === []) {
            return ['ratio' => 0.7, 'reason' => 'Insufficient candidate preference filters for reciprocal check.', 'primary_value' => null, 'candidate_value' => null];
        }

        $avg = array_sum($checks) / count($checks);

        return [
            'ratio' => $avg,
            'reason' => sprintf('Primary profile satisfies %d/%d of candidate preferences.', (int) array_sum($checks), count($checks)),
            'primary_value' => null,
            'candidate_value' => null,
        ];
    }
}
