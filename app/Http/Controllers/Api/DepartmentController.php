<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Department\StoreDepartmentRequest;
use App\Http\Requests\Department\UpdateDepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class DepartmentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $departments = Department::query()
            ->with('manager')
            ->withCount('employees')
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', '%'.$request->string('search').'%'))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return DepartmentResource::collection($departments);
    }

    public function store(StoreDepartmentRequest $request): JsonResponse
    {
        $department = Department::create($request->validated());

        Log::info('Department created', ['by' => $request->user()->id, 'department_id' => $department->id]);

        return response()->json([
            'message' => 'Department created successfully.',
            'department' => new DepartmentResource($department->load('manager')),
        ], 201);
    }

    public function show(Department $department): DepartmentResource
    {
        return new DepartmentResource(
            $department->load(['manager', 'employees'])->loadCount('employees')
        );
    }

    public function update(UpdateDepartmentRequest $request, Department $department): JsonResponse
    {
        $department->update($request->validated());

        Log::info('Department updated', ['by' => $request->user()->id, 'department_id' => $department->id]);

        return response()->json([
            'message' => 'Department updated successfully.',
            'department' => new DepartmentResource($department->load('manager')),
        ]);
    }

    public function destroy(Request $request, Department $department): JsonResponse
    {
        $department->delete();

        Log::info('Department deleted', ['by' => $request->user()->id, 'department_id' => $department->id]);

        return response()->json([
            'message' => 'Department deleted successfully.',
        ]);
    }
}
