<?php

declare(strict_types=1);

use App\Modules\Contradictions\Http\Controllers\ContradictionController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'contradictions']));
Route::get('/count', [ContradictionController::class, 'count']);
Route::get('/', [ContradictionController::class, 'index']);
Route::post('/', [ContradictionController::class, 'store']);
Route::get('/{id}', [ContradictionController::class, 'show']);
Route::put('/{id}', [ContradictionController::class, 'update']);
