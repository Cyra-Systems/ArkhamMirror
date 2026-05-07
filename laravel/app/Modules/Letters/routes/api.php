<?php

declare(strict_types=1);

use App\Modules\Letters\Http\Controllers\LetterController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'letters']));
Route::get('/count', [LetterController::class, 'count']);
Route::get('/', [LetterController::class, 'index']);
Route::post('/', [LetterController::class, 'store']);
Route::get('/{id}', [LetterController::class, 'show']);
Route::post('/{id}/render', [LetterController::class, 'render']);
