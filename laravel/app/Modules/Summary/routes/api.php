<?php

declare(strict_types=1);

use App\Modules\Summary\Http\Controllers\SummaryController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'summary']));
Route::get('/count', [SummaryController::class, 'count']);
Route::get('/', [SummaryController::class, 'index']);
Route::post('/', [SummaryController::class, 'store'])->middleware('throttle:llm');
Route::get('/{id}', [SummaryController::class, 'show']);
