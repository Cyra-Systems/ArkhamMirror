<?php

declare(strict_types=1);

use App\Modules\Dashboard\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [DashboardController::class, 'health']);
Route::get('/database', [DashboardController::class, 'database']);
Route::get('/workers', [DashboardController::class, 'workers']);
Route::get('/events', [DashboardController::class, 'events']);
Route::get('/llm', [DashboardController::class, 'llm']);
Route::get('/count', [DashboardController::class, 'count']);
