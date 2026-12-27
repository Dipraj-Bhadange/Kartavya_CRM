<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\CommunicationLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageTemplate;
use App\Services\Communication\CommunicationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CommunicationController extends ApiController
{
    public function __construct(private readonly CommunicationService $communication) {}

    public function messages(Request $request): JsonResponse
    {
        $query = Message::query()->with(['client:id,client_code,full_name', 'sender:id,name', 'template:id,name,slug']);

        foreach (['channel', 'status', 'direction'] as $field) {
            if ($request->filled($field)) {
                $query->where($field, $request->query($field));
            }
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }
        if ($request->filled('conversation_id')) {
            $query->where('conversation_id', (int) $request->query('conversation_id'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 20)), 'Messages retrieved.');
    }

    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'channel' => ['required', 'in:whatsapp,sms,email'],
            'client_id' => ['nullable', 'integer'],
            'message_template_id' => ['nullable', 'integer'],
            'recipient' => ['nullable', 'string', 'max:190'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:5000'],
            'template_variables' => ['nullable', 'array'],
        ]);

        $message = $this->communication->send($validated, $request->user());

        return $this->created($message, 'Message queued for delivery.');
    }

    public function conversations(Request $request): JsonResponse
    {
        $query = Conversation::query()->with(['client:id,client_code,full_name', 'assignee:id,name']);

        if ($request->filled('channel')) {
            $query->where('channel', $request->query('channel'));
        }

        return $this->ok($query->orderByDesc('last_message_at')->paginate((int) $request->query('per_page', 20)), 'Conversations retrieved.');
    }

    public function logs(Request $request): JsonResponse
    {
        $query = CommunicationLog::query();
        if ($request->filled('channel')) {
            $query->where('channel', $request->query('channel'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->latest('logged_at')->paginate((int) $request->query('per_page', 30)), 'Communication logs retrieved.');
    }

    public function templates(Request $request): JsonResponse
    {
        $query = MessageTemplate::query();
        if ($request->filled('channel')) {
            $query->where('channel', $request->query('channel'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 30)), 'Message templates retrieved.');
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'channel' => ['required', 'in:whatsapp,sms,email'],
            'category' => ['nullable', 'string', 'max:50'],
            'provider_template_id' => ['nullable', 'string', 'max:150'],
            'language' => ['nullable', 'string', 'max:20'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'variables' => ['nullable', 'array'],
            'approval_status' => ['nullable', 'in:draft,pending,approved,rejected'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $template = MessageTemplate::query()->create($validated + [
            'bureau_id' => $request->user()->bureau_id,
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
            'language' => $validated['language'] ?? 'en',
            'created_by' => $request->user()->id,
        ]);

        return $this->created($template, 'Template created.');
    }

    public function updateTemplate(Request $request, MessageTemplate $messageTemplate): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'provider_template_id' => ['nullable', 'string', 'max:150'],
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['sometimes', 'string', 'max:5000'],
            'variables' => ['nullable', 'array'],
            'approval_status' => ['sometimes', 'in:draft,pending,approved,rejected'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $messageTemplate->update($validated);

        return $this->ok($messageTemplate->fresh(), 'Template updated.');
    }

    public function destroyTemplate(MessageTemplate $messageTemplate): JsonResponse
    {
        $messageTemplate->delete();

        return $this->ok(null, 'Template deleted.');
    }
}
