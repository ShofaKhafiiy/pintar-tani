<?php

use App\Http\Controllers\Api\BatchController;
use App\Http\Controllers\Api\TelemetryController;
use Illuminate\Support\Facades\Route;

Route::post('/telemetry', [TelemetryController::class, 'store']);
Route::get('/latest', [TelemetryController::class, 'latest']);
Route::post('/control', [TelemetryController::class, 'updateControl']);
Route::get('/export-csv', [TelemetryController::class, 'exportCsv']);

// v2 — Batch & Komoditas
Route::get('/commodities', [BatchController::class, 'commodities']);
Route::post('/commodities', [BatchController::class, 'storeCommodity']);
Route::get('/batches/active', [BatchController::class, 'active']);
Route::get('/batches', [BatchController::class, 'index']);
Route::post('/batches/start', [BatchController::class, 'start']);
Route::get('/batches/{batch}', [BatchController::class, 'show']);
Route::post('/batches/{batch}/finish', [BatchController::class, 'finish']);
Route::post('/batches/{batch}/abort', [BatchController::class, 'abortBatch']);
Route::get('/batches/{batch}/export-csv', [BatchController::class, 'exportCsv']);
