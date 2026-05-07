<?php

declare(strict_types=1);

use App\Modules\Anomalies\Http\Controllers\AnomalyController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'anomalies']));
Route::get('/count', [AnomalyController::class, 'count']);
Route::get('/', [AnomalyController::class, 'index']);
Route::post('/', [AnomalyController::class, 'store']);
Route::get('/{id}', [AnomalyController::class, 'show']);
