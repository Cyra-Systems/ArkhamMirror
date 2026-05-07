<?php

declare(strict_types=1);

use App\Modules\Provenance\Http\Controllers\ProvenanceController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'provenance']));
Route::get('/count', [ProvenanceController::class, 'count']);
Route::get('/', [ProvenanceController::class, 'index']);
Route::post('/', [ProvenanceController::class, 'store']);
Route::get('/{subjectType}/{subjectId}', [ProvenanceController::class, 'lineage']);
