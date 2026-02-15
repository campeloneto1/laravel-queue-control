<?php

namespace Campelo\QueueControl\Facades;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getQueues()
 * @method static int getQueueSize(string $queue, ?string $connection = null)
 * @method static int clearQueue(string $queue, ?string $connection = null)
 * @method static bool cancelJob(string $uuid, ?string $reason = null)
 * @method static int cancelJobsByClass(string $jobClass, ?string $reason = null)
 * @method static int cancelBatch(string $batchId, ?string $reason = null)
 * @method static bool cancelCampaign(string $campaignId, ?string $reason = null)
 * @method static bool isCampaignCancelled(string $campaignId)
 * @method static bool pauseQueue(string $queue)
 * @method static bool resumeQueue(string $queue)
 * @method static bool isQueuePaused(string $queue)
 * @method static \Campelo\QueueControl\Models\QueueBatch createBatch(string $name, int $totalJobs, ?array $metadata = null)
 * @method static \Campelo\QueueControl\Models\QueueBatch|null getBatch(string $batchId)
 * @method static bool shouldCancelJob(?string $uuid, ?string $jobClass = null, ?string $batchId = null, ?string $campaignId = null)
 * @method static array getStats()
 * @method static void beforeJobProcessing(\Illuminate\Queue\Events\JobProcessing $event)
 * @method static void afterJobProcessed(\Illuminate\Queue\Events\JobProcessed $event)
 * @method static void onJobFailed(\Illuminate\Queue\Events\JobFailed $event)
 *
 * @see \Campelo\QueueControl\Services\QueueControlService
 */
class QueueControl extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return QueueControlService::class;
    }
}
