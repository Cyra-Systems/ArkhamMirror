<?php

declare(strict_types=1);

use App\Modules\Settings\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'settings']));
Route::get('/count', [SettingsController::class, 'count']);
Route::get('/{group}', [SettingsController::class, 'index']);
Route::get('/{group}/{key}', [SettingsController::class, 'show']);
Route::put('/{group}/{key}', [SettingsController::class, 'store']);
Route::delete('/{group}/{key}', [SettingsController::class, 'destroy']);
