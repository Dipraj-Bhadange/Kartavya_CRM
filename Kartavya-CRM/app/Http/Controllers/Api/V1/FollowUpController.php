<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\FollowUp;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowUpController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = FollowUp::query()->with(['client:id,client_code,full_name,mobile', 'assignee:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', (int) $request->query('assigned_to'));
        }
        if ($request->boolean('today')) {
            $query->whereDate('scheduled_at', today());
        }
        if ($request->boolean('overdue')) {
            $query->where('status', 'pending')->where('scheduled_at', '<', now());
        }

        return $this->ok($query->orderBy('scheduled_at')->paginate((int) $request->query('per_page', 15)), 'Follow-ups retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'task_id' => ['nullable', 'integer'],
            'channel' => ['nullable', 'in:call,whatsapp,sms,email,in_person'],
            'subject' => ['required', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'scheduled_at' => ['required', 'date'],
            'reminder_at' => ['nullable', 'date'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        if (! Client::query()->where('bureau_id', $bureauId)->where('id', (int) $validated['client_id'])->exists()) {
            throw ApiException::unprocessable('Client does not belong to this bureau.', ['client_id' => ['Invalid client.']]);
        }
        if (! empty($validated['assigned_to']) && ! User::query()->where('bureau_id', $bureauId)->where('id', (int) $validated['assigned_to'])->exists()) {
            throw ApiException::unprocessable('Assignee does not belong to this bureau.', ['assigned_to' => ['Invalid staff member.']]);
        }

        $followUp = FollowUp::query()->create($validated + [
            'bureau_id' => $bureauId,
            'created_by' => $request->user()->id,
            'assigned_to' => $validated['assigned_to'] ?? $request->user()->id,
            'channel' => $validated['channel'] ?? 'call',
            'status' => 'pending',
        ]);

        return $this->created($followUp->load(['client:id,client_code,full_name', 'assignee:id,name']), 'Follow-up scheduled.');
    }

    public function show(FollowUp $followUp): JsonResponse
    {
        $this->authorize('view', $followUp);

        return $this->ok($followUp->load(['client:id,client_code,full_name,mobile', 'assignee:id,name', 'creator:id,name']), 'Follow-up retrieved.');
    }

    public function update(Request $request, FollowUp $followUp): JsonResponse
    {
        $this->authorize('update', $followUp);

        $validated = $request->validate([
            'channel' => ['sometimes', 'in:call,whatsapp,sms,email,in_person'],
            'subject' => ['sometimes', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'status' => ['sometimes', 'in:pending,completed,missed,cancelled,rescheduled'],
            'scheduled_at' => ['sometimes', 'date'],
            'reminder_at' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', 'max:2000'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        if (($validated['status'] ?? null) === 'completed' && ! $followUp->completed_at) {
            $validated['completed_at'] = now();
        }

        $followUp->update($validated);

        return $this->ok($followUp->fresh(['client:id,client_code,full_name', 'assignee:id,name']), 'Follow-up updated.');
    }

    public function destroy(FollowUp $followUp): JsonResponse
    {
        $this->authorize('delete', $followUp);

        $followUp->delete();

        return $this->ok(null, 'Follow-up deleted.');
    }
}
