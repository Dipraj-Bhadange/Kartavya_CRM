<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Clients\StoreClientRequest;
use App\Http\Requests\Clients\UpdateClientRequest;
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\ClientPhoto;
use App\Repositories\ClientRepository;
use App\Services\ClientService;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends ApiController
{
    public function __construct(
        private readonly ClientRepository $repository,
        private readonly ClientService $clientService,
        private readonly FileStorageService $fileStorage,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Client::class);

        $perPage = (int) $request->query('per_page', 15);
        $paginator = $this->repository->paginate($request->query(), $perPage);

        return $this->paginated(ClientResource::collection($paginator), 'Clients retrieved.');
    }

    public function store(StoreClientRequest $request): JsonResponse
    {
        $this->authorize('create', Client::class);

        $client = $this->clientService->create($request->validated(), $request->user());

        return $this->created(new ClientResource($client), 'Client created successfully.');
    }

    public function show(Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        $client->load($this->clientService->detailRelations());

        return $this->ok(new ClientResource($client), 'Client retrieved.');
    }

    public function update(UpdateClientRequest $request, Client $client): JsonResponse
    {
        $this->authorize('update', $client);

        $updated = $this->clientService->update($client, $request->validated(), $request->user());

        return $this->ok(new ClientResource($updated), 'Client updated successfully.');
    }

    public function destroy(Request $request, Client $client): JsonResponse
    {
        $this->authorize('delete', $client);

        $this->clientService->delete($client, $request->user());

        return $this->ok(null, 'Client deleted successfully.');
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', Client::class);

        return $this->clientService->exportCsv($request->query());
    }

    public function history(Client $client): JsonResponse
    {
        $this->authorize('view', $client);

        $histories = $client->statusHistories()->with('changedBy:id,name')->latest()->paginate(25);

        return $this->ok($histories, 'Client history retrieved.');
    }

    public function addNote(Request $request, Client $client): JsonResponse
    {
        $this->authorize('update', $client);

        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:3000'],
            'content' => ['nullable', 'string', 'max:3000'],
            'is_pinned' => ['nullable', 'boolean'],
            'is_confidential' => ['nullable', 'boolean'],
        ]);

        $noteText = trim((string) ($validated['note'] ?? $validated['content'] ?? ''));
        if ($noteText === '') {
            return $this->fail('Validation failed', 422, ['note' => ['The note content field is required.']], 'VALIDATION_ERROR');
        }

        $note = $client->notes()->create([
            'bureau_id' => $client->bureau_id,
            'user_id' => $request->user()->id,
            'note' => $noteText,
            'is_pinned' => (bool) ($validated['is_pinned'] ?? false),
            'is_confidential' => (bool) ($validated['is_confidential'] ?? false),
        ])->load('author:id,name');

        return $this->created($note, 'Note added.');
    }

    public function uploadPhoto(Request $request, Client $client): JsonResponse
    {
        $this->authorize('manageDocuments', $client);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120'],
            'category' => ['nullable', 'in:profile_photo,family_photo'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $category = $validated['category'] ?? 'profile_photo';
        $stored = $this->fileStorage->store($request->file('file'), $client->bureau_id, $category, 'image');

        $isPrimary = (bool) ($validated['is_primary'] ?? ($category === 'profile_photo' && ! $client->profile_photo_path));
        if ($isPrimary) {
            $client->photos()->update(['is_primary' => false]);
            $client->update(['profile_photo_path' => $stored['path']]);
        }

        $photo = ClientPhoto::query()->create([
            'bureau_id' => $client->bureau_id,
            'client_id' => $client->id,
            'category' => $category,
            'disk' => $stored['disk'],
            'path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'size_bytes' => $stored['size_bytes'],
            'is_primary' => $isPrimary,
            'is_private' => true,
            'uploaded_by' => $request->user()->id,
        ]);

        return $this->created([
            'id' => $photo->id,
            'category' => $photo->category,
            'original_name' => $photo->original_name,
            'mime_type' => $photo->mime_type,
            'size_bytes' => $photo->size_bytes,
            'is_primary' => (bool) $photo->is_primary,
            'signed_url' => $this->fileStorage->signedDownloadUrl('api.v1.files.photo', ['photo' => $photo->id]),
        ], 'Photo uploaded successfully.');
    }

    public function deletePhoto(Client $client, ClientPhoto $photo): JsonResponse
    {
        $this->authorize('manageDocuments', $client);

        if ((int) $photo->client_id !== (int) $client->id) {
            return $this->fail('Photo does not belong to this client.', 404, [], 'NOT_FOUND');
        }

        $this->fileStorage->delete($photo->disk, $photo->path);
        if ($client->profile_photo_path === $photo->path) {
            $client->update(['profile_photo_path' => null]);
        }
        $photo->delete();

        return $this->ok(null, 'Photo deleted.');
    }

    public function uploadDocument(Request $request, Client $client): JsonResponse
    {
        $this->authorize('manageDocuments', $client);

        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'document_type' => ['required', 'in:biodata,identity_document,education_certificate,income_proof,horoscope,other'],
            'title' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $stored = $this->fileStorage->store($request->file('file'), $client->bureau_id, $validated['document_type'], 'document');

        $doc = ClientDocument::query()->create([
            'bureau_id' => $client->bureau_id,
            'client_id' => $client->id,
            'document_type' => $validated['document_type'],
            'title' => $validated['title'],
            'disk' => $stored['disk'],
            'path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'size_bytes' => $stored['size_bytes'],
            'uploaded_by' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        return $this->created([
            'id' => $doc->id,
            'document_type' => $doc->document_type,
            'title' => $doc->title,
            'original_name' => $doc->original_name,
            'mime_type' => $doc->mime_type,
            'size_bytes' => $doc->size_bytes,
            'signed_url' => $this->fileStorage->signedDownloadUrl('api.v1.files.document', ['document' => $doc->id]),
        ], 'Document uploaded successfully.');
    }

    public function deleteDocument(Client $client, ClientDocument $document): JsonResponse
    {
        $this->authorize('manageDocuments', $client);

        if ((int) $document->client_id !== (int) $client->id) {
            return $this->fail('Document does not belong to this client.', 404, [], 'NOT_FOUND');
        }

        $this->fileStorage->delete($document->disk, $document->path);
        $document->delete();

        return $this->ok(null, 'Document deleted.');
    }
}
