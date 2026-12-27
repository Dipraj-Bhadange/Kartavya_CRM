<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Http\Resources\TaskResource;
use App\Models\Client;
use App\Models\ClientMatch;
use App\Models\Task;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskController extends ApiController
{
    public function __construct(private readonly ActivityLogger $activityLogger) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Task::class);

        $query = Task::query()->with(['client:id,client_code,full_name', 'assignee:id,name', 'creator:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->query('priority'));
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', (int) $request->query('assigned_to'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }
        if ($request->boolean('overdue')) {
            $query->whereIn('status', ['pending', 'in_progress'])->where('due_at', '<', now());
        }

        $tasks = $query->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')->orderBy('due_at')->paginate((int) $request->query('per_page', 15));

        return $this->paginated(TaskResource::collection($tasks), 'Tasks retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Task::class);

        $validated = $request->validate([
            'client_id' => ['nullable', 'integer'],
            'match_id' => ['nullable', 'integer'],
            'assigned_to' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'category' => ['nullable', 'string', 'max:50'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
            'due_at' => ['nullable', 'date'],
            'reminder_at' => ['nullable', 'date'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        $this->assertTenantLinks($validated, $bureauId);

        $task = Task::query()->create($validated + [
            'bureau_id' => $bureauId,
            'created_by' => $request->user()->id,
            'status' => 'pending',
            'priority' => $validated['priority'] ?? 'medium',
        ]);

        $this->activityLogger->log($bureauId, 'task.created', "Task '{$task->title}' created.", $task, $task->client_id, null, $request->user()->id);

        return $this->created(new TaskResource($task->load(['client:id,client_code,full_name', 'assignee:id,name', 'creator:id,name'])), 'Task created.');
    }

    public function show(Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        return $this->ok(new TaskResource($task->load(['client:id,client_code,full_name', 'assignee:id,name', 'creator:id,name', 'comments.author:id,name'])), 'Task retrieved.');
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $validated = $request->validate([
            'assigned_to' => ['nullable', 'integer'],
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:3000'],
            'category' => ['nullable', 'string', 'max:50'],
            'priority' => ['sometimes', 'in:low,medium,high,urgent'],
            'status' => ['sometimes', 'in:pending,in_progress,completed,cancelled'],
            'due_at' => ['nullable', 'date'],
            'reminder_at' => ['nullable', 'date'],
        ]);

        $this->assertTenantLinks($validated, $task->bureau_id);

        if (($validated['status'] ?? null) === 'completed' && ! $task->completed_at) {
            $validated['completed_at'] = now();
        }

        $task->update($validated);

        return $this->ok(new TaskResource($task->fresh(['client:id,client_code,full_name', 'assignee:id,name'])), 'Task updated.');
    }

    public function complete(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $task->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->activityLogger->log($task->bureau_id, 'task.completed', "Task '{$task->title}' marked completed.", $task, $task->client_id, null, $request->user()->id);

        return $this->ok(new TaskResource($task->fresh(['client:id,client_code,full_name', 'assignee:id,name'])), 'Task completed.');
    }

    public function addComment(Request $request, Task $task): JsonResponse
    {
        $this->authorize('view', $task);

        $validated = $request->validate([
            'comment' => ['required', 'string', 'max:2000'],
        ]);

        $comment = $task->comments()->create([
            'bureau_id' => $task->bureau_id,
            'user_id' => $request->user()->id,
            'comment' => $validated['comment'],
        ])->load('author:id,name');

        return $this->created($comment, 'Comment added.');
    }

    public function destroy(Task $task): JsonResponse
    {
        $this->authorize('delete', $task);

        $task->delete();

        return $this->ok(null, 'Task deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertTenantLinks(array $data, int $bureauId): void
    {
        if (! empty($data['client_id']) && ! Client::query()->where('bureau_id', $bureauId)->where('id', (int) $data['client_id'])->exists()) {
            throw ApiException::unprocessable('Client does not belong to this bureau.', ['client_id' => ['Invalid client.']]);
        }

        if (! empty($data['match_id']) && ! ClientMatch::query()->where('bureau_id', $bureauId)->where('id', (int) $data['match_id'])->exists()) {
            throw ApiException::unprocessable('Match does not belong to this bureau.', ['match_id' => ['Invalid match.']]);
        }

        if (! empty($data['assigned_to']) && ! User::query()->where('bureau_id', $bureauId)->where('id', (int) $data['assigned_to'])->exists()) {
            throw ApiException::unprocessable('Assignee does not belong to this bureau.', ['assigned_to' => ['Invalid staff member.']]);
        }
    }
}
