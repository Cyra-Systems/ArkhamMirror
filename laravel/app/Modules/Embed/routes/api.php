<?php

declare(strict_types=1);

use App\Modules\Embed\Http\Controllers\EmbedController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'embed']));
Route::get('/count', [EmbedController::class, 'count']);
Route::post('/', [EmbedController::class, 'store']);
Route::post('/search', [EmbedController::class, 'searchByText']);
Route::post('/search/vector', [EmbedController::class, 'searchByVector']);
