<?php

declare(strict_types=1);

use App\Modules\Export\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'export']));
Route::get('/count', [ExportController::class, 'count']);
Route::get('/', [ExportController::class, 'index']);
Route::post('/', [ExportController::class, 'store']);
Route::get('/{id}', [ExportController::class, 'show']);
Route::get('/{id}/download', [ExportController::class, 'download']);
