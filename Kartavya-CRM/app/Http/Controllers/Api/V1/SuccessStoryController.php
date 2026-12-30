<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\ApiException;
use App\Models\Client;
use App\Models\SuccessStory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuccessStoryController extends ApiController
{
    public function index(Request $request): JsonResponse
    {
        $query = SuccessStory::query()->with(['handler:id,name', 'bride:id,client_code,full_name', 'groom:id,client_code,full_name']);

        if ($request->has('published')) {
            $query->where('published', $request->boolean('published'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 30)), 'Success stories retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'couple_names' => ['required', 'string', 'max:200'],
            'bride_client_id' => ['nullable', 'integer'],
            'groom_client_id' => ['nullable', 'integer'],
            'city' => ['nullable', 'string', 'max:120'],
            'wedding_date' => ['nullable', 'date'],
            'match_duration_days' => ['nullable', 'integer', 'min:0'],
            'quote' => ['required', 'string', 'max:3000'],
            'handled_by_staff_id' => ['nullable', 'integer'],
            'published' => ['nullable', 'boolean'],
        ]);

        $bureauId = (int) $request->user()->bureau_id;
        $this->assertTenantLinks($validated, $bureauId);

        $story = SuccessStory::query()->create($validated + [
            'bureau_id' => $bureauId,
            'handled_by_staff_id' => $validated['handled_by_staff_id'] ?? $request->user()->id,
            'published' => (bool) ($validated['published'] ?? false),
        ]);

        return $this->created($story->load('handler:id,name'), 'Success story created.');
    }

    public function update(Request $request, SuccessStory $successStory): JsonResponse
    {
        $validated = $request->validate([
            'couple_names' => ['sometimes', 'string', 'max:200'],
            'city' => ['nullable', 'string', 'max:120'],
            'wedding_date' => ['nullable', 'date'],
            'match_duration_days' => ['nullable', 'integer', 'min:0'],
            'quote' => ['sometimes', 'string', 'max:3000'],
            'published' => ['sometimes', 'boolean'],
        ]);

        $successStory->update($validated);

        return $this->ok($successStory->fresh('handler:id,name'), 'Success story updated.');
    }

    public function destroy(SuccessStory $successStory): JsonResponse
    {
        $successStory->delete();

        return $this->ok(null, 'Success story deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertTenantLinks(array $data, int $bureauId): void
    {
        foreach (['bride_client_id', 'groom_client_id'] as $key) {
            if (! empty($data[$key]) && ! Client::query()->where('bureau_id', $bureauId)->where('id', (int) $data[$key])->exists()) {
                throw ApiException::unprocessable('Referenced client does not belong to this bureau.', [$key => ['Invalid client.']]);
            }
        }
        if (! empty($data['handled_by_staff_id']) && ! User::query()->where('bureau_id', $bureauId)->where('id', (int) $data['handled_by_staff_id'])->exists()) {
            throw ApiException::unprocessable('Referenced staff member does not belong to this bureau.', ['handled_by_staff_id' => ['Invalid staff.']]);
        }
    }
}
