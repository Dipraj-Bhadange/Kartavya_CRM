<?php

namespace App\Repositories;

use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ClientRepository
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function filteredQuery(array $filters = []): Builder
    {
        $query = Client::query()->with([
            'assignedStaff:id,name,email,designation',
            'highestEducation',
            'currentOccupation',
            'activeMembership.plan:id,name,code',
        ]);

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('full_name', 'like', $term)
                    ->orWhere('client_code', 'like', $term)
                    ->orWhere('mobile', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('caste', 'like', $term)
                    ->orWhere('district', 'like', $term)
                    ->orWhere('village', 'like', $term);
            });
        }

        foreach (['gender', 'marital_status', 'religion', 'caste', 'sub_caste', 'manglik_status', 'rashi', 'state', 'district', 'taluka', 'status'] as $field) {
            if (! empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        if (! empty($filters['assigned_staff_id'])) {
            $query->where('assigned_staff_id', (int) $filters['assigned_staff_id']);
        }

        if (isset($filters['min_age'])) {
            $query->where('age', '>=', (int) $filters['min_age']);
        }

        if (isset($filters['max_age'])) {
            $query->where('age', '<=', (int) $filters['max_age']);
        }

        if (isset($filters['min_height_cm'])) {
            $query->where('height_cm', '>=', (int) $filters['min_height_cm']);
        }

        if (isset($filters['max_height_cm'])) {
            $query->where('height_cm', '<=', (int) $filters['max_height_cm']);
        }

        if (! empty($filters['education_level'])) {
            $level = $filters['education_level'];
            $query->whereHas('educations', fn (Builder $q) => $q->where('education_level', $level));
        }

        if (! empty($filters['occupation'])) {
            $occ = '%'.$filters['occupation'].'%';
            $query->whereHas('occupations', fn (Builder $q) => $q->where('occupation', 'like', $occ));
        }

        if (isset($filters['min_income'])) {
            $minIncome = (float) $filters['min_income'];
            $query->whereHas('occupations', fn (Builder $q) => $q->where('annual_income', '>=', $minIncome));
        }

        if (isset($filters['max_income'])) {
            $maxIncome = (float) $filters['max_income'];
            $query->whereHas('occupations', fn (Builder $q) => $q->where('annual_income', '<=', $maxIncome));
        }

        if (isset($filters['has_active_membership'])) {
            $hasMembership = filter_var($filters['has_active_membership'], FILTER_VALIDATE_BOOLEAN);
            if ($hasMembership) {
                $query->whereHas('activeMembership');
            } else {
                $query->whereDoesntHave('activeMembership');
            }
        }

        if (! empty($filters['created_from'])) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }

        if (! empty($filters['created_to'])) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }

        $allowedSorts = ['created_at', 'full_name', 'age', 'height_cm', 'client_code', 'status'];
        $sortBy = in_array($filters['sort_by'] ?? '', $allowedSorts, true) ? $filters['sort_by'] : 'created_at';
        $sortDir = strtolower((string) ($filters['sort_dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortBy, $sortDir);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $perPage = max(1, min(100, $perPage));

        return $this->filteredQuery($filters)->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Client>
     */
    public function exportList(array $filters = [], int $limit = 5000): Collection
    {
        return $this->filteredQuery($filters)->limit($limit)->get();
    }
}
