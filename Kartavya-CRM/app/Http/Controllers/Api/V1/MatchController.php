<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\ClientMatchResource;
use App\Http\Resources\MatchProposalResource;
use App\Models\Client;
use App\Models\ClientMatch;
use App\Models\MatchCriterion;
use App\Models\MatchMeeting;
use App\Models\MatchProposal;
use App\Models\ShortlistedProfile;
use App\Services\MatchmakingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MatchController extends ApiController
{
    public function __construct(private readonly MatchmakingService $matchmaking) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ClientMatch::class);

        $query = ClientMatch::query()
            ->with(['primaryClient.highestEducation', 'candidateClient.highestEducation', 'candidateClient.currentOccupation']);

        if ($request->filled('primary_client_id')) {
            $query->where('primary_client_id', (int) $request->query('primary_client_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('min_score')) {
            $query->where('compatibility_score', '>=', (float) $request->query('min_score'));
        }
        if ($request->filled('match_type')) {
            $query->where('match_type', $request->query('match_type'));
        }

        $matches = $query->orderByDesc('compatibility_score')->paginate((int) $request->query('per_page', 15));

        return $this->paginated(ClientMatchResource::collection($matches), 'Matches retrieved.');
    }

    public function show(ClientMatch $match): JsonResponse
    {
        $this->authorize('view', $match);

        $match->load([
            'primaryClient.highestEducation',
            'primaryClient.currentOccupation',
            'primaryClient.family',
            'candidateClient.highestEducation',
            'candidateClient.currentOccupation',
            'candidateClient.family',
            'proposals.responses',
            'meetings',
            'histories.actor:id,name',
        ]);

        return $this->ok(new ClientMatchResource($match), 'Match retrieved.');
    }

    public function runAutomatic(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'min_score' => ['nullable', 'numeric', 'between:0,100'],
            'limit' => ['nullable', 'integer', 'between:1,100'],
            'require_mandatory' => ['nullable', 'boolean'],
        ]);

        $client = Client::query()->findOrFail((int) $validated['client_id']);
        $matches = $this->matchmaking->findAutomaticMatches(
            primary: $client,
            actor: $request->user(),
            minScore: (float) ($validated['min_score'] ?? 0),
            limit: (int) ($validated['limit'] ?? 20),
            requireMandatory: (bool) ($validated['require_mandatory'] ?? false),
        );

        return $this->ok(ClientMatchResource::collection($matches), 'Automatic matchmaking completed.');
    }

    public function storeManual(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'primary_client_id' => ['required', 'integer'],
            'candidate_client_id' => ['required', 'integer', 'different:primary_client_id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $primary = Client::query()->findOrFail((int) $validated['primary_client_id']);
        $candidate = Client::query()->findOrFail((int) $validated['candidate_client_id']);

        $match = $this->matchmaking->createManualMatch($primary, $candidate, $request->user(), $validated['notes'] ?? null);

        return $this->created(new ClientMatchResource($match), 'Manual match created.');
    }

    public function shortlist(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'shortlisted_client_id' => ['required', 'integer', 'different:client_id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $client = Client::query()->findOrFail((int) $validated['client_id']);
        $candidate = Client::query()->findOrFail((int) $validated['shortlisted_client_id']);

        $shortlist = $this->matchmaking->shortlist($client, $candidate, $request->user(), $validated['notes'] ?? null);

        return $this->created($shortlist, 'Profile shortlisted.');
    }

    public function shortlists(Request $request): JsonResponse
    {
        $query = ShortlistedProfile::query()->with([
            'client:id,client_code,full_name',
            'shortlistedClient:id,client_code,full_name,age,gender,religion,caste,district',
            'clientMatch:id,compatibility_score,status',
        ]);

        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 15)), 'Shortlisted profiles retrieved.');
    }

    public function criteria(): JsonResponse
    {
        $criteria = MatchCriterion::query()->orderByDesc('weight')->get();

        return $this->ok($criteria, 'Match criteria retrieved.');
    }

    public function updateCriteria(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'criteria' => ['required', 'array', 'min:1'],
            'criteria.*.criterion_key' => ['required', 'string', 'max:60'],
            'criteria.*.weight' => ['required', 'numeric', 'between:0,100'],
            'criteria.*.is_enabled' => ['required', 'boolean'],
            'criteria.*.is_mandatory' => ['nullable', 'boolean'],
            'criteria.*.label' => ['nullable', 'string', 'max:100'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        foreach ($validated['criteria'] as $row) {
            MatchCriterion::query()->updateOrCreate(
                ['bureau_id' => $bureauId, 'criterion_key' => $row['criterion_key']],
                [
                    'label' => $row['label'] ?? ucwords(str_replace('_', ' ', $row['criterion_key'])),
                    'weight' => $row['weight'],
                    'is_enabled' => $row['is_enabled'],
                    'is_mandatory' => (bool) ($row['is_mandatory'] ?? false),
                ],
            );
        }

        return $this->ok(MatchCriterion::query()->orderByDesc('weight')->get(), 'Match criteria updated.');
    }

    public function proposals(Request $request): JsonResponse
    {
        $query = MatchProposal::query()->with(['fromClient:id,client_code,full_name', 'toClient:id,client_code,full_name', 'clientMatch:id,compatibility_score,status', 'responses']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('match_id')) {
            $query->where('match_id', (int) $request->query('match_id'));
        }

        return $this->paginated(MatchProposalResource::collection($query->latest()->paginate((int) $request->query('per_page', 15))), 'Match proposals retrieved.');
    }

    public function storeProposal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'match_id' => ['required', 'integer'],
            'message' => ['nullable', 'string', 'max:2000'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $match = ClientMatch::query()->with(['primaryClient.activeMembership', 'candidateClient.assignedStaff'])->findOrFail((int) $validated['match_id']);
        $proposal = $this->matchmaking->createProposal($match, $validated, $request->user());

        return $this->created(new MatchProposalResource($proposal), 'Match proposal created.');
    }

    public function respondProposal(Request $request, MatchProposal $proposal): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'integer'],
            'response' => ['required', 'in:accepted,rejected,needs_discussion'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $updated = $this->matchmaking->respondToProposal($proposal, $validated, $request->user());

        return $this->ok(new MatchProposalResource($updated), 'Proposal response recorded.');
    }

    public function meetings(Request $request): JsonResponse
    {
        $query = MatchMeeting::query()->with(['clientMatch.primaryClient:id,full_name', 'clientMatch.candidateClient:id,full_name', 'scheduler:id,name']);
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->orderBy('scheduled_at')->paginate((int) $request->query('per_page', 15)), 'Match meetings retrieved.');
    }

    public function scheduleMeeting(Request $request, ClientMatch $match): JsonResponse
    {
        $validated = $request->validate([
            'match_proposal_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'mode' => ['nullable', 'in:in_person,video,phone'],
            'location' => ['nullable', 'string', 'max:255'],
            'meeting_link' => ['nullable', 'url', 'max:255'],
            'agenda' => ['nullable', 'string', 'max:2000'],
        ]);

        $meeting = $this->matchmaking->scheduleMeeting($match, $validated, $request->user());

        return $this->created($meeting, 'Match meeting scheduled.');
    }

    public function updateMeeting(Request $request, MatchMeeting $meeting): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:scheduled,completed,cancelled,rescheduled'],
            'scheduled_at' => ['sometimes', 'date'],
            'location' => ['nullable', 'string', 'max:255'],
            'outcome_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $meeting->update($validated);

        return $this->ok($meeting->fresh(), 'Meeting updated.');
    }

    public function updateProposal(Request $request, MatchProposal $proposal): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,sent,accepted,rejected,needs_discussion,expired,withdrawn,shortlisted,family_review,meeting_scheduled,declined'],
            'note' => ['nullable', 'string', 'max:2000'],
            'message' => ['nullable', 'string', 'max:2000'],
            'meeting_at' => ['nullable', 'date'],
            'meeting_location' => ['nullable', 'string', 'max:255'],
        ]);

        if (isset($validated['status'])) {
            $mapped = match ($validated['status']) {
                'declined' => 'rejected',
                'family_review', 'shortlisted' => 'needs_discussion',
                'meeting_scheduled' => 'accepted',
                default => $validated['status'],
            };

            $proposal->update([
                'status' => $mapped,
                'responded_at' => in_array($mapped, ['accepted', 'rejected', 'needs_discussion'], true) ? now() : $proposal->responded_at,
                'message' => $validated['message'] ?? $proposal->message,
            ]);

            if ($proposal->clientMatch) {
                $matchStatus = match ($mapped) {
                    'accepted' => ! empty($validated['meeting_at']) ? 'meeting_scheduled' : 'accepted',
                    'rejected' => 'rejected',
                    'needs_discussion' => 'on_hold',
                    default => $proposal->clientMatch->status,
                };
                $proposal->clientMatch->update(['status' => $matchStatus]);
                $proposal->clientMatch->histories()->create([
                    'bureau_id' => $proposal->bureau_id,
                    'actor_id' => $request->user()->id,
                    'action' => 'proposal_updated',
                    'to_status' => $matchStatus,
                    'notes' => $validated['note'] ?? null,
                ]);
            }
        }

        if (! empty($validated['meeting_at']) && $proposal->clientMatch) {
            $proposal->clientMatch->meetings()->create([
                'bureau_id' => $proposal->bureau_id,
                'match_proposal_id' => $proposal->id,
                'title' => 'Family Introduction Meeting',
                'scheduled_at' => $validated['meeting_at'],
                'mode' => 'in_person',
                'location' => $validated['meeting_location'] ?? null,
                'status' => 'scheduled',
                'scheduled_by' => $request->user()->id,
            ]);
        }

        return $this->ok(new MatchProposalResource($proposal->fresh(['clientMatch.histories.actor:id,name', 'clientMatch.meetings', 'fromClient:id,client_code,full_name', 'toClient:id,client_code,full_name', 'responses'])), 'Proposal updated.');
    }

    public function forClient(Client $client): JsonResponse
    {
        $shortlistedIds = ShortlistedProfile::query()
            ->where('client_id', $client->id)
            ->pluck('shortlisted_client_id')
            ->all();

        $matches = ClientMatch::query()
            ->where('primary_client_id', $client->id)
            ->with([
                'candidateClient.highestEducation',
                'candidateClient.currentOccupation',
                'candidateClient.family',
                'candidateClient.photos',
                'candidateClient.activeMembership.plan',
                'proposals' => fn ($q) => $q->latest(),
                'meetings' => fn ($q) => $q->latest('scheduled_at'),
            ])
            ->orderByDesc('compatibility_score')
            ->get()
            ->map(function (ClientMatch $m) use ($shortlistedIds) {
                $m->setAttribute('is_shortlisted', in_array($m->candidate_client_id, $shortlistedIds, true));

                return $m;
            });

        return $this->ok($matches, 'Client matches retrieved.');
    }
}
