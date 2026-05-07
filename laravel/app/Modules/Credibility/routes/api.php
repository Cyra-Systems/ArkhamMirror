<?php

declare(strict_types=1);

use App\Modules\Credibility\Http\Controllers\CredibilityController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'credibility']));
Route::get('/count', [CredibilityController::class, 'count']);
Route::get('/', [CredibilityController::class, 'index']);
Route::post('/', [CredibilityController::class, 'store']);
Route::get('/{id}', [CredibilityController::class, 'show']);
