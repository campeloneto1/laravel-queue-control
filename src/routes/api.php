<?php

use Campelo\QueueControl\Http\Controllers\QueueControlController;
use Illuminate\Support\Facades\Route;

Route::prefix(config('queue-control.route_prefix', 'api/queue-control'))
    ->middleware(config('queue-control.route_middleware', ['api', 'auth']))
    ->name('queue-control.')
    ->group(function () {
        // Dashboard & Stats
        Route::get('/dashboard', [QueueControlController::class, 'dashboard'])->name('dashboard');
        Route::get('/filters', [QueueControlController::class, 'filters'])->name('filters');

        // Queues
        Route::get('/queues', [QueueControlController::class, 'queues'])->name('queues');
        Route::get('/queues/{queue}/stats', [QueueControlController::class, 'queueStats'])->name('queue.stats');
        Route::post('/queues/{queue}/clear', [QueueControlController::class, 'clearQueue'])->name('queue.clear');
        Route::post('/queues/{queue}/pause', [QueueControlController::class, 'pauseQueue'])->name('queue.pause');
        Route::post('/queues/{queue}/resume', [QueueControlController::class, 'resumeQueue'])->name('queue.resume');

        // Jobs
        Route::get('/job-class/stats', [QueueControlController::class, 'jobClassStats'])->name('job-class.stats');
        Route::post('/jobs/cancel', [QueueControlController::class, 'cancelJob'])->name('jobs.cancel');
        Route::post('/jobs/cancel-by-class', [QueueControlController::class, 'cancelJobsByClass'])->name('jobs.cancel-by-class');
        Route::get('/jobs/cancelled', [QueueControlController::class, 'cancelledJobs'])->name('jobs.cancelled');

        // Metrics
        Route::get('/metrics', [QueueControlController::class, 'metrics'])->name('metrics');
        Route::get('/metrics/{id}', [QueueControlController::class, 'metricShow'])->name('metrics.show');

        // Batches
        Route::get('/batches', [QueueControlController::class, 'batches'])->name('batches');
        Route::get('/batches/{batchId}', [QueueControlController::class, 'batchShow'])->name('batches.show');
        Route::post('/batches/{batchId}/cancel', [QueueControlController::class, 'batchCancel'])->name('batches.cancel');
    });
