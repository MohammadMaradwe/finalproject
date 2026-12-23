<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Salary\StoreSalaryRequest;
use App\Http\Requests\Salary\UpdateSalaryRequest;
use App\Http\Resources\SalaryResource;
use App\Models\Salary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Log;

class SalaryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $salaries = Salary::query()
            ->with('employee')
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->integer('employee_id')))
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return SalaryResource::collection($salaries);
    }

    public function store(StoreSalaryRequest $request): JsonResponse
    {
        $salary = Salary::create($request->validated());

        Log::info('Salary record created', ['by' => $request->user()->id, 'salary_id' => $salary->id]);

        return response()->json([
            'message' => 'Salary record created successfully.',
            'salary' => new SalaryResource($salary->load('employee')),
        ], 201);
    }

    public function show(Salary $salary): SalaryResource
    {
        return new SalaryResource($salary->load('employee'));
    }

    public function update(UpdateSalaryRequest $request, Salary $salary): JsonResponse
    {
        $salary->update($request->validated());

        Log::info('Salary record updated', ['by' => $request->user()->id, 'salary_id' => $salary->id]);

        return response()->json([
            'message' => 'Salary record updated successfully.',
            'salary' => new SalaryResource($salary->load('employee')),
        ]);
    }

    public function destroy(Request $request, Salary $salary): JsonResponse
    {
        $salary->delete();

        Log::info('Salary record deleted', ['by' => $request->user()->id, 'salary_id' => $salary->id]);

        return response()->json([
            'message' => 'Salary record deleted successfully.',
        ]);
    }
}
