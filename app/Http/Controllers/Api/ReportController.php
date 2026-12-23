<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Salary;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Overview counts across the whole system.
     */
    public function overview(): JsonResponse
    {
        return response()->json([
            'data' => [
                'employees' => Employee::count(),
                'departments' => DB::table('departments')->count(),
                'users' => DB::table('users')->count(),
                'pending_leaves' => Leave::where('status', 'pending')->count(),
                'attendance_today' => Attendance::whereDate('date', now()->toDateString())->count(),
            ],
        ]);
    }

    /**
     * Department-wise employee distribution.
     */
    public function departments(): JsonResponse
    {
        $data = DB::table('departments')
            ->leftJoin('employees', 'employees.department_id', '=', 'departments.id')
            ->select('departments.id', 'departments.name', DB::raw('COUNT(employees.id) as employees_count'))
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('employees_count')
            ->get();

        return response()->json([
            'data' => $data,
            'total_employees' => Employee::count(),
        ]);
    }

    /**
     * Salary distribution and statistics.
     */
    public function salaries(): JsonResponse
    {
        $stats = Salary::selectRaw('
            COUNT(*) as records,
            COALESCE(SUM(amount + bonuses - deductions), 0) as total_net,
            COALESCE(AVG(amount + bonuses - deductions), 0) as average_net,
            COALESCE(MIN(amount + bonuses - deductions), 0) as min_net,
            COALESCE(MAX(amount + bonuses - deductions), 0) as max_net
        ')->first();

        // Net salary grouped by department.
        $byDepartment = DB::table('salaries')
            ->join('employees', 'employees.id', '=', 'salaries.employee_id')
            ->leftJoin('departments', 'departments.id', '=', 'employees.department_id')
            ->select(
                'departments.name as department',
                DB::raw('COUNT(salaries.id) as records'),
                DB::raw('SUM(salaries.amount + salaries.bonuses - salaries.deductions) as total_net')
            )
            ->groupBy('departments.name')
            ->get();

        return response()->json([
            'summary' => [
                'records' => (int) $stats->records,
                'total_net' => round((float) $stats->total_net, 2),
                'average_net' => round((float) $stats->average_net, 2),
                'min_net' => round((float) $stats->min_net, 2),
                'max_net' => round((float) $stats->max_net, 2),
            ],
            'by_department' => $byDepartment,
        ]);
    }

    /**
     * Attendance report: counts grouped by status, plus optional date range.
     */
    public function attendance(): JsonResponse
    {
        $byStatus = Attendance::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        $today = Attendance::whereDate('date', now()->toDateString())
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        return response()->json([
            'by_status' => $byStatus,
            'today' => $today,
        ]);
    }

    /**
     * Leave statistics grouped by status.
     */
    public function leaves(): JsonResponse
    {
        $byStatus = Leave::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get();

        return response()->json([
            'by_status' => $byStatus,
            'total' => Leave::count(),
        ]);
    }
}
