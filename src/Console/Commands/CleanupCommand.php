<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Models\CancelledJob;
use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Models\QueueBatch;
use Illuminate\Console\Command;

class CleanupCommand extends Command
{
    protected $signature = 'queue-control:cleanup
                            {--dry-run : Show what would be deleted without actually deleting}';

    protected $description = 'Cleanup old records from queue control tables';

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->warn('DRY RUN - No records will be deleted');
            $this->newLine();
        }

        $this->info('Cleaning up queue control records...');
        $this->newLine();

        // Cleanup cancelled jobs
        $cancelledRetention = config('queue-control.cancellation.retention_hours', 24);
        $cancelledCount = CancelledJob::where('created_at', '<=', now()->subHours($cancelledRetention))->count();

        $this->line("Cancelled jobs older than {$cancelledRetention} hours: {$cancelledCount}");

        if (!$dryRun && $cancelledCount > 0) {
            CancelledJob::where('created_at', '<=', now()->subHours($cancelledRetention))->delete();
        }

        // Cleanup job metrics
        $metricsRetention = config('queue-control.metrics.retention_days', 7);
        $metricsCount = JobMetric::where('created_at', '<=', now()->subDays($metricsRetention))->count();

        $this->line("Job metrics older than {$metricsRetention} days: {$metricsCount}");

        if (!$dryRun && $metricsCount > 0) {
            JobMetric::where('created_at', '<=', now()->subDays($metricsRetention))->delete();
        }

        // Cleanup old batches
        $batchRetention = config('queue-control.batches.retention_days', 30);
        $batchCount = QueueBatch::where('created_at', '<=', now()->subDays($batchRetention))
            ->whereNotIn('status', [QueueBatch::STATUS_PENDING, QueueBatch::STATUS_PROCESSING])
            ->count();

        $this->line("Finished batches older than {$batchRetention} days: {$batchCount}");

        if (!$dryRun && $batchCount > 0) {
            QueueBatch::where('created_at', '<=', now()->subDays($batchRetention))
                ->whereNotIn('status', [QueueBatch::STATUS_PENDING, QueueBatch::STATUS_PROCESSING])
                ->delete();
        }

        $this->newLine();

        $total = $cancelledCount + $metricsCount + $batchCount;

        if ($dryRun) {
            $this->info("Would delete {$total} records total.");
        } else {
            $this->info("Deleted {$total} records.");
        }

        return self::SUCCESS;
    }
}
