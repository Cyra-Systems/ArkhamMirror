<?php

declare(strict_types=1);

use App\Modules\Graph\Http\Controllers\GraphController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'graph']));
Route::get('/count', [GraphController::class, 'count']);
Route::get('/elements', [GraphController::class, 'elements']);
Route::post('/nodes', [GraphController::class, 'storeNode']);
Route::post('/edges', [GraphController::class, 'storeEdge']);
Route::get('/nodes/{nodeId}/neighbors', [GraphController::class, 'neighbors']);
