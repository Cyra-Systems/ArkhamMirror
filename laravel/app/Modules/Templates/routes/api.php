<?php

declare(strict_types=1);

use App\Modules\Templates\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'templates']));
Route::get('/count', [TemplateController::class, 'count']);
Route::get('/', [TemplateController::class, 'index']);
Route::post('/', [TemplateController::class, 'store']);
Route::get('/{id}', [TemplateController::class, 'show']);
Route::put('/{id}', [TemplateController::class, 'update']);
Route::delete('/{id}', [TemplateController::class, 'destroy']);
Route::post('/{id}/render', [TemplateController::class, 'render']);
