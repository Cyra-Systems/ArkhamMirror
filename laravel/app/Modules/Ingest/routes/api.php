<?php

declare(strict_types=1);

use App\Modules\Ingest\Http\Controllers\IngestController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'ingest']));
Route::get('/count', [IngestController::class, 'count']);
Route::post('/upload', [IngestController::class, 'upload']);
Route::post('/process/{documentId}', [IngestController::class, 'process']);
