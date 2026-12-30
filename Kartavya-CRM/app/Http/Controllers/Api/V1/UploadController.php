<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\Client;
use App\Models\ClientDocument;
use App\Models\ClientPhoto;
use App\Services\FileStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends ApiController
{
    public function __construct(private readonly FileStorageService $fileStorage) {}

    /**
     * Unified tenant-safe upload endpoint compatible with frontend UploadController contract.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'category' => ['required', 'in:profile_photo,additional_photo,family_photo,biodata_pdf,biodata,identity_doc,identity_document,education_cert,education_certificate,income_proof,horoscope,bureau_logo,other'],
            'client_id' => ['nullable', 'integer'],
            'clientId' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:150'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        $category = $validated['category'];
        $clientId = $validated['client_id'] ?? $validated['clientId'] ?? null;

        if ($category === 'bureau_logo') {
            if (! $request->user()->hasPermissionTo('settings.manage')) {
                throw ApiException::forbidden('Permission settings.manage is required to upload the bureau logo.');
            }
            $bureau = Bureau::query()->findOrFail($bureauId);
            $stored = $this->fileStorage->store($request->file('file'), $bureauId, 'bureau_logo', 'image');
            if ($bureau->logo_path) {
                $this->fileStorage->delete($stored['disk'], $bureau->logo_path);
            }
            $bureau->update(['logo_path' => $stored['path']]);

            return $this->created([
                'id' => 'logo-'.$bureau->id,
                'name' => $stored['original_name'],
                'category' => 'bureau_logo',
                'mime_type' => $stored['mime_type'],
                'size_bytes' => $stored['size_bytes'],
                'url' => $this->fileStorage->signedDownloadUrl('api.v1.files.bureau_logo', ['bureau' => $bureau->id]),
                'uploaded_at' => now()->toIso8601String(),
            ], 'Bureau logo uploaded.');
        }

        if (! $clientId) {
            throw ApiException::unprocessable('client_id is required for client file uploads.', [
                'client_id' => ['Specify a valid client belonging to your bureau.'],
            ]);
        }

        $client = Client::query()->where('bureau_id', $bureauId)->find((int) $clientId);
        if (! $client) {
            throw ApiException::notFound('Client not found.');
        }

        $this->authorize('manageDocuments', $client);

        if (in_array($category, ['profile_photo', 'additional_photo', 'family_photo'], true)) {
            $mappedCategory = $category === 'family_photo' ? 'family_photo' : 'profile_photo';
            $stored = $this->fileStorage->store($request->file('file'), $bureauId, $mappedCategory, 'image');
            $isPrimary = $category === 'profile_photo';
            if ($isPrimary) {
                $client->photos()->update(['is_primary' => false]);
                $client->update(['profile_photo_path' => $stored['path']]);
            }

            $photo = ClientPhoto::query()->create([
                'bureau_id' => $bureauId,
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
                'id' => 'photo-'.$photo->id,
                'raw_id' => $photo->id,
                'name' => $photo->original_name,
                'category' => $category,
                'mime_type' => $photo->mime_type,
                'size_bytes' => $photo->size_bytes,
                'url' => $this->fileStorage->signedDownloadUrl('api.v1.files.photo', ['photo' => $photo->id]),
                'uploaded_at' => $photo->created_at?->toIso8601String(),
            ], 'File uploaded.');
        }

        $docType = match ($category) {
            'biodata_pdf', 'biodata' => 'biodata',
            'identity_doc', 'identity_document' => 'identity_document',
            'education_cert', 'education_certificate' => 'education_certificate',
            'income_proof' => 'income_proof',
            'horoscope' => 'horoscope',
            default => 'other',
        };

        $stored = $this->fileStorage->store($request->file('file'), $bureauId, $docType, 'document');
        $doc = ClientDocument::query()->create([
            'bureau_id' => $bureauId,
            'client_id' => $client->id,
            'document_type' => $docType,
            'title' => $validated['title'] ?? $stored['original_name'],
            'disk' => $stored['disk'],
            'path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'size_bytes' => $stored['size_bytes'],
            'verification_status' => 'pending',
            'uploaded_by' => $request->user()->id,
        ]);

        return $this->created([
            'id' => 'doc-'.$doc->id,
            'raw_id' => $doc->id,
            'name' => $doc->original_name,
            'category' => $category,
            'mime_type' => $doc->mime_type,
            'size_bytes' => $doc->size_bytes,
            'url' => $this->fileStorage->signedDownloadUrl('api.v1.files.document', ['document' => $doc->id]),
            'uploaded_at' => $doc->created_at?->toIso8601String(),
        ], 'File uploaded.');
    }

    public function destroyClientFile(Client $client, string $fileId): JsonResponse
    {
        $this->authorize('manageDocuments', $client);

        if (str_starts_with($fileId, 'photo-')) {
            $id = (int) substr($fileId, 6);
            $photo = ClientPhoto::query()->where('client_id', $client->id)->findOrFail($id);
            $this->fileStorage->delete($photo->disk, $photo->path);
            if ($client->profile_photo_path === $photo->path) {
                $client->update(['profile_photo_path' => null]);
            }
            $photo->delete();

            return $this->ok(null, 'Photo deleted.');
        }

        $docId = str_starts_with($fileId, 'doc-') ? (int) substr($fileId, 4) : (int) $fileId;
        $doc = ClientDocument::query()->where('client_id', $client->id)->find($docId);
        if ($doc) {
            $this->fileStorage->delete($doc->disk, $doc->path);
            $doc->delete();

            return $this->ok(null, 'Document deleted.');
        }

        $photo = ClientPhoto::query()->where('client_id', $client->id)->findOrFail($docId);
        $this->fileStorage->delete($photo->disk, $photo->path);
        $photo->delete();

        return $this->ok(null, 'File deleted.');
    }
}
