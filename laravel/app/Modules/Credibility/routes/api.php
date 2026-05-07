<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'credibility']));
Route::get('/count', fn () => response()->json(['count' => 0]));