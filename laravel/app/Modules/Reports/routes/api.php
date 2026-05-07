<?php

declare(strict_types=1);

use App\Modules\Reports\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'reports']));
Route::get('/count', [ReportController::class, 'count']);
Route::get('/', [ReportController::class, 'index']);
Route::post('/', [ReportController::class, 'store']);
Route::get('/{id}', [ReportController::class, 'show']);
Route::put('/{id}', [ReportController::class, 'update']);
Route::post('/{id}/publish', [ReportController::class, 'publish']);
