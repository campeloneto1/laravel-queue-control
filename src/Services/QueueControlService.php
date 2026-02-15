<?php

namespace Campelo\QueueControl\Services;

use Campelo\QueueControl\Models\CancelledJob;
use Campelo\QueueControl\Models\JobMetric;
use Campelo\QueueControl\Models\QueueBatch;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class QueueControlService
{
    // =========================================================================
    // QUEUE INSPECTION
    // =========================================================================

    /**
     * Get all queues with their sizes.
     */
    public function getQueues(?string $connection = null): array
    {
        $connection = $connection ?? config('queue.default');
        $queues = [];

        if ($connection === 'redis') {
            $queues = $this->getRedisQueues();
        } elseif ($connection === 'database') {
            $queues = $this->getDatabaseQueues();
        }

        return $queues;
    }

    /**
     * Get Redis queues with sizes.
     */
    protected function getRedisQueues(): array
    {
        $redis = Redis::connection(config('queue-control.redis.connection', 'default'));
        $prefix = config('database.redis.options.prefix', '');
        $queues = [];

        // Get all queue keys
        $keys = $redis->keys($prefix . 'queues:*');

        foreach ($keys as $key) {
            $queueName = str_replace([$prefix . 'queues:', ':delayed', ':reserved', ':notify'], '', $key);

            if (!isset($queues[$queueName])) {
                $queues[$queueName] = [
                    'name' => $queueName,
                    'pending' => 0,
                    'delayed' => 0,
                    'reserved' => 0,
                    'total' => 0,
                ];
            }

            if (str_ends_with($key, ':delayed')) {
                $queues[$queueName]['delayed'] = $redis->zcard($key);
            } elseif (str_ends_with($key, ':reserved')) {
                $queues[$queueName]['reserved'] = $redis->zcard($key);
            } elseif (!str_ends_with($key, ':notify')) {
                $queues[$queueName]['pending'] = $redis->llen($key);
            }
        }

        // Calculate totals
        foreach ($queues as &$queue) {
            $queue['total'] = $queue['pending'] + $queue['delayed'] + $queue['reserved'];
        }

        return array_values($queues);
    }

    /**
     * Get database queues with sizes.
     */
    protected function getDatabaseQueues(): array
    {
        $table = config('queue.connections.database.table', 'jobs');

        return DB::table($table)
            ->select('queue', DB::raw('COUNT(*) as total'))
            ->selectRaw('SUM(CASE WHEN available_at <= ? THEN 1 ELSE 0 END) as pending', [now()->timestamp])
            ->selectRaw('SUM(CASE WHEN available_at > ? THEN 1 ELSE 0 END) as delayed', [now()->timestamp])
            ->selectRaw('SUM(CASE WHEN reserved_at IS NOT NULL THEN 1 ELSE 0 END) as reserved')
            ->groupBy('queue')
            ->get()
            ->map(fn($row) => [
                'name' => $row->queue,
                'pending' => (int) $row->pending,
                'delayed' => (int) $row->delayed,
                'reserved' => (int) $row->reserved,
                'total' => (int) $row->total,
            ])
            ->toArray();
    }

    /**
     * Get queue size.
     */
    public function getQueueSize(string $queue, ?string $connection = null): int
    {
        $connection = $connection ?? config('queue.default');

        if ($connection === 'redis') {
            return $this->getRedisQueueSize($queue);
        }

        if ($connection === 'database') {
            return $this->getDatabaseQueueSize($queue);
        }

        return 0;
    }

    protected function getRedisQueueSize(string $queue): int
    {
        $redis = Redis::connection(config('queue-control.redis.connection', 'default'));
        $prefix = config('database.redis.options.prefix', '');

        $pending = $redis->llen($prefix . 'queues:' . $queue) ?: 0;
        $delayed = $redis->zcard($prefix . 'queues:' . $queue . ':delayed') ?: 0;

        return $pending + $delayed;
    }

    protected function getDatabaseQueueSize(string $queue): int
    {
        $table = config('queue.connections.database.table', 'jobs');

        return DB::table($table)->where('queue', $queue)->count();
    }

    // =========================================================================
    // QUEUE CLEARING
    // =========================================================================

    /**
     * Clear all jobs from a queue.
     */
    public function clearQueue(string $queue, ?string $connection = null): int
    {
        if (!$this->isAuthorized('clear')) {
            throw new \RuntimeException('User is not authorized to clear queues.');
        }

        $connection = $connection ?? config('queue.default');
        $count = $this->getQueueSize($queue, $connection);

        if ($connection === 'redis') {
            $this->clearRedisQueue($queue);
        } elseif ($connection === 'database') {
            $this->clearDatabaseQueue($queue);
        }

        // Log the action
        $this->logAction('queue_cleared', [
            'queue' => $queue,
            'connection' => $connection,
            'jobs_cleared' => $count,
        ]);

        return $count;
    }

    protected function clearRedisQueue(string $queue): void
    {
        $redis = Redis::connection(config('queue-control.redis.connection', 'default'));
        $prefix = config('database.redis.options.prefix', '');

        // Delete all queue keys
        $redis->del($prefix . 'queues:' . $queue);
        $redis->del($prefix . 'queues:' . $queue . ':delayed');
        $redis->del($prefix . 'queues:' . $queue . ':reserved');
        $redis->del($prefix . 'queues:' . $queue . ':notify');
    }

    protected function clearDatabaseQueue(string $queue): void
    {
        $table = config('queue.connections.database.table', 'jobs');

        DB::table($table)->where('queue', $queue)->delete();
    }

    // =========================================================================
    // JOB CANCELLATION
    // =========================================================================

    /**
     * Cancel a specific job by UUID.
     */
    public function cancelJob(string $uuid, ?string $reason = null): bool
    {
        if (!$this->isAuthorized('cancel')) {
            throw new \RuntimeException('User is not authorized to cancel jobs.');
        }

        CancelledJob::create([
            'uuid' => $uuid,
            'reason' => $reason,
            'cancelled_by' => Auth::id(),
            'cancelled_at' => now(),
        ]);

        // Also store in cache for quick lookup
        $this->markJobAsCancelled($uuid);

        return true;
    }

    /**
     * Cancel all jobs of a specific class.
     */
    public function cancelJobsByClass(string $jobClass, ?string $reason = null): int
    {
        if (!$this->isAuthorized('cancel')) {
            throw new \RuntimeException('User is not authorized to cancel jobs.');
        }

        // Mark the class as cancelled
        $key = $this->getCancellationKey('class:' . $jobClass);
        Cache::put($key, [
            'cancelled_at' => now()->toIso8601String(),
            'reason' => $reason,
            'cancelled_by' => Auth::id(),
        ], now()->addHours(config('queue-control.cancellation.retention_hours', 24)));

        CancelledJob::create([
            'job_class' => $jobClass,
            'reason' => $reason,
            'cancelled_by' => Auth::id(),
            'cancelled_at' => now(),
            'is_class_cancellation' => true,
        ]);

        $this->logAction('job_class_cancelled', [
            'job_class' => $jobClass,
            'reason' => $reason,
        ]);

        return 1; // We don't know exactly how many will be affected
    }

    /**
     * Cancel all jobs in a batch.
     */
    public function cancelBatch(string $batchId, ?string $reason = null): int
    {
        if (!$this->isAuthorized('cancel')) {
            throw new \RuntimeException('User is not authorized to cancel batches.');
        }

        $batch = QueueBatch::where('batch_id', $batchId)->first();

        if (!$batch) {
            throw new \RuntimeException("Batch {$batchId} not found.");
        }

        // Mark batch as cancelled
        $batch->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => Auth::id(),
            'cancel_reason' => $reason,
        ]);

        // Mark in cache
        $key = $this->getCancellationKey('batch:' . $batchId);
        Cache::put($key, [
            'cancelled_at' => now()->toIso8601String(),
            'reason' => $reason,
        ], now()->addHours(config('queue-control.cancellation.retention_hours', 24)));

        $this->logAction('batch_cancelled', [
            'batch_id' => $batchId,
            'reason' => $reason,
            'total_jobs' => $batch->total_jobs,
            'pending_jobs' => $batch->pending_jobs,
        ]);

        return $batch->pending_jobs;
    }

    /**
     * Cancel all jobs in a campaign.
     * Campaigns can group multiple job types semantically.
     */
    public function cancelCampaign(string $campaignId, ?string $reason = null): bool
    {
        if (!$this->isAuthorized('cancel')) {
            throw new \RuntimeException('User is not authorized to cancel campaigns.');
        }

        // Mark campaign as cancelled in cache
        $key = $this->getCancellationKey('campaign:' . $campaignId);
        Cache::put($key, [
            'cancelled_at' => now()->toIso8601String(),
            'reason' => $reason,
            'cancelled_by' => Auth::id(),
        ], now()->addHours(config('queue-control.cancellation.retention_hours', 24)));

        // Store in database for persistence
        CancelledJob::create([
            'campaign_id' => $campaignId,
            'reason' => $reason,
            'cancelled_by' => Auth::id(),
            'cancelled_at' => now(),
            'is_campaign_cancellation' => true,
        ]);

        $this->logAction('campaign_cancelled', [
            'campaign_id' => $campaignId,
            'reason' => $reason,
        ]);

        return true;
    }

    /**
     * Check if a campaign is cancelled.
     */
    public function isCampaignCancelled(string $campaignId): bool
    {
        return Cache::has($this->getCancellationKey('campaign:' . $campaignId));
    }

    /**
     * Mark a job as cancelled in cache.
     */
    protected function markJobAsCancelled(string $uuid): void
    {
        $key = $this->getCancellationKey('job:' . $uuid);
        Cache::put($key, true, now()->addHours(config('queue-control.cancellation.retention_hours', 24)));
    }

    /**
     * Check if a job should be cancelled.
     */
    public function shouldCancelJob(?string $uuid, ?string $jobClass = null, ?string $batchId = null, ?string $campaignId = null): bool
    {
        // Check by UUID
        if ($uuid && Cache::has($this->getCancellationKey('job:' . $uuid))) {
            return true;
        }

        // Check by class
        if ($jobClass && Cache::has($this->getCancellationKey('class:' . $jobClass))) {
            return true;
        }

        // Check by batch
        if ($batchId && Cache::has($this->getCancellationKey('batch:' . $batchId))) {
            return true;
        }

        // Check by campaign
        if ($campaignId && Cache::has($this->getCancellationKey('campaign:' . $campaignId))) {
            return true;
        }

        return false;
    }

    protected function getCancellationKey(string $identifier): string
    {
        return config('queue-control.redis.prefix', 'queue_control:') . 'cancelled:' . $identifier;
    }

    // =========================================================================
    // QUEUE PAUSE/RESUME
    // =========================================================================

    /**
     * Pause a queue (workers will skip jobs from this queue).
     */
    public function pauseQueue(string $queue): bool
    {
        if (!$this->isAuthorized('pause')) {
            throw new \RuntimeException('User is not authorized to pause queues.');
        }

        $key = $this->getPauseKey($queue);
        Cache::forever($key, [
            'paused_at' => now()->toIso8601String(),
            'paused_by' => Auth::id(),
        ]);

        $this->logAction('queue_paused', ['queue' => $queue]);

        return true;
    }

    /**
     * Resume a paused queue.
     */
    public function resumeQueue(string $queue): bool
    {
        if (!$this->isAuthorized('resume')) {
            throw new \RuntimeException('User is not authorized to resume queues.');
        }

        $key = $this->getPauseKey($queue);
        Cache::forget($key);

        $this->logAction('queue_resumed', ['queue' => $queue]);

        return true;
    }

    /**
     * Check if a queue is paused.
     */
    public function isQueuePaused(string $queue): bool
    {
        return Cache::has($this->getPauseKey($queue));
    }

    /**
     * Get all paused queues.
     */
    public function getPausedQueues(): array
    {
        // This requires scanning cache keys or maintaining a list
        // For now, we'll check known queues
        $queues = $this->getQueues();
        $paused = [];

        foreach ($queues as $queue) {
            if ($this->isQueuePaused($queue['name'])) {
                $paused[] = $queue['name'];
            }
        }

        return $paused;
    }

    protected function getPauseKey(string $queue): string
    {
        return config('queue-control.redis.prefix', 'queue_control:') . 'paused:' . $queue;
    }

    // =========================================================================
    // BATCH MANAGEMENT
    // =========================================================================

    /**
     * Create a new batch.
     */
    public function createBatch(string $name, int $totalJobs, ?array $metadata = null): QueueBatch
    {
        return QueueBatch::create([
            'batch_id' => (string) \Illuminate\Support\Str::uuid(),
            'name' => $name,
            'total_jobs' => $totalJobs,
            'pending_jobs' => $totalJobs,
            'processed_jobs' => 0,
            'failed_jobs' => 0,
            'status' => 'pending',
            'metadata' => $metadata,
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * Get batch status.
     */
    public function getBatch(string $batchId): ?QueueBatch
    {
        return QueueBatch::where('batch_id', $batchId)->first();
    }

    /**
     * List all batches.
     */
    public function listBatches(?string $status = null, int $limit = 50): array
    {
        $query = QueueBatch::orderByDesc('created_at');

        if ($status) {
            $query->where('status', $status);
        }

        return $query->limit($limit)->get()->toArray();
    }

    // =========================================================================
    // METRICS & STATS
    // =========================================================================

    /**
     * Get queue statistics.
     */
    public function getStats(): array
    {
        $queues = $this->getQueues();

        $totalPending = 0;
        $totalDelayed = 0;
        $totalReserved = 0;

        foreach ($queues as $queue) {
            $totalPending += $queue['pending'];
            $totalDelayed += $queue['delayed'];
            $totalReserved += $queue['reserved'];
        }

        // Get recent metrics
        $recentMetrics = JobMetric::where('created_at', '>=', now()->subHour())
            ->selectRaw('SUM(processed) as processed, SUM(failed) as failed')
            ->first();

        return [
            'queues' => $queues,
            'totals' => [
                'pending' => $totalPending,
                'delayed' => $totalDelayed,
                'reserved' => $totalReserved,
                'total' => $totalPending + $totalDelayed + $totalReserved,
            ],
            'last_hour' => [
                'processed' => $recentMetrics->processed ?? 0,
                'failed' => $recentMetrics->failed ?? 0,
            ],
            'paused_queues' => $this->getPausedQueues(),
        ];
    }

    // =========================================================================
    // EVENT HANDLERS
    // =========================================================================

    /**
     * Handle job processing event (before).
     */
    public function beforeJobProcessing(JobProcessing $event): void
    {
        $job = $event->job;
        $payload = $job->payload();
        $uuid = $payload['uuid'] ?? null;
        $jobClass = $payload['displayName'] ?? null;
        $batchId = $payload['data']['command']->queueControlBatchId ?? $payload['batchId'] ?? null;
        $campaignId = $payload['data']['command']->queueControlCampaignId ?? $payload['campaignId'] ?? null;

        // Check if queue is paused
        if ($this->isQueuePaused($job->getQueue())) {
            // Release the job back to queue with delay
            $job->release(60);
            return;
        }

        // Check if job should be cancelled
        if ($this->shouldCancelJob($uuid, $jobClass, $batchId, $campaignId)) {
            // Delete the job without processing
            $job->delete();

            // Log cancellation
            $this->logAction('job_cancelled_on_process', [
                'uuid' => $uuid,
                'job_class' => $jobClass,
                'queue' => $job->getQueue(),
                'batch_id' => $batchId,
                'campaign_id' => $campaignId,
            ]);
        }
    }

    /**
     * Handle job processed event (after).
     */
    public function afterJobProcessed(JobProcessed $event): void
    {
        $job = $event->job;
        $payload = $job->payload();
        $batchId = $payload['batchId'] ?? null;

        // Update batch progress
        if ($batchId) {
            QueueBatch::where('batch_id', $batchId)->update([
                'processed_jobs' => DB::raw('processed_jobs + 1'),
                'pending_jobs' => DB::raw('pending_jobs - 1'),
            ]);
        }

        // Increment metrics
        $this->incrementMetric('processed');
    }

    /**
     * Handle job failed event.
     */
    public function onJobFailed(JobFailed $event): void
    {
        $job = $event->job;
        $payload = $job->payload();
        $batchId = $payload['batchId'] ?? null;

        // Update batch
        if ($batchId) {
            QueueBatch::where('batch_id', $batchId)->update([
                'failed_jobs' => DB::raw('failed_jobs + 1'),
                'pending_jobs' => DB::raw('pending_jobs - 1'),
            ]);
        }

        // Increment metrics
        $this->incrementMetric('failed');
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Check if current user is authorized for a specific action.
     *
     * Supports granular permissions:
     *   'permissions' => [
     *       'pause' => ['admin', 'ops'],
     *       'cancel' => ['admin', 'ops'],
     *       'clear' => ['admin'],
     *   ]
     */
    protected function isAuthorized(?string $action = null): bool
    {
        $user = Auth::user();

        // Check if running from console (artisan commands)
        if (app()->runningInConsole() && !$user) {
            // Allow console commands by default, or check config
            return config('queue-control.console_allowed', true);
        }

        if (!$user) {
            return false;
        }

        // Check granular permissions first
        $permissions = config('queue-control.permissions', []);

        if (!empty($permissions) && $action) {
            $allowedRoles = $permissions[$action] ?? [];

            if (!empty($allowedRoles)) {
                // Check if user has any of the allowed roles
                // Supports both role-based and user ID-based permissions
                foreach ($allowedRoles as $role) {
                    // If it's an integer, compare with user ID
                    if (is_numeric($role) && (int) $role === $user->id) {
                        return true;
                    }

                    // If it's a string, check for role (requires HasRoles trait or similar)
                    if (is_string($role)) {
                        // Check Gate
                        if (\Illuminate\Support\Facades\Gate::has('queue-control.' . $action)) {
                            if (\Illuminate\Support\Facades\Gate::allows('queue-control.' . $action)) {
                                return true;
                            }
                        }

                        // Check if user has role method (Spatie permissions, etc.)
                        if (method_exists($user, 'hasRole') && $user->hasRole($role)) {
                            return true;
                        }

                        // Check if role matches a user attribute
                        if (isset($user->role) && $user->role === $role) {
                            return true;
                        }
                    }
                }

                return false;
            }
        }

        // Fallback to allowed_users list
        $allowedUsers = config('queue-control.allowed_users', []);

        if (empty($allowedUsers)) {
            // If no users specified, allow all authenticated users
            return true;
        }

        return in_array($user->id, $allowedUsers);
    }

    /**
     * Log an action.
     */
    protected function logAction(string $action, array $data = []): void
    {
        // Could integrate with audit log or just use Laravel's logger
        logger()->info("QueueControl: {$action}", array_merge($data, [
            'user_id' => Auth::id(),
            'timestamp' => now()->toIso8601String(),
        ]));
    }

    /**
     * Increment a metric.
     */
    protected function incrementMetric(string $type): void
    {
        if (!config('queue-control.metrics.enabled', true)) {
            return;
        }

        // Use cache for real-time metrics
        $key = 'queue_control:metrics:' . now()->format('Y-m-d-H') . ':' . $type;
        Cache::increment($key);
    }
}
