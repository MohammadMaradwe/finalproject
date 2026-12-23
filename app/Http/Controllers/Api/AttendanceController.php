<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttendanceResource;
use App\Models\Attendance;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    /**
     * List attendance records. Employees see only their own.
     * Filter by employee_id, date, from, to, status.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $records = Attendance::query()
            ->with('employee')
            ->when($user->isEmployee(), fn ($q) => $q->where('employee_id', optional($user->employee)->id))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('date', $request->date('date')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->date('to')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->latest('date')
            ->paginate($request->integer('per_page', 15));

        return AttendanceResource::collection($records);
    }

    /**
     * Log a check-in for the current day.
     */
    public function checkIn(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        if ($employee instanceof JsonResponse) {
            return $employee;
        }

        $today = now()->toDateString();

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->first();

        if ($attendance && $attendance->check_in) {
            return response()->json([
                'message' => 'You have already checked in today.',
                'attendance' => new AttendanceResource($attendance),
            ], 422);
        }

        if (! $attendance) {
            $attendance = new Attendance([
                'employee_id' => $employee->id,
                'date' => $today,
            ]);
        }

        // Mark as "late" when checking in after 09:00.
        $now = now();
        $attendance->check_in = $now;
        $attendance->status = $now->format('H:i') > '09:00' ? 'late' : 'present';
        $attendance->save();

        Log::info('Attendance check-in', ['employee_id' => $employee->id]);

        return response()->json([
            'message' => 'Checked in successfully.',
            'attendance' => new AttendanceResource($attendance),
        ], 201);
    }

    /**
     * Log a check-out for the current day.
     */
    public function checkOut(Request $request): JsonResponse
    {
        $employee = $this->resolveEmployee($request);

        if ($employee instanceof JsonResponse) {
            return $employee;
        }

        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', now()->toDateString())
            ->first();

        if (! $attendance || ! $attendance->check_in) {
            return response()->json([
                'message' => 'You must check in before checking out.',
            ], 422);
        }

        if ($attendance->check_out) {
            return response()->json([
                'message' => 'You have already checked out today.',
                'attendance' => new AttendanceResource($attendance),
            ], 422);
        }

        $attendance->check_out = now();
        $attendance->save();

        Log::info('Attendance check-out', ['employee_id' => $employee->id]);

        return response()->json([
            'message' => 'Checked out successfully.',
            'attendance' => new AttendanceResource($attendance),
        ]);
    }

    /**
     * Resolve the employee the attendance applies to.
     * Employees act on their own profile; admin/manager may pass employee_id.
     */
    private function resolveEmployee(Request $request): Employee|JsonResponse
    {
        $user = $request->user();

        if ($user->isEmployee()) {
            $employee = $user->employee;

            if (! $employee) {
                return response()->json([
                    'message' => 'Your account is not linked to an employee profile.',
                ], 422);
            }

            return $employee;
        }

        $request->validate(['employee_id' => ['required', 'exists:employees,id']]);

        return Employee::findOrFail($request->integer('employee_id'));
    }
}
