<?php

declare(strict_types=1);

use App\Modules\MediaForensics\Http\Controllers\MediaForensicsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'media-forensics']));
Route::get('/count', [MediaForensicsController::class, 'count']);
Route::get('/status', [MediaForensicsController::class, 'status']);
Route::post('/tineye', [MediaForensicsController::class, 'tineyeSearch'])->middleware('throttle:llm');
Route::post('/vision', [MediaForensicsController::class, 'visionAnnotate'])->middleware('throttle:llm');
Route::post('/serp', [MediaForensicsController::class, 'serpSearch'])->middleware('throttle:llm');
