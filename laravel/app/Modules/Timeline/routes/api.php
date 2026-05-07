<?php

declare(strict_types=1);

use App\Modules\Timeline\Http\Controllers\TimelineController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'timeline']));
Route::get('/count', [TimelineController::class, 'count']);
Route::get('/', [TimelineController::class, 'index']);
Route::post('/', [TimelineController::class, 'store']);
Route::get('/{id}', [TimelineController::class, 'show']);
