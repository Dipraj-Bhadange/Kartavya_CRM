<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Activity;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends ApiController
{
    public function __construct(private readonly ReportService $reports) {}

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $from = $request->query('from');
        $to = $request->query('to');

        if ($user->isSuperAdmin() && ! $user->bureau_id && ! $request->header('X-Bureau-Id')) {
            return $this->ok($this->reports->superAdminDashboard($from, $to), 'Platform dashboard retrieved.');
        }

        $bureauId = (int) ($request->attributes->get('bureau')?->id ?? $user->bureau_id);

        if ($user->hasPermissionTo('reports.view')) {
            return $this->ok([
                'scope' => 'bureau',
                'summary' => $this->reports->bureauOwnerDashboard($bureauId, $from, $to),
            ], 'Bureau dashboard retrieved.');
        }

        return $this->ok([
            'scope' => 'staff',
            'summary' => $this->reports->staffDashboard($user),
        ], 'Staff dashboard retrieved.');
    }

    public function staffDashboard(Request $request): JsonResponse
    {
        return $this->ok($this->reports->staffDashboard($request->user()), 'Staff dashboard retrieved.');
    }

    public function activities(Request $request): JsonResponse
    {
        $query = Activity::query()->with(['user:id,name', 'client:id,client_code,full_name']);
        if ($request->filled('client_id')) {
            $query->where('client_id', (int) $request->query('client_id'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 25)), 'Activities retrieved.');
    }
}
