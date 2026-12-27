<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\Bureau;
use App\Models\Client;
use App\Models\ClientStatusHistory;
use App\Models\StaffAssignment;
use App\Models\User;
use App\Notifications\ClientAssignedNotification;
use App\Repositories\ClientRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientService
{
    public function __construct(
        private readonly ClientRepository $repository,
        private readonly SubscriptionLimitService $limits,
        private readonly AuditLogger $auditLogger,
        private readonly ActivityLogger $activityLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Client
    {
        $bureauId = (int) ($actor->bureau_id ?? $data['bureau_id'] ?? 0);
        if (! $bureauId) {
            throw ApiException::forbidden('A valid bureau context is required.');
        }

        $this->limits->assertCanCreateClient($bureauId);

        if (! empty($data['assigned_staff_id'])) {
            $this->assertStaffInBureau((int) $data['assigned_staff_id'], $bureauId);
        }

        return DB::transaction(function () use ($data, $actor, $bureauId): Client {
            $clientFields = Arr::except($data, [
                'educations', 'education', 'occupations', 'occupation',
                'family', 'references', 'partner_preference', 'note',
            ]);

            $clientFields['bureau_id'] = $bureauId;
            $clientFields['created_by'] = $actor->id;
            $clientFields['client_code'] = $clientFields['client_code'] ?? $this->generateClientCode($bureauId);
            $clientFields['status'] = $clientFields['status'] ?? 'active';

            $client = Client::query()->create($clientFields);

            $this->syncSections($client, $data, $actor);

            ClientStatusHistory::query()->create([
                'bureau_id' => $bureauId,
                'client_id' => $client->id,
                'changed_by' => $actor->id,
                'from_status' => null,
                'to_status' => $client->status,
                'field_changed' => 'status',
                'reason' => 'Initial client registration',
            ]);

            if ($client->assigned_staff_id) {
                $this->recordStaffAssignment($client, (int) $client->assigned_staff_id, $actor, 'Initial assignment');
            }

            $this->activityLogger->log(
                bureauId: $bureauId,
                event: 'client.created',
                description: "Client {$client->full_name} ({$client->client_code}) created.",
                subject: $client,
                clientId: $client->id,
                userId: $actor->id,
            );

            $this->auditLogger->log('client.created', $client, null, $client->only(['client_code', 'full_name', 'status']), $bureauId, $actor->id);

            return $client->load($this->detailRelations());
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Client $client, array $data, User $actor): Client
    {
        if (array_key_exists('assigned_staff_id', $data) && $data['assigned_staff_id'] !== null) {
            $this->assertStaffInBureau((int) $data['assigned_staff_id'], $client->bureau_id);
        }

        return DB::transaction(function () use ($client, $data, $actor): Client {
            $oldStatus = $client->status;
            $oldStaffId = $client->assigned_staff_id;
            $oldSnapshot = $client->only(['full_name', 'status', 'assigned_staff_id', 'mobile', 'email']);

            $clientFields = Arr::except($data, [
                'bureau_id', 'educations', 'education', 'occupations', 'occupation',
                'family', 'references', 'partner_preference', 'note', 'status_reason',
            ]);

            $client->fill($clientFields);
            $client->save();

            $this->syncSections($client, $data, $actor);

            if ($oldStatus !== $client->status) {
                ClientStatusHistory::query()->create([
                    'bureau_id' => $client->bureau_id,
                    'client_id' => $client->id,
                    'changed_by' => $actor->id,
                    'from_status' => $oldStatus,
                    'to_status' => $client->status,
                    'field_changed' => 'status',
                    'reason' => $data['status_reason'] ?? 'Status updated',
                ]);
            }

            if ($oldStaffId !== $client->assigned_staff_id && $client->assigned_staff_id) {
                $this->recordStaffAssignment($client, (int) $client->assigned_staff_id, $actor, 'Reassigned');
            }

            $this->activityLogger->log(
                bureauId: $client->bureau_id,
                event: 'client.updated',
                description: "Client {$client->full_name} ({$client->client_code}) updated.",
                subject: $client,
                clientId: $client->id,
                userId: $actor->id,
            );

            $this->auditLogger->log(
                'client.updated',
                $client,
                $oldSnapshot,
                $client->only(['full_name', 'status', 'assigned_staff_id', 'mobile', 'email']),
                $client->bureau_id,
                $actor->id,
            );

            return $client->fresh($this->detailRelations());
        });
    }

    public function delete(Client $client, User $actor): void
    {
        DB::transaction(function () use ($client, $actor): void {
            $snapshot = $client->only(['client_code', 'full_name', 'status']);
            $client->delete();

            $this->activityLogger->log(
                bureauId: $client->bureau_id,
                event: 'client.deleted',
                description: "Client {$client->full_name} ({$client->client_code}) archived/deleted.",
                subject: $client,
                clientId: $client->id,
                userId: $actor->id,
            );

            $this->auditLogger->log('client.deleted', $client, $snapshot, null, $client->bureau_id, $actor->id);
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function exportCsv(array $filters = []): StreamedResponse
    {
        $clients = $this->repository->exportList($filters);

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="clients-export-'.now()->format('Y-m-d').'.csv"',
            'X-Content-Type-Options' => 'nosniff',
        ];

        return response()->stream(function () use ($clients): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Client Code', 'Full Name', 'Gender', 'DOB', 'Age', 'Height (cm)',
                'Marital Status', 'Religion', 'Caste', 'Sub-Caste', 'Manglik',
                'Rashi', 'Mobile', 'Email', 'State', 'District', 'Education',
                'Occupation', 'Annual Income', 'Status', 'Assigned Staff', 'Created At',
            ]);

            foreach ($clients as $client) {
                fputcsv($out, [
                    $this->safeCsv($client->client_code),
                    $this->safeCsv($client->full_name),
                    $this->safeCsv($client->gender),
                    $client->date_of_birth?->format('Y-m-d') ?? '',
                    $client->age ?? '',
                    $client->height_cm ?? '',
                    $this->safeCsv($client->marital_status),
                    $this->safeCsv($client->religion),
                    $this->safeCsv($client->caste),
                    $this->safeCsv($client->sub_caste),
                    $this->safeCsv($client->manglik_status),
                    $this->safeCsv($client->rashi),
                    $this->safeCsv($client->mobile),
                    $this->safeCsv($client->email),
                    $this->safeCsv($client->state),
                    $this->safeCsv($client->district),
                    $this->safeCsv($client->highestEducation?->degree),
                    $this->safeCsv($client->currentOccupation?->occupation),
                    $client->currentOccupation?->annual_income ?? '',
                    $this->safeCsv($client->status),
                    $this->safeCsv($client->assignedStaff?->name),
                    $client->created_at?->toIso8601String() ?? '',
                ]);
            }

            fclose($out);
        }, 200, $headers);
    }

    public function generateClientCode(int $bureauId): string
    {
        $bureau = Bureau::query()->find($bureauId);
        $prefix = $bureau?->getSetting('client_code_prefix', $bureau->code) ?: 'KB';
        $year = now()->format('Y');

        $count = Client::withTrashed()
            ->withoutGlobalScope('bureau')
            ->where('bureau_id', $bureauId)
            ->count();

        $seq = $count + 1;
        do {
            $code = sprintf('%s-%s-%04d', strtoupper((string) $prefix), $year, $seq++);
        } while (
            Client::withTrashed()
                ->withoutGlobalScope('bureau')
                ->where('bureau_id', $bureauId)
                ->where('client_code', $code)
                ->exists()
        );

        return $code;
    }

    /**
     * @return list<string>
     */
    public function detailRelations(): array
    {
        return [
            'assignedStaff:id,name,email,phone,designation',
            'creator:id,name,email',
            'photos',
            'documents',
            'educations',
            'occupations',
            'family',
            'references',
            'partnerPreference',
            'notes.author:id,name',
            'statusHistories.changedBy:id,name',
            'activeMembership.plan',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncSections(Client $client, array $data, User $actor): void
    {
        $bureauId = $client->bureau_id;

        if (isset($data['education']) && is_array($data['education'])) {
            $client->educations()->delete();
            $client->educations()->create($data['education'] + ['bureau_id' => $bureauId, 'is_highest' => true]);
        } elseif (isset($data['educations']) && is_array($data['educations'])) {
            $client->educations()->delete();
            foreach ($data['educations'] as $idx => $edu) {
                $client->educations()->create($edu + [
                    'bureau_id' => $bureauId,
                    'is_highest' => $edu['is_highest'] ?? ($idx === 0),
                ]);
            }
        }

        if (isset($data['occupation']) && is_array($data['occupation'])) {
            $client->occupations()->delete();
            $client->occupations()->create($data['occupation'] + ['bureau_id' => $bureauId, 'is_current' => true]);
        } elseif (isset($data['occupations']) && is_array($data['occupations'])) {
            $client->occupations()->delete();
            foreach ($data['occupations'] as $idx => $occ) {
                $client->occupations()->create($occ + [
                    'bureau_id' => $bureauId,
                    'is_current' => $occ['is_current'] ?? ($idx === 0),
                ]);
            }
        }

        if (isset($data['family']) && is_array($data['family'])) {
            $client->family()->updateOrCreate(
                ['client_id' => $client->id],
                $data['family'] + ['bureau_id' => $bureauId],
            );
        }

        if (isset($data['partner_preference']) && is_array($data['partner_preference'])) {
            $client->partnerPreference()->updateOrCreate(
                ['client_id' => $client->id],
                $data['partner_preference'] + ['bureau_id' => $bureauId],
            );
        }

        if (isset($data['references']) && is_array($data['references'])) {
            $client->references()->delete();
            foreach ($data['references'] as $ref) {
                $client->references()->create($ref + ['bureau_id' => $bureauId]);
            }
        }

        if (! empty($data['note'])) {
            $client->notes()->create([
                'bureau_id' => $bureauId,
                'user_id' => $actor->id,
                'note' => (string) $data['note'],
            ]);
        }
    }

    private function recordStaffAssignment(Client $client, int $staffId, User $actor, string $notes): void
    {
        StaffAssignment::query()
            ->where('client_id', $client->id)
            ->where('is_primary', true)
            ->where('is_active', true)
            ->update(['is_active' => false, 'unassigned_at' => now()]);

        StaffAssignment::query()->create([
            'bureau_id' => $client->bureau_id,
            'client_id' => $client->id,
            'staff_id' => $staffId,
            'assigned_by' => $actor->id,
            'role_label' => 'primary',
            'is_primary' => true,
            'is_active' => true,
            'assigned_at' => now(),
            'notes' => $notes,
        ]);

        $staff = User::query()->find($staffId);
        if ($staff && $staff->id !== $actor->id) {
            $staff->notify(new ClientAssignedNotification($client, $actor));
        }
    }

    private function assertStaffInBureau(int $staffId, int $bureauId): void
    {
        $exists = User::query()
            ->where('id', $staffId)
            ->where('bureau_id', $bureauId)
            ->where('is_active', true)
            ->exists();

        if (! $exists) {
            throw ApiException::unprocessable('Selected staff member does not belong to this bureau.', [
                'assigned_staff_id' => ['Invalid staff member for this bureau.'],
            ]);
        }
    }

    private function safeCsv(?string $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }
}
