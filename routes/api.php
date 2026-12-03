<?php

use App\Http\Controllers\Api\MetricIngestController;
use App\Http\Middleware\EnsureIngestToken;
use Illuminate\Support\Facades\Route;

Route::post('/v1/metrics', [MetricIngestController::class, 'store'])
    ->middleware([EnsureIngestToken::class, 'throttle:120,1'])
    ->name('api.metrics.store');
