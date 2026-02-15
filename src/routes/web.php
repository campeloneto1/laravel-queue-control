<?php

use Campelo\QueueControl\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix(config('queue-control.dashboard.path', 'queue-control'))
    ->middleware(config('queue-control.dashboard.middleware', ['web', 'auth']))
    ->name('queue-control.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/queues', [DashboardController::class, 'queues'])->name('queues.index');
        Route::get('/jobs', [DashboardController::class, 'jobs'])->name('jobs.index');
        Route::get('/metrics', [DashboardController::class, 'metrics'])->name('metrics');
        Route::get('/batches', [DashboardController::class, 'batches'])->name('batches');
        Route::get('/batches/{batchId}', [DashboardController::class, 'batchShow'])->name('batches.show');
    });
