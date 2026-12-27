<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\BureauResource;
use App\Models\AuditLog;
use App\Models\Bureau;
use App\Models\BureauSetting;
use App\Models\SupportTicket;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingsController extends ApiController
{
    public function __construct(private readonly FileStorageService $fileStorage) {}

    public function show(Request $request): JsonResponse
    {
        $bureau = Bureau::query()->with('activeSubscription.plan')->findOrFail($request->user()->bureau_id);
        $settings = BureauSetting::query()->get()->pluck('value', 'key');

        return $this->ok([
            'bureau' => new BureauResource($bureau),
            'logo_url' => $bureau->logo_path
                ? $this->fileStorage->signedDownloadUrl('api.v1.files.bureau_logo', ['bureau' => $bureau->id])
                : null,
            'settings' => $settings,
        ], 'Bureau settings retrieved.');
    }

    public function update(Request $request): JsonResponse
    {
        $bureau = Bureau::query()->findOrFail($request->user()->bureau_id);

        $validated = $request->validate([
            'bureau' => ['nullable', 'array'],
            'bureau.name' => ['sometimes', 'string', 'max:180'],
            'bureau.phone' => ['nullable', 'string', 'max:30'],
            'bureau.email' => ['nullable', 'email', 'max:190'],
            'bureau.website' => ['nullable', 'url', 'max:255'],
            'bureau.address' => ['nullable', 'string', 'max:1000'],
            'bureau.city' => ['nullable', 'string', 'max:100'],
            'bureau.district' => ['nullable', 'string', 'max:100'],
            'bureau.state' => ['nullable', 'string', 'max:100'],
            'bureau.pincode' => ['nullable', 'string', 'max:20'],
            'bureau.gst_number' => ['nullable', 'string', 'max:30'],
            'bureau.timezone' => ['sometimes', 'timezone'],
            'bureau.currency' => ['sometimes', 'string', 'max:10'],
            'settings' => ['nullable', 'array'],
        ]);

        if (! empty($validated['bureau'])) {
            $bureau->update($validated['bureau']);
        }

        if (! empty($validated['settings'])) {
            foreach ($validated['settings'] as $key => $value) {
                if (! is_string($key) || $key === '') {
                    continue;
                }
                BureauSetting::query()->updateOrCreate(
                    ['bureau_id' => $bureau->id, 'key' => $key],
                    ['value' => $value, 'group' => 'general', 'type' => gettype($value)],
                );
            }
        }

        return $this->ok([
            'bureau' => new BureauResource($bureau->fresh()),
            'settings' => BureauSetting::query()->get()->pluck('value', 'key'),
        ], 'Settings updated.');
    }

    public function uploadLogo(Request $request): JsonResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:2048']]);
        $bureau = Bureau::query()->findOrFail($request->user()->bureau_id);

        $stored = $this->fileStorage->store($request->file('file'), $bureau->id, 'bureau_logo', 'image');
        if ($bureau->logo_path) {
            $this->fileStorage->delete($stored['disk'], $bureau->logo_path);
        }

        $bureau->update(['logo_path' => $stored['path']]);

        return $this->ok([
            'logo_url' => $this->fileStorage->signedDownloadUrl('api.v1.files.bureau_logo', ['bureau' => $bureau->id]),
        ], 'Bureau logo uploaded.');
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user:id,name,email');
        if (! $request->user()->isSuperAdmin()) {
            $query->where('bureau_id', $request->user()->bureau_id);
        } elseif ($request->filled('bureau_id')) {
            $query->where('bureau_id', (int) $request->query('bureau_id'));
        }

        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.$request->query('action').'%');
        }

        return $this->ok($query->latest('created_at')->paginate((int) $request->query('per_page', 30)), 'Audit logs retrieved.');
    }

    public function supportTickets(Request $request): JsonResponse
    {
        $query = SupportTicket::query()->with(['user:id,name,email', 'assignee:id,name']);
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 15)), 'Support tickets retrieved.');
    }

    public function storeSupportTicket(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:5000'],
            'category' => ['nullable', 'string', 'max:50'],
            'priority' => ['nullable', 'in:low,medium,high,urgent'],
        ]);

        $ticket = SupportTicket::query()->create($validated + [
            'bureau_id' => $request->user()->bureau_id,
            'user_id' => $request->user()->id,
            'ticket_number' => 'TKT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
            'status' => 'open',
            'priority' => $validated['priority'] ?? 'medium',
        ]);

        return $this->created($ticket, 'Support ticket submitted.');
    }
}
