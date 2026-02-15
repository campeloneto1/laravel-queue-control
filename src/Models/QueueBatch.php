<?php

namespace Campelo\QueueControl\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QueueBatch extends Model
{
    protected $table = 'queue_control_batches';

    protected $fillable = [
        'batch_id',
        'name',
        'job_class',
        'queue',
        'total_jobs',
        'pending_jobs',
        'processed_jobs',
        'failed_jobs',
        'cancelled_jobs',
        'status',
        'created_by',
        'started_at',
        'finished_at',
        'cancelled_at',
        'metadata',
    ];

    protected $casts = [
        'total_jobs' => 'integer',
        'pending_jobs' => 'integer',
        'processed_jobs' => 'integer',
        'failed_jobs' => 'integer',
        'cancelled_jobs' => 'integer',
        'created_by' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'metadata' => 'array',
    ];

    // =========================================================================
    // CONSTANTS
    // =========================================================================

    public const STATUS_PENDING = 'pending';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_PARTIAL = 'partial';

    // =========================================================================
    // RELATIONSHIPS
    // =========================================================================

    /**
     * Get the cancelled jobs for this batch.
     */
    public function cancelledJobs(): HasMany
    {
        return $this->hasMany(CancelledJob::class, 'batch_id', 'batch_id');
    }

    /**
     * Get the metrics for this batch.
     */
    public function metrics(): HasMany
    {
        return $this->hasMany(JobMetric::class, 'batch_id', 'batch_id');
    }

    // =========================================================================
    // SCOPES
    // =========================================================================

    /**
     * Scope to get batches by status.
     */
    public function scopeStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get pending batches.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    /**
     * Scope to get processing batches.
     */
    public function scopeProcessing(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PROCESSING);
    }

    /**
     * Scope to get completed batches.
     */
    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    /**
     * Scope to get cancelled batches.
     */
    public function scopeCancelled(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_CANCELLED);
    }

    /**
     * Scope to get failed batches.
     */
    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    /**
     * Scope to get batches by queue.
     */
    public function scopeByQueue(Builder $query, string $queue): Builder
    {
        return $query->where('queue', $queue);
    }

    /**
     * Scope to get batches by job class.
     */
    public function scopeByJobClass(Builder $query, string $jobClass): Builder
    {
        return $query->where('job_class', $jobClass);
    }

    /**
     * Scope to get active batches (pending or processing).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    /**
     * Get progress percentage.
     */
    public function getProgressAttribute(): float
    {
        if ($this->total_jobs === 0) {
            return 0;
        }

        return round(($this->processed_jobs / $this->total_jobs) * 100, 2);
    }

    /**
     * Check if batch is active.
     */
    public function isActive(): bool
    {
        return in_array($this->status, [self::STATUS_PENDING, self::STATUS_PROCESSING]);
    }

    /**
     * Check if batch is finished (completed, failed, or cancelled).
     */
    public function isFinished(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_FAILED,
            self::STATUS_CANCELLED,
            self::STATUS_PARTIAL,
        ]);
    }

    /**
     * Check if batch is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }

    /**
     * Mark a job as processed.
     */
    public function markJobProcessed(): void
    {
        $this->increment('processed_jobs');
        $this->decrement('pending_jobs');

        $this->updateStatus();
    }

    /**
     * Mark a job as failed.
     */
    public function markJobFailed(): void
    {
        $this->increment('failed_jobs');
        $this->decrement('pending_jobs');

        $this->updateStatus();
    }

    /**
     * Mark a job as cancelled.
     */
    public function markJobCancelled(): void
    {
        $this->increment('cancelled_jobs');
        $this->decrement('pending_jobs');

        $this->updateStatus();
    }

    /**
     * Update the batch status based on job counts.
     */
    public function updateStatus(): void
    {
        if ($this->pending_jobs <= 0) {
            if ($this->cancelled_jobs > 0 && $this->processed_jobs === 0) {
                $this->status = self::STATUS_CANCELLED;
            } elseif ($this->failed_jobs > 0 && $this->processed_jobs === 0) {
                $this->status = self::STATUS_FAILED;
            } elseif ($this->failed_jobs > 0 || $this->cancelled_jobs > 0) {
                $this->status = self::STATUS_PARTIAL;
            } else {
                $this->status = self::STATUS_COMPLETED;
            }

            $this->finished_at = now();
        } elseif ($this->processed_jobs > 0 || $this->failed_jobs > 0) {
            $this->status = self::STATUS_PROCESSING;

            if (!$this->started_at) {
                $this->started_at = now();
            }
        }

        $this->save();
    }

    /**
     * Cancel the batch.
     */
    public function cancel(?string $reason = null): void
    {
        $this->status = self::STATUS_CANCELLED;
        $this->cancelled_at = now();

        if ($reason) {
            $metadata = $this->metadata ?? [];
            $metadata['cancel_reason'] = $reason;
            $this->metadata = $metadata;
        }

        $this->save();
    }

    /**
     * Get the user who created this batch.
     */
    public function createdByUser()
    {
        $userModel = config('queue-control.user_model', 'App\\Models\\User');

        if (!$this->created_by) {
            return null;
        }

        return $userModel::find($this->created_by);
    }
}
