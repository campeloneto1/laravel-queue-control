<?php

namespace Campelo\QueueControl;

use Campelo\QueueControl\Console\Commands\CancelJobsCommand;
use Campelo\QueueControl\Console\Commands\ClearQueueCommand;
use Campelo\QueueControl\Console\Commands\ListQueuesCommand;
use Campelo\QueueControl\Console\Commands\PauseQueueCommand;
use Campelo\QueueControl\Console\Commands\QueueStatsCommand;
use Campelo\QueueControl\Console\Commands\ResumeQueueCommand;
use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class QueueControlServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/config/queue-control.php', 'queue-control');

        $this->app->singleton(QueueControlService::class, function ($app) {
            return new QueueControlService();
        });
    }

    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/config/queue-control.php' => config_path('queue-control.php'),
        ], 'queue-control-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/database/migrations/' => database_path('migrations'),
        ], 'queue-control-migrations');

        // Load migrations
        $this->loadMigrationsFrom(__DIR__ . '/database/migrations');

        // Load routes
        if (config('queue-control.routes_enabled', true)) {
            $this->loadRoutesFrom(__DIR__ . '/routes/api.php');
        }

        // Register commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                ClearQueueCommand::class,
                CancelJobsCommand::class,
                PauseQueueCommand::class,
                ResumeQueueCommand::class,
                ListQueuesCommand::class,
                QueueStatsCommand::class,
            ]);
        }

        // Register queue event listeners
        $this->registerQueueListeners();
    }

    protected function registerQueueListeners(): void
    {
        if (!config('queue-control.enabled', true)) {
            return;
        }

        // Listen for job processing (before)
        Queue::before(function (JobProcessing $event) {
            app(QueueControlService::class)->beforeJobProcessing($event);
        });

        // Listen for job processed (after)
        Queue::after(function (JobProcessed $event) {
            app(QueueControlService::class)->afterJobProcessed($event);
        });

        // Listen for job failed
        Queue::failing(function (JobFailed $event) {
            app(QueueControlService::class)->onJobFailed($event);
        });
    }
}
