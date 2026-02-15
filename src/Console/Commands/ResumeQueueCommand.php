<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class ResumeQueueCommand extends Command
{
    protected $signature = 'queue-control:resume
                            {queue : The queue name to resume}';

    protected $description = 'Resume processing of a paused queue';

    public function handle(QueueControlService $service): int
    {
        if (!$service->isAuthorized()) {
            $this->error('You are not authorized to perform this action.');
            return self::FAILURE;
        }

        $queue = $this->argument('queue');

        if (!$service->isQueuePaused($queue)) {
            $this->info("Queue '{$queue}' is not paused.");
            return self::SUCCESS;
        }

        $result = $service->resumeQueue($queue);

        if ($result) {
            $this->info("Queue '{$queue}' has been resumed.");
        } else {
            $this->error("Failed to resume queue '{$queue}'.");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
