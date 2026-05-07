<?php

declare(strict_types=1);

use App\Modules\Ocr\Http\Controllers\OcrController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'ocr']));
Route::get('/count', [OcrController::class, 'count']);
Route::get('/status', [OcrController::class, 'status']);
Route::post('/extract/{documentId}', [OcrController::class, 'extract']);
