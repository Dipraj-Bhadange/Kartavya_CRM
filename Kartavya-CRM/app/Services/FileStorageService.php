<?php

namespace App\Services;

use App\Exceptions\ApiException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileStorageService
{
    public function __construct(private readonly SubscriptionLimitService $limits) {}

    /**
     * Validate and store a file privately under a tenant-isolated path with a randomized filename.
     *
     * @return array{disk: string, path: string, original_name: string, mime_type: string, size_bytes: int}
     */
    public function store(
        UploadedFile $file,
        int $bureauId,
        string $category,
        string $kind = 'document',
    ): array {
        $allowedMimes = config("kartavya.uploads.allowed_mimes.{$kind}", []);
        $allowedExtensions = config("kartavya.uploads.allowed_extensions.{$kind}", []);
        $maxKb = (int) config("kartavya.uploads.max_sizes_kb.{$category}", 10240);

        $sizeBytes = (int) $file->getSize();
        if ($sizeBytes <= 0 || $sizeBytes > ($maxKb * 1024)) {
            throw ApiException::unprocessable("File size must not exceed {$maxKb} KB.", [
                'file' => ["Maximum allowed file size is {$maxKb} KB."],
            ]);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, $allowedExtensions, true)) {
            throw ApiException::unprocessable('Unsupported file extension.', [
                'file' => ['Allowed extensions: '.implode(', ', $allowedExtensions)],
            ]);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo ? (string) finfo_file($finfo, $file->getRealPath()) : (string) $file->getMimeType();
        if ($finfo) {
            finfo_close($finfo);
        }

        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw ApiException::unprocessable('File content MIME type is not permitted.', [
                'file' => ["Detected MIME type '{$detectedMime}' is not allowed."],
            ]);
        }

        $this->limits->assertCanUploadBytes($bureauId, $sizeBytes);

        $disk = (string) config('kartavya.uploads.disk', 'local');
        $safeCategory = Str::slug($category, '_') ?: 'files';
        $randomName = Str::uuid()->toString().'.'.$extension;
        $directory = "bureaus/{$bureauId}/{$safeCategory}/".now()->format('Y/m');

        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $randomName);

        if (! $storedPath) {
            throw new ApiException('Failed to store uploaded file.', 500);
        }

        $safeOriginalName = Str::limit(
            preg_replace('/[^\w.\- ]/', '_', basename($file->getClientOriginalName())) ?: $randomName,
            180,
            '',
        );

        return [
            'disk' => $disk,
            'path' => $storedPath,
            'original_name' => $safeOriginalName,
            'mime_type' => $detectedMime,
            'size_bytes' => $sizeBytes,
        ];
    }

    public function delete(string $disk, string $path): void
    {
        if (Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    public function signedDownloadUrl(string $routeName, array $parameters = [], ?int $ttlMinutes = null): string
    {
        $ttl = $ttlMinutes ?? (int) config('kartavya.uploads.signed_url_ttl_minutes', 15);

        return URL::temporarySignedRoute($routeName, now()->addMinutes($ttl), $parameters);
    }

    public function stream(string $disk, string $path, string $downloadName, string $mimeType, bool $inline = false): StreamedResponse
    {
        if (! Storage::disk($disk)->exists($path)) {
            throw ApiException::notFound('File not found in storage.');
        }

        $disposition = $inline ? 'inline' : 'attachment';

        return Storage::disk($disk)->response($path, $downloadName, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "{$disposition}; filename=\"".addslashes($downloadName).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
