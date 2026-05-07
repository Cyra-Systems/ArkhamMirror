<?php

declare(strict_types=1);

use App\Modules\Projects\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'projects']));
Route::get('/count', [ProjectController::class, 'count']);
Route::get('/', [ProjectController::class, 'index']);
Route::post('/', [ProjectController::class, 'store']);
Route::get('/{id}', [ProjectController::class, 'show']);
Route::put('/{id}', [ProjectController::class, 'update']);
Route::delete('/{id}', [ProjectController::class, 'destroy']);
