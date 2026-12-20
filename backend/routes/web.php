<?php

use App\Http\Controllers\Api\BatchController;
use App\Models\DryingBatch;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('dashboard');
});

Route::get('/batch/{batch}/report', function (DryingBatch $batch) {
    $batch->load('commodity');
    $controller = app(BatchController::class);
    $payload = $controller->buildPayload($batch, true);
    return view('batch-report', ['batch' => $batch, 'p' => $payload]);
})->name('batch.report');
