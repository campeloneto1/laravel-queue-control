<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class ListQueuesCommand extends Command
{
    protected $signature = 'queue-control:list
                            {--connection= : The queue connection to inspect}';

    protected $description = 'List all queues and their sizes';

    public function handle(QueueControlService $service): int
    {
        $connection = $this->option('connection');

        $this->info('Fetching queue information...');
        $this->newLine();

        $queues = $service->getQueues($connection);

        if (empty($queues)) {
            $this->warn('No queues found.');
            return self::SUCCESS;
        }

        $rows = [];
        $totalJobs = 0;

        foreach ($queues as $queue) {
            $size = $queue['size'] ?? 0;
            $totalJobs += $size;

            $isPaused = $service->isQueuePaused($queue['name']);
            $status = $isPaused ? '<fg=yellow>Paused</>' : '<fg=green>Active</>';

            $rows[] = [
                $queue['name'],
                $queue['connection'] ?? config('queue.default'),
                $size,
                $status,
            ];
        }

        $this->table(
            ['Queue', 'Connection', 'Jobs', 'Status'],
            $rows
        );

        $this->newLine();
        $this->info("Total jobs across all queues: {$totalJobs}");

        return self::SUCCESS;
    }
}
