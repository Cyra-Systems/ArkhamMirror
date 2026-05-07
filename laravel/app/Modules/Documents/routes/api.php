<?php

declare(strict_types=1);

use App\Modules\Documents\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'documents']));
Route::get('/count', [DocumentController::class, 'count']);
Route::get('/', [DocumentController::class, 'index']);
Route::post('/', [DocumentController::class, 'upload']);
Route::get('/{id}', [DocumentController::class, 'show']);
Route::delete('/{id}', [DocumentController::class, 'destroy']);
