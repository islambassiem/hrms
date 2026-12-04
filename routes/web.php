<?php

declare(strict_types=1);

use App\Http\Controllers\LanguageController;
use App\Models\Employee\Employee;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('welcome'))->name('home');

Route::post('/locale/{locale}', [LanguageController::class, 'update'])->name('locale.update');

require __DIR__.'/employee.php';
require __DIR__.'/settings.php';
require __DIR__.'/hr.php';
require __DIR__.'/head.php';

Route::get('test', function () {
    $employee = Employee::query()->find(3);

    return $employee?->department;
});
