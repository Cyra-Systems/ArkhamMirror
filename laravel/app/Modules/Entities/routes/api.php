<?php

declare(strict_types=1);

use App\Modules\Entities\Http\Controllers\EntityController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'entities']));
Route::get('/count', [EntityController::class, 'count']);
Route::get('/', [EntityController::class, 'index']);
Route::post('/', [EntityController::class, 'store']);
Route::get('/{id}', [EntityController::class, 'show']);
Route::post('/{id}/merge', [EntityController::class, 'merge']);
Route::post('/extract', [EntityController::class, 'extract'])->middleware('throttle:llm');
