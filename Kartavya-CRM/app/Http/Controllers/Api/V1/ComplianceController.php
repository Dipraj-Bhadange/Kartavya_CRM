<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\ClientReference;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ComplianceController extends ApiController
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function verifications(Request $request): JsonResponse
    {
        $query = ClientDocument::query()->with([
            'client:id,client_code,full_name,status,is_verified',
            'verifier:id,name',
        ]);

        if ($request->filled('status')) {
            $query->where('verification_status', $request->query('status'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 30)), 'Verifications retrieved.');
    }

    public function updateVerification(Request $request, ClientDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,verified,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $oldStatus = $document->verification_status;
        $document->update([
            'verification_status' => $validated['status'],
            'is_verified' => $validated['status'] === 'verified',
            'verified_by' => $request->user()->id,
            'verified_at' => $validated['status'] === 'verified' ? now() : null,
            'rejection_reason' => $validated['status'] === 'rejected' ? ($validated['rejection_reason'] ?? null) : null,
        ]);

        if ($validated['status'] === 'verified' && $document->client) {
            $document->client->update(['is_verified' => true]);
        }

        $this->auditLogger->log(
            'verification.updated',
            $document,
            ['status' => $oldStatus],
            ['status' => $validated['status']],
            $document->bureau_id,
            $request->user()->id,
        );

        return $this->ok($document->fresh(['client:id,client_code,full_name,is_verified', 'verifier:id,name']), 'Verification updated.');
    }

    public function references(Request $request): JsonResponse
    {
        $query = ClientReference::query()->with(['client:id,client_code,full_name', 'verifier:id,name']);

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 30)), 'References retrieved.');
    }

    public function storeReference(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        if (! Client::query()->where('bureau_id', $bureauId)->where('id', (int) $validated['client_id'])->exists()) {
            throw ApiException::unprocessable('Client does not belong to this bureau.', ['client_id' => ['Invalid client.']]);
        }

        $ref = ClientReference::query()->create($validated + [
            'bureau_id' => $bureauId,
            'status' => 'pending',
        ]);

        return $this->created($ref->load(['client:id,client_code,full_name', 'verifier:id,name']), 'Reference check added.');
    }

    public function updateReference(Request $request, ClientReference $reference): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['sometimes', 'in:pending,verified,unreachable,flagged'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
        ]);

        if (isset($validated['status'])) {
            $validated['verified_by'] = $request->user()->id;
            $validated['checked_at'] = now();
        }

        $reference->update($validated);

        return $this->ok($reference->fresh(['client:id,client_code,full_name', 'verifier:id,name']), 'Reference updated.');
    }
}
