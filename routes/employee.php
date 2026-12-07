<?php

declare(strict_types=1);

use App\Http\Controllers\Employee\DashboardController;
use App\Http\Controllers\Employee\FamilyVisitController;
use App\Http\Controllers\Employee\IdentityAttachmentController;
use App\Http\Controllers\Employee\LeaveController;
use App\Http\Controllers\Employee\LetterController;
use App\Http\Controllers\Employee\QualificationAttachmentController;
use App\Http\Controllers\Employee\QualificationController;
use App\Http\Controllers\Employee\ShortLeaveController;
use App\Http\Controllers\Employee\VisaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('leave', LeaveController::class)->only(['index', 'store']);
    Route::resource('short-leaves', ShortLeaveController::class)
        ->parameters(['short-leaves' => 'shortLeave']);
    Route::resource('qualifications', QualificationController::class);
    Route::resource('letters', LetterController::class);
    Route::resource('visas', VisaController::class);
    Route::resource('family-visits', FamilyVisitController::class)->parameters(['family-visits' => 'familyVisit']);

    Route::prefix('qualifications/{qualification}/attachments')
        ->name('qualifications.attachments.')
        ->group(function (): void {
            Route::post('/', [QualificationAttachmentController::class, 'store'])->name('store');
            Route::get('{media}', [QualificationAttachmentController::class, 'show'])->name('show');
            Route::delete('{media}', [QualificationAttachmentController::class, 'destroy'])->name('destroy');
        });

    Route::get('identities/{identity}/attachments/{media}', [IdentityAttachmentController::class, 'show'])
        ->name('identities.attachments.show');
});
