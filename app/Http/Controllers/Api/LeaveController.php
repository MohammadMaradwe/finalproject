<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ReviewLeaveRequest;
use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Http\Resources\LeaveResource;
use App\Models\Leave;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class LeaveController extends Controller
{
    /**
     * List leave requests. Employees only see their own; managers/admins see all.
     * Filter by status and employee_id.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $user = $request->user();

        $leaves = Leave::query()
            ->with(['employee', 'reviewer'])
            ->when($user->isEmployee(), fn ($q) => $q->where('employee_id', optional($user->employee)->id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return LeaveResource::collection($leaves);
    }

    /**
     * Apply for leave. Employees apply for themselves; admin/manager may pass employee_id.
     */
    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        if ($user->isEmployee()) {
            $employee = $user->employee;

            if (! $employee) {
                return response()->json([
                    'message' => 'Your account is not linked to an employee profile.',
                ], 422);
            }

            $data['employee_id'] = $employee->id;
        } elseif (empty($data['employee_id'])) {
            return response()->json([
                'message' => 'The employee_id field is required for managers and admins.',
            ], 422);
        }

        $data['status'] = 'pending';
        $leave = Leave::create($data);

        Log::info('Leave request submitted', ['by' => $user->id, 'leave_id' => $leave->id]);

        return response()->json([
            'message' => 'Leave request submitted successfully.',
            'leave' => new LeaveResource($leave->load('employee')),
        ], 201);
    }

    public function show(Request $request, Leave $leave): LeaveResource|JsonResponse
    {
        $user = $request->user();

        if ($user->isEmployee() && $leave->employee_id !== optional($user->employee)->id) {
            return response()->json(['message' => 'This action is unauthorized.'], 403);
        }

        return new LeaveResource($leave->load(['employee', 'reviewer']));
    }

    /**
     * Approve or reject a leave request (manager/admin only).
     */
    public function review(ReviewLeaveRequest $request, Leave $leave): JsonResponse
    {
        if ($leave->status !== 'pending') {
            return response()->json([
                'message' => "This leave request has already been {$leave->status}.",
            ], 422);
        }

        $leave->update([
            'status' => $request->validated()['status'],
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        Log::info('Leave request reviewed', [
            'by' => $request->user()->id,
            'leave_id' => $leave->id,
            'status' => $leave->status,
        ]);

        return response()->json([
            'message' => "Leave request {$leave->status} successfully.",
            'leave' => new LeaveResource($leave->load(['employee', 'reviewer'])),
        ]);
    }

    public function destroy(Request $request, Leave $leave): JsonResponse
    {
        $user = $request->user();

        // Employees may only delete their own pending requests.
        if ($user->isEmployee()) {
            if ($leave->employee_id !== optional($user->employee)->id || $leave->status !== 'pending') {
                return response()->json(['message' => 'This action is unauthorized.'], 403);
            }
        }

        $leave->delete();

        Log::info('Leave request deleted', ['by' => $user->id, 'leave_id' => $leave->id]);

        return response()->json([
            'message' => 'Leave request deleted successfully.',
        ]);
    }
}
