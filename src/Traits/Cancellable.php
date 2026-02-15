<?php

namespace Campelo\QueueControl\Traits;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Support\Str;

/**
 * Add this trait to your jobs to enable cancellation support.
 *
 * Usage:
 * class SendEmailJob implements ShouldQueue
 * {
 *     use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, Cancellable;
 *
 *     public function handle()
 *     {
 *         // Optional: Check cancellation within long-running jobs
 *         if ($this->isCancelled()) {
 *             return;
 *         }
 *
 *         // Your job logic...
 *     }
 * }
 */
trait Cancellable
{
    /**
     * The unique identifier for this job instance.
     */
    public ?string $queueControlUuid = null;

    /**
     * The batch ID this job belongs to (if any).
     */
    public ?string $queueControlBatchId = null;

    /**
     * The campaign ID this job belongs to (if any).
     * Campaigns can group multiple job types semantically.
     */
    public ?string $queueControlCampaignId = null;

    /**
     * Boot the trait when job is being dispatched.
     */
    public static function bootCancellable(): void
    {
        // Nothing to do on boot
    }

    /**
     * Initialize the Cancellable trait.
     */
    public function initializeCancellable(): void
    {
        if (!$this->queueControlUuid) {
            $this->queueControlUuid = (string) Str::uuid();
        }
    }

    /**
     * Set a batch ID for this job.
     */
    public function withBatchId(string $batchId): self
    {
        $this->queueControlBatchId = $batchId;

        return $this;
    }

    /**
     * Set a campaign ID for this job.
     * Campaigns can group different job types semantically.
     *
     * Example:
     *   SendEmailJob::dispatch($user)->withCampaign('newsletter-42');
     *   SendPushJob::dispatch($user)->withCampaign('newsletter-42');
     *
     * Then cancel all:
     *   php artisan queue-control:cancel --campaign=newsletter-42
     */
    public function withCampaign(string $campaignId): self
    {
        $this->queueControlCampaignId = $campaignId;

        return $this;
    }

    /**
     * Get the UUID for this job.
     */
    public function getQueueControlUuid(): ?string
    {
        return $this->queueControlUuid;
    }

    /**
     * Get the batch ID for this job.
     */
    public function getQueueControlBatchId(): ?string
    {
        return $this->queueControlBatchId;
    }

    /**
     * Get the campaign ID for this job.
     */
    public function getQueueControlCampaignId(): ?string
    {
        return $this->queueControlCampaignId;
    }

    /**
     * Check if this job has been cancelled.
     * Call this within your job's handle method for long-running jobs.
     */
    public function isCancelled(): bool
    {
        return app(QueueControlService::class)->shouldCancelJob(
            $this->queueControlUuid,
            static::class,
            $this->queueControlBatchId,
            $this->queueControlCampaignId
        );
    }

    /**
     * Cancel this specific job instance.
     */
    public function cancel(?string $reason = null): bool
    {
        if (!$this->queueControlUuid) {
            return false;
        }

        return app(QueueControlService::class)->cancelJob($this->queueControlUuid, $reason);
    }

    /**
     * Cancel all jobs of this type.
     */
    public static function cancelAll(?string $reason = null): int
    {
        return app(QueueControlService::class)->cancelJobsByClass(static::class, $reason);
    }

    /**
     * Get all pending jobs of this type.
     */
    public static function pendingJobs(): \Illuminate\Database\Eloquent\Collection
    {
        return app(QueueControlService::class)->getPendingJobsByClass(static::class);
    }

    /**
     * Get statistics for this job type.
     */
    public static function stats(?int $lastHours = null): array
    {
        return app(QueueControlService::class)->getJobClassStats(static::class, $lastHours);
    }
}
