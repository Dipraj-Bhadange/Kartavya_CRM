<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Leave;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends ApiController
{
    public function __construct(private readonly AttendanceService $attendanceService) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Attendance::query()->with(['user:id,name,designation', 'modifier:id,name']);

        // Staff without attendance.view can only view their own attendance records.
        if (! $user->hasPermissionTo('attendance.view')) {
            $query->where('user_id', $user->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('attendance_date', '>=', $request->query('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('attendance_date', '<=', $request->query('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->paginated(AttendanceResource::collection($query->orderByDesc('attendance_date')->paginate((int) $request->query('per_page', 30))), 'Attendance records retrieved.');
    }

    public function checkIn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $record = $this->attendanceService->checkIn($request->user(), $request->ip(), $validated['notes'] ?? null);

        return $this->created(new AttendanceResource($record), 'Checked in successfully.');
    }

    public function checkOut(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $record = $this->attendanceService->checkOut($request->user(), $request->ip(), $validated['notes'] ?? null);

        return $this->ok(new AttendanceResource($record), 'Checked out successfully.');
    }

    public function update(Request $request, Attendance $attendance): JsonResponse
    {
        $this->authorize('update', $attendance);

        $validated = $request->validate([
            'status' => ['sometimes', 'in:present,late,half_day,absent,on_leave,holiday'],
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->attendanceService->updateByManager($attendance, $validated, $request->user());

        return $this->ok(new AttendanceResource($updated), 'Attendance record updated.');
    }

    public function monthlySummary(Request $request): JsonResponse
    {
        $user = $request->user();
        $year = (int) $request->query('year', now()->year);
        $month = max(1, min(12, (int) $request->query('month', now()->month)));
        $targetUserId = $user->hasPermissionTo('attendance.view')
            ? ($request->filled('user_id') ? (int) $request->query('user_id') : null)
            : $user->id;

        $summary = $this->attendanceService->monthlySummary((int) $user->bureau_id, $year, $month, $targetUserId);

        return $this->ok($summary, 'Monthly attendance summary retrieved.');
    }

    public function leaves(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Leave::query()->with(['user:id,name,designation', 'approver:id,name']);

        if (! $user->hasPermissionTo('attendance.manage') && ! $user->hasPermissionTo('attendance.view')) {
            $query->where('user_id', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        return $this->ok($query->latest()->paginate((int) $request->query('per_page', 15)), 'Leave records retrieved.');
    }

    public function applyLeave(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'leave_type' => ['required', 'in:casual,sick,earned,unpaid,other'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $days = Carbon::parse($validated['start_date'])->diffInDays(Carbon::parse($validated['end_date'])) + 1;

        $leave = Leave::query()->create([
            'bureau_id' => $request->user()->bureau_id,
            'user_id' => $request->user()->id,
            'leave_type' => $validated['leave_type'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'total_days' => $days,
            'reason' => $validated['reason'] ?? null,
            'status' => 'pending',
        ]);

        return $this->created($leave->load('user:id,name'), 'Leave request submitted.');
    }

    public function decideLeave(Request $request, Leave $leave): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'decision_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $updated = $this->attendanceService->decideLeave($leave, $validated['status'], $validated['decision_notes'] ?? null, $request->user());

        return $this->ok($updated, 'Leave request updated.');
    }
}
