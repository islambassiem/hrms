<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Http\Controllers\HR\DashboardController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\EmployeeOnboardingController;
use Illuminate\Support\Facades\Route;

Route::prefix('hr')
    ->name('hr.')
    ->middleware(['auth', 'can:'.PermissionEnum::HR_PAGE->value])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->name('employees.index');
        Route::get('/employees/create', [EmployeeOnboardingController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeOnboardingController::class, 'store'])->name('employees.store');
    });
