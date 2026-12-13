<?php

declare(strict_types=1);

use App\Enums\PermissionEnum;
use App\Http\Controllers\HR\DashboardController;
use App\Http\Controllers\HR\EmployeeAddressController;
use App\Http\Controllers\HR\EmployeeController;
use App\Http\Controllers\HR\EmployeeEditController;
use App\Http\Controllers\HR\EmployeeIdentityAttachmentController;
use App\Http\Controllers\HR\EmployeeIdentityController;
use App\Http\Controllers\HR\EmployeeOnboardingController;
use App\Http\Controllers\HR\EmployeeQualificationAttachmentController;
use App\Http\Controllers\HR\EmployeeQualificationController;
use App\Http\Controllers\HR\LeaveAttachmentController;
use App\Http\Controllers\HR\LeaveBulkDecisionController;
use App\Http\Controllers\HR\LeaveController;
use App\Http\Controllers\HR\LeaveDecisionController;
use App\Http\Controllers\HR\ShortLeaveAttachmentController;
use App\Http\Controllers\HR\ShortLeaveBulkDecisionController;
use App\Http\Controllers\HR\ShortLeaveController;
use App\Http\Controllers\HR\ShortLeaveDecisionController;
use Illuminate\Support\Facades\Route;

Route::prefix('hr')
    ->name('hr.')
    ->middleware(['auth', 'can:'.PermissionEnum::HR_PAGE->value])
    ->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/leaves', [LeaveController::class, 'index'])->name('leaves.index');
        Route::patch('/leaves/decisions/bulk', LeaveBulkDecisionController::class)->name('leaves.bulk-decision');
        Route::patch('/leaves/{leave}/decision', LeaveDecisionController::class)->name('leaves.decision');
        Route::get('/leaves/{leave}', [LeaveController::class, 'show'])->name('leaves.show');
        Route::get('/leaves/{leave}/attachments/{media}/download', [LeaveAttachmentController::class, 'show'])
            ->name('leaves.attachments.download');
        Route::get('/short-leaves', [ShortLeaveController::class, 'index'])->name('short-leaves.index');
        Route::patch('/short-leaves/decisions/bulk', ShortLeaveBulkDecisionController::class)
            ->name('short-leaves.bulk-decision');
        Route::patch('/short-leaves/{shortLeave}/decision', ShortLeaveDecisionController::class)
            ->name('short-leaves.decision');
        Route::get('/short-leaves/{shortLeave}', [ShortLeaveController::class, 'show'])
            ->name('short-leaves.show');
        Route::get('/short-leaves/{shortLeave}/attachments/{media}/download', [ShortLeaveAttachmentController::class, 'show'])
            ->name('short-leaves.attachments.download');
        Route::get('/employees', [EmployeeController::class, 'index'])
            ->name('employees.index');
        Route::get('/employees/create', [EmployeeOnboardingController::class, 'create'])
            ->name('employees.create');
        Route::post('/employees', [EmployeeOnboardingController::class, 'store'])
            ->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeEditController::class, 'edit'])
            ->name('employees.edit');
        Route::patch('/employees/{employee}', [EmployeeEditController::class, 'update'])
            ->name('employees.update');

        Route::prefix('/employees/{employee}/address')
            ->name('employees.address.')
            ->group(function (): void {
                Route::get('/', [EmployeeAddressController::class, 'edit'])->name('edit');
                Route::post('/', [EmployeeAddressController::class, 'store'])->name('store');
                Route::put('/', [EmployeeAddressController::class, 'update'])->name('update');
            });

        Route::prefix('/employees/{employee}/identities')
            ->name('employees.identities.')
            ->group(function (): void {
                Route::get('/', [EmployeeIdentityController::class, 'index'])->name('index');
                Route::get('/create', [EmployeeIdentityController::class, 'create'])->name('create');
                Route::post('/', [EmployeeIdentityController::class, 'store'])->name('store');
                Route::get('/{identity}/edit', [EmployeeIdentityController::class, 'edit'])->name('edit');
                Route::put('/{identity}', [EmployeeIdentityController::class, 'update'])->name('update');
                Route::post('/{identity}/attachments', [EmployeeIdentityAttachmentController::class, 'store'])
                    ->name('attachments.store');
                Route::get('/{identity}/attachments/{media}', [EmployeeIdentityAttachmentController::class, 'show'])
                    ->name('attachments.show');
                Route::delete('/{identity}/attachments/{media}', [EmployeeIdentityAttachmentController::class, 'destroy'])
                    ->name('attachments.destroy');
            });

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
                Route::get('/{qualification}/attachments/{media}', [EmployeeQualificationAttachmentController::class, 'show'])
                    ->name('attachments.show');
                Route::delete('/{qualification}/attachments/{media}', [EmployeeQualificationAttachmentController::class, 'destroy'])
                    ->name('attachments.destroy');
            });
    });
