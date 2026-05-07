<?php

declare(strict_types=1);

use App\Modules\Parse\Http\Controllers\ParseController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'parse']));
Route::get('/count', [ParseController::class, 'count']);
Route::post('/', [ParseController::class, 'parse']);
Route::get('/chunks/{documentId}', [ParseController::class, 'chunks']);
