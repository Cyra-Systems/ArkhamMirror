<?php

declare(strict_types=1);

use App\Modules\Patterns\Http\Controllers\PatternController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'patterns']));
Route::get('/count', [PatternController::class, 'count']);
Route::get('/', [PatternController::class, 'index']);
Route::post('/', [PatternController::class, 'store']);
Route::get('/{id}', [PatternController::class, 'show']);
Route::post('/discover', [PatternController::class, 'discover']);
