<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\ClientDocument;
use App\Models\ClientPhoto;
use App\Services\FileStorageService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends ApiController
{
    public function __construct(private readonly FileStorageService $fileStorage) {}

    public function photo(Request $request, int $photo): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            throw ApiException::forbidden('Invalid or expired download link.');
        }

        $record = ClientPhoto::query()->withoutGlobalScope('bureau')->findOrFail($photo);

        return $this->fileStorage->stream($record->disk, $record->path, $record->original_name, $record->mime_type, true);
    }

    public function document(Request $request, int $document): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            throw ApiException::forbidden('Invalid or expired download link.');
        }

        $record = ClientDocument::query()->withoutGlobalScope('bureau')->findOrFail($document);

        return $this->fileStorage->stream($record->disk, $record->path, $record->original_name, $record->mime_type, false);
    }

    public function bureauLogo(Request $request, int $bureau): StreamedResponse
    {
        if (! $request->hasValidSignature()) {
            throw ApiException::forbidden('Invalid or expired logo link.');
        }

        $record = Bureau::query()->findOrFail($bureau);
        if (! $record->logo_path) {
            throw ApiException::notFound('Bureau logo not uploaded.');
        }

        $disk = (string) config('kartavya.uploads.disk', 'local');

        return $this->fileStorage->stream($disk, $record->logo_path, 'logo-'.$record->code, 'image/png', true);
    }
}
