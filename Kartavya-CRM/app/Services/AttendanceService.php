<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Exceptions\ApiException;
use App\Models\Attendance;
use App\Models\Bureau;
use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;

class AttendanceService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function checkIn(User $user, ?string $ip = null, ?string $notes = null): Attendance
    {
        $bureau = Bureau::query()->findOrFail($user->bureau_id);
        $tz = $bureau->timezone ?: config('kartavya.default_timezone', 'Asia/Kolkata');

        $nowLocal = Carbon::now($tz);
        $dateString = $nowLocal->toDateString();

        $existing = Attendance::query()
            ->where('bureau_id', $bureau->id)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $dateString)
            ->first();

        if ($existing && $existing->check_in_at) {
            throw ApiException::conflict('You have already checked in for today.');
        }

        $workStart = (string) ($bureau->getSetting('work_start_time', '09:30'));
        $graceMinutes = (int) ($bureau->getSetting('late_grace_minutes', 15));

        $expectedStart = Carbon::parse("{$dateString} {$workStart}", $tz)->addMinutes($graceMinutes);
        $lateMinutes = $nowLocal->gt($expectedStart) ? (int) $expectedStart->diffInMinutes($nowLocal) : 0;

        $status = $lateMinutes > 0 ? AttendanceStatus::Late->value : AttendanceStatus::Present->value;

        $attendance = Attendance::query()->updateOrCreate(
            [
                'bureau_id' => $bureau->id,
                'user_id' => $user->id,
                'attendance_date' => $dateString,
            ],
            [
                'check_in_at' => now(),
                'late_minutes' => $lateMinutes,
                'status' => $status,
                'check_in_ip' => $ip,
                'notes' => $notes,
            ],
        );

        return $attendance->load('user:id,name,designation');
    }

    public function checkOut(User $user, ?string $ip = null, ?string $notes = null): Attendance
    {
        $bureau = Bureau::query()->findOrFail($user->bureau_id);
        $tz = $bureau->timezone ?: config('kartavya.default_timezone', 'Asia/Kolkata');

        $nowLocal = Carbon::now($tz);
        $dateString = $nowLocal->toDateString();

        $attendance = Attendance::query()
            ->where('bureau_id', $bureau->id)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $dateString)
            ->first();

        if (! $attendance || ! $attendance->check_in_at) {
            throw ApiException::unprocessable('Cannot check out without checking in first.');
        }

        if ($attendance->check_out_at) {
            throw ApiException::conflict('You have already checked out for today.');
        }

        $workEnd = (string) ($bureau->getSetting('work_end_time', '18:30'));
        $expectedEnd = Carbon::parse("{$dateString} {$workEnd}", $tz);

        $earlyMinutes = $nowLocal->lt($expectedEnd) ? (int) $nowLocal->diffInMinutes($expectedEnd) : 0;
        $workingMinutes = (int) $attendance->check_in_at->diffInMinutes(now());

        $attendance->update([
            'check_out_at' => now(),
            'working_minutes' => $workingMinutes,
            'early_departure_minutes' => $earlyMinutes,
            'check_out_ip' => $ip,
            'notes' => $notes ? trim(($attendance->notes ? $attendance->notes."\n" : '').$notes) : $attendance->notes,
        ]);

        return $attendance->fresh('user:id,name,designation');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateByManager(Attendance $attendance, array $data, User $manager): Attendance
    {
        $old = $attendance->only(['status', 'check_in_at', 'check_out_at', 'working_minutes', 'notes']);

        $attendance->fill($data);
        $attendance->modified_by = $manager->id;

        if ($attendance->check_in_at && $attendance->check_out_at) {
            $attendance->working_minutes = (int) $attendance->check_in_at->diffInMinutes($attendance->check_out_at);
        }

        $attendance->save();

        $this->auditLogger->log('attendance.modified', $attendance, $old, $attendance->only(['status', 'check_in_at', 'check_out_at', 'working_minutes']), $attendance->bureau_id, $manager->id);

        return $attendance->fresh(['user:id,name,designation', 'modifier:id,name']);
    }

    /**
     * @return array<string, mixed>
     */
    public function monthlySummary(int $bureauId, int $year, int $month, ?int $userId = null): array
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = Attendance::query()
            ->where('bureau_id', $bureauId)
            ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()]);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $records = $query->with('user:id,name,designation')->get();

        $byUser = $records->groupBy('user_id')->map(function ($rows) {
            $user = $rows->first()?->user;

            return [
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'designation' => $user?->designation,
                'days_recorded' => $rows->count(),
                'present_days' => $rows->where('status', 'present')->count(),
                'late_days' => $rows->where('status', 'late')->count(),
                'half_days' => $rows->where('status', 'half_day')->count(),
                'absent_days' => $rows->where('status', 'absent')->count(),
                'leave_days' => $rows->where('status', 'on_leave')->count(),
                'total_working_hours' => round($rows->sum('working_minutes') / 60, 2),
                'total_late_minutes' => (int) $rows->sum('late_minutes'),
            ];
        })->values();

        return [
            'year' => $year,
            'month' => $month,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'staff_summaries' => $byUser,
        ];
    }

    public function decideLeave(Leave $leave, string $status, ?string $notes, User $approver): Leave
    {
        if (! in_array($status, ['approved', 'rejected'], true)) {
            throw ApiException::unprocessable('Status must be approved or rejected.');
        }

        $leave->update([
            'status' => $status,
            'approved_by' => $approver->id,
            'decided_at' => now(),
            'decision_notes' => $notes,
        ]);

        if ($status === 'approved') {
            $cursor = $leave->start_date->copy();
            while ($cursor->lte($leave->end_date)) {
                Attendance::query()->updateOrCreate(
                    [
                        'bureau_id' => $leave->bureau_id,
                        'user_id' => $leave->user_id,
                        'attendance_date' => $cursor->toDateString(),
                    ],
                    [
                        'status' => AttendanceStatus::OnLeave->value,
                        'notes' => "Approved {$leave->leave_type} leave",
                        'modified_by' => $approver->id,
                    ],
                );
                $cursor->addDay();
            }
        }

        return $leave->fresh(['user:id,name', 'approver:id,name']);
    }
}
