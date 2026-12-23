<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class EmployeeController extends Controller
{
    /**
     * List employees with advanced search and filtering.
     *
     * Supported query params: search (name/email), department_id, role,
     * job_title, per_page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $employees = Employee::query()
            ->with(['department', 'user', 'salary'])
            // Search by name or email.
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search');
                $q->where(fn ($sub) => $sub
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            // Filter by department.
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')))
            // Filter by job title.
            ->when($request->filled('job_title'), fn ($q) => $q->where('job_title', 'like', '%'.$request->string('job_title').'%'))
            // Filter by the linked user's role.
            ->when($request->filled('role'), fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', $request->string('role'))))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return EmployeeResource::collection($employees);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $employee = Employee::create($request->validated());

        Log::info('Employee created', ['by' => $request->user()->id, 'employee_id' => $employee->id]);

        return response()->json([
            'message' => 'Employee created successfully.',
            'employee' => new EmployeeResource($employee->load(['department', 'user'])),
        ], 201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        return new EmployeeResource(
            $employee->load(['department', 'user', 'salary', 'leaves', 'attendances'])
        );
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): JsonResponse
    {
        $employee->update($request->validated());

        Log::info('Employee updated', ['by' => $request->user()->id, 'employee_id' => $employee->id]);

        return response()->json([
            'message' => 'Employee updated successfully.',
            'employee' => new EmployeeResource($employee->load(['department', 'user'])),
        ]);
    }

    public function destroy(Request $request, Employee $employee): JsonResponse
    {
        $employee->delete();

        Log::info('Employee deleted', ['by' => $request->user()->id, 'employee_id' => $employee->id]);

        return response()->json([
            'message' => 'Employee deleted successfully.',
        ]);
    }
}
