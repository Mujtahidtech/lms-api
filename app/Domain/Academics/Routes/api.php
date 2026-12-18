<?php

declare(strict_types=1);

use App\Domain\Academics\Http\Controllers\GuardianController;
use App\Domain\Academics\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::post('students', [StudentController::class, 'store']);
    Route::post('guardians', [GuardianController::class, 'store']);
});
