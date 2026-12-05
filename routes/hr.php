<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Http\Controllers\HR\DashboardController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\EmployeeEditController;
use App\Http\Controllers\HR\EmployeeQualificationAttachmentController;
use App\Http\Controllers\HR\EmployeeQualificationController;
use Illuminate\Support\Facades\Route;

Route::prefix('hr')
    ->name('hr.')
    ->middleware(['auth', 'can:'.PermissionEnum::HR_PAGE->value])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->name('employees.index');
        Route::get('/employees/{employee}/edit', [EmployeeEditController::class, 'edit'])
            ->name('employees.edit');
        Route::patch('/employees/{employee}', [EmployeeEditController::class, 'update'])
            ->name('employees.update');

        Route::prefix('/employees/{employee}/qualifications')
            ->name('employees.qualifications.')
            ->group(function (): void {
                Route::get('/', [EmployeeQualificationController::class, 'index'])->name('index');
                Route::get('/create', [EmployeeQualificationController::class, 'create'])->name('create');
                Route::post('/', [EmployeeQualificationController::class, 'store'])->name('store');
                Route::get('/{qualification}', [EmployeeQualificationController::class, 'show'])->name('show');
                Route::get('/{qualification}/edit', [EmployeeQualificationController::class, 'edit'])->name('edit');
                Route::put('/{qualification}', [EmployeeQualificationController::class, 'update'])->name('update');
                Route::post('/{qualification}/attachments', [EmployeeQualificationAttachmentController::class, 'store'])
                    ->name('attachments.store');
                Route::delete('/{qualification}/attachments/{media}', [EmployeeQualificationAttachmentController::class, 'destroy'])
                    ->name('attachments.destroy');
            });
    });
