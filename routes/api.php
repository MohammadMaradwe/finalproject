<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SalaryController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

// API info / health endpoint.
Route::get('/', fn () => response()->json([
    'name' => config('app.name').' API',
    'description' => 'Employee Management System RESTful API',
    'version' => '1.0.0',
    'status' => 'ok',
]));

// Login is throttled to 10 attempts per minute per IP to limit brute force.
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

/*
|--------------------------------------------------------------------------
| Authenticated routes (any active user)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', 'role'])->group(function () {
    // Auth / profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Attendance: any employee can log their own check-in / check-out.
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut']);
    Route::get('/attendance', [AttendanceController::class, 'index']);

    // Leaves: employees apply & view their own; managers/admins review.
    Route::get('/leaves', [LeaveController::class, 'index']);
    Route::post('/leaves', [LeaveController::class, 'store']);
    Route::get('/leaves/{leave}', [LeaveController::class, 'show']);
    Route::delete('/leaves/{leave}', [LeaveController::class, 'destroy']);

    // Read-only access to directory data for every authenticated user.
    Route::get('/departments', [DepartmentController::class, 'index']);
    Route::get('/departments/{department}', [DepartmentController::class, 'show']);
    Route::get('/employees', [EmployeeController::class, 'index']);
    Route::get('/employees/{employee}', [EmployeeController::class, 'show']);

    /*
    |----------------------------------------------------------------------
    | Manager + Admin
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin,manager')->group(function () {
        // Employee management
        Route::post('/employees', [EmployeeController::class, 'store']);
        Route::match(['put', 'patch'], '/employees/{employee}', [EmployeeController::class, 'update']);
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy']);

        // Salary management
        Route::apiResource('salaries', SalaryController::class);

        // Leave review (approve / reject)
        Route::patch('/leaves/{leave}/review', [LeaveController::class, 'review']);

        // Reports & analytics
        Route::prefix('reports')->group(function () {
            Route::get('/overview', [ReportController::class, 'overview']);
            Route::get('/departments', [ReportController::class, 'departments']);
            Route::get('/salaries', [ReportController::class, 'salaries']);
            Route::get('/attendance', [ReportController::class, 'attendance']);
            Route::get('/leaves', [ReportController::class, 'leaves']);
        });
    });

    /*
    |----------------------------------------------------------------------
    | Admin only
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        // User management
        Route::apiResource('users', UserController::class);

        // Department management (write operations)
        Route::post('/departments', [DepartmentController::class, 'store']);
        Route::match(['put', 'patch'], '/departments/{department}', [DepartmentController::class, 'update']);
        Route::delete('/departments/{department}', [DepartmentController::class, 'destroy']);
    });
});
