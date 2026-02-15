<?php

namespace Campelo\QueueControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobMetric extends Model
{
    use Prunable;

    protected $table = 'queue_control_job_metrics';

    protected $fillable = [
        'uuid',
        'job_class',
        'queue',
        'connection',
        'batch_id',
        'status',
        'attempts',
        'started_at',
        'finished_at',
        'duration_ms',
        'memory_usage',
        'peak_memory',
        'exception_class',
        'exception_message',
        'payload',
    ];

    protected $casts = [
        'attempts' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'duration_ms' => 'float',
        'memory_usage' => 'integer',
        'peak_memory' => 'integer',
        'payload' => 'array',
    ];

    // =========================================================================
    // CONSTANTS
    // =========================================================================

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_RELEASED = 'released';

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * Get the batch this job belongs to.
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(QueueBatch::class, 'batch_id', 'batch_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to get metrics by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get completed jobs.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope to get failed jobs.
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Scope to get cancelled jobs.
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Scope to get processing jobs.
     */
    public function scopeProcessing(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PROCESSING);
    }

    /**
     * Scope to get metrics by queue.
     */
    public function scopeByQueue(Builder $query, string $queue): Builder
    {
        return $query->where('queue', $queue);
    }

    /**
     * Scope to get metrics by job class.
     */
    public function scopeByJobClass(Builder $query, string $jobClass): Builder
    {
        return $query->where('job_class', $jobClass);
    }

    /**
     * Scope to get metrics by batch.
     */
    public function scopeByBatch(Builder $query, string $batchId): Builder
    {
        return $query->where('batch_id', $batchId);
    }

    /**
     * Scope to get slow jobs.
     */
    public function scopeSlow(Builder $query, ?float $thresholdMs = null): Builder
    {
        $threshold = $thresholdMs ?? config('queue-control.metrics.slow_job_threshold', 5000);

        return $query->where('duration_ms', '>=', $threshold);
    }

    /**
     * Scope to get jobs with high memory usage.
     */
    public function scopeHighMemory(Builder $query, ?int $thresholdBytes = null): Builder
    {
        $threshold = $thresholdBytes ?? (config('queue-control.metrics.high_memory_threshold', 128) * 1024 * 1024);

        return $query->where('peak_memory', '>=', $threshold);
    }

    /**
     * Scope to get jobs from today.
     */
    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('created_at', today());
    }

    /**
     * Scope to get jobs from last N hours.
     */
    public function scopeLastHours(Builder $query, int $hours): Builder
    {
        return $query->where('created_at', '>=', now()->subHours($hours));
    }

    // =========================================================================
    // PRUNABLE
    // =========================================================================

    /**
     * Get the prunable model query.
     */
    public function prunable(): Builder
    {
        $retentionDays = config('queue-control.metrics.retention_days', 7);

        return static::where('created_at', '<=', now()->subDays($retentionDays));
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Mark the job as started.
     */
    public function markStarted(): void
    {
        $this->status = self::STATUS_PROCESSING;
        $this->started_at = now();
        $this->attempts = ($this->attempts ?? 0) + 1;
        $this->save();
    }

    /**
     * Mark the job as completed.
     */
    public function markCompleted(float $durationMs, ?int $memoryUsage = null, ?int $peakMemory = null): void
    {
        $this->status = self::STATUS_COMPLETED;
        $this->finished_at = now();
        $this->duration_ms = $durationMs;
        $this->memory_usage = $memoryUsage;
        $this->peak_memory = $peakMemory;
        $this->save();
    }

    /**
     * Mark the job as failed.
     */
    public function markFailed(\Throwable $exception, ?float $durationMs = null): void
    {
        $this->status = self::STATUS_FAILED;
        $this->finished_at = now();
        $this->duration_ms = $durationMs;
        $this->exception_class = get_class($exception);
        $this->exception_message = mb_substr($exception->getMessage(), 0, 65535);
        $this->save();
    }

    /**
     * Mark the job as cancelled.
     */
    public function markCancelled(): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->finished_at = now();
        $this->save();
    }

    /**
     * Mark the job as released.
     */
    public function markReleased(): void
    {
        $this->status = self::STATUS_RELEASED;
        $this->save();
    }

    /**
     * Get duration in human readable format.
     */
    public function getDurationForHumansAttribute(): ?string
    {
        if (!$this->duration_ms) {
            return null;
        }

        if ($this->duration_ms < 1000) {
            return round($this->duration_ms, 2) . 'ms';
        }

        if ($this->duration_ms < 60000) {
            return round($this->duration_ms / 1000, 2) . 's';
        }

        return round($this->duration_ms / 60000, 2) . 'm';
    }

    /**
     * Get memory usage in human readable format.
     */
    public function getMemoryForHumansAttribute(): ?string
    {
        if (!$this->peak_memory) {
            return null;
        }

        $bytes = $this->peak_memory;

        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . ' KB';
        }

        return round($bytes / 1048576, 2) . ' MB';
    }

    // =========================================================================
    // STATIC HELPERS
    // =========================================================================

    /**
     * Get statistics for a queue.
     */
    public static function getQueueStats(string $queue, ?int $lastHours = null): array
    {
        $query = static::byQueue($queue);

        if ($lastHours) {
            $query->lastHours($lastHours);
        }

        return [
            'total' => $query->count(),
            'completed' => (clone $query)->completed()->count(),
            'failed' => (clone $query)->failed()->count(),
            'cancelled' => (clone $query)->cancelled()->count(),
            'processing' => (clone $query)->processing()->count(),
            'avg_duration_ms' => (clone $query)->completed()->avg('duration_ms'),
            'max_duration_ms' => (clone $query)->completed()->max('duration_ms'),
            'avg_memory' => (clone $query)->completed()->avg('peak_memory'),
            'max_memory' => (clone $query)->completed()->max('peak_memory'),
        ];
    }

    /**
     * Get statistics for a job class.
     */
    public static function getJobClassStats(string $jobClass, ?int $lastHours = null): array
    {
        $query = static::byJobClass($jobClass);

        if ($lastHours) {
            $query->lastHours($lastHours);
        }

        return [
            'total' => $query->count(),
            'completed' => (clone $query)->completed()->count(),
            'failed' => (clone $query)->failed()->count(),
            'cancelled' => (clone $query)->cancelled()->count(),
            'avg_duration_ms' => (clone $query)->completed()->avg('duration_ms'),
            'max_duration_ms' => (clone $query)->completed()->max('duration_ms'),
            'avg_memory' => (clone $query)->completed()->avg('peak_memory'),
            'max_memory' => (clone $query)->completed()->max('peak_memory'),
            'failure_rate' => $query->count() > 0
                ? round(((clone $query)->failed()->count() / $query->count()) * 100, 2)
                : 0,
        ];
    }
}
