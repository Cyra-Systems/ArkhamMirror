<?php

declare(strict_types=1);

use App\Modules\Claims\Http\Controllers\ClaimController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'claims']));
Route::get('/count', [ClaimController::class, 'count']);
Route::get('/', [ClaimController::class, 'index']);
Route::post('/', [ClaimController::class, 'store']);
Route::get('/{id}', [ClaimController::class, 'show']);
