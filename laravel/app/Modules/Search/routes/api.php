<?php

declare(strict_types=1);

use App\Modules\Search\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'search']));
Route::get('/count', [SearchController::class, 'count']);
Route::post('/semantic', [SearchController::class, 'semantic']);
Route::post('/fulltext', [SearchController::class, 'fullText']);
Route::post('/chunks', [SearchController::class, 'chunks']);
Route::post('/rag', [SearchController::class, 'rag'])->middleware('throttle:llm');
