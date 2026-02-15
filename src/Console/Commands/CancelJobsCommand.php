<?php

namespace Campelo\QueueControl\Console\Commands;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Console\Command;

class CancelJobsCommand extends Command
{
    protected $signature = 'queue-control:cancel
                            {--uuid= : Cancel a specific job by UUID}
                            {--job= : Cancel all jobs of a specific class}
                            {--batch= : Cancel all jobs in a batch}
                            {--campaign= : Cancel all jobs in a campaign}
                            {--queue= : Filter by queue when cancelling by job class}
                            {--reason= : Reason for cancellation}
                            {--force : Skip confirmation}';

    protected $description = 'Cancel pending jobs';

    public function handle(QueueControlService $service): int
    {
        if (!$service->isAuthorized()) {
            $this->error('You are not authorized to perform this action.');
            return self::FAILURE;
        }

        $uuid = $this->option('uuid');
        $jobClass = $this->option('job');
        $batchId = $this->option('batch');
        $campaignId = $this->option('campaign');
        $queue = $this->option('queue');
        $reason = $this->option('reason');

        if (!$uuid && !$jobClass && !$batchId && !$campaignId) {
            $this->error('You must specify --uuid, --job, --batch, or --campaign to cancel.');
            return self::FAILURE;
        }

        // Cancel by UUID
        if ($uuid) {
            return $this->cancelByUuid($service, $uuid, $reason);
        }

        // Cancel by campaign
        if ($campaignId) {
            return $this->cancelByCampaign($service, $campaignId, $reason);
        }

        // Cancel by batch
        if ($batchId) {
            return $this->cancelByBatch($service, $batchId, $reason);
        }

        // Cancel by job class
        if ($jobClass) {
            return $this->cancelByJobClass($service, $jobClass, $queue, $reason);
        }

        return self::SUCCESS;
    }

    protected function cancelByUuid(QueueControlService $service, string $uuid, ?string $reason): int
    {
        $this->info("Cancelling job with UUID: {$uuid}");

        $result = $service->cancelJob($uuid, $reason);

        if ($result) {
            $this->info('Job cancelled successfully.');
            return self::SUCCESS;
        } else {
            $this->error('Failed to cancel job.');
            return self::FAILURE;
        }
    }

    protected function cancelByCampaign(QueueControlService $service, string $campaignId, ?string $reason): int
    {
        $this->warn("Campaign: {$campaignId}");

        if (!$this->option('force') && !$this->confirm('Cancel all pending jobs in this campaign?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        $service->cancelCampaign($campaignId, $reason);

        $this->info("Registered cancellation for campaign '{$campaignId}'.");
        $this->info("Pending jobs will be cancelled when workers attempt to process them.");

        return self::SUCCESS;
    }

    protected function cancelByBatch(QueueControlService $service, string $batchId, ?string $reason): int
    {
        $batch = $service->getBatch($batchId);

        if (!$batch) {
            $this->error("Batch '{$batchId}' not found.");
            return self::FAILURE;
        }

        $this->warn("Batch: {$batch->name ?? $batchId}");
        $this->warn("Pending jobs: {$batch->pending_jobs}");

        if (!$this->option('force') && !$this->confirm('Cancel all pending jobs in this batch?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        $result = $service->cancelBatch($batchId, $reason);

        if ($result['success']) {
            $this->info("Cancelled {$result['cancelled']} jobs.");
            return self::SUCCESS;
        } else {
            $this->error("Failed to cancel batch: {$result['error']}");
            return self::FAILURE;
        }
    }

    protected function cancelByJobClass(QueueControlService $service, string $jobClass, ?string $queue, ?string $reason): int
    {
        $this->warn("Job class: {$jobClass}");

        if ($queue) {
            $this->warn("Queue: {$queue}");
        }

        if (!$this->option('force') && !$this->confirm('Cancel all pending jobs of this class?')) {
            $this->info('Operation cancelled.');
            return self::SUCCESS;
        }

        $result = $service->cancelJobsByClass($jobClass, $reason, $queue);

        $this->info("Registered cancellation for job class '{$jobClass}'.");
        $this->info("Pending jobs will be cancelled when workers attempt to process them.");

        return self::SUCCESS;
    }
}
