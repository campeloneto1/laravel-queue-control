<?php

namespace Campelo\QueueControl\Facades;

use Campelo\QueueControl\Services\QueueControlService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getQueues()
 * @method static int getQueueSize(string $queue, ?string $connection = null)
 * @method static int clearQueue(string $queue, ?string $connection = null)
 * @method static bool cancelJob(string $uuid, ?int $userId = null)
 * @method static int cancelJobsByClass(string $jobClass, ?string $queue = null, ?int $userId = null)
 * @method static bool cancelBatch(string $batchId, ?int $userId = null)
 * @method static bool pauseQueue(string $queue)
 * @method static bool resumeQueue(string $queue)
 * @method static bool isQueuePaused(string $queue)
 * @method static \Campelo\QueueControl\Models\QueueBatch createBatch(string $name, int $totalJobs, ?string $jobClass = null, ?string $queue = null)
 * @method static \Campelo\QueueControl\Models\QueueBatch|null getBatch(string $batchId)
 * @method static void beforeJobProcessing(\Illuminate\Queue\Events\JobProcessing $event)
 * @method static void afterJobProcessed(\Illuminate\Queue\Events\JobProcessed $event)
 * @method static void afterJobFailed(\Illuminate\Queue\Events\JobFailed $event)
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
