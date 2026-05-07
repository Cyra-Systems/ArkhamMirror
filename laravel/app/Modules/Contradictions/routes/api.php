<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'contradictions']));
Route::get('/count', fn () => response()->json(['count' => 0]));