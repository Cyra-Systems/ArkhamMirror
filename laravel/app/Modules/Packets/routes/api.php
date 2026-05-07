<?php

declare(strict_types=1);

use App\Modules\Packets\Http\Controllers\PacketController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'packets']));
Route::get('/count', [PacketController::class, 'count']);
Route::get('/', [PacketController::class, 'index']);
Route::post('/', [PacketController::class, 'store']);
Route::get('/{id}', [PacketController::class, 'show']);
