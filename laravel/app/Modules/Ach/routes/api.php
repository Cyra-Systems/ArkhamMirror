<?php

declare(strict_types=1);

use App\Modules\Ach\Http\Controllers\MatrixController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok', 'shard' => 'ach']));
Route::get('/count', [MatrixController::class, 'count']);
Route::get('/matrices', [MatrixController::class, 'index']);
Route::post('/matrices', [MatrixController::class, 'store']);
Route::get('/matrices/{id}', [MatrixController::class, 'show']);
Route::delete('/matrices/{id}', [MatrixController::class, 'destroy']);
Route::post('/matrices/{id}/hypotheses', [MatrixController::class, 'addHypothesis']);
Route::post('/matrices/{id}/evidence', [MatrixController::class, 'addEvidence']);
Route::put('/matrices/{id}/ratings/{hypothesisId}/{evidenceId}', [MatrixController::class, 'setRating']);
Route::post('/matrices/{id}/scores', [MatrixController::class, 'calculateScores']);
Route::get('/matrices/{id}/diagnosticity', [MatrixController::class, 'diagnosticity']);
Route::get('/matrices/{id}/sensitivity', [MatrixController::class, 'sensitivity']);
Route::get('/matrices/{id}/report.pdf', [MatrixController::class, 'reportPdf']);
Route::post('/matrices/{id}/devils-advocate', [MatrixController::class, 'devilsAdvocate'])->middleware('throttle:llm');
Route::post('/matrices/{id}/suggest-hypotheses', [MatrixController::class, 'suggestHypotheses'])->middleware('throttle:llm');
Route::get('/matrices/{id}/premortems', [MatrixController::class, 'premortems']);
Route::post('/matrices/{id}/hypotheses/{hypothesisId}/premortem', [MatrixController::class, 'createPremortem']);
Route::post('/matrices/{id}/hypotheses/{hypothesisId}/premortem/generate', [MatrixController::class, 'generatePremortem'])->middleware('throttle:llm');
Route::get('/matrices/{id}/scenarios', [MatrixController::class, 'scenarios']);
Route::post('/matrices/{id}/scenarios', [MatrixController::class, 'createScenario']);
Route::post('/matrices/{id}/scenarios/generate', [MatrixController::class, 'generateScenario'])->middleware('throttle:llm');
