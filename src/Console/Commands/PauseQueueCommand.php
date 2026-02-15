<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class PauseQueueCommand extends Command
{
    protected $signature = 'queue-control:pause
                            {queue : The queue name to pause}
                            {--minutes= : Auto-resume after N minutes}';

    protected $description = 'Pause processing of a queue';

    public function handle(QueueControlService $service): int
    {
        if (!$service->isAuthorized()) {
            $this->error('You are not authorized to perform this action.');
            return self::FAILURE;
        }

        $queue = $this->argument('queue');
        $minutes = $this->option('minutes');

        if ($service->isQueuePaused($queue)) {
            $this->warn("Queue '{$queue}' is already paused.");
            return self::SUCCESS;
        }

        $result = $service->pauseQueue($queue, $minutes ? (int) $minutes : null);

        if ($result) {
            $message = "Queue '{$queue}' has been paused.";

            if ($minutes) {
                $message .= " Will auto-resume in {$minutes} minutes.";
            }

            $this->info($message);
            $this->warn('Workers will release jobs back to the queue with a 60-second delay.');
        } else {
            $this->error("Failed to pause queue '{$queue}'.");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
