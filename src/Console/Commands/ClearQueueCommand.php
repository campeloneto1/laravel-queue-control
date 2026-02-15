<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class ClearQueueCommand extends Command
{
    protected $signature = 'queue-control:clear
                            {queue : The queue name to clear}
                            {--connection= : The queue connection}
                            {--force : Skip confirmation}';

    protected $description = 'Clear all jobs from a specific queue';

    public function handle(QueueControlService $service): int
    {
        if (!$service->isAuthorized()) {
            $this->error('You are not authorized to perform this action.');
            return self::FAILURE;
        }

        $queue = $this->argument('queue');
        $connection = $this->option('connection');

        // Get queue size first
        $size = $service->getQueueSize($queue, $connection);

        if ($size === 0) {
            $this->info("Queue '{$queue}' is already empty.");
            return self::SUCCESS;
        }

        $this->warn("Queue '{$queue}' has {$size} jobs.");

        if (!$this->option('force') && !$this->confirm('Are you sure you want to clear all jobs from this queue?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        $this->info('Clearing queue...');

        $result = $service->clearQueue($queue, $connection);

        if ($result['success']) {
            $this->info("Successfully cleared {$result['cleared']} jobs from queue '{$queue}'.");
        } else {
            $this->error("Failed to clear queue: {$result['error']}");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
